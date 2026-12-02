<?php

namespace App\Filament\Clusters\Informes\Pages;

use App\Filament\Clusters\Informes\Concerns\EsPaginaDeInforme;
use App\Filament\Clusters\Informes\InformesCluster;
use App\Filament\Clusters\Informes\Tablas\CelularesTabla;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class InformeCelulares extends Page
{
    use EsPaginaDeInforme;
    use HasPageShield;

    protected static ?string $cluster = InformesCluster::class;

    protected static ?string $slug = 'celulares';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?string $navigationLabel = 'Celulares';

    protected static ?string $title = 'Celulares';

    protected static ?int $navigationSort = 8;

    public static function descripcion(): string
    {
        return 'inventario de celulares y a quién están asignados.';
    }

    public static function queHacer(): string
    {
        return 'revise los celulares asignados a personas de baja.';
    }

    public static function tablas(): array
    {
        return [
            'celulares' => CelularesTabla::class,
        ];
    }
}
