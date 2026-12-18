<?php

namespace CapitalSafi\Breezy\Tests\Fixtures;

use CapitalSafi\Breezy\BreezyPlugin;
use Filament\Panel;
use Filament\PanelProvider;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->plugin(BreezyPlugin::make()->myProfile());
    }
}
