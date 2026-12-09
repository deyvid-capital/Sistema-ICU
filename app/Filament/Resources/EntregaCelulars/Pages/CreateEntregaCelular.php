<?php

namespace App\Filament\Resources\EntregaCelulars\Pages;

use App\Filament\Resources\Concerns\UsaGestorAsignaciones;
use App\Filament\Resources\EntregaCelulars\EntregaCelularResource;
use App\Services\Asignaciones\AsignacionesCelular;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateEntregaCelular extends CreateRecord
{
    use UsaGestorAsignaciones;

    protected static string $resource = EntregaCelularResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->conValidacionDelGestor(fn (): Model => app(AsignacionesCelular::class)->entregar(
            (string) $data['celular_id'],
            (string) $data['usuario_id'],
            $data,
        ));
    }
}
