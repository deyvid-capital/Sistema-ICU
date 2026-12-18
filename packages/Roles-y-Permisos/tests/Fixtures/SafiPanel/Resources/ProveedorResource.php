<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Resources;

use CapitalSafi\Shield\Tests\Fixtures\Models\User;
use Filament\Resources\Resource;
use UnitEnum;

class ProveedorResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'Proveedores';

    protected static string | UnitEnum | null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 5;
}
