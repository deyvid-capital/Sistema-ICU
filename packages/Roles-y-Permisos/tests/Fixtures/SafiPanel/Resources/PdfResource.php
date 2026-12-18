<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Resources;

use CapitalSafi\Shield\Tests\Fixtures\Models\User;
use Filament\Resources\Resource;

class PdfResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'PDF de equipos';

    protected static bool $shouldRegisterNavigation = false;
}
