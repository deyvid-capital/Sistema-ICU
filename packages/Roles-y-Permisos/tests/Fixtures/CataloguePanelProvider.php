<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures;

use CapitalSafi\Shield\Tests\Fixtures\Pages\Reports;
use CapitalSafi\Shield\Tests\Fixtures\Resources\ArticleResource;
use CapitalSafi\Shield\Tests\Fixtures\Widgets\RevenueChart;
use Filament\Panel;
use Filament\PanelProvider;

class CataloguePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('catalogue')
            ->path('catalogue')
            ->resources([ArticleResource::class])
            ->pages([Reports::class])
            ->widgets([RevenueChart::class]);
    }
}
