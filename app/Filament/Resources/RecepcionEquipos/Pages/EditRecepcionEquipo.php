<?php

namespace App\Filament\Resources\RecepcionEquipos\Pages;

use App\Enums\EquipoFormularioPdfTipo;
use App\Filament\Resources\Concerns\AccionesDocumentoDeAsignacion;
use App\Filament\Resources\Concerns\EquipoFormularioPdfActions;
use App\Filament\Resources\Concerns\UsaGestorAsignaciones;
use App\Filament\Resources\RecepcionEquipos\RecepcionEquipoResource;
use App\Services\Asignaciones\AsignacionesEquipo;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EditRecepcionEquipo extends EditRecord
{
    use UsaGestorAsignaciones;

    protected static string $resource = RecepcionEquipoResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $this->conValidacionDelGestor(fn (): Model => app(AsignacionesEquipo::class)->actualizarRecepcion($record, $data));
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                ...EquipoFormularioPdfActions::make(EquipoFormularioPdfTipo::Recepcion),
                ViewAction::make(),
                AccionesDocumentoDeAsignacion::eliminarRecepcion(AsignacionesEquipo::class),
            ])
                ->label('Acciones')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('info')
                ->button()
                ->tooltip('Acciones'),
        ];
    }
}
