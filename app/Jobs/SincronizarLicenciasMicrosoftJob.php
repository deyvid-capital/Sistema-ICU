<?php

namespace App\Jobs;

use App\Models\GraphSyncRun;
use App\Services\MicrosoftGraph\EjecutarSincronizacionGraph;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Ejecuta una corrida de sincronización con Microsoft Graph ya registrada en
 * estado «en curso». La acción del panel y el programador encolan este mismo
 * trabajo; la petición HTTP no espera a Microsoft.
 */
class SincronizarLicenciasMicrosoftJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Algo más que el tiempo máximo de corrida (MSGRAPH_TIEMPO_MAXIMO_CORRIDA).
     */
    public int $timeout = 1200;

    /**
     * Reintentar una corrida completa no ayuda: los reintentos son por solicitud.
     */
    public int $tries = 1;

    public function __construct(public GraphSyncRun $corrida) {}

    public function handle(EjecutarSincronizacionGraph $sincronizacion): void
    {
        $sincronizacion->ejecutar($this->corrida);
    }

    public function failed(?Throwable $exception): void
    {
        app(EjecutarSincronizacionGraph::class)->marcarInterrumpida(
            $this->corrida,
            'El trabajo de sincronización se detuvo antes de terminar.',
        );
    }
}
