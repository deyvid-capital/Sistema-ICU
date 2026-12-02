<?php

namespace App\Filament\Clusters\Informes\Pages;

use App\Filament\Clusters\Informes\InformesCluster;
use App\Filament\Clusters\Informes\Widgets\AccesosActivosPorAreaChart;
use App\Filament\Clusters\Informes\Widgets\AltasBajasPorMesChart;
use App\Filament\Clusters\Informes\Widgets\EquiposPorEstadoInformeChart;
use App\Filament\Clusters\Informes\Widgets\EventosSeguridadPorMesChart;
use App\Filament\Clusters\Informes\Widgets\ResumenInformesStats;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/**
 * Primera página del Centro de Informes: gráficos y resumen general.
 * Cada widget tiene su propio permiso; la página muestra los que la persona
 * puede ver.
 */
class PanelDeControl extends Page
{
    use HasPageShield;

    protected static ?string $cluster = InformesCluster::class;

    protected static ?string $slug = 'panel-de-control';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Panel de control';

    protected static ?string $title = 'Panel de control';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.informes.panel-de-control';

    /**
     * @return list<class-string<Widget>>
     */
    public static function widgets(): array
    {
        return [
            AltasBajasPorMesChart::class,
            EventosSeguridadPorMesChart::class,
            AccesosActivosPorAreaChart::class,
            EquiposPorEstadoInformeChart::class,
            ResumenInformesStats::class,
        ];
    }

    protected function getFooterWidgets(): array
    {
        return static::widgets();
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
