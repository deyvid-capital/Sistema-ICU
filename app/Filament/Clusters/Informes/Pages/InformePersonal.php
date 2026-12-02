<?php

namespace App\Filament\Clusters\Informes\Pages;

use App\Filament\Clusters\Informes\Concerns\EsPaginaDeInforme;
use App\Filament\Clusters\Informes\InformesCluster;
use App\Filament\Clusters\Informes\Tablas\PersonalTabla;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Lista de personas con área, cargo y situación. Reemplaza a la antigua
 * acción «Lista usuarios» de la tabla de usuarios (UserExporter).
 */
class InformePersonal extends Page
{
    use EsPaginaDeInforme;
    use HasPageShield;

    protected static ?string $cluster = InformesCluster::class;

    protected static ?string $slug = 'personal';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Personal';

    protected static ?string $title = 'Personal';

    protected static ?int $navigationSort = 2;

    public static function descripcion(): string
    {
        return 'lista de todas las personas registradas, con su área, cargo y situación.';
    }

    public static function queHacer(): string
    {
        return 'use los filtros para quedarse con lo que necesita y pulse «Descargar CSV».';
    }

    public static function tablas(): array
    {
        return ['personal' => PersonalTabla::class];
    }
}
