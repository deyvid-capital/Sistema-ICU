<?php

namespace CapitalSafi\Breezy\Traits;

use CapitalSafi\Breezy\BreezyPlugin;
use CapitalSafi\Breezy\Contracts\TwoFactorAuthenticatable as TwoFactorAuthenticatableContract;
use CapitalSafi\Breezy\Events\TwoFactorDisabled;
use CapitalSafi\Breezy\Models\BreezySession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * @phpstan-require-implements TwoFactorAuthenticatableContract
 */
trait TwoFactorAuthenticatable
{
    public static function bootTwoFactorAuthenticatable(): void
    {
        static::deleting(function ($model) {
            $model->breezySessions()->get()->each->delete();
        });
    }

    public function breezySessions(): MorphMany
    {
        return $this->morphMany(BreezySession::class, 'authenticatable');
    }

    public function breezySession(): MorphOne
    {
        return $this->breezySessions()->one()->ofMany();
    }

    public function hasEnabledTwoFactor(): bool
    {
        return $this->breezySession?->is_enabled ?? false;
    }

    public function hasConfirmedTwoFactor(): bool
    {
        return $this->breezySession?->is_confirmed ?? false;
    }

    public function enableTwoFactorAuthentication(): void
    {
        $plugin = BreezyPlugin::get();

        $twoFactorData = [
            'two_factor_secret' => $plugin->getEngine()->generateSecretKey(),
            'two_factor_recovery_codes' => $plugin->hasRecoveryCodes($this)
                ? $this->generateRecoveryCodes()
                : null,
        ];
        if ($this->breezySession) {
            $this->disableTwoFactorAuthentication(notify: false);
        }
        $this->breezySessions()->create($twoFactorData);
        $this->load(['breezySessions', 'breezySession']);
    }

    public function disableTwoFactorAuthentication(bool $notify = true): void
    {
        $hadSession = $this->breezySession !== null;
        $this->breezySession?->delete();
        $this->load(['breezySessions', 'breezySession']);

        if ($notify && $hadSession) {
            event(new TwoFactorDisabled($this, Auth::user()));
        }
    }

    public function confirmTwoFactorAuthentication(): void
    {
        $this->breezySession?->confirm();
        $this->setTwoFactorSession();
    }

    public function setTwoFactorSession(): void
    {
        $this->breezySession->setSession();
    }

    public function hasValidTwoFactorSession(): bool
    {
        return $this->breezySession?->is_valid ?? false;
    }

    public function generateRecoveryCodes(): array
    {
        if (! BreezyPlugin::get()->hasRecoveryCodes($this)) {
            return [];
        }

        return Collection::times(8, function () {
            return Str::random(10).'-'.Str::random(10);
        })->all();
    }

    public function destroyRecoveryCode(string $recoveryCode): void
    {
        if (! BreezyPlugin::get()->hasRecoveryCodes($this)) {
            $this->breezySession?->forceFill([
                'two_factor_recovery_codes' => null,
            ])->save();

            return;
        }

        $unusedCodes = array_filter($this->breezySession?->two_factor_recovery_codes ?? [], fn ($code) => $code !== $recoveryCode);

        $this->breezySession->forceFill([
            'two_factor_recovery_codes' => $unusedCodes ?: null,
        ])->save();
    }

    public function getTwoFactorQrCodeUrl(): string
    {
        return BreezyPlugin::get()->getQrCodeUrl(
            config('app.name'),
            $this->email,
            $this->breezySession->two_factor_secret,
        );
    }

    public function reGenerateRecoveryCodes(): void
    {
        if (! BreezyPlugin::get()->hasRecoveryCodes($this)) {
            $this->breezySession?->forceFill([
                'two_factor_recovery_codes' => null,
            ])->save();

            return;
        }

        $this->breezySession->forceFill([
            'two_factor_recovery_codes' => $this->generateRecoveryCodes(),
        ])->save();
    }

    /**
     * Usuarios con 2FA confirmado en cualquier panel (sin PanelScope).
     * Si se necesita solo el panel actual, filtrar por panel_id en la app (T7).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereTwoFactorConfirmed(Builder $query): Builder
    {
        return $query->whereHas('breezySessions', function (Builder $sessions): void {
            $sessions->withoutGlobalScopes()
                ->whereNotNull('two_factor_secret')
                ->whereNotNull('two_factor_confirmed_at');
        });
    }

    /**
     * Usuarios sin 2FA confirmado en ningún panel (sin PanelScope).
     * Si se necesita solo el panel actual, filtrar por panel_id en la app (T7).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereTwoFactorNotConfirmed(Builder $query): Builder
    {
        return $query->whereDoesntHave('breezySessions', function (Builder $sessions): void {
            $sessions->withoutGlobalScopes()
                ->whereNotNull('two_factor_secret')
                ->whereNotNull('two_factor_confirmed_at');
        });
    }
}
