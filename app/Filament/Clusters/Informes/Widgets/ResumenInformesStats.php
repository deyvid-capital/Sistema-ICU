<?php

namespace App\Filament\Clusters\Informes\Widgets;

use App\Enums\EstadoPersona;
use App\Models\Celular;
use App\Models\Equipo;
use App\Models\LicenciaUsuario;
use App\Models\Software;
use App\Support\Informes\IndicadoresDeControl;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

class ResumenInformesStats extends StatsOverviewWidget
{
    use HasWidgetShield;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Resumen general';

    protected ?string $pollingInterval = null;

    protected function getColumns(): int|array|null
    {
        return ['default' => 1, 'md' => 3, 'xl' => 5];
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $celulares = Celular::query()->count();
        $celularesAsignados = Celular::query()->whereHas('asignacionActiva')->count();

        return [
            Stat::make('Personas activas', Number::format(IndicadoresDeControl::personas(EstadoPersona::Activo)->count()))
                ->description('Con alta vigente')
                ->descriptionIcon(Heroicon::Users)
                ->color('primary'),
            Stat::make('Equipos', Number::format(Equipo::query()->count()))
                ->description(Number::format(Equipo::query()->whereHas('asignacionActiva')->count()).' asignados')
                ->descriptionIcon(Heroicon::ComputerDesktop)
                ->color('primary'),
            Stat::make('Celulares', Number::format($celulares))
                ->description(Number::format($celularesAsignados).' asignados')
                ->descriptionIcon(Heroicon::DevicePhoneMobile)
                ->color('primary'),
            Stat::make('Licencias en uso', Number::format(LicenciaUsuario::query()->where('estado', true)->whereHas('usuario', fn (Builder $usuarios): Builder => EstadoPersona::Activo->filtrar($usuarios))->count()))
                ->description('Asignadas a personas activas')
                ->descriptionIcon(Heroicon::Key)
                ->color('primary'),
            Stat::make('Software autorizado', Number::format(Software::query()->where('estado', true)->count()))
                ->description(Number::format(Software::query()->count()).' registrados')
                ->descriptionIcon(Heroicon::CodeBracketSquare)
                ->color('primary'),
        ];
    }
}
