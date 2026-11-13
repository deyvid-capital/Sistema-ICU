<?php

namespace SistemaIcu\Documentacion\Console;

use Illuminate\Console\Command;
use SistemaIcu\Documentacion\Pdf\GuiaPdf;

/**
 * Borra los PDF de la guía generados hace tiempo. Los que sigan vigentes se
 * vuelven a generar la próxima vez que alguien los pida.
 */
class GuiaLimpiarPdfCommand extends Command
{
    protected $signature = 'guia:limpiar-pdf {--dias= : Antigüedad mínima, en días, de los PDF que se borran}';

    protected $description = 'Borra los PDF de la guía de usuario generados hace tiempo';

    public function handle(GuiaPdf $pdf): int
    {
        $borrados = $pdf->limpiar(max(1, (int) ($this->option('dias') ?? config('documentacion-icu.pdf.dias_de_vigencia', 30))));

        $this->info("PDF de la guía borrados: {$borrados}.");

        return self::SUCCESS;
    }
}
