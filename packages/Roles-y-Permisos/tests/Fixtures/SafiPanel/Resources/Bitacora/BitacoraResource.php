<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Resources\Bitacora;

use CapitalSafi\Shield\Tests\Fixtures\Models\User;
use Filament\Resources\Resource;

class BitacoraResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'Bitácora';

    protected static bool $shouldRegisterNavigation = false;

    public static function getPages(): array
    {
        return [
            'index' => ListBitacoras::route('/'),
        ];
    }
}
