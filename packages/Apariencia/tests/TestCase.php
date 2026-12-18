<?php

namespace CapitalSafi\Apariencia\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use CapitalSafi\Apariencia\AparienciaServiceProvider;
use CapitalSafi\Apariencia\Settings\StudioSettings;
use CapitalSafi\Apariencia\Support\StudioPreferences;
use CapitalSafi\Apariencia\Tests\Fixtures\PanelProvider;
use CapitalSafi\Apariencia\Tests\Fixtures\User;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\SpatieLaravelSettingsPluginServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Kirschbaum\PowerJoins\PowerJoinsServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;
use Spatie\LaravelSettings\LaravelSettingsServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            LivewireServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            PowerJoinsServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
            LaravelSettingsServiceProvider::class,
            SpatieLaravelSettingsPluginServiceProvider::class,
            AparienciaServiceProvider::class,
            PanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('s', 32)));

        // Idioma fijo: en la suite del sistema, el .env de la app (APP_LOCALE=es)
        // ya está cargado en el proceso cuando corren estas pruebas.
        $app['config']->set('app.locale', 'en');
        $app['config']->set('app.fallback_locale', 'en');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]);
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('auth.guards.studio', ['driver' => 'session', 'provider' => 'users']);
        $app['config']->set('settings.cache.enabled', false);
        $app['config']->set('settings.auto_discover_settings', []);

        // Siempre la config del paquete: el test de instalación publica una
        // copia en la app esqueleto de Testbench y no debe quedar una vieja.
        $app['config']->set('apariencia', require __DIR__.'/../config/apariencia.php');
    }

    protected function tearDown(): void
    {
        @unlink(config_path('apariencia.php'));

        parent::tearDown();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('studio'));
    }

    protected function install(): void
    {
        $this->artisan('apariencia:install', [
            '--migrate' => true, '--no-assets' => true, '--no-interaction' => true,
        ])->assertSuccessful();
    }

    /**
     * Tabla de usuarios mínima para los tests que inician sesión.
     */
    protected function createUsersTable(bool $uuid = false): void
    {
        Schema::create('users', function (Blueprint $table) use ($uuid): void {
            $uuid ? $table->uuid('id')->primary() : $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('can_manage_studio')->default(false);
        });
    }

    /**
     * Usuario con permiso para editar la apariencia global.
     */
    protected function manager(): User
    {
        $this->createUsersTable();

        return User::create([
            'name' => 'Admin', 'email' => uniqid().'@example.test',
            'password' => bcrypt('password'), 'can_manage_studio' => true,
        ]);
    }

    /**
     * Guarda ajustes globales directamente, sin pasar por el editor.
     *
     * @param  array<string, mixed>  $values
     */
    protected function setStudio(array $values): StudioSettings
    {
        $settings = app(StudioSettings::class);
        $settings->fill($values)->save();
        StudioPreferences::make()->forget();

        return $settings;
    }
}
