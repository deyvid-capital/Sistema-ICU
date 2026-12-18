<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\Resources;

use App\Models\Reporter;
use Filament\Resources\Resource;

class ReporterResource extends Resource
{
    protected static ?string $model = Reporter::class;
}
