<?php

namespace App\Filament\Clusters\Informes\Pages;

use App\Filament\Clusters\Informes\Concerns\EsPaginaDeInforme;
use App\Filament\Clusters\Informes\InformesCluster;
use App\Filament\Clusters\Informes\Tablas\AltasBajasTabla;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class InformeAltasBajas extends Page
{
    use EsPaginaDeInforme;
    use HasPageShield;

    protected static ?string $cluster = InformesCluster::class;

    protected static ?string $slug = 'altas-y-bajas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $navigationLabel = 'Altas y bajas';

    protected static ?string $title = 'Altas y bajas';

    protected static ?int $navigationSort = 3;

    public static function descripcion(): string
    {
        return 'historial de ingresos y salidas de personal.';
    }

    public static function queHacer(): string
    {
        return 'elija un rango de fechas para ver los movimientos de ese periodo (por defecto, el mes actual).';
    }

    public static function tablas(): array
    {
        return ['movimientos' => AltasBajasTabla::class];
    }
}
