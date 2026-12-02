<?php

namespace App\Console\Commands;

use App\Models\SoftwareExc;
use App\Support\Notifications\NotifyExcepcionSoftware;
use Illuminate\Console\Command;

/**
 * Avisa a los administradores (campana y correo) de las excepciones de software
 * aprobadas que llegaron a su fecha de fin. Corre desde el scheduler, cada hora
 * en horario de oficina.
 *
 * Cada excepción se avisa una sola vez por fecha de fin: si se cambia la fecha,
 * el modelo vuelve a dejar el aviso pendiente. Las eliminadas, pendientes o
 * rechazadas no se avisan.
 */
class AvisarFinExcepcionesSoftwareCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'excepciones-software:avisar-fin';

    /**
     * @var string
     */
    protected $description = 'Avisa a los administradores de las excepciones de software que llegaron a su fecha de fin';

    public function handle(): int
    {
        $hoy = now(config('app.display_timezone'))->startOfDay();
        $avisadas = 0;

        SoftwareExc::query()
            ->conAvisoDeFinPendiente($hoy)
            ->with(['usuario', 'software'])
            ->each(function (SoftwareExc $excepcion) use (&$avisadas): void {
                NotifyExcepcionSoftware::finalizada($excepcion);

                // Marca técnica: sin eventos para no ensuciar el registro de actividad.
                SoftwareExc::query()
                    ->whereKey($excepcion->getKey())
                    ->update(['aviso_fin_enviado_at' => now()]);

                $avisadas++;
            });

        $this->info("Excepciones de software avisadas: {$avisadas}.");

        return self::SUCCESS;
    }
}
