<?php

namespace App\Filament\Resources\AsigCelulars\Pages;

use App\Filament\Resources\AsigCelulars\AsigCelularResource;
use App\Rules\CelularDisponibleParaAsignacion;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class EditAsigCelular extends EditRecord
{
    protected static string $resource = AsigCelularResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                ViewAction::make()->label('Ver'),
                DeleteAction::make()
                    ->label('Eliminar')
                    ->successNotificationTitle('Asignación de celular eliminada correctamente'),
            ])
                ->label('Acciones')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('info')
                ->button()
                ->tooltip('Acciones'),
        ];
    }

    /**
     * Además del error bajo el campo, avisa arriba que el celular ya está asignado.
     */
    protected function onValidationError(ValidationException $exception): void
    {
        parent::onValidationError($exception);

        if (in_array(CelularDisponibleParaAsignacion::MENSAJE, $exception->validator->errors()->all(), true)) {
            Notification::make()
                ->danger()
                ->title('No se puede asignar el celular')
                ->body(CelularDisponibleParaAsignacion::MENSAJE)
                ->send();
        }
    }
}
