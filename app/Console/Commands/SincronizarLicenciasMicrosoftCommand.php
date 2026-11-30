<?php

namespace App\Console\Commands;

use App\Enums\TipoSincronizacionGraph;
use App\Jobs\SincronizarLicenciasMicrosoftJob;
use App\Services\MicrosoftGraph\EjecutarSincronizacionGraph;
use App\Services\MicrosoftGraph\GraphConfigService;
use Illuminate\Console\Command;

/**
 * Encola la sincronización de licencias con Microsoft 365. El programador la
 * llama una vez al día fuera de horario; usa el mismo trabajo y el mismo
 * candado que los botones del panel.
 */
class SincronizarLicenciasMicrosoftCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'microsoft:sincronizar-licencias
        {--tipo=completa : catalogo, asignaciones o completa}
        {--ahora : Ejecuta en este proceso en lugar de encolar}';

    /**
     * @var string
     */
    protected $description = 'Sincroniza (solo lectura) el catálogo y las asignaciones de licencias de Microsoft 365';

    public function handle(GraphConfigService $configuracion, EjecutarSincronizacionGraph $sincronizacion): int
    {
        $tipo = TipoSincronizacionGraph::tryFrom((string) $this->option('tipo'));

        if ($tipo === null) {
            $this->error('Tipo inválido. Usa catalogo, asignaciones o completa.');

            return self::INVALID;
        }

        if (! $configuracion->activa()) {
            $this->info('La integración con Microsoft 365 está desactivada. No se hizo nada.');

            return self::SUCCESS;
        }

        $corrida = $sincronizacion->iniciar($tipo, programada: true);

        if ($corrida === null) {
            $this->warn('Ya hay una sincronización en curso.');

            return self::SUCCESS;
        }

        if ($this->option('ahora')) {
            $corrida = $sincronizacion->ejecutar($corrida);
            $this->info("Sincronización {$corrida->estado->getLabel()}.");

            return self::SUCCESS;
        }

        SincronizarLicenciasMicrosoftJob::dispatch($corrida);
        $this->info("Sincronización #{$corrida->getKey()} encolada.");

        return self::SUCCESS;
    }
}
