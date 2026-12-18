<?php

namespace CapitalSafi\Breezy\Contracts;

use CapitalSafi\Breezy\Models\BreezySession;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Contrato para modelos autenticables con 2FA de Breezy.
 *
 * @property-read BreezySession|null $breezySession
 */
interface TwoFactorAuthenticatable
{
    public function breezySession(): MorphOne;

    /**
     * Secretos 2FA del usuario en todos los paneles (con el scope de panel activo por defecto).
     */
    public function breezySessions(): MorphMany;

    public function hasEnabledTwoFactor(): bool;

    public function hasConfirmedTwoFactor(): bool;

    public function enableTwoFactorAuthentication(): void;

    public function confirmTwoFactorAuthentication(): void;

    public function setTwoFactorSession(): void;

    public function getTwoFactorQrCodeUrl(): string;
}
