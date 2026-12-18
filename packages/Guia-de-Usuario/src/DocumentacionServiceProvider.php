<?php

namespace SistemaIcu\Documentacion;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use SistemaIcu\Documentacion\Console\GuiaCapturarCommand;
use SistemaIcu\Documentacion\Console\GuiaLimpiarPdfCommand;
use SistemaIcu\Documentacion\Console\GuiaPrepararDemoCommand;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\Contracts\Anfitrion;

/**
 * Registra la guía de usuario en el sistema anfitrión: configuración,
 * contenido, vistas, comandos y la limpieza programada de los PDF.
 * El panel `/guia` lo registra DocumentacionPanelProvider.
 */
class DocumentacionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(self::raiz('config/documentacion-icu.php'), 'documentacion-icu');

        $this->app->singleton(Guia::class, fn (): Guia => new Guia(self::raiz('docs')));

        $this->app->singleton(
            Anfitrion::class,
            fn (): Anfitrion => $this->app->make(config('documentacion-icu.anfitrion')),
        );
    }

    public function boot(): void
    {
        $this->loadViewsFrom(self::raiz('resources/views'), 'documentacion-icu');

        $this->publishes([
            self::raiz('config/documentacion-icu.php') => config_path('documentacion-icu.php'),
        ], 'documentacion-icu-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                GuiaCapturarCommand::class,
                GuiaPrepararDemoCommand::class,
                GuiaLimpiarPdfCommand::class,
            ]);
        }

        $this->fijarRelojDeDemostracionSiCorresponde();

        // Los PDF se comparten por perfil y quedan obsoletos cuando cambia el
        // contenido. Se borran los viejos; se regeneran al pedirlos.
        $this->callAfterResolving(Schedule::class, function (Schedule $programa): void {
            $programa->command('guia:limpiar-pdf')->weekly()->withoutOverlapping();
        });
    }

    /**
     * En el servidor de capturas, detiene el reloj para que los DatePicker
     * muestren siempre la misma fecha (sin abrir el calendario a mano).
     * Solo con entorno local + GUIA_FECHA_FIJA + base de demostración.
     * El comando guia:capturar también fuerza SESSION_EXPIRE_ON_CLOSE: si la
     * fecha fija queda en el pasado, una cookie con Expires absoluto la rechaza el navegador.
     */
    private function fijarRelojDeDemostracionSiCorresponde(): void
    {
        $fecha = getenv('GUIA_FECHA_FIJA') ?: ($_ENV['GUIA_FECHA_FIJA'] ?? null);

        if (! is_string($fecha) || blank($fecha) || ! $this->app->environment('local')) {
            return;
        }

        try {
            $baseActual = DB::connection()->getDatabaseName();
            $baseDemo = GuiaPrepararDemoCommand::baseDeDemostracion();
        } catch (\Throwable) {
            return;
        }

        if ($baseActual !== $baseDemo) {
            return;
        }

        Carbon::setTestNow(Carbon::parse($fecha));
    }

    /**
     * Ruta dentro del paquete.
     */
    public static function raiz(string $ruta = ''): string
    {
        return dirname(__DIR__).($ruta === '' ? '' : '/'.$ruta);
    }
}
