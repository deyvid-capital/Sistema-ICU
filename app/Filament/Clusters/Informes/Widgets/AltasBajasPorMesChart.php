<?php

namespace App\Filament\Clusters\Informes\Widgets;

use App\Filament\Widgets\AltasBajasChart;

/**
 * El mismo gráfico del dashboard, con el título del panel de control.
 */
class AltasBajasPorMesChart extends AltasBajasChart
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 1;

    protected ?string $heading = '¿Cuántas personas entraron y salieron cada mes?';

    protected ?string $description = 'Altas y bajas registradas en cada mes.';

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'plugins' => ['legend' => ['position' => 'bottom']],
        ];
    }
}
