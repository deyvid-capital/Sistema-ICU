<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Pages;

use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Widgets\ResumenWidget;
use Filament\Pages\Dashboard;

class Escritorio extends Dashboard
{
    protected static ?string $navigationLabel = 'Inicio';

    public function getWidgets(): array
    {
        return [ResumenWidget::class];
    }
}
