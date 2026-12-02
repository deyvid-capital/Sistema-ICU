<?php

namespace App\Filament\Clusters\Informes\Pages;

use App\Filament\Clusters\Informes\Concerns\EsPaginaDeInforme;
use App\Filament\Clusters\Informes\InformesCluster;
use App\Filament\Clusters\Informes\Tablas\MatrizPerfilesTabla;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Qué accesos y software corresponde a cada cargo. Reemplaza a la antigua
 * acción «Matriz de perfiles» del panel de usuarios del dashboard.
 */
class InformeMatrizPerfiles extends Page
{
    use EsPaginaDeInforme;
    use HasPageShield;

    protected static ?string $cluster = InformesCluster::class;

    protected static ?string $slug = 'matriz-de-perfiles';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?string $navigationLabel = 'Matriz de perfiles';

    protected static ?string $title = 'Matriz de perfiles';

    protected static ?int $navigationSort = 4;

    public static function descripcion(): string
    {
        return 'qué accesos y qué software corresponde a cada cargo, según lo que tienen hoy sus personas activas.';
    }

    public static function queHacer(): string
    {
        return 'pulse «Descargar Excel» para obtener la matriz completa.';
    }

    public static function tablas(): array
    {
        return ['matriz' => MatrizPerfilesTabla::class];
    }
}
