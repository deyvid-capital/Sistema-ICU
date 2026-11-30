<?php

namespace App\Services\MicrosoftGraph;

use App\Enums\GravedadIncidenciaGraph;
use App\Enums\TipoIncidenciaGraph;
use App\Models\GraphSyncIncidencia;
use App\Models\GraphSyncRun;
use Illuminate\Support\Str;

/**
 * Lleva los contadores y las incidencias de una corrida. Los contadores se
 * guardan al cerrar y cada cierto número de cambios, para que la pantalla
 * muestre el avance.
 */
class BitacoraSincronizacion
{
    /**
     * @var array<string, int>
     */
    private array $contadores = [];

    private int $pendientes = 0;

    private bool $hayErrores = false;

    public function __construct(public readonly GraphSyncRun $corrida)
    {
        foreach (GraphSyncRun::CONTADORES as $grupo) {
            foreach (array_keys($grupo) as $clave) {
                $this->contadores[$clave] = 0;
            }
        }
    }

    public function sumar(string $clave, int $cantidad = 1): void
    {
        $this->contadores[$clave] = ($this->contadores[$clave] ?? 0) + $cantidad;

        if (++$this->pendientes >= 25) {
            $this->guardarContadores();
        }
    }

    public function contador(string $clave): int
    {
        return $this->contadores[$clave] ?? 0;
    }

    /**
     * @return array<string, int>
     */
    public function contadores(): array
    {
        return $this->contadores;
    }

    /**
     * @param  array<string, mixed>  $detalle
     */
    public function incidencia(
        GravedadIncidenciaGraph $gravedad,
        TipoIncidenciaGraph $tipo,
        ?string $identificador,
        string $mensaje,
        array $detalle = [],
        bool $continuo = true,
    ): void {
        if ($gravedad === GravedadIncidenciaGraph::Error) {
            $this->hayErrores = true;
        }

        GraphSyncIncidencia::query()->create([
            'graph_sync_run_id' => $this->corrida->getKey(),
            'gravedad' => $gravedad,
            'tipo' => $tipo,
            'identificador' => $identificador !== null ? Str::limit($identificador, 250) : null,
            'mensaje' => Str::limit($mensaje, 990),
            'detalle' => $detalle === [] ? null : $detalle,
            'corrida_continuo' => $continuo,
        ]);
    }

    public function error(TipoIncidenciaGraph $tipo, ?string $identificador, string $mensaje, array $detalle = [], bool $continuo = true): void
    {
        $this->incidencia(GravedadIncidenciaGraph::Error, $tipo, $identificador, $mensaje, $detalle, $continuo);
    }

    public function aviso(TipoIncidenciaGraph $tipo, ?string $identificador, string $mensaje, array $detalle = []): void
    {
        $this->incidencia(GravedadIncidenciaGraph::Aviso, $tipo, $identificador, $mensaje, $detalle);
    }

    public function hayErrores(): bool
    {
        return $this->hayErrores;
    }

    public function huboEscrituras(): bool
    {
        foreach (['licencias_creadas', 'licencias_actualizadas', 'licencias_desactivadas', 'usuarios_emparejados', 'asignaciones_creadas', 'asignaciones_reactivadas', 'asignaciones_desactivadas', 'asignaciones_sin_cambio'] as $clave) {
            if ($this->contador($clave) > 0) {
                return true;
            }
        }

        return false;
    }

    public function guardarContadores(): void
    {
        $this->pendientes = 0;

        $this->corrida->forceFill(['contadores' => $this->contadores])->save();
    }
}
