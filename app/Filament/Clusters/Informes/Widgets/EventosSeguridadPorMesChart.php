<?php

namespace App\Filament\Clusters\Informes\Widgets;

use App\Enums\DominioActividad;
use App\Enums\EventoSeguridad;
use App\Enums\ResultadoSeguridad;
use App\Filament\Concerns\ConstruyeSeriesMensuales;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;
use Spatie\Activitylog\Models\Activity;

/**
 * Una línea por resultado (exitoso, fallido, bloqueo): tres colores en lugar
 * de uno por cada tipo de evento. Solo conteos.
 */
class EventosSeguridadPorMesChart extends ChartWidget
{
    use ConstruyeSeriesMensuales;
    use HasWidgetShield;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 2;

    protected ?string $heading = '¿Cuántos eventos de seguridad hubo cada mes?';

    protected ?string $description = 'Ingresos exitosos, intentos fallidos y bloqueos.';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    /**
     * @var array<string, string>
     */
    private const COLORES = [
        'exito' => '#22c55e',
        'fallo' => '#f59e0b',
        'bloqueo' => '#ef4444',
    ];

    public function mount(): void
    {
        $this->filter = '6';

        parent::mount();
    }

    /**
     * @return array{datasets: list<array<string, mixed>>, labels: list<string>}
     */
    protected function getData(): array
    {
        $meses = $this->mesesDelPeriodo();

        return [
            'datasets' => array_map(fn (ResultadoSeguridad $resultado): array => [
                'label' => $resultado->getLabel(),
                'data' => $this->contarPorMes(
                    Activity::query()
                        ->where('log_name', DominioActividad::Seguridad->value)
                        ->whereIn('event', EventoSeguridad::valoresPorResultado($resultado)),
                    'created_at',
                    $meses,
                ),
                'borderColor' => self::COLORES[$resultado->value],
                'backgroundColor' => self::COLORES[$resultado->value],
            ], ResultadoSeguridad::cases()),
            'labels' => $this->etiquetasDeMeses($meses),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
            'plugins' => ['legend' => ['position' => 'bottom']],
        ];
    }
}
