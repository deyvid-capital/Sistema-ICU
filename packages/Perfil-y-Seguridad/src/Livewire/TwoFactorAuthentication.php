<?php

namespace CapitalSafi\Breezy\Livewire;

use CapitalSafi\Breezy\Actions\PasswordButtonAction;
use CapitalSafi\Breezy\BreezyPlugin;
use CapitalSafi\Breezy\Events\TwoFactorCodeFailed;
use CapitalSafi\Breezy\Traits\TwoFactorAuthenticatable;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use DanHarrin\LivewireRateLimiting\WithRateLimiting;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

class TwoFactorAuthentication extends MyProfileComponent
{
    use WithRateLimiting;

    protected string $view = 'filament-breezy::livewire.two-factor-authentication';

    /**
     * @var Authenticatable&TwoFactorAuthenticatable
     */
    public $user;

    public bool $showRecoveryCodes = false;

    public static $sort = 30;

    public function mount(): void
    {
        $this->user = Filament::getCurrentOrDefaultPanel()->auth()->user();
    }

    public function enableAction(): Action
    {
        return PasswordButtonAction::make('enable')
            ->label(__('filament-breezy::default.profile.2fa.actions.enable'))
            ->action(function () {
                $this->user->enableTwoFactorAuthentication();
                Notification::make()
                    ->success()
                    ->title(__('filament-breezy::default.profile.2fa.enabled.notify'))
                    ->send();
            });
    }

    public function disableAction(): Action
    {
        return PasswordButtonAction::make('disable')
            ->label(__('filament-breezy::default.profile.2fa.actions.disable'))
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn (): bool => BreezyPlugin::get()->canDisableTwoFactor($this->user))
            ->action(function (): void {
                $this->disableTwoFactor();
            });
    }

    /**
     * Protected so Livewire cannot call it from the browser without PasswordButtonAction.
     */
    protected function disableTwoFactor(): void
    {
        throw_unless(
            BreezyPlugin::get()->canDisableTwoFactor($this->user),
            AuthorizationException::class,
        );

        $this->user->disableTwoFactorAuthentication();
        Notification::make()
            ->warning()
            ->title(__('filament-breezy::default.profile.2fa.disabling.notify'))
            ->send();
    }

    public function confirmAction(): Action
    {
        return Action::make('confirm')
            ->color('success')
            ->label(__('filament-breezy::default.profile.2fa.actions.confirm_finish'))
            ->modalSubmitActionLabel(__('filament-breezy::default.profile.2fa.actions.confirm'))
            ->modalWidth('sm')
            ->schema([
                TextInput::make('code')
                    ->label(__('filament-breezy::default.fields.2fa_code'))
                    ->placeholder('###-###')
                    ->required(),
            ])
            ->action(function ($data, $action, $livewire) {
                try {
                    $this->rateLimit(5);
                } catch (TooManyRequestsException $exception) {
                    $livewire->addError(
                        'mountedActionsData.0.code',
                        __('filament-breezy::default.setup_two_factor.throttled', [
                            'seconds' => $exception->secondsUntilAvailable,
                        ])
                    );
                    $action->halt();
                }

                if (! BreezyPlugin::get()->verify(code: $data['code'])) {
                    event(new TwoFactorCodeFailed($this->user, 'profile'));
                    $livewire->addError('mountedActionsData.0.code', __('filament-breezy::default.profile.2fa.confirmation.invalid_code'));
                    $action->halt();
                }
                $this->user->confirmTwoFactorAuthentication();
                $this->user->setTwoFactorSession();
                Notification::make()
                    ->success()
                    ->title(__('filament-breezy::default.profile.2fa.confirmation.success_notification'))
                    ->send();
            });
    }

    public function regenerateCodesAction(): Action
    {
        return PasswordButtonAction::make('regenerateCodes')
            ->label(__('filament-breezy::default.profile.2fa.actions.regenerate_codes'))
            ->requiresConfirmation()
            ->visible(fn (): bool => BreezyPlugin::get()->hasRecoveryCodes($this->user))
            ->action(function (): void {
                throw_unless(
                    BreezyPlugin::get()->hasRecoveryCodes($this->user),
                    AuthorizationException::class,
                );

                $this->user->reGenerateRecoveryCodes();
                $this->showRecoveryCodes = true;
                Notification::make()
                    ->success()
                    ->title(__('filament-breezy::default.profile.2fa.regenerate_codes.notify'))
                    ->send();
            });
    }

    public function getTwoFactorSecretProperty(): string
    {
        return $this->user->breezySession?->two_factor_secret ?? '';
    }

    public function getRecoveryCodesProperty(): Collection
    {
        if (! BreezyPlugin::get()->hasRecoveryCodes($this->user)) {
            return collect();
        }

        return collect($this->user->breezySession?->two_factor_recovery_codes ?? []);
    }

    public function getTwoFactorQrCode(): string
    {
        return BreezyPlugin::get()->getTwoFactorQrCodeSvg($this->user->getTwoFactorQrCodeUrl());
    }

    public function toggleRecoveryCodes(): void
    {
        if (! BreezyPlugin::get()->hasRecoveryCodes($this->user)) {
            $this->showRecoveryCodes = false;

            return;
        }

        $this->showRecoveryCodes = ! $this->showRecoveryCodes;
    }

    public function showRequiresTwoFactorAlert(): bool
    {
        return BreezyPlugin::get()->shouldForceTwoFactor();
    }

    public function getHeading(): string
    {
        return BreezyPlugin::get()->getTwoFactorHeading();
    }

    public function getDescription(): string
    {
        return BreezyPlugin::get()->getTwoFactorDescription();
    }
}
