<?php

namespace CapitalSafi\Breezy\Filament\Actions;

use CapitalSafi\Breezy\Contracts\TwoFactorAuthenticatable;
use CapitalSafi\Breezy\Events\TwoFactorDisabled;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Quita el 2FA de otro usuario (en todos los paneles), para cuando perdió el teléfono o dejó
 * la organización. Deberá volver a configurarlo. Dispara `TwoFactorDisabled` con el actor.
 *
 * Uso: `ResetTwoFactorAction::make()` en la página de seguridad de un usuario, con el usuario
 * como registro. Para limitar quién puede usarla: `->authorize(fn (): bool => ...)`.
 */
class ResetTwoFactorAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'resetTwoFactor';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('filament-breezy::default.admin.reset_2fa.label'))
            ->icon(Heroicon::OutlinedExclamationTriangle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('filament-breezy::default.admin.reset_2fa.heading'))
            ->modalDescription(__('filament-breezy::default.admin.reset_2fa.description'))
            ->visible(fn (?Model $record): bool => $record instanceof TwoFactorAuthenticatable && static::hasTwoFactor($record))
            ->action(function (?Model $record): void {
                if (! $this->isAuthorized() || ! $record instanceof TwoFactorAuthenticatable) {
                    throw new AuthorizationException;
                }

                static::resetFor($record, Filament::auth()->user());

                Notification::make()
                    ->success()
                    ->title(__('filament-breezy::default.admin.reset_2fa.notify'))
                    ->send();
            });
    }

    /**
     * Tiene un secreto 2FA en algún panel (confirmado o no).
     */
    public static function hasTwoFactor(TwoFactorAuthenticatable $user): bool
    {
        return $user->breezySessions()->withoutGlobalScopes()->exists();
    }

    public static function resetFor(TwoFactorAuthenticatable&Model $user, ?Authenticatable $actor = null): void
    {
        $user->breezySessions()->withoutGlobalScopes()->delete();
        $user->unsetRelation('breezySession')->unsetRelation('breezySessions');

        event(new TwoFactorDisabled($user, $actor));
    }
}
