<?php

namespace App\Filament\Clusters\Informes\Pages;

use App\Filament\Clusters\Informes\Concerns\EsPaginaDeInforme;
use App\Filament\Clusters\Informes\InformesCluster;
use App\Filament\Clusters\Informes\Tablas\Accesos\AccesosAzureAdTabla;
use App\Filament\Clusters\Informes\Tablas\Accesos\AccesosDazaTabla;
use App\Filament\Clusters\Informes\Tablas\Accesos\AccesosInternetTabla;
use App\Filament\Clusters\Informes\Tablas\Accesos\AccesosSharepointTabla;
use App\Filament\Clusters\Informes\Tablas\Accesos\AccesosSistemasTabla;
use App\Filament\Clusters\Informes\Tablas\Accesos\AccesosUnidadesCompartidasTabla;
use App\Filament\Clusters\Informes\Tablas\Accesos\AccesosVirtualTabla;
use App\Filament\Clusters\Informes\Tablas\Accesos\AccesosVpnTabla;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class InformeAccesos extends Page
{
    use EsPaginaDeInforme;
    use HasPageShield;

    protected static ?string $cluster = InformesCluster::class;

    protected static ?string $slug = 'accesos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'Accesos';

    protected static ?string $title = 'Accesos';

    protected static ?int $navigationSort = 5;

    public static function descripcion(): string
    {
        return 'quién tiene acceso a qué sistema o recurso.';
    }

    public static function queHacer(): string
    {
        return 'revise la pestaña que necesite. Si ve un acceso activo de una persona de baja, avise a TI.';
    }

    public static function tablas(): array
    {
        return [
            'daza' => AccesosDazaTabla::class,
            'internet' => AccesosInternetTabla::class,
            'sharepoint' => AccesosSharepointTabla::class,
            'sistemas' => AccesosSistemasTabla::class,
            'unidades-compartidas' => AccesosUnidadesCompartidasTabla::class,
            'virtual' => AccesosVirtualTabla::class,
            'vpn' => AccesosVpnTabla::class,
            'azure-ad' => AccesosAzureAdTabla::class,
        ];
    }
}
