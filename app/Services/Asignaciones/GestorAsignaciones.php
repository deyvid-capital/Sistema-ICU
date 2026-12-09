<?php

namespace App\Services\Asignaciones;

use App\Enums\OrigenRecepcion;
use App\Models\User;
use App\Services\Formularios\FormularioEquipoNumeroGenerator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Único punto de entrada para abrir y cerrar asignaciones de dispositivos.
 *
 * Reglas (iguales para equipos y celulares):
 * - La entrega abre la asignación y su fecha es la fecha de alta.
 * - La recepción cierra la asignación y su fecha es la fecha de baja.
 * - Las fechas de alta y baja solo las escribe este servicio.
 * - Cada entrega tiene a lo sumo una recepción; un dispositivo, a lo sumo una
 *   asignación activa. La base de datos lo garantiza con índices únicos.
 * - Ninguna fecha puede ser futura; la recepción no puede ser anterior a la
 *   entrega y una entrega no puede pisar el periodo anterior del dispositivo.
 * - Un documento con PDF firmado o en firma digital no se modifica ni se elimina.
 *
 * Las subclases solo dicen qué modelos usar y cómo cambia el dispositivo al
 * entregarse o devolverse.
 */
abstract class GestorAsignaciones
{
    public function __construct(protected FormularioEquipoNumeroGenerator $numeros) {}

    /**
     * @return class-string<Model>
     */
    abstract protected function modeloAsignacion(): string;

    /**
     * @return class-string<Model>
     */
    abstract protected function modeloEntrega(): string;

    /**
     * @return class-string<Model>
     */
    abstract protected function modeloRecepcion(): string;

    /**
     * Columna de la asignación que apunta al dispositivo.
     */
    abstract public function campoDispositivo(): string;

    /**
     * «equipo» o «celular», para los mensajes.
     */
    abstract public function nombreDispositivo(): string;

    abstract protected function buscarDispositivo(string $id, bool $bloquear = false): ?Model;

    /**
     * Motivo por el que el dispositivo no puede entregarse, sin contar las
     * asignaciones abiertas (eso lo revisa el gestor).
     */
    abstract protected function motivoNoDisponible(Model $dispositivo): ?string;

    protected function alAbrir(Model $asignacion): void {}

    protected function alCerrar(Model $asignacion): void {}

    /**
     * Campos propios del formulario de entrega que acepta el modelo.
     *
     * @return list<string>
     */
    protected function camposEntrega(): array
    {
        return ['numero', 'fecha', 'observaciones', 'nota'];
    }

    /**
     * @return list<string>
     */
    protected function camposRecepcion(): array
    {
        return ['numero', 'fecha', 'observaciones'];
    }

    // ── Operaciones ───────────────────────────────────────────────────────

    /**
     * Registra la entrega y abre la asignación con la misma fecha.
     *
     * @param  array<string, mixed>  $datos  Campos del formulario de entrega.
     */
    public function entregar(string $dispositivoId, string $usuarioId, array $datos): Model
    {
        return DB::transaction(function () use ($dispositivoId, $usuarioId, $datos): Model {
            $this->buscarDispositivo($dispositivoId, bloquear: true);

            $this->fallarSiHayErrores([
                $this->campoDispositivo() => $this->errorDispositivo($dispositivoId),
                'usuario_id' => $this->errorUsuario($usuarioId),
                'fecha' => $this->errorFechaEntrega($dispositivoId, $datos['fecha'] ?? null),
            ]);

            $fecha = $this->fecha($datos['fecha']);

            $asignacion = $this->modeloAsignacion()::query()->create([
                $this->campoDispositivo() => $dispositivoId,
                'usuario_id' => $usuarioId,
                'fecha_inicio' => $fecha,
            ]);

            $entrega = $asignacion->entrega()->create([
                ...$this->solo($datos, $this->camposEntrega()),
                'numero' => $this->numero($datos['numero'] ?? null, $this->modeloEntrega(), $fecha),
                'fecha' => $fecha,
            ]);

            $this->alAbrir($asignacion);

            return $entrega;
        });
    }

