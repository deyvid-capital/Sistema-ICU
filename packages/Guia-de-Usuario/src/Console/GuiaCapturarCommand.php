<?php

namespace SistemaIcu\Documentacion\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\DocumentacionServiceProvider;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Genera las capturas de la guía de usuario sin intervención manual.
 *
 * 1. Crea (si falta) y reconstruye la base de demostración con datos ficticios.
 * 2. Levanta una copia temporal del sistema apuntando a esa base.
 * 3. Recorre con Chrome las recetas `docs/<capitulo>/capturas.mjs` del paquete
 *    y guarda cada pantalla en `docs/<capitulo>/img/`.
 *
 * La base real nunca se toca: los procesos hijos reciben la base de
 * demostración por variable de entorno, y el que reconstruye las tablas
 * verifica el nombre de la base antes de borrar nada. Solo corre en desarrollo.
 */
class GuiaCapturarCommand extends Command
{
    private const PUERTO = 8090;

    protected $signature = 'guia:capturar
        {capitulo?* : Capítulos a capturar (por defecto, todos los que tienen receta)}
        {--sin-preparar : No reconstruir la base de demostración (reutiliza la existente)}';

    protected $description = 'Genera las capturas de la guía de usuario con datos ficticios';

    public function handle(Guia $guia): int
    {
        if (! $this->laravel->environment('local')) {
            $this->error('guia:capturar solo corre en desarrollo.');

            return self::FAILURE;
        }

        if (blank(config('documentacion-icu.demo.seeder')) || blank(config('documentacion-icu.demo.email'))) {
            $this->error('Falta configurar los datos de demostración (documentacion-icu.demo).');

            return self::FAILURE;
        }

        $capitulos = $this->capitulosConReceta($guia);

        if ($capitulos === []) {
            $this->error('No hay capítulos con receta de capturas (capturas.mjs) que coincidan.');

            return self::FAILURE;
        }

        $this->crearBaseSiFalta();

        if (! $this->option('sin-preparar')) {
            $this->components->task('Reconstruyendo la base de demostración', fn (): bool => $this->prepararBase());
        }

        $servidor = $this->levantarServidor();

        try {
            if (! $this->esperarServidor()) {
                $this->error('El servidor de demostración no respondió. Revisa que el puerto '.self::PUERTO.' esté libre.');

                return self::FAILURE;
            }

            return $this->capturar($capitulos);
        } finally {
            $servidor->stop(3);
        }
    }

    /**
     * Carpetas relativas con receta (`01-primeros-pasos`), filtradas por slug o carpeta.
     *
     * @return list<string>
     */
    private function capitulosConReceta(Guia $guia): array
    {
        $pedidos = $this->argument('capitulo');

        return $guia->capitulos()
            ->filter(function ($capitulo) use ($pedidos): bool {
                if ($pedidos !== [] && ! in_array($capitulo->slug, $pedidos, true) && ! in_array($capitulo->carpetaRelativa, $pedidos, true)) {
                    return false;
                }

                return is_file($capitulo->carpeta.'/capturas.mjs');
            })
            ->map(fn ($capitulo): string => $capitulo->carpetaRelativa)
            ->values()
            ->all();
    }

    private function crearBaseSiFalta(): void
    {
        $base = GuiaPrepararDemoCommand::baseDeDemostracion();

        $existe = DB::selectOne('select 1 as existe from pg_database where datname = ?', [$base]) !== null;

        if (! $existe) {
            DB::statement("create database \"{$base}\"");
            $this->components->info("Base de demostración [{$base}] creada.");
        }
    }

    private function prepararBase(): bool
    {
        $proceso = new Process([PHP_BINARY, 'artisan', 'guia:preparar-demo'], base_path(), $this->entornoDemo());
        $proceso->setTimeout(600);
        $proceso->run();

        if (! $proceso->isSuccessful()) {
            $this->newLine();
            $this->error($proceso->getOutput().$proceso->getErrorOutput());
        }

        return $proceso->isSuccessful();
    }

    private function levantarServidor(): Process
    {
        $servidor = new Process(
            [PHP_BINARY, '-S', '127.0.0.1:'.self::PUERTO, base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
            public_path(),
            [...$this->entornoDemo(), 'PHP_CLI_SERVER_WORKERS' => '4'],
        );
        $servidor->setTimeout(null);

        // El servidor escribe una línea por petición y nadie la lee: si se guardara,
        // al llenarse el búfer el servidor se bloquea y las capturas fallan por
        // timeout a mitad del capítulo (hacia la captura 12).
        $servidor->disableOutput();
        $servidor->start();

        return $servidor;
    }

    private function esperarServidor(): bool
    {
        for ($intento = 0; $intento < 40; $intento++) {
            try {
                if (Http::timeout(2)->get($this->url().'/up')->successful()) {
                    return true;
                }
            } catch (Throwable) {
                // Aún no escucha.
            }

            usleep(250_000);
        }

        return false;
    }

    /**
     * @param  list<string>  $capitulos
     */
    private function capturar(array $capitulos): int
    {
        $proceso = new Process(['node', DocumentacionServiceProvider::raiz('scripts/capturar.mjs')], base_path(), [
            'GUIA_URL' => $this->url(),
            'GUIA_EMAIL' => (string) config('documentacion-icu.demo.email'),
            'GUIA_PASSWORD' => (string) config('documentacion-icu.demo.password'),
            'GUIA_RUTA' => DocumentacionServiceProvider::raiz('docs'),
            'GUIA_CAPITULOS' => implode(',', $capitulos),
            'GUIA_CHROME' => (string) $this->rutaDeChrome(),
        ]);
        $proceso->setTimeout(1800);
        $proceso->run(fn (string $tipo, string $salida) => $this->output->write($salida));

        return $proceso->isSuccessful() ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Variables que apuntan los procesos hijos a la base de demostración y los
     * aíslan del entorno real: sin caché compartida, sin cola y sin correo.
     *
     * @return array<string, string>
     */
    private function entornoDemo(): array
    {
        $entorno = [
            'APP_ENV' => 'local',
            'APP_URL' => $this->url(),
            'DB_DATABASE' => GuiaPrepararDemoCommand::baseDeDemostracion(),
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'database',
            // Sin Expires absoluto: Carbon::setTestNow en el pasado haría
            // que el navegador deseche la cookie de sesión al instante.
            'SESSION_EXPIRE_ON_CLOSE' => 'true',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array',
        ];

        $fecha = config('documentacion-icu.demo.fecha');

        if (filled($fecha)) {
            // El servidor hijo fija Carbon a esta fecha (DatePickers estables).
            $entorno['GUIA_FECHA_FIJA'] = (string) $fecha;
        }

        return $entorno;
    }

    private function url(): string
    {
        return 'http://127.0.0.1:'.self::PUERTO;
    }

    /**
     * El Chrome que instala Puppeteer (el mismo que usa Browsershot para los PDF).
     */
    private function rutaDeChrome(): ?string
    {
        $configurado = config('documentacion-icu.pdf.chrome') ?? config('services.browsershot.chrome_path');

        if (is_string($configurado) && is_file($configurado)) {
            return $configurado;
        }

        $home = getenv('HOME') ?: '';
        $encontrados = glob($home.'/.cache/puppeteer/chrome/*/chrome-linux64/chrome') ?: [];
        rsort($encontrados);

        return $encontrados[0] ?? null;
    }
}
