<?php

namespace App\Filament\Resources\AsignacionCargadors\Actions;

use App\Enums\ModoAsignacionCargador;
use App\Exceptions\EquipoOrigenConUsuarioException;
use App\Filament\Forms\Selectores;
use App\Filament\Resources\AsignacionCargadors\AsignacionCargadorResource;
use App\Models\Cargador;
use App\Models\Equipo;
use App\Models\User;
use App\Services\MovimientoCargador;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;
use Throwable;

/**
 * Mueve a un equipo el cargador que hoy tiene otro (prestado o cedido).
 * Crea una asignación de cargador, así que exige el mismo permiso que crearla.
 */
class UsarCargadorDeOtroEquipoAction
{
    public static function make(): Action
    {
        return Action::make('usarCargadorDeOtroEquipo')
            ->label('Usar cargador de otro equipo')
            ->authorize(fn (): bool => AsignacionCargadorResource::canCreate())
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('warning')
            ->modalHeading('Usar cargador de otro equipo')
            ->modalDescription('Solo si el equipo del que sale el cargador no tiene un usuario asignado. Si lo tiene, se avisará en la campana con el nombre y el acceso a esa asignación.')
            ->modalSubmitActionLabel('Confirmar')
            ->schema([
                Selectores::equipo()
                    ->label('Equipo que necesita el cargador')
                    ->required(),
                Selectores::cargador(
                    modifyQueryUsing: fn (Builder $query): Builder => $query->whereHas('asignacionActiva'),
                )
                    ->required()
                    ->helperText('Solo cargadores que hoy están en otro equipo.'),
                Radio::make('modo')
                    ->label('Qué pasa con este cargador')
                    ->options(ModoAsignacionCargador::class)
                    ->required()
                    ->helperText('Prestado: vuelve al origen cuando llegue el nuevo. Cedido: se queda; el nuevo va al equipo origen.'),
            ])
            ->action(function (array $data): void {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    return;
                }

                try {
                    app(MovimientoCargador::class)->prestarOCeder(
                        serialCargador: (string) $data['serial_cargador'],
                        equipoDestino: (string) $data['service_tag'],
                        modo: $data['modo'] instanceof ModoAsignacionCargador
                            ? $data['modo']
                            : ModoAsignacionCargador::from((string) $data['modo']),
                        actor: $actor,
                    );
                } catch (EquipoOrigenConUsuarioException) {
                    Notification::make()
                        ->warning()
                        ->title('No se puede usar ese cargador')
                        ->body('El equipo origen tiene un usuario asignado. Revise la campana para ver a quién y abrir la asignación.')
                        ->send();

                    return;
                } catch (RuntimeException $exception) {
                    Notification::make()
                        ->danger()
                        ->title('No se pudo mover el cargador')
                        ->body($exception->getMessage())
                        ->send();

                    return;
                } catch (Throwable $exception) {
                    report($exception);

                    Notification::make()
                        ->danger()
                        ->title('No se pudo mover el cargador')
                        ->body('Ocurrió un error al registrar el movimiento.')
                        ->send();

                    return;
                }

                Notification::make()
                    ->success()
                    ->title('Cargador movido')
                    ->body('Cuando llegue el cargador comprado, regístrelo desde la asignación creada.')
                    ->send();
            });
    }
}