    /**
     * Corrige la entrega; si cambia la fecha, también la fecha de alta.
     * El dispositivo y el usuario no se cambian: para eso se elimina y se vuelve a entregar.
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizarEntrega(Model $entrega, array $datos): Model
    {
        $this->fallarSiBloqueado($entrega);

        return DB::transaction(function () use ($entrega, $datos): Model {
            $asignacion = $entrega->asignacion;

            if (array_key_exists('fecha', $datos)) {
                $this->fallarSiHayErrores([
                    'fecha' => $this->errorFechaEntrega($asignacion->{$this->campoDispositivo()}, $datos['fecha'], $asignacion),
                ]);
            }

            $entrega->update($this->solo($datos, $this->camposEntrega()));
            $asignacion->update(['fecha_inicio' => $entrega->fecha]);

            return $entrega;
        });
    }

    /**
     * Elimina una entrega sin recepción y, con ella, su asignación.
     */
    public function eliminarEntrega(Model $entrega): void
    {
        $this->fallarSiBloqueado($entrega);

        $asignacion = $entrega->asignacion;

        if ($asignacion->recepcion()->exists()) {
            throw ValidationException::withMessages([
                'entrega' => 'Esta entrega ya tiene recepción. Elimina primero la recepción.',
            ]);
        }

        DB::transaction(function () use ($entrega, $asignacion): void {
            $entrega->delete();
            $asignacion->delete();
            $this->alCerrar($asignacion);
        });
    }

    /**
     * Registra la recepción y cierra la asignación con la misma fecha.
     *
     * @param  array<string, mixed>  $datos  Campos del formulario de recepción.
     */
    public function recibir(Model $asignacion, array $datos, OrigenRecepcion $origen = OrigenRecepcion::Manual): Model
    {
        return DB::transaction(function () use ($asignacion, $datos, $origen): Model {
            $asignacion = $this->modeloAsignacion()::query()->lockForUpdate()->findOrFail($asignacion->getKey());

            $this->fallarSiHayErrores([
                'asignacion_id' => $asignacion->fecha_fin !== null || $asignacion->recepcion()->exists()
                    ? 'Esta entrega ya tiene recepción.'
                    : null,
                'fecha' => $this->errorFechaRecepcion($asignacion, $datos['fecha'] ?? null),
            ]);

            $fecha = $this->fecha($datos['fecha']);

            $recepcion = $asignacion->recepcion()->create([
                ...$this->solo($datos, $this->camposRecepcion()),
                'numero' => $this->numero($datos['numero'] ?? null, $this->modeloRecepcion(), $fecha),
                'fecha' => $fecha,
                'origen' => $origen,
            ]);

            $asignacion->update(['fecha_fin' => $fecha]);
            $this->alCerrar($asignacion);

            return $recepcion;
        });
    }

    /**
     * Corrige la recepción; si cambia la fecha, también la fecha de baja.
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizarRecepcion(Model $recepcion, array $datos): Model
    {
        $this->fallarSiBloqueado($recepcion);

        return DB::transaction(function () use ($recepcion, $datos): Model {
            $asignacion = $recepcion->asignacion;

            if (array_key_exists('fecha', $datos)) {
                $this->fallarSiHayErrores([
                    'fecha' => $this->errorFechaRecepcion($asignacion, $datos['fecha']),
                ]);
            }

            $recepcion->update($this->solo($datos, $this->camposRecepcion()));
            $asignacion->update(['fecha_fin' => $recepcion->fecha]);

            return $recepcion;
        });
    }

    /**
     * Elimina la recepción y reabre la asignación, si el dispositivo sigue libre.
     */
    public function eliminarRecepcion(Model $recepcion): void
    {
        $this->fallarSiBloqueado($recepcion);

        DB::transaction(function () use ($recepcion): void {
            $asignacion = $recepcion->asignacion;

            $this->fallarSiHayErrores([
                'recepcion' => $this->errorReapertura($asignacion),
            ]);

            $recepcion->delete();
            $asignacion->update(['fecha_fin' => null]);
            $this->alAbrir($asignacion);
        });
    }

