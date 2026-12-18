<?php

namespace CapitalSafi\Breezy;

use CapitalSafi\Breezy\Concerns\Plugin;
use CapitalSafi\Breezy\Livewire\BrowserSessions;
use CapitalSafi\Breezy\Livewire\Passkeys;
use CapitalSafi\Breezy\Livewire\PersonalInfo;
use CapitalSafi\Breezy\Livewire\SanctumTokens;
use CapitalSafi\Breezy\Livewire\TwoFactorAuthentication;
use CapitalSafi\Breezy\Livewire\UpdatePassword;
use CapitalSafi\Breezy\Support\AuthenticatorApp;
use Filament\Actions\Action;
use Filament\Contracts\Plugin as FilamentPlugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\Blade;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

class BreezyPlugin implements FilamentPlugin
{
    use EvaluatesClosures;
    use Plugin\HasBrowserSessions;
    use Plugin\HasMyProfile;
    use Plugin\HasPasskeys;
    use Plugin\HasRequiredTwoFactor;
    use Plugin\HasSanctumTokens;
    use Plugin\HasTwoFactorAuthentication;

    protected Google2FA $engine;

    protected ?Repository $cache;

    protected $passwordUpdateRules = [];

    protected bool $passwordUpdateRequireCurrent = true;

    public function __construct(Google2FA $engine, ?Repository $cache = null)
    {
        $this->engine = $engine;
        $this->cache = $cache;
    }

    public function getId(): string
    {
        return 'filament-breezy';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * Valores de Capital SAFI en una línea: «Mi perfil» en `/mi-perfil` sin avatares, contraseña
     * con la actual y `Password::default()`, 2FA sin códigos de recuperación con asistente de
     * Microsoft Authenticator, y sesiones del navegador. Passkeys y tokens de Sanctum apagados.
     *
     * Todo se puede cambiar encadenando: las opciones que no se pasan conservan el valor del preset.
     *
     * ```php
     * BreezyPlugin::capitalSafi()
     *     ->twoFactor(required: fn ($user) => $user->requiere_2fa);
     * ```
     */
    public static function capitalSafi(): static
    {
        return static::make()
            ->myProfile(
                shouldRegisterUserMenu: true,
                shouldRegisterNavigation: false,
                hasAvatars: false,
                slug: 'mi-perfil',
                userMenuLabel: fn (): string => __('filament-breezy::default.profile.my_profile'),
            )
            ->password(
                rules: [Password::default()],
                requiresCurrent: true,
                revealable: true,
            )
            ->twoFactor(
                recoveryCodes: false,
                setupWizard: true,
                authenticatorApps: [AuthenticatorApp::microsoft()],
            )
            ->browserSessions();
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(static::class)->getId());

        return $plugin;
    }

    /**
     * El plugin del panel actual, o `null` si ese panel no lo tiene registrado (por ejemplo, un
     * panel de documentación). Útil donde el código corre fuera de los paneles con Breezy.
     */
    public static function current(): ?static
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        if (! $panel?->hasPlugin(app(static::class)->getId())) {
            return null;
        }

        /** @var static $plugin */
        $plugin = $panel->getPlugin(app(static::class)->getId());

        return $plugin;
    }

    public function register(Panel $panel): void
    {
        $panel->pages($this->preparePages());

        // If TwoFactor is enabled, register the challenge middleware.
        if ($this->twoFactorAuthentication && $this->twoFactorAuthenticationMiddleware) {
            $panel->authMiddleware([$this->twoFactorAuthenticationMiddleware]);
        }

        // Required setup wizard middleware (panel-aware routes).
        if ($this->hasRequiredTwoFactorOption() && $this->getRequireTwoFactorSetupMiddleware()) {
            $panel->authMiddleware([$this->getRequireTwoFactorSetupMiddleware()]);
        }
    }

    protected function preparePages(): array
    {
        $collection = collect();
        if ($this->myProfile) {
            $collection->push($this->getMyProfilePageClass());
        }

        return $collection->toArray();
    }

    public function boot(Panel $panel): void
    {
        if ($this->myProfile) {
            if ($this->sanctumTokens) {
                $this->myProfileComponents([
                    'sanctum_tokens' => SanctumTokens::class,
                ]);
            }
            if ($this->twoFactorAuthentication) {
                $this->myProfileComponents([
                    'two_factor_authentication' => TwoFactorAuthentication::class,
                ]);
            }
            if ($this->browserSessions) {
                $this->myProfileComponents([
                    'browser_sessions' => BrowserSessions::class,
                ]);
            }
            if ($this->passkeys) {
                $this->myProfileComponents([
                    'passkeys' => Passkeys::class,
                ]);

                FilamentView::registerRenderHook(
                    PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                    fn (): string => Blade::render('@livewire(\CapitalSafi\Breezy\Livewire\PasskeyAction::class)'),
                );
            }

            $this->myProfileComponents([
                'personal_info' => PersonalInfo::class,
                'update_password' => UpdatePassword::class,
            ]);

            // Bind each section to its myProfileComponents key so subclasses
            // keep the alias without overriding getName() (OBS-001).
            foreach ($this->registeredMyProfileComponents as $name => $class) {
                Livewire::component($name, $class);
            }

            if ($this->myProfile['shouldRegisterUserMenu']) {
                if ($panel->hasTenancy()) {
                    $tenantId = request()->route()->parameter('tenant');
                    if ($tenantId && $tenant = app($panel->getTenantModel())::where($panel->getTenantSlugAttribute() ?? 'id', $tenantId)->first()) {
                        $panel->userMenuItems([
                            'profile' => fn (Action $action) => $action->url($this->getMyProfilePageClass()::getUrl(panel: $panel->getId(), tenant: $tenant))->label($this->getUserMenuLabel() ?? Filament::getUserName(Filament::auth()->user()))->visible(fn (): bool => $this->getMyProfilePageClass()::canAccess()),
                        ]);
                    }
                } else {
                    $panel->userMenuItems([
                        'profile' => fn (Action $action) => $action->url($this->getMyProfilePageClass()::getUrl())->label($this->getUserMenuLabel() ?? Filament::getUserName(Filament::auth()->user()))->visible(fn (): bool => $this->getMyProfilePageClass()::canAccess()),
                    ]);
                }
            }
        }
    }

    public function auth()
    {
        return Filament::getCurrentOrDefaultPanel()->auth();
    }

    public function getCurrentPanel()
    {
        return Filament::getCurrentOrDefaultPanel();
    }
}
