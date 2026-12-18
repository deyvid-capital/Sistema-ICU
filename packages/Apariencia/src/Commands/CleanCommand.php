<?php

namespace CapitalSafi\Apariencia\Commands;

use CapitalSafi\Apariencia\Support\StudioAssets;
use Illuminate\Console\Command;

/**
 * Borra de las carpetas del paquete las imágenes que no usa ningún ajuste,
 * perfil ni apariencia personal (por ejemplo, subidas que nunca se guardaron).
 */
class CleanCommand extends Command
{
    protected $signature = 'apariencia:limpiar
        {--dry-run : Solo listar los archivos huérfanos, sin borrarlos}';

    protected $description = 'Borra las imágenes de apariencia (favicon y fondos) que ya no se usan';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $files = StudioAssets::purgeOrphans($dryRun);

        if ($files === []) {
            $this->info('No hay imágenes huérfanas.');

            return self::SUCCESS;
        }

        foreach ($files as $file) {
            $this->line(($dryRun ? 'Huérfana: ' : 'Borrada: ').$file);
        }

        $this->info(($dryRun ? 'Imágenes huérfanas: ' : 'Imágenes borradas: ').count($files));

        return self::SUCCESS;
    }
}
