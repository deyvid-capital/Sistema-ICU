<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Inventario;

use Filament\Clusters\Cluster;
use UnitEnum;

class InventarioCluster extends Cluster
{
    protected static ?string $navigationLabel = 'Inventario';

    protected static string | UnitEnum | null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 2;
}
