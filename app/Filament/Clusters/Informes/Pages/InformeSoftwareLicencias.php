<?php

namespace App\Filament\Clusters\Informes\Pages;

use App\Filament\Clusters\Informes\Concerns\EsPaginaDeInforme;
use App\Filament\Clusters\Informes\InformesCluster;
use App\Filament\Clusters\Informes\Tablas\ExcepcionesSoftwareTabla;
use App\Filament\Clusters\Informes\Tablas\LicenciasTabla;
use App\Filament\Clusters\Informes\Tablas\SoftwarePorPersonaTabla;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class InformeSoftwareLicencias extends Page
{
    use EsPaginaDeInforme;
    use HasPageShield;

    protected static ?string $cluster = InformesCluster::class;

    protected static ?string $slug = 'software-y-licencias';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static ?string $navigationLabel = 'Software y licencias';

    protected static ?string $title = 'Software y licencias';

    protected static ?int $navigationSort = 6;

    public static function descripcion(): string
    {
        return 'software instalado por persona, excepciones a la regla por cargo y licencias Microsoft 365.';
    }

    public static function queHacer(): string
    {
        return 'revise las excepciones pendientes y las licencias asignadas a personas de baja.';
    }

    public static function tablas(): array
    {
        return [
            'software' => SoftwarePorPersonaTabla::class,
            'excepciones' => ExcepcionesSoftwareTabla::class,
            'licencias' => LicenciasTabla::class,
        ];
    }
}
