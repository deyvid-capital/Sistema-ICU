<?php

namespace App\Services\Asignaciones;

use App\Models\AsigCelular;
use App\Models\Celular;
use App\Models\EntregaCelular;
use App\Models\RecepcionCelular;
use Illuminate\Database\Eloquent\Model;

/**
 * Entregas y recepciones de celulares. Los celulares no tienen estado propio:
 * están disponibles mientras no tengan una asignación activa.
 */
class AsignacionesCelular extends GestorAsignaciones
{
    protected function modeloAsignacion(): string
    {
        return AsigCelular::class;
    }

    protected function modeloEntrega(): string
    {
        return EntregaCelular::class;
    }

    protected function modeloRecepcion(): string
    {
        return RecepcionCelular::class;
    }

    public function campoDispositivo(): string
    {
        return 'celular_id';
    }

    public function nombreDispositivo(): string
    {
        return 'celular';
    }

    /**
     * La recepción de celular guarda sus comentarios en «nota».
     */
    protected function camposRecepcion(): array
    {
        return ['numero', 'fecha', 'nota'];
    }

    protected function buscarDispositivo(string $id, bool $bloquear = false): ?Model
    {
        return Celular::query()
            ->when($bloquear, fn ($query) => $query->lockForUpdate())
            ->find($id);
    }

    protected function motivoNoDisponible(Model $dispositivo): ?string
    {
        return null;
    }
}
