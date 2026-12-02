<?php

namespace App\Filament\Clusters\Informes\Pages;

use App\Filament\Clusters\Informes\Concerns\EsPaginaDeInforme;
use App\Filament\Clusters\Informes\InformesCluster;
use App\Filament\Clusters\Informes\Tablas\EquiposTabla;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class InformeEquipos extends Page
{
    use EsPaginaDeInforme;
    use HasPageShield;

    protected static ?string $cluster = InformesCluster::class;

    protected static ?string $slug = 'equipos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?string $navigationLabel = 'Equipos';

    protected static ?string $title = 'Equipos';

    protected static ?int $navigationSort = 7;

    public static function descripcion(): string
    {
        return 'inventario de equipos, a quién están asignados, garantía y mantenimiento.';
    }

    public static function queHacer(): string
    {
        return 'revise los equipos con garantía vencida o asignados a personas de baja.';
    }

    public static function tablas(): array
    {
        return [
            'equipos' => EquiposTabla::class,
        ];
    }
}
