<?php

namespace App\Filament\Resources\EntregaCelulars\Pages;

use App\Enums\CelularFormularioPdfTipo;
use App\Filament\Resources\Concerns\AccionesDocumentoDeAsignacion;
use App\Filament\Resources\Concerns\CelularFormularioPdfActions;
use App\Filament\Resources\Concerns\UsaGestorAsignaciones;
use App\Filament\Resources\EntregaCelulars\EntregaCelularResource;
use App\Services\Asignaciones\AsignacionesCelular;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EditEntregaCelular extends EditRecord
{
    use UsaGestorAsignaciones;

    protected static string $resource = EntregaCelularResource::class;

    /**
     * El usuario y el celular viven en la asignación; se muestran sin poder cambiarse.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [
            ...$data,
            'usuario_id' => $this->record->asignacion?->usuario_id,
            'celular_id' => $this->record->asignacion?->celular_id,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $this->conValidacionDelGestor(fn (): Model => app(AsignacionesCelular::class)->actualizarEntrega($record, $data));
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                ...CelularFormularioPdfActions::make(CelularFormularioPdfTipo::Entrega),
                ViewAction::make(),
                AccionesDocumentoDeAsignacion::eliminarEntrega(AsignacionesCelular::class),
            ])
                ->label('Acciones')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('info')
                ->button()
                ->tooltip('Acciones'),
        ];
    }
}
