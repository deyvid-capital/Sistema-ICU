<?php

namespace App\Services\MicrosoftGraph;

use App\Enums\EstadoSincronizacionGraph;
use App\Enums\TipoIncidenciaGraph;
use App\Enums\TipoSincronizacionGraph;
use App\Exceptions\MicrosoftGraph\GraphException;
use App\Models\GraphSyncRun;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Orquesta una corrida: candado de una sola a la vez, token, catálogo,
 * asignaciones y cierre con estado correcta, parcial o fallida.
 *
 * No envuelve la corrida en una transacción ni bloquea tablas: el panel sigue
 * pudiendo asignar licencias mientras corre.
 */
class EjecutarSincronizacionGraph
{
    /**
     * Una corrida «en curso» más vieja que esto se da por interrumpida.
     */
    public const MINUTOS_CORRIDA_HUERFANA = 60;

    public function __construct(
        private readonly GraphConfigService $configuracion,
        private readonly GraphTokenProvider $tokens,
        private readonly GraphClient $cliente,
        private readonly SincronizarCatalogoLicencias $catalogo,
        private readonly SincronizarAsignacionesLicencias $asignaciones,
        private readonly VigilarSincronizacionGraph $vigilancia,
    ) {}

    /**
     * Registra la corrida en estado en curso. Devuelve null si la integración
     * está inactiva o ya hay otra corrida en curso.
     */
    public function iniciar(TipoSincronizacionGraph $tipo, ?User $disparadaPor = null, bool $programada = false): ?GraphSyncRun
    {
        if (! $this->configuracion->activa()) {
            return null;
        }

        return Cache::lock('microsoft-graph:iniciar-sincronizacion', 10)->block(5, function () use ($tipo, $disparadaPor, $programada): ?GraphSyncRun {
            $this->cerrarHuerfanas();

            if (self::hayCorridaEnCurso()) {
                return null;
            }

            return GraphSyncRun::query()->create([
                'tipo' => $tipo,
                'estado' => EstadoSincronizacionGraph::EnCurso,
                'disparada_por_id' => $disparadaPor?->getKey(),
                'programada' => $programada,
                'iniciada_en' => now(),
                'contadores' => [],
            ]);
        });
    }

    public static function hayCorridaEnCurso(): bool
    {
        return GraphSyncRun::query()->enCurso()->exists();
    }

    public function ejecutar(GraphSyncRun $corrida): GraphSyncRun
    {
        if (! $corrida->estaEnCurso()) {
            return $corrida;
        }

        $bitacora = new BitacoraSincronizacion($corrida);
        $limite = time() + max(60, (int) config('services.msgraph.tiempo_maximo_corrida', 900));
        $tipo = $corrida->tipo;

        try {
            $conexion = $this->configuracion->conexion();
            $this->tokens->olvidar();
            $this->tokens->token($conexion);
            $this->cliente->usar($conexion);

            if ($tipo->incluyeCatalogo()) {
                try {
                    $corrida->catalogo_completo = $this->catalogo->ejecutar($bitacora);
                } catch (GraphException $exception) {
                    if ($exception->detieneCorrida()) {
                        throw $exception;
                    }

                    $corrida->catalogo_completo = false;
                    $bitacora->error(
                        $exception->codigo === 'throttling' ? TipoIncidenciaGraph::Throttling : TipoIncidenciaGraph::Http,
                        'subscribedSkus',
                        $exception->getMessage().' No se desactivó ninguna licencia.',
                        array_filter(['request_id' => $exception->requestId]),
                        continuo: false,
                    );
                    $corrida->request_id = $exception->requestId;
                }
            }

            if ($tipo->incluyeAsignaciones()) {
                if ($tipo->incluyeCatalogo() && ! $corrida->catalogo_completo) {
                    $corrida->usuarios_completos = false;
                } elseif (! $this->asignaciones->hayCatalogo()) {
                    return $this->cerrar($corrida, $bitacora, EstadoSincronizacionGraph::Fallida, 'sin_catalogo', 'Sincroniza primero el catálogo: no hay licencias de Microsoft en ICU.');
                } else {
                    $corrida->usuarios_completos = $this->asignaciones->ejecutar($bitacora, $conexion->dominio, $limite);
                }
            }
        } catch (GraphException $exception) {
            $corrida->request_id = $exception->requestId;

            return $this->cerrar($corrida, $bitacora, EstadoSincronizacionGraph::Fallida, $exception->codigo, $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);

            return $this->cerrar($corrida, $bitacora, $bitacora->huboEscrituras() ? EstadoSincronizacionGraph::Parcial : EstadoSincronizacionGraph::Fallida, 'inesperado', 'Error inesperado durante la sincronización. Revisa el log del servidor.');
        }

        return $this->cerrar($corrida, $bitacora, $this->estadoFinal($corrida, $bitacora));
    }

    private function estadoFinal(GraphSyncRun $corrida, BitacoraSincronizacion $bitacora): EstadoSincronizacionGraph
    {
        $tipo = $corrida->tipo;

        if ($tipo->incluyeCatalogo() && ! $corrida->catalogo_completo && ! $bitacora->huboEscrituras()) {
            return EstadoSincronizacionGraph::Fallida;
        }

        $completa = (! $tipo->incluyeCatalogo() || $corrida->catalogo_completo)
            && (! $tipo->incluyeAsignaciones() || $corrida->usuarios_completos);

        return $completa && ! $bitacora->hayErrores()
            ? EstadoSincronizacionGraph::Correcta
            : EstadoSincronizacionGraph::Parcial;
    }

    private function cerrar(
        GraphSyncRun $corrida,
        BitacoraSincronizacion $bitacora,
        EstadoSincronizacionGraph $estado,
        ?string $codigo = null,
        ?string $resumen = null,
    ): GraphSyncRun {
        $fin = now();

        $corrida->forceFill([
            'estado' => $estado,
            'finalizada_en' => $fin,
            'duracion_segundos' => $corrida->iniciada_en ? (int) $corrida->iniciada_en->diffInSeconds($fin, true) : null,
            'contadores' => $bitacora->contadores(),
            'error_codigo' => $codigo,
            'error_resumen' => $resumen !== null ? mb_substr($resumen, 0, 500) : null,
        ])->save();

        $this->tokens->olvidar();

        try {
            $this->vigilancia->revisar();
        } catch (Throwable $exception) {
            report($exception);
        }

        return $corrida;
    }

    /**
     * Una corrida que quedó «en curso» porque el trabajo murió no debe
     * bloquear las siguientes para siempre.
     */
    public function cerrarHuerfanas(): void
    {
        GraphSyncRun::query()
            ->enCurso()
            ->where('created_at', '<', now()->subMinutes(self::MINUTOS_CORRIDA_HUERFANA))
            ->get()
            ->each(fn (GraphSyncRun $corrida) => $this->marcarInterrumpida($corrida, 'La corrida se interrumpió sin cerrar (el trabajo se detuvo o superó el tiempo).'));
    }

    public function marcarInterrumpida(GraphSyncRun $corrida, string $resumen): void
    {
        $corrida->refresh();

        if (! $corrida->estaEnCurso()) {
            return;
        }

        $corrida->forceFill([
            'estado' => $corrida->contadores ? EstadoSincronizacionGraph::Parcial : EstadoSincronizacionGraph::Fallida,
            'finalizada_en' => now(),
            'error_codigo' => 'interrumpida',
            'error_resumen' => $resumen,
        ])->save();
    }
}
