<?php

namespace App\Filament\Resources\RecepcionCelulars\Pages;

use App\Enums\CelularFormularioPdfTipo;
use App\Filament\Resources\Concerns\AccionesDocumentoDeAsignacion;
use App\Filament\Resources\Concerns\CelularFormularioPdfActions;
use App\Filament\Resources\Concerns\UsaGestorAsignaciones;
use App\Filament\Resources\RecepcionCelulars\RecepcionCelularResource;
use App\Services\Asignaciones\AsignacionesCelular;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EditRecepcionCelular extends EditRecord
{
    use UsaGestorAsignaciones;

    protected static string $resource = RecepcionCelularResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $this->conValidacionDelGestor(fn (): Model => app(AsignacionesCelular::class)->actualizarRecepcion($record, $data));
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                ...CelularFormularioPdfActions::make(CelularFormularioPdfTipo::Recepcion),
                ViewAction::make(),
                AccionesDocumentoDeAsignacion::eliminarRecepcion(AsignacionesCelular::class),
            ])
                ->label('Acciones')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('info')
                ->button()
                ->tooltip('Acciones'),
        ];
    }
}
