<?php

namespace CapitalSafi\Breezy\Filament\Schemas;

use CapitalSafi\Breezy\Contracts\TwoFactorAuthenticatable;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Database\Eloquent\Model;

/**
 * Estado del 2FA del usuario del registro: activa, iniciada sin confirmar o no configurada.
 * Sirve en formularios e infolists (página de seguridad de un usuario).
 */
class TwoFactorStatusEntry extends TextEntry
{
    public static function make(?string $name = 'two_factor_status'): static
    {
        return parent::make($name);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('filament-breezy::default.admin.status.label'))
            ->state(fn (?Model $record): string => static::describe($record));
    }

    public static function describe(?Model $user): string
    {
        return match (true) {
            ! $user instanceof TwoFactorAuthenticatable => __('filament-breezy::default.admin.status.none'),
            $user->hasConfirmedTwoFactor() => __('filament-breezy::default.admin.status.confirmed'),
            $user->hasEnabledTwoFactor() => __('filament-breezy::default.admin.status.pending'),
            default => __('filament-breezy::default.admin.status.none'),
        };
    }
}
