<?php

namespace CapitalSafi\Breezy\Pages;

use CapitalSafi\Breezy\BreezyPlugin;
use CapitalSafi\Breezy\Events\TwoFactorCodeFailed;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use DanHarrin\LivewireRateLimiting\WithRateLimiting;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Auth\Http\Controllers\LogoutController;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Concerns\InteractsWithFormActions;
use Filament\Pages\SimplePage;
use Filament\Schemas\Schema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;
use Livewire\Features\SupportRedirects\Redirector;

class TwoFactorPage extends SimplePage implements HasForms
{
    use InteractsWithFormActions;
    use InteractsWithForms;
    use WithRateLimiting;

    protected string $view = 'filament-breezy::filament.pages.two-factor';

    protected bool $hasTopbar = false;

    public $usingRecoveryCode = false;

    public $code;

    public array $data = [];

    #[Url]
    public ?string $next;

    public function getTitle(): string
    {
        return __('filament-breezy::default.two_factor.heading');
    }

    public function getSubheading(): string
    {
        return __('filament-breezy::default.two_factor.description');
    }

    public function mount()
    {
        if (! Filament::auth()->check()) {
            return redirect()->to(Filament::getLoginUrl());
        } elseif (filament('filament-breezy')->auth()->user()->hasValidTwoFactorSession()) {
            return redirect()->to(Filament::getHomeUrl());
        }
    }

    protected function getFormSchema(): array
    {
        $recoveryCodesEnabled = BreezyPlugin::get()->hasRecoveryCodes();

        $codeInput = TextInput::make('code')
            ->label($this->usingRecoveryCode && $recoveryCodesEnabled
                ? __('filament-breezy::default.fields.2fa_recovery_code')
                : __('filament-breezy::default.fields.2fa_code'))
            ->placeholder($this->usingRecoveryCode && $recoveryCodesEnabled
                ? __('filament-breezy::default.two_factor.recovery_code_placeholder')
                : __('filament-breezy::default.two_factor.code_placeholder'))
            ->required()
            ->extraInputAttributes([
                'class' => 'text-center',
                'autocomplete' => $this->usingRecoveryCode ? 'off' : 'one-time-code',
            ])
            ->autofocus()
            ->suffixAction(
                Action::make('cancel')
                    ->tooltip(__('filament-breezy::default.cancel'))
                    ->icon('heroicon-o-x-circle')
                    ->action(function (): void {
                        Filament::auth()->logout();
                        $this->mount();
                    })
            );

        if ($recoveryCodesEnabled) {
            $codeInput->hint(new HtmlString(Blade::render(
                '<x-filament::link href="#" wire:click="toggleRecoveryCode()">'.
                ($this->usingRecoveryCode
                    ? __('filament-breezy::default.cancel')
                    : __('filament-breezy::default.two_factor.recovery_code_link')).
                '</x-filament::link>'
            )));
        }

        return [$codeInput];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components($this->getFormSchema())
            ->statePath('data');
    }

    /**
     * Si el cliente intenta activar el modo de código de recuperación con los códigos apagados,
     * se vuelve a apagar (además, hasValidCode() lo rechaza).
     */
    public function updatedUsingRecoveryCode(): void
    {
        if (! BreezyPlugin::get()->hasRecoveryCodes()) {
            $this->usingRecoveryCode = false;
        }
    }

    public function toggleRecoveryCode()
    {
        if (! BreezyPlugin::get()->hasRecoveryCodes()) {
            $this->usingRecoveryCode = false;

            return;
        }

        $this->resetErrorBag('code');
        $this->code = null;
        $this->usingRecoveryCode = ! $this->usingRecoveryCode;
    }

    public function hasValidCode(): bool
    {
        if ($this->usingRecoveryCode) {
            if (! BreezyPlugin::get()->hasRecoveryCodes()) {
                return false;
            }

            return $this->code && filament('filament-breezy')->verifyRecoveryCode(code: $this->code);
        }

        return $this->code && filament('filament-breezy')->verify(code: $this->code);
    }

    protected function hasFullWidthFormActions(): bool
    {
        return true;
    }

    /**
     * @return array<Action | ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getAuthenticateFormAction(),
        ];
    }

    protected function getAuthenticateFormAction(): Action
    {
        return Action::make('authenticate')
            ->label(__('filament-panels::pages/auth/login.form.actions.authenticate.label'))
            ->submit('authenticate');
    }

    public function logout()
    {
        return app(LogoutController::class);
    }

    public function authenticate(): RedirectResponse|Redirector|null
    {
        $code = data_get($this->data, 'code');

        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->addError('data.code', __('filament::login.messages.throttled', [
                'seconds' => $exception->secondsUntilAvailable,
                'minutes' => ceil($exception->secondsUntilAvailable / 60),
            ]));

            return null;
        }

        $this->code = $code;

        if (! $this->hasValidCode()) {
            $user = Filament::auth()->user();
            if ($user && filled($this->code)) {
                event(new TwoFactorCodeFailed($user, 'challenge'));
            }
            $this->addError('data.code', __('filament-breezy::default.profile.2fa.confirmation.invalid_code'));

            return null;
        }

        if ($this->usingRecoveryCode) {
            Filament::auth()->user()->destroyRecoveryCode($this->code);
        }

        Filament::auth()->user()->setTwoFactorSession();

        return redirect()->to($this->next ?? Filament::getHomeUrl());
    }
}
