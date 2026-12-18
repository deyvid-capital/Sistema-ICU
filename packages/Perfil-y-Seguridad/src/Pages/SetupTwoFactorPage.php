<?php

namespace CapitalSafi\Breezy\Pages;

use CapitalSafi\Apariencia\Support\StudioBrand;
use CapitalSafi\Breezy\BreezyPlugin;
use CapitalSafi\Breezy\Contracts\TwoFactorAuthenticatable;
use CapitalSafi\Breezy\Events\TwoFactorCodeFailed;
use CapitalSafi\Breezy\Models\BreezySession;
use CapitalSafi\Breezy\Support\AuthenticatorApp;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use DanHarrin\LivewireRateLimiting\WithRateLimiting;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\InteractsWithFormActions;
use Filament\Pages\SimplePage;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;
use LogicException;

/**
 * @property-read Schema $form
 */
class SetupTwoFactorPage extends SimplePage implements HasForms
{
    use InteractsWithFormActions;
    use InteractsWithForms;
    use WithRateLimiting;

    protected string $view = 'filament-breezy::filament.pages.setup-two-factor';

    protected bool $hasTopbar = false;

    protected Width|string|null $maxWidth = Width::ThreeExtraLarge;

    /**
     * install | setup
     */
    public string $step = 'install';

    /**
     * @var array{code?: string|null}
     */
    public array $data = [];

    /**
     * URL del asistente en el panel indicado o en el actual (la ruta la registra el plugin).
     */
    public static function getUrl(array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false): string
    {
        $panel = $panel !== null ? Filament::getPanel($panel) : Filament::getCurrentOrDefaultPanel();

        return route('filament.'.$panel->getId().'.auth.setup-two-factor', $parameters, $isAbsolute);
    }

    public function getTitle(): string|Htmlable
    {
        return __('filament-breezy::default.setup_two_factor.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function hasLogo(): bool
    {
        return false;
    }

    protected function getBreezyUser(): Authenticatable&TwoFactorAuthenticatable
    {
        $user = Filament::auth()->user();

        if (! $user instanceof TwoFactorAuthenticatable) {
            throw new LogicException('El usuario autenticado debe implementar CapitalSafi\Breezy\Contracts\TwoFactorAuthenticatable.');
        }

        return $user;
    }

    public function mount(): RedirectResponse|Redirector|null
    {
        if (! Filament::auth()->check()) {
            return redirect()->to(Filament::getLoginUrl());
        }

        $user = $this->getBreezyUser();
        $plugin = BreezyPlugin::get();

        if ($user->hasConfirmedTwoFactor()) {
            return redirect()->to(Filament::getHomeUrl());
        }

        if (! $plugin->isTwoFactorRequired($user)) {
            return redirect()->to(Filament::getHomeUrl());
        }

        if ($user->hasEnabledTwoFactor()) {
            $this->step = 'setup';
        } elseif ($plugin->getAuthenticatorApps() === []) {
            // Sin apps: saltar el paso de instalación.
            $this->empezar();
        }

        return null;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label(__('filament-breezy::default.setup_two_factor.code_label'))
                    ->placeholder('000000')
                    ->autocomplete('one-time-code')
                    ->inputMode('numeric')
                    ->extraInputAttributes(['class' => 'text-center tracking-[0.3em] text-lg font-semibold'])
                    ->required()
                    ->length(6),
            ])
            ->statePath('data');
    }

    public function empezar(): void
    {
        $user = $this->getBreezyUser();

        if (! $user->hasEnabledTwoFactor()) {
            $user->enableTwoFactorAuthentication();
            $user->refresh();
        }

        $this->step = 'setup';
        $this->resetErrorBag();
        $this->data = ['code' => null];
    }

    public function confirmar(): RedirectResponse|Redirector|null
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->addError(
                'data.code',
                __('filament-breezy::default.setup_two_factor.throttled', [
                    'seconds' => $exception->secondsUntilAvailable,
                ])
            );

            return null;
        }

        $this->form->getState();
        $code = (string) ($this->data['code'] ?? '');
        $user = $this->getBreezyUser();

        if (! BreezyPlugin::get()->verify(code: $code)) {
            event(new TwoFactorCodeFailed($user, 'setup'));
            $this->addError('data.code', __('filament-breezy::default.profile.2fa.confirmation.invalid_code'));

            return null;
        }

        $user->confirmTwoFactorAuthentication();
        $user->setTwoFactorSession();
        $user->refresh();

        Notification::make()
            ->success()
            ->title(__('filament-breezy::default.setup_two_factor.success'))
            ->send();

        return redirect()->to(Filament::getHomeUrl());
    }

    public function getTwoFactorSecretProperty(): string
    {
        /** @var BreezySession|null $session */
        $session = $this->getBreezyUser()->breezySession()->first();
        if ($session === null) {
            return '';
        }

        return (string) $session->two_factor_secret;
    }

    public function getTwoFactorQrCode(): string
    {
        $user = $this->getBreezyUser();

        /** @var BreezySession|null $session */
        $session = $user->breezySession()->first();
        if ($session === null || blank($session->two_factor_secret)) {
            return '';
        }

        return BreezyPlugin::get()->getTwoFactorQrCodeSvg($user->getTwoFactorQrCodeUrl());
    }

    /**
     * @return list<AuthenticatorApp>
     */
    public function getAuthenticatorApps(): array
    {
        return BreezyPlugin::get()->getAuthenticatorApps();
    }

    public function getBrandLogoUrl(): ?string
    {
        if (class_exists(StudioBrand::class) && filled($studioLogo = StudioBrand::logoUrl())) {
            return $studioLogo;
        }

        $logo = Filament::getBrandLogo();
        if (is_string($logo) && $logo !== '') {
            return $logo;
        }

        return null;
    }

    public function getBrandName(): string
    {
        return (string) (Filament::getBrandName() ?: config('app.name'));
    }
}
