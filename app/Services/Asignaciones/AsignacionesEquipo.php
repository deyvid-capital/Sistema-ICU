<?php

namespace App\Services\Asignaciones;

use App\Enums\EstadoEquipo;
use App\Models\AsignacionEquipo;
use App\Models\EntregaEquipo;
use App\Models\Equipo;
use App\Models\RecepcionEquipo;
use Illuminate\Database\Eloquent\Model;

/**
 * Entregas y recepciones de equipos. Además de las reglas comunes, mantiene el
 * estado del equipo: «Asignado» mientras está entregado y «Sin asignar» al
 * devolverse, salvo que esté en mantenimiento, resguardo o baja.
 */
class AsignacionesEquipo extends GestorAsignaciones
{
    protected function modeloAsignacion(): string
    {
        return AsignacionEquipo::class;
    }

    protected function modeloEntrega(): string
    {
        return EntregaEquipo::class;
    }

    protected function modeloRecepcion(): string
    {
        return RecepcionEquipo::class;
    }

    public function campoDispositivo(): string
    {
        return 'service_tag';
    }

    public function nombreDispositivo(): string
    {
        return 'equipo';
    }

    protected function camposEntrega(): array
    {
        return [...parent::camposEntrega(), 'accesorios'];
    }

    protected function camposRecepcion(): array
    {
        return [...parent::camposRecepcion(), 'accesorios'];
    }

    protected function buscarDispositivo(string $id, bool $bloquear = false): ?Model
    {
        return Equipo::withTrashed()
            ->when($bloquear, fn ($query) => $query->lockForUpdate())
            ->find($id);
    }

    protected function motivoNoDisponible(Model $dispositivo): ?string
    {
        /** @var Equipo $dispositivo */
        if ($dispositivo->trashed()) {
            return 'El equipo está en la papelera.';
        }

        $estado = $this->estado($dispositivo);

        if ($estado === EstadoEquipo::Asignado) {
            return null;
        }

        if ($estado === null || ! $estado->isDisponibleParaAsignacion()) {
            $etiqueta = $estado?->getLabel() ?? (string) $dispositivo->getRawOriginal('estado');

            return "El equipo no está disponible para entregar. Estado actual: {$etiqueta}.";
        }

        return null;
    }

    protected function alAbrir(Model $asignacion): void
    {
        $equipo = $asignacion->equipo;

        if ($equipo !== null && ! ($this->estado($equipo)?->estaBloqueado() ?? false)) {
            $equipo->update(['estado' => EstadoEquipo::Asignado]);
        }
    }

    /**
     * Un equipo en mantenimiento, resguardo o baja conserva su estado: cerrar la
     * asignación no debe devolverlo al inventario asignable.
     */
    protected function alCerrar(Model $asignacion): void
    {
        $equipo = $asignacion->equipo;

        if ($equipo === null || ($this->estado($equipo)?->estaBloqueado() ?? false)) {
            return;
        }

        if ($this->asignacionActiva($equipo->getKey()) === null) {
            $equipo->update(['estado' => EstadoEquipo::SinAsignar]);
        }
    }

    private function estado(Equipo $equipo): ?EstadoEquipo
    {
        return $equipo->estado instanceof EstadoEquipo
            ? $equipo->estado
            : EstadoEquipo::tryFrom((string) $equipo->estado);
    }
}
