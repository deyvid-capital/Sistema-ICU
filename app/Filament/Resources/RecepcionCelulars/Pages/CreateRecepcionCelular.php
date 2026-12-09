<?php

namespace App\Filament\Resources\RecepcionCelulars\Pages;

use App\Filament\Resources\Concerns\UsaGestorAsignaciones;
use App\Filament\Resources\RecepcionCelulars\RecepcionCelularResource;
use App\Models\AsigCelular;
use App\Services\Asignaciones\AsignacionesCelular;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateRecepcionCelular extends CreateRecord
{
    use UsaGestorAsignaciones;

    protected static string $resource = RecepcionCelularResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->conValidacionDelGestor(fn (): Model => app(AsignacionesCelular::class)->recibir(
            AsigCelular::query()->findOrFail($data['asignacion_id']),
            $data,
        ));
    }
}
