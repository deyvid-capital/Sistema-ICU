<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Lo común a las asignaciones de equipo y de celular.
 *
 * Una asignación está activa mientras no tiene fecha de fin, es decir, mientras
 * su entrega no tiene recepción.
 */
trait EsAsignacionDeDispositivo
{
    abstract public function dispositivo(): BelongsTo;

    abstract public function entrega(): HasOne;

    abstract public function recepcion(): HasOne;

    #[Scope]
    protected function activas(Builder $query): void
    {
        $query->whereNull('fecha_fin');
    }

    #[Scope]
    protected function cerradas(Builder $query): void
    {
        $query->whereNotNull('fecha_fin');
    }

    public function estaActiva(): bool
    {
        return $this->fecha_fin === null;
    }
}
