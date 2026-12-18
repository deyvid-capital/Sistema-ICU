<?php

namespace CapitalSafi\Apariencia;

use CapitalSafi\Apariencia\Commands\CleanCommand;
use CapitalSafi\Apariencia\Commands\InstallCommand;
use CapitalSafi\Apariencia\Settings\StudioSettings;
use CapitalSafi\Apariencia\Support\StudioCss;
use CapitalSafi\Apariencia\Support\StudioPreferences;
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

        // Como módulo interno, este provider arranca después de los de vendor. Si alguno pide
        // una traducción JSON en su boot, el grupo del idioma queda en caché sin este es.json
        // y el panel sale en inglés. Registrarlo aquí lo deja disponible antes de cualquier boot.
        $this->loadJsonTranslationsFrom(__DIR__.'/../resources/lang');

        $this->app->scoped(StudioPreferences::class);
    }

    public function packageBooted(): void
    {
        $this->loadMigrationsFrom([__DIR__.'/../database/settings', __DIR__.'/../database/migrations']);

        FilamentAsset::register([
            StudioCss::make('apariencia', __DIR__.'/../resources/dist/apariencia.css'),
            // Lato embebida: solo se enlaza cuando es la fuente elegida.
            StudioCss::make('apariencia-fonts', __DIR__.'/../resources/dist/apariencia-fonts.css')->loadedOnRequest(),
        ], package: 'capitalsafi/filament-apariencia');
    }
}
