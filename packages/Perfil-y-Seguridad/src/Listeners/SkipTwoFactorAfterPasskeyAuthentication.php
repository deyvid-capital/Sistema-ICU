<?php

namespace CapitalSafi\Breezy\Listeners;

use CapitalSafi\Breezy\Events\PasskeyUsedToAuthenticate;
use CapitalSafi\Breezy\Traits\TwoFactorAuthenticatable;
use Illuminate\Contracts\Auth\Authenticatable;

class SkipTwoFactorAfterPasskeyAuthentication
{
    public function handle(PasskeyUsedToAuthenticate $event): void
    {
        if (! filament('filament-breezy')->twoFactorAuthenticationEnabled()) {
            return;
        }

        /** @var Authenticatable&TwoFactorAuthenticatable $authenticatable */
        $authenticatable = $event->passkey->authenticatable;

        if ($authenticatable->hasEnabledTwoFactor()) {
            $authenticatable->confirmTwoFactorAuthentication();
        }
    }
}
