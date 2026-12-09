<?php

namespace App\Filament\Resources\EntregaEquipos\Pages;

use App\Enums\EquipoFormularioPdfTipo;
use App\Filament\Resources\Concerns\AccionesDocumentoDeAsignacion;
use App\Filament\Resources\Concerns\DispatchesEquipoFormularioPdfAfterPersist;
use App\Filament\Resources\Concerns\EquipoFormularioPdfActions;
use App\Filament\Resources\Concerns\UsaGestorAsignaciones;
use App\Filament\Resources\EntregaEquipos\EntregaEquipoResource;
use App\Models\EntregaEquipo;
use App\Services\Asignaciones\AsignacionesEquipo;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EditEntregaEquipo extends EditRecord
{
    use DispatchesEquipoFormularioPdfAfterPersist;
    use UsaGestorAsignaciones;

    protected static string $resource = EntregaEquipoResource::class;

    protected function equipoFormularioPdfTipo(): EquipoFormularioPdfTipo
    {
        return EquipoFormularioPdfTipo::Entrega;
    }

    /**
     * El usuario y el equipo viven en la asignación; se muestran sin poder cambiarse.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var EntregaEquipo $entrega */
        $entrega = $this->record;

        return [
            ...$data,
            'usuario_id' => $entrega->asignacion?->usuario_id,
            'service_tag' => $entrega->asignacion?->service_tag,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $this->conValidacionDelGestor(fn (): Model => app(AsignacionesEquipo::class)->actualizarEntrega($record, $data));
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
            $this->saveAndGeneratePdfFormAction(),
            $this->getCancelFormAction(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                ...EquipoFormularioPdfActions::make(EquipoFormularioPdfTipo::Entrega),
                ViewAction::make(),
                AccionesDocumentoDeAsignacion::eliminarEntrega(AsignacionesEquipo::class),
            ])
                ->label('Acciones')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('info')
                ->button()
                ->tooltip('Acciones'),
        ];
    }

    protected function afterSave(): void
    {
        $this->dispatchEquipoFormularioPdfIfRequested();
    }
}
