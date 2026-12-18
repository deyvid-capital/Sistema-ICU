<?php

namespace CapitalSafi\Breezy;

use CapitalSafi\Breezy\Commands\Install;
use CapitalSafi\Breezy\Events\PasskeyUsedToAuthenticate;
use CapitalSafi\Breezy\Listeners\SkipTwoFactorAfterPasskeyAuthentication;
use CapitalSafi\Breezy\Livewire\BrowserSessions;
use CapitalSafi\Breezy\Livewire\PasskeyAction;
use CapitalSafi\Breezy\Livewire\Passkeys;
use CapitalSafi\Breezy\Livewire\PersonalInfo;
use CapitalSafi\Breezy\Livewire\SanctumTokens;
use CapitalSafi\Breezy\Livewire\TwoFactorAuthentication;
use CapitalSafi\Breezy\Livewire\UpdatePassword;
use CapitalSafi\Breezy\Pages\SetupTwoFactorPage;
use CapitalSafi\Breezy\Pages\TwoFactorPage;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class BreezyServiceProvider extends PackageServiceProvider
{
    public function bootingPackage(): void
    {
        FilamentAsset::register([
            Js::make('filament-breezy', __DIR__.'/../resources/dist/filament-breezy.js'),
        ]);

        FilamentAsset::register([
            Css::make('filament-breezy', __DIR__.'/../resources/css/breezy.css'),
        ], 'capitalsafi/filament-breezy');

        Event::listen(PasskeyUsedToAuthenticate::class, SkipTwoFactorAfterPasskeyAuthentication::class);

        Livewire::component('personal_info', PersonalInfo::class);
        Livewire::component('update_password', UpdatePassword::class);
        Livewire::component('sanctum_tokens', SanctumTokens::class);
        Livewire::component('two_factor_authentication', TwoFactorAuthentication::class);
        Livewire::component('browser_sessions', BrowserSessions::class);
        Livewire::component('passkeys', Passkeys::class);

        Livewire::component('two-factor-page', TwoFactorPage::class);
        Livewire::component('setup-two-factor-page', SetupTwoFactorPage::class);
        Livewire::component('passkey_action', PasskeyAction::class);
    }

    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('filament-breezy')
            ->hasConfigFile('breezy')
            ->hasRoute('web')
            ->hasViews()
            ->hasTranslations()
            ->hasMigrations([
                'create_breezy_sessions_table',
                'alter_breezy_sessions_table',
                'create_passkeys_table',
            ])
            ->hasCommand(Install::class);
    }
}
