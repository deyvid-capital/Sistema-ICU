<?php

namespace CapitalSafi\Breezy\Concerns\Plugin;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use CapitalSafi\Breezy\Middleware\MustTwoFactor;
use CapitalSafi\Breezy\Pages\TwoFactorPage;
use CapitalSafi\Breezy\Support\AuthenticatorApp;
use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use PragmaRX\Google2FA\Google2FA;

trait HasTwoFactorAuthentication
{
    protected bool $twoFactorAuthentication = false;

    protected string|false $twoFactorAuthenticationMiddleware = MustTwoFactor::class;

    protected bool|Closure $forceTwoFactorAuthentication = false;

    protected string|Closure|array|null $twoFactorRouteAction = TwoFactorPage::class;

    protected bool $scopeTwoFactorAuthenticationToPanel = true;

    protected bool|Closure $twoFactorRecoveryCodes = true;

    protected bool|Closure|null $canDisableTwoFactor = null;

    protected ?string $twoFactorHeading = null;

    protected ?string $twoFactorDescription = null;

    /**
     * Configura el 2FA. Cada parámetro que no se pasa conserva su valor actual, así que se puede
     * encadenar sobre un preset (`BreezyPlugin::capitalSafi()->twoFactor(required: ...)`) sin
     * deshacer lo que el preset ya decidió.
     *
     * @param  bool|Closure|null  $canDisable  `true` = cualquiera puede desactivar el suyo; closure con `$user`.
     * @param  string|Closure|array|null  $challengePage  Página o acción del desafío después del login.
     * @param  list<AuthenticatorApp>|null  $authenticatorApps  `[]` = sin paso de instalación.
     */
    public function twoFactor(
        bool $enabled = true,
        bool|Closure|null $recoveryCodes = null,
        bool|Closure|null $canDisable = null,
        string|Closure|array|null $challengePage = null,
        ?bool $scopeToPanel = null,
        string|false|null $authMiddleware = null,
        bool|Closure|null $force = null,
        ?string $heading = null,
        ?string $description = null,
        bool|Closure|null $required = null,
        ?bool $setupWizard = null,
        ?array $authenticatorApps = null,
    ): static {
        $this->twoFactorAuthentication = $enabled;
        $this->twoFactorRecoveryCodes = $recoveryCodes ?? $this->twoFactorRecoveryCodes;
        $this->canDisableTwoFactor = $canDisable ?? $this->canDisableTwoFactor;
        $this->twoFactorRouteAction = $challengePage ?? $this->twoFactorRouteAction;
        $this->scopeTwoFactorAuthenticationToPanel = $scopeToPanel ?? $this->scopeTwoFactorAuthenticationToPanel;
        $this->twoFactorAuthenticationMiddleware = $authMiddleware ?? $this->twoFactorAuthenticationMiddleware;
        $this->forceTwoFactorAuthentication = $force ?? $this->forceTwoFactorAuthentication;
        $this->twoFactorHeading = $heading ?? $this->twoFactorHeading;
        $this->twoFactorDescription = $description ?? $this->twoFactorDescription;
        $this->twoFactorRequired = $required ?? $this->twoFactorRequired;
        $this->twoFactorSetupWizard = $setupWizard ?? $this->twoFactorSetupWizard;
        $this->authenticatorApps = $authenticatorApps ?? $this->authenticatorApps;

        return $this;
    }

    /**
     * @deprecated Use twoFactor() instead. Kept for compatibility with the original API.
     */
    public function enableTwoFactorAuthentication(bool $condition = true, bool|Closure $force = false, string|Closure|array|null $action = TwoFactorPage::class, string|false $authMiddleware = MustTwoFactor::class, bool $scopeToPanel = true): static
    {
        return $this->twoFactor(
            enabled: $condition,
            challengePage: $action,
            scopeToPanel: $scopeToPanel,
            authMiddleware: $authMiddleware,
            force: $force,
        );
    }

    public function twoFactorAuthenticationEnabled(): bool
    {
        return $this->twoFactorAuthentication;
    }

    public function hasRecoveryCodes(?Authenticatable $user = null): bool
    {
        return (bool) $this->evaluate($this->twoFactorRecoveryCodes, ['user' => $user]);
    }

    public function canDisableTwoFactor(?Authenticatable $user = null): bool
    {
        if ($this->canDisableTwoFactor === null) {
            return true;
        }

        return (bool) $this->evaluate($this->canDisableTwoFactor, ['user' => $user]);
    }

    public function getTwoFactorHeading(): string
    {
        return $this->twoFactorHeading
            ?? __('filament-breezy::default.profile.2fa.title');
    }

    public function getTwoFactorDescription(): string
    {
        return $this->twoFactorDescription
            ?? __('filament-breezy::default.profile.2fa.description');
    }

    public function getForceTwoFactorAuthentication(): ?bool
    {
        return $this->evaluate($this->forceTwoFactorAuthentication);
    }

    public function getTwoFactorRouteAction(): string|Closure|array|null
    {
        return $this->twoFactorRouteAction;
    }

    public function getEngine(): Google2FA
    {
        return $this->engine;
    }

    public function generateSecretKey(): string
    {
        return $this->engine->generateSecretKey();
    }

    public function getTwoFactorQrCodeSvg(string $url): string
    {
        $svg = (new Writer(
            new ImageRenderer(
                new RendererStyle(150, 1, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(45, 55, 72))),
                new SvgImageBackEnd
            )
        ))->writeString($url);

        return trim(substr($svg, strpos($svg, "\n") + 1));
    }

    public function getQrCodeUrl($companyName, $companyEmail, $secret): string
    {
        return $this->engine->getQRCodeUrl($companyName, $companyEmail, $secret);
    }

    public function verify(string $code, ?Authenticatable $user = null): bool
    {
        if (is_null($user)) {
            $user = $this->auth()->user();
        }
        $secret = $user->breezySession?->two_factor_secret;

        $timestamp = $this->engine->verifyKeyNewer(
            $secret,
            $code,
            optional($this->cache)->get($key = 'filament.2fa_codes.'.md5($code)),
        );

        if ($timestamp !== false) {
            optional($this->cache)->put($key, $timestamp, ($this->engine->getWindow() ?: 1) * 60);

            return true;
        }

        return false;
    }

    public function verifyRecoveryCode(string $code, ?Authenticatable $user = null): bool
    {
        if (! $this->hasRecoveryCodes($user)) {
            return false;
        }

        if (is_null($user)) {
            $user = $this->auth()->user();
        }
        $recoveryCodes = $user->breezySession?->two_factor_recovery_codes;

        return (bool) collect($recoveryCodes)->first(function ($recoveryCode) use ($code) {
            return hash_equals($code, $recoveryCode) ? $recoveryCode : false;
        });
    }

    public function shouldForceTwoFactor(): bool
    {
        $forceTwoFactor = $this->getForceTwoFactorAuthentication();

        if ($this->getCurrentPanel()->isEmailVerificationRequired()) {
            return $forceTwoFactor && ! $this->auth()->user()?->hasConfirmedTwoFactor() && $this->auth()->user()?->hasVerifiedEmail();
        }

        return $forceTwoFactor && ! $this->auth()->user()?->hasConfirmedTwoFactor();
    }

    public function scopeTwoFactorAuthenticationToPanel(): bool
    {
        return $this->scopeTwoFactorAuthenticationToPanel;
    }
}
