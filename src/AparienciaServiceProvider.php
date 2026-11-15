<?php

namespace CapitalSafi\Apariencia;

use CapitalSafi\Apariencia\Commands\CleanCommand;
use CapitalSafi\Apariencia\Commands\InstallCommand;
use CapitalSafi\Apariencia\Navigation\StudioNavigationManager;
use CapitalSafi\Apariencia\Settings\StudioSettings;
use CapitalSafi\Apariencia\Support\StudioCss;
use CapitalSafi\Apariencia\Support\StudioPreferences;
use Filament\Navigation\NavigationManager;
use Filament\Support\Facades\FilamentAsset;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class AparienciaServiceProvider extends PackageServiceProvider
{
    public static string $name = 'apariencia';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations()
            ->hasCommands([InstallCommand::class, CleanCommand::class]);
    }

    public function packageRegistered(): void
    {
        config()->push('settings.settings', StudioSettings::class);

        $this->app->scoped(StudioPreferences::class);
    }

    public function packageBooted(): void
    {
        $this->loadMigrationsFrom([__DIR__.'/../database/settings', __DIR__.'/../database/migrations']);

        // Filament binds its manager in register(); rebinding here (boot) wins.
        $this->app->scoped(NavigationManager::class, fn (): NavigationManager => new StudioNavigationManager);

        FilamentAsset::register([
            StudioCss::make('apariencia', __DIR__.'/../resources/dist/apariencia.css'),
            // Lato embebida: solo se enlaza cuando es la fuente elegida.
            StudioCss::make('apariencia-fonts', __DIR__.'/../resources/dist/apariencia-fonts.css')->loadedOnRequest(),
        ], package: 'capitalsafi/filament-apariencia');
    }
}
