<?php

namespace CapitalSafi\Breezy\Filament\Actions;

use CapitalSafi\Breezy\Events\SessionsTerminated;
use CapitalSafi\Breezy\Support\UserSessions;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Cierra todas las sesiones de otro usuario (driver de sesión `database`). Dispara
 * `SessionsTerminated` con el actor y la cantidad.
 *
 * Para limitar quién puede usarla: `->authorize(fn (Model $record): bool => ...)`.
 */
class TerminateSessionsAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'terminateSessions';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('filament-breezy::default.admin.terminate_sessions.label'))
            ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('filament-breezy::default.admin.terminate_sessions.heading'))
            ->modalDescription(__('filament-breezy::default.admin.terminate_sessions.description'))
            ->visible(fn (?Model $record): bool => $record instanceof Authenticatable && UserSessions::for($record)->hasActive())
            ->action(function (?Model $record): void {
                if (! $this->isAuthorized() || ! $record instanceof Authenticatable) {
                    throw new AuthorizationException;
                }

                $count = UserSessions::for($record)->terminate();

                event(new SessionsTerminated($record, Filament::auth()->user(), $count));

                Notification::make()
                    ->success()
                    ->title(__('filament-breezy::default.admin.terminate_sessions.notify'))
                    ->body(trans_choice('filament-breezy::default.admin.terminate_sessions.count', $count, ['count' => $count]))
                    ->send();
            });
    }
}
