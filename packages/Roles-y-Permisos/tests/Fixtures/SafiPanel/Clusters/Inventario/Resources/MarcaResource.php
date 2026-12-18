<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Inventario\Resources;

use CapitalSafi\Shield\Tests\Fixtures\Models\User;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Inventario\InventarioCluster;
use Filament\Resources\Resource;
use UnitEnum;

class MarcaResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $cluster = InventarioCluster::class;

    protected static ?string $navigationLabel = 'Marcas';

    protected static string | UnitEnum | null $navigationGroup = 'Catálogos';
}
