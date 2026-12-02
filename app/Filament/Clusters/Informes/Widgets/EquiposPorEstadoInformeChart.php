<?php

namespace App\Filament\Clusters\Informes\Widgets;

use App\Filament\Widgets\EquiposPorEstadoChart;

/**
 * El mismo gráfico del dashboard, con el título del panel de control.
 */
class EquiposPorEstadoInformeChart extends EquiposPorEstadoChart
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 4;

    protected ?string $heading = '¿En qué estado están los equipos?';

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'plugins' => ['legend' => ['position' => 'bottom']],
        ];
    }
}