    /**
     * Cierre que dispara el sistema (baja del colaborador, cambio de estado,
     * usuario eliminado): crea la recepción con la fecha dada, nunca anterior a
     * la entrega ni posterior a hoy.
     */
    public function cerrarAutomaticamente(
        Model $asignacion,
        CarbonInterface $fecha,
        OrigenRecepcion $origen,
        ?string $observaciones = null,
    ): Model {
        $fecha = CarbonImmutable::parse($fecha)->startOfDay();
        $inicio = CarbonImmutable::parse($asignacion->fecha_inicio)->startOfDay();
        $hoy = CarbonImmutable::today();

        $fecha = $fecha->gt($hoy) ? $hoy : $fecha;
        $fecha = $fecha->lt($inicio) ? $inicio : $fecha;

        $campoObservaciones = in_array('observaciones', $this->camposRecepcion(), true) ? 'observaciones' : 'nota';

        return $this->recibir($asignacion, [
            'fecha' => $fecha,
            $campoObservaciones => $observaciones ?? $origen->getLabel().'.',
        ], $origen);
    }

    /**
     * Deshace un cierre automático por baja del colaborador (acción «Reasignar todo»).
     * Devuelve false si no se puede: la recepción fue manual o está firmada, o el
     * dispositivo ya no está libre.
     */
    public function reabrirTrasBaja(Model $asignacion): bool
    {
        if (! $this->sePuedeReabrirTrasBaja($asignacion)) {
            return false;
        }

        DB::transaction(function () use ($asignacion): void {
            $asignacion->recepcion->delete();
            $asignacion->update(['fecha_fin' => null]);
            $this->alAbrir($asignacion);
        });

        return true;
    }

    public function sePuedeReabrirTrasBaja(Model $asignacion): bool
    {
        $recepcion = $asignacion->recepcion;

        return $recepcion !== null
            && $recepcion->origen === OrigenRecepcion::BajaColaborador
            && ! $recepcion->estaBloqueadoPorFirma()
            && $this->errorReapertura($asignacion) === null;
    }

    public function asignacionActiva(string $dispositivoId): ?Model
    {
        return $this->modeloAsignacion()::query()
            ->where($this->campoDispositivo(), $dispositivoId)
            ->whereNull('fecha_fin')
            ->first();
    }

    // ── Validaciones (las usan también los formularios) ───────────────────

    public function errorDispositivo(?string $dispositivoId): ?string
    {
        if (blank($dispositivoId)) {
            return null;
        }

        $dispositivo = $this->buscarDispositivo($dispositivoId);

        if ($dispositivo === null) {
            return "El {$this->nombreDispositivo()} no existe.";
        }

        if (($motivo = $this->motivoNoDisponible($dispositivo)) !== null) {
            return $motivo;
        }

        $activa = $this->asignacionActiva($dispositivoId);

        if ($activa !== null) {
            $usuario = $activa->usuario?->name ?? 'otro usuario';

            return "El {$this->nombreDispositivo()} ya está entregado a {$usuario}. Registra su recepción antes de volver a entregarlo.";
        }

        return null;
    }

    public function errorUsuario(?string $usuarioId): ?string
    {
        if (blank($usuarioId)) {
            return null;
        }

        $usuario = User::withTrashed()->find($usuarioId);

        if ($usuario === null) {
            return 'El usuario no existe.';
        }

        if ($usuario->trashed()) {
            return 'El usuario está en la papelera.';
        }

        if ($usuario->ultimoMovimiento()->first()?->tipo === 'Baja') {
            return "El usuario está dado de baja. Registra su reingreso antes de entregarle un {$this->nombreDispositivo()}.";
        }

        return null;
    }

