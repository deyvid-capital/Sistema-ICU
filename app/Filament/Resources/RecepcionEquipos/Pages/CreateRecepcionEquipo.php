<?php

namespace App\Filament\Resources\RecepcionEquipos\Pages;

use App\Filament\Resources\Concerns\UsaGestorAsignaciones;
use App\Filament\Resources\RecepcionEquipos\RecepcionEquipoResource;
use App\Models\AsignacionEquipo;
use App\Services\Asignaciones\AsignacionesEquipo;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateRecepcionEquipo extends CreateRecord
{
    use UsaGestorAsignaciones;

    protected static string $resource = RecepcionEquipoResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->conValidacionDelGestor(fn (): Model => app(AsignacionesEquipo::class)->recibir(
            AsignacionEquipo::query()->findOrFail($data['asignacion_id']),
            $data,
        ));
    }
}
