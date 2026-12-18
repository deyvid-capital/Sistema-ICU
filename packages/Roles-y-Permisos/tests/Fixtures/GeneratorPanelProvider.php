<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures;

use CapitalSafi\Shield\Tests\Fixtures\Resources\AuthorResource;
use CapitalSafi\Shield\Tests\Fixtures\Resources\EditorResource;
use CapitalSafi\Shield\Tests\Fixtures\Resources\ItemResource;
use CapitalSafi\Shield\Tests\Fixtures\Resources\ReporterResource;
use Filament\Panel;
use Filament\PanelProvider;

class GeneratorPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('generator')
            ->path('generator')
            ->resources([
                AuthorResource::class,
                EditorResource::class,
                ItemResource::class,
                ReporterResource::class,
            ]);
    }
}
