<?php

namespace CapitalSafi\Breezy\Concerns\Plugin;

use CapitalSafi\Breezy\Middleware\RequireTwoFactorSetup;
use CapitalSafi\Breezy\Pages\SetupTwoFactorPage;
use CapitalSafi\Breezy\Support\AuthenticatorApp;
use Closure;
use Illuminate\Contracts\Auth\Authenticatable;

trait HasRequiredTwoFactor
{
    protected bool|Closure $twoFactorRequired = false;

    protected bool $twoFactorSetupWizard = true;

    /**
     * @var list<AuthenticatorApp>
     */
    protected array $authenticatorApps = [];

    protected string $setupTwoFactorPageClass = SetupTwoFactorPage::class;

    protected string|false $requireTwoFactorSetupMiddleware = RequireTwoFactorSetup::class;

    public function isTwoFactorRequired(?Authenticatable $user = null): bool
    {
        return (bool) $this->evaluate($this->twoFactorRequired, ['user' => $user]);
    }

    /**
     * True when the required option is configured (bool true or a Closure), so middleware can register.
     */
    public function hasRequiredTwoFactorOption(): bool
    {
        return $this->twoFactorRequired !== false;
    }

    public function shouldUseSetupWizard(): bool
    {
        return $this->twoFactorSetupWizard;
    }

    /**
     * @return list<AuthenticatorApp>
     */
    public function getAuthenticatorApps(): array
    {
        return $this->authenticatorApps;
    }

    public function getPrimaryAuthenticatorApp(): ?AuthenticatorApp
    {
        return $this->authenticatorApps[0] ?? null;
    }

    public function getSetupTwoFactorPageClass(): string
    {
        return $this->setupTwoFactorPageClass;
    }

    public function getRequireTwoFactorSetupMiddleware(): string|false
    {
        return $this->requireTwoFactorSetupMiddleware;
    }
}
