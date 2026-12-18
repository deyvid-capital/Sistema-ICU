<?php

namespace CapitalSafi\Breezy\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use CapitalSafi\Breezy\BreezyServiceProvider;
use CapitalSafi\Breezy\Support\MorphType;
use CapitalSafi\Breezy\Tests\Fixtures\TestPanelProvider;
use CapitalSafi\Breezy\Tests\Fixtures\TestUser;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            SchemasServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            LivewireServiceProvider::class,
            FilamentServiceProvider::class,
            BreezyServiceProvider::class,
            TestPanelProvider::class,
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
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('auth.providers.users.model', TestUser::class);
        $app['config']->set('breezy.morph_type', 'morphs');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /**
     * @param  bool  $uuid  true = UUID primary key (como Sistema ICU)
     */
    protected function createUsersTable(bool $uuid = false): void
    {
        Schema::create('users', function (Blueprint $table) use ($uuid): void {
            if ($uuid) {
                $table->uuid('id')->primary();
            } else {
                $table->id();
            }
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('requiere_2fa')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    protected function createBreezySessionsTable(bool $uuid = false): void
    {
        config(['breezy.morph_type' => $uuid ? 'uuidMorphs' : 'morphs']);

        Schema::create('breezy_sessions', function (Blueprint $table): void {
            $table->id();
            $table->{MorphType::resolve()}('authenticatable');
            $table->string('panel_id')->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->timestamps();
        });
    }
}
