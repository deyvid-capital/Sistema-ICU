<?php

namespace App\Filament\Resources\EntregaEquipos\Pages;

use App\Enums\EquipoFormularioPdfTipo;
use App\Filament\Resources\Concerns\DispatchesEquipoFormularioPdfAfterPersist;
use App\Filament\Resources\Concerns\UsaGestorAsignaciones;
use App\Filament\Resources\EntregaEquipos\EntregaEquipoResource;
use App\Services\Asignaciones\AsignacionesEquipo;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateEntregaEquipo extends CreateRecord
{
    use DispatchesEquipoFormularioPdfAfterPersist;
    use UsaGestorAsignaciones;

    protected static string $resource = EntregaEquipoResource::class;

    protected static bool $canCreateAnother = false;

    protected function equipoFormularioPdfTipo(): EquipoFormularioPdfTipo
    {
        return EquipoFormularioPdfTipo::Entrega;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->conValidacionDelGestor(fn (): Model => app(AsignacionesEquipo::class)->entregar(
            (string) $data['service_tag'],
            (string) $data['usuario_id'],
            $data,
        ));
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction(),
            $this->createAndGeneratePdfFormAction(),
            $this->getCancelFormAction(),
        ];
    }

    protected function afterCreate(): void
    {
        $this->dispatchEquipoFormularioPdfIfRequested();
    }
}
