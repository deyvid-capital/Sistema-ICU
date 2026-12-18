<?php

namespace SistemaIcu\Documentacion\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Reconstruye la base de demostración de la guía. Lo lanza `guia:capturar`
 * en un proceso aparte que apunta a esa base; no está pensado para usarse a mano.
 *
 * Borra todas las tablas de la base a la que está conectado, así que antes
 * comprueba que sea la de demostración y no la real.
 */
class GuiaPrepararDemoCommand extends Command
{
    protected $signature = 'guia:preparar-demo';

    protected $description = 'Reconstruye la base de demostración de la guía de usuario (uso interno de guia:capturar)';

    protected $hidden = true;

    public function handle(): int
    {
        $base = DB::connection()->getDatabaseName();

        $demo = self::baseDeDemostracion();
        $seeder = config('documentacion-icu.demo.seeder');

        if (! $this->laravel->environment('local') || $base !== $demo || blank($seeder)) {
            $this->error("Cancelado: este comando solo corre en desarrollo y sobre la base [{$demo}]. Base actual: [{$base}].");

            return self::FAILURE;
        }

        $this->call('migrate:fresh', [
            '--seed' => true,
            '--seeder' => $seeder,
            '--force' => true,
        ]);

        return self::SUCCESS;
    }

    /**
     * La única base que estos comandos pueden borrar. El nombre debe decir que
     * es de demostración: así un error de configuración no apunta a una real.
     */
    public static function baseDeDemostracion(): string
    {
        $base = (string) config('documentacion-icu.demo.base_de_datos');

        if (! str_contains($base, 'demo')) {
            throw new RuntimeException("La base de demostración de la guía debe llevar «demo» en el nombre; se configuró [{$base}].");
        }

        return $base;
    }
}
