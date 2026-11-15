<?php

namespace CapitalSafi\Apariencia\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Spatie\LaravelSettings\LaravelSettingsServiceProvider;

class InstallCommand extends Command
{
    protected $signature = 'apariencia:install
        {--force : Sobrescribe la configuración publicada y permite migrar en producción}
        {--migrate : Ejecuta las migraciones de Apariencia sin preguntar}
        {--no-assets : No publica los assets de Filament}';

    protected $description = 'Publica la configuración y los assets de Apariencia y, opcionalmente, migra sus tablas';

    public function handle(): int
    {
        if ($this->call('vendor:publish', [
            '--tag' => 'apariencia-config',
            '--force' => (bool) $this->option('force'),
        ]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $migrate = $this->option('migrate')
            || ($this->input->isInteractive() && $this->confirm('¿Ejecutar ahora las migraciones de Apariencia?', true));

        if ($migrate && $this->migrateStudio() !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (! $this->option('no-assets') && $this->call('filament:assets') !== self::SUCCESS) {
            return self::FAILURE;
        }

        $this->info('Apariencia configurada. Registra AparienciaPlugin::make()->canCustomize(...) en tu panel.');

        if (! $migrate) {
            $this->warn('Se omitieron las migraciones. Ejecuta apariencia:install --migrate antes de usar los editores.');
        }

        return self::SUCCESS;
    }

    protected function migrateStudio(): int
    {
        // Historical Studio migrations use Spatie's default database table.
        if (config('settings.default_repository', 'database') !== 'database'
            || ! in_array(config('settings.repositories.database.table'), [null, 'settings'], true)) {
            $this->error('Apariencia requiere el repositorio de settings por defecto (base de datos) y la tabla settings.');

            return self::FAILURE;
        }

        $paths = [__DIR__.'/../../database/settings', __DIR__.'/../../database/migrations'];

        if (! Schema::hasTable('settings')) {
            // Publish only Spatie's repository migration, not other vendors' files.
            if ($this->call('vendor:publish', [
                '--provider' => LaravelSettingsServiceProvider::class,
                '--tag' => 'migrations',
            ]) !== self::SUCCESS) {
                return self::FAILURE;
            }

            foreach (ServiceProvider::pathsToPublish(LaravelSettingsServiceProvider::class, 'migrations') as $path) {
                $paths[] = $path;
            }
        }

        // Explicit paths avoid running unrelated pending application migrations.
        return $this->call('migrate', [
            '--path' => $paths,
            '--realpath' => true,
            '--force' => (bool) $this->option('force'),
        ]);
    }
}
