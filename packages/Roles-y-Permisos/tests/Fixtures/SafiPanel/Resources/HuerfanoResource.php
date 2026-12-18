<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Resources;

use CapitalSafi\Shield\Tests\Fixtures\Models\User;
use Filament\Resources\Resource;

class HuerfanoResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'Huérfanos';

    protected static bool $shouldRegisterNavigation = false;
}
