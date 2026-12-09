<?php

namespace App\Filament\Resources\Concerns;

use App\Services\Asignaciones\GestorAsignaciones;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Eliminar una entrega o una recepción siempre pasa por el gestor, que valida
 * y mantiene la asignación y el estado del dispositivo.
 */
class AccionesDocumentoDeAsignacion
{
    /**
     * @param  class-string<GestorAsignaciones>  $gestor
     */
    public static function eliminarEntrega(string $gestor): DeleteAction
    {
        return DeleteAction::make()
            ->label('Eliminar')
            ->modalDescription('Se eliminará la entrega con sus PDF y firmantes. El dispositivo vuelve a quedar disponible.')
            ->visible(fn (Model $record): bool => ! $record->estaBloqueadoPorFirma() && $record->asignacion?->recepcion === null)
            ->using(fn (Model $record): bool => self::ejecutar(fn () => app($gestor)->eliminarEntrega($record)))
            ->successNotificationTitle('Entrega eliminada correctamente');
    }

    /**
     * @param  class-string<GestorAsignaciones>  $gestor
     */
    public static function eliminarRecepcion(string $gestor): DeleteAction
    {
        return DeleteAction::make()
            ->label('Eliminar')
            ->modalDescription('Se eliminará la recepción con sus PDF y firmantes, y la entrega volverá a quedar abierta.')
            ->visible(fn (Model $record): bool => ! $record->estaBloqueadoPorFirma())
            ->using(fn (Model $record): bool => self::ejecutar(fn () => app($gestor)->eliminarRecepcion($record)))
            ->successNotificationTitle('Recepción eliminada correctamente');
    }

    private static function ejecutar(callable $operacion): bool
    {
        try {
            $operacion();
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title('No se pudo eliminar')
                ->body(implode(' ', $exception->validator->errors()->all()))
                ->persistent()
                ->send();

            throw new Halt;
        }

        return true;
    }
}
