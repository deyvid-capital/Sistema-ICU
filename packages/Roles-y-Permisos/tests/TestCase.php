<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use CapitalSafi\Shield\FilamentShieldServiceProvider;
use CapitalSafi\Shield\Tests\Fixtures\Models\Team;
use CapitalSafi\Shield\Tests\Fixtures\Models\User;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\PermissionServiceProvider;

class TestCase extends Orchestra
{
    protected bool $withTenancy = false;

    protected function getPackageProviders($app)
    {
        return [
            ActionsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            LivewireServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            PermissionServiceProvider::class,
            FilamentShieldServiceProvider::class,
        ];
    }

    // Parallel test processes otherwise share one skeleton filesystem, so
    // anything written into it (published config, generated seeders, the
    // package manifest) races across processes; each process gets its own
    // skeleton clone instead.
    public static function applicationBasePath()
    {
        $token = env('TEST_TOKEN');

        if ($token === null) {
            return parent::applicationBasePath();
        }

        $basePath = \Orchestra\Testbench\default_skeleton_path().'_'.$token;

        if (! is_dir($basePath)) {
            (new Filesystem)->copyDirectory(\Orchestra\Testbench\default_skeleton_path(), $basePath);
        }

        return $basePath;
    }

    public function getEnvironmentSetUp($app)
    {
        // Database
        // Idioma fijo: en la suite del sistema, el .env de la app (APP_LOCALE=es)
        // ya está cargado en el proceso cuando corren estas pruebas.
        config()->set('app.locale', 'en');
        config()->set('app.fallback_locale', 'en');

        config()->set('database.default', 'testing');
        config()->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // Spatie Permission
        config()->set('permission.models.permission', Permission::class);
        config()->set('permission.models.role', Role::class);
        config()->set('permission.cache.key', 'spatie.permission.cache');
        config()->set('permission.teams', $this->withTenancy);
        config()->set('permission.column_names.team_foreign_key', 'team_id');

        // Shield
        config()->set('filament-shield.auth_provider_model', User::class);
        config()->set('filament-shield.tenant_model', Team::class);

        // Auth
        config()->set('auth.defaults.guard', 'web');
        config()->set('auth.guards.web', [
            'driver' => 'session',
            'provider' => 'users',
        ]);
        config()->set('auth.providers.users', [
            'driver' => 'eloquent',
            'model' => User::class,
        ]);

        // Application
        config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        config()->set('view.compiled', sys_get_temp_dir());
    }

    protected function setUp(): void
    {
        parent::setUp();

        Factory::guessFactoryNamesUsing(
            fn (string $modelName) => 'CapitalSafi\\Shield\\Tests\\database\\factories\\'.class_basename($modelName).'Factory'
        );

        $this->setupFreshDatabase();

        view()->share('errors', new ViewErrorBag);
    }

    /**
     * Set up a fresh database for each test.
     *
     * Critical for proper isolation between TestCase and TenancyTestCase
     * which require different database schemas (with/without team_id columns).
     */
    protected function setupFreshDatabase(): void
    {
        config()->set('permission.teams', $this->withTenancy);

        // Eloquent caches each model's column listing in a process-wide static;
        // the roles table schema differs between teams and non-teams tests, so a
        // stale listing silently discards team_id during mass assignment.
        $guardableColumns = new \ReflectionProperty(Model::class, 'guardableColumns');
        $guardableColumns->setValue(null, []);

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('team_user');
        Schema::dropIfExists('teams');
        Schema::dropIfExists('users');
        Schema::enableForeignKeyConstraints();

        $testMigrations = [
            __DIR__.'/database/migrations/0001_01_01_000000_create_users_table.php',
            __DIR__.'/database/migrations/0001_01_01_000001_create_teams_table.php',
            __DIR__.'/database/migrations/0001_01_01_000002_create_team_user_table.php',
        ];

        foreach ($testMigrations as $migrationPath) {
            $migration = include $migrationPath;
            $migration->up();
        }

        // Módulo interno: el vendor es el de la raíz del Sistema ICU.
        $basePath = dirname(__DIR__, 3).'/vendor/spatie/laravel-permission/database/migrations/';

        $baseMigration = include $basePath.'create_permission_tables.php.stub';
        $baseMigration->up();

        if ($this->withTenancy) {
            $teamsMigration = include $basePath.'add_teams_fields.php.stub';
            $teamsMigration->up();
        }

        $registrar = app(PermissionRegistrar::class);
        $registrar->teams = $this->withTenancy;
        $registrar->forgetCachedPermissions();
    }

    /**
     * La ubicación de una policy depende de dónde vive el modelo en disco, así que
     * algunos casos necesitan clases reales dentro de app/ del esqueleto de
     * Testbench. Se escriben una vez y se cargan a mano (el esqueleto no tiene
     * autoload de Composer). Antes eran funciones globales de tests/Pest.php.
     */
    protected function declareAppClass(string $class, string $contents): void
    {
        if (class_exists($class, false)) {
            return;
        }

        $path = app_path(str_replace('\\', DIRECTORY_SEPARATOR, Str::after($class, 'App\\')).'.php');

        if (! is_file($path)) {
            File::ensureDirectoryExists(dirname($path));
            File::put($path, $contents);
        }

        require_once $path;
    }

    protected function declareAppModel(string $model): void
    {
        $namespace = Str::beforeLast($model, '\\');
        $class = class_basename($model);

        $this->declareAppClass($model, <<<PHP
        <?php

        namespace {$namespace};

        use Illuminate\Database\Eloquent\Model;

        class {$class} extends Model
        {
            protected \$guarded = [];
        }

        PHP);
    }

    protected function declareAppPolicy(string $policy): void
    {
        $namespace = Str::beforeLast($policy, '\\');
        $class = class_basename($policy);

        $this->declareAppClass($policy, <<<PHP
        <?php

        namespace {$namespace};

        class {$class}
        {
        }

        PHP);
    }
}
