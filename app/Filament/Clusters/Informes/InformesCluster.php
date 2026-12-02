<?php

namespace App\Filament\Clusters\Informes;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Support\Icons\Heroicon;

/**
 * Centro de Informes: consultas de solo lectura y descargas para auditoría.
 * Ver Docs/Centro-de-Informes.
 */
class InformesCluster extends Cluster
{
    protected static ?string $slug = 'informes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartBar;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    protected static ?string $navigationLabel = 'Centro de Informes';

    protected static ?string $clusterBreadcrumb = 'Centro de Informes';

    protected static ?int $navigationSort = 7;
}
