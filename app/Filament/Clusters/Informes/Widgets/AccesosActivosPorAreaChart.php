<?php

namespace App\Filament\Clusters\Informes\Widgets;

use App\Models\Area;
use App\Models\User;
use App\Support\Informes\IndicadoresDeControl;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\ChartWidget;

/**
 * Suma de accesos activos (de los ocho tipos) de las personas de cada área.
 */
class AccesosActivosPorAreaChart extends ChartWidget
{
    use HasWidgetShield;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 3;

    protected ?string $heading = '¿Cuántos accesos activos tiene cada área?';

    protected ?string $description = 'Accesos activos de todos los tipos, según el área de la persona.';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    protected ?string $emptyStateHeading = 'Sin accesos activos';

    protected string|BackedEnum|null $emptyStateIcon = Heroicon::OutlinedKey;

    /**
     * @return array<int|string, int>
     */
    public function accesosPorArea(): array
    {
        $totales = [];

        foreach (IndicadoresDeControl::RELACIONES_DE_ACCESO as $relacion) {
            $consulta = (new User)->{$relacion}()->getRelated()->newQuery();

            $porArea = $consulta
                ->where($consulta->qualifyColumn('estado'), true)
                ->whereHas('usuario')
                ->join('users', 'users.id', '=', $consulta->qualifyColumn('usuario_id'))
                ->toBase()
                ->selectRaw('users.id_area as area, count(*) as total')
                ->groupBy('users.id_area')
                ->pluck('total', 'area');

            foreach ($porArea as $area => $total) {
                $totales[$area] = ($totales[$area] ?? 0) + (int) $total;
            }
        }

        arsort($totales);

        return $totales;
    }

    /**
     * @return array{datasets: list<array<string, mixed>>, labels: list<string>}|array{}
     */
    protected function getData(): array
    {
        $totales = $this->accesosPorArea();

        if ($totales === []) {
            return [];
        }

        $nombres = Area::query()
            ->whereIn('id_area', array_filter(array_keys($totales), fn (int|string $area): bool => $area !== ''))
            ->pluck('area', 'id_area');

        return [
            'datasets' => [
                [
                    'label' => 'Accesos activos',
                    'data' => array_values($totales),
                    'backgroundColor' => '#0ea5e9',
                    'borderColor' => '#0ea5e9',
                ],
            ],
            'labels' => array_map(
                fn (int|string $area): string => $nombres[$area] ?? 'Sin área',
                array_keys($totales),
            ),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'scales' => [
                'x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
            'plugins' => ['legend' => ['display' => false]],
        ];
    }
}
