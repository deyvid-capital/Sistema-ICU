<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Ajustes;

use Filament\Clusters\Cluster;

class AjustesCluster extends Cluster
{
    protected static ?string $navigationLabel = 'Ajustes';

    protected static bool $shouldRegisterNavigation = false;
}