    /**
     * @param  Model|null  $asignacionActual  La asignación que se corrige, para no compararla consigo misma.
     */
    public function errorFechaEntrega(?string $dispositivoId, mixed $fecha, ?Model $asignacionActual = null): ?string
    {
        if (blank($fecha)) {
            return 'La fecha de entrega es obligatoria.';
        }

        $fecha = $this->fecha($fecha);

        if ($fecha->isFuture()) {
            return 'La fecha de entrega no puede ser futura.';
        }

        $recepcion = $asignacionActual?->recepcion;

        if ($recepcion !== null && $fecha->gt($recepcion->fecha)) {
            return 'La fecha de entrega no puede ser posterior a su recepción ('.$recepcion->fecha->format('d/m/Y').').';
        }

        if (blank($dispositivoId)) {
            return null;
        }

        $ultimaDevolucion = $this->modeloAsignacion()::query()
            ->where($this->campoDispositivo(), $dispositivoId)
            ->whereNotNull('fecha_fin')
            ->when($asignacionActual !== null, fn ($query) => $query
                ->whereKeyNot($asignacionActual->getKey())
                ->where('fecha_inicio', '<=', $asignacionActual->fecha_inicio))
            ->max('fecha_fin');

        if ($ultimaDevolucion !== null && $fecha->lt(CarbonImmutable::parse($ultimaDevolucion))) {
            return "El {$this->nombreDispositivo()} se recibió el ".CarbonImmutable::parse($ultimaDevolucion)->format('d/m/Y')
                .'. La nueva entrega no puede ser anterior a esa fecha.';
        }

        return null;
    }

    public function errorFechaRecepcion(Model $asignacion, mixed $fecha): ?string
    {
        if (blank($fecha)) {
            return 'La fecha de recepción es obligatoria.';
        }

        $fecha = $this->fecha($fecha);

        if ($fecha->isFuture()) {
            return 'La fecha de recepción no puede ser futura.';
        }

        if ($fecha->lt($asignacion->fecha_inicio)) {
            return 'La fecha de recepción no puede ser anterior a la entrega ('.$asignacion->fecha_inicio->format('d/m/Y').').';
        }

        return null;
    }

    // ── Apoyo ─────────────────────────────────────────────────────────────

    /**
     * Reabrir solo es posible si el dispositivo sigue libre y disponible.
     */
    protected function errorReapertura(Model $asignacion): ?string
    {
        $dispositivoId = (string) $asignacion->{$this->campoDispositivo()};
        $dispositivo = $this->buscarDispositivo($dispositivoId);

        if ($dispositivo === null) {
            return "El {$this->nombreDispositivo()} ya no existe.";
        }

        $otraActiva = $this->modeloAsignacion()::query()
            ->where($this->campoDispositivo(), $dispositivoId)
            ->whereNull('fecha_fin')
            ->whereKeyNot($asignacion->getKey())
            ->exists();

        if ($otraActiva) {
            return "El {$this->nombreDispositivo()} ya se entregó a otra persona; no se puede reabrir esta entrega.";
        }

        $posterior = $this->modeloAsignacion()::query()
            ->where($this->campoDispositivo(), $dispositivoId)
            ->whereKeyNot($asignacion->getKey())
            ->where('fecha_inicio', '>=', $asignacion->fecha_inicio)
            ->exists();

        if ($posterior) {
            return "El {$this->nombreDispositivo()} tiene entregas posteriores; no se puede reabrir esta entrega.";
        }

        return $this->motivoNoDisponible($dispositivo);
    }

    protected function fallarSiBloqueado(Model $documento): void
    {
        if (method_exists($documento, 'estaBloqueadoPorFirma') && $documento->estaBloqueadoPorFirma()) {
            throw ValidationException::withMessages([
                'documento' => 'El documento tiene un PDF firmado o en firma digital; ya no se puede modificar ni eliminar.',
            ]);
        }
    }

    /**
     * @param  array<string, string|null>  $errores
     */
    protected function fallarSiHayErrores(array $errores): void
    {
        $errores = array_filter($errores);

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  list<string>  $campos
     * @return array<string, mixed>
     */
    protected function solo(array $datos, array $campos): array
    {
        return array_intersect_key($datos, array_flip($campos));
    }

    /**
     * @param  class-string<Model>  $modelo
     */
    protected function numero(?string $numero, string $modelo, CarbonInterface $fecha): string
    {
        return filled($numero) ? $numero : $this->numeros->next($modelo, (int) $fecha->format('Y'));
    }

    protected function fecha(mixed $fecha): CarbonImmutable
    {
        return CarbonImmutable::parse($fecha)->startOfDay();
    }
}
