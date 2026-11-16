<?php

namespace CapitalSafi\Apariencia\Tests\Fixtures;

use CapitalSafi\Apariencia\AparienciaPlugin;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider as BasePanelProvider;

class PanelProvider extends BasePanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('studio')->path('studio')->authGuard('studio')
            ->middleware(['web'])
            ->pages([Dashboard::class])
            ->favicon('/favicon-de-respaldo.ico')
            ->brandLogo('/images/logo-de-respaldo.png')
            ->brandLogoHeight('2.5rem')
            ->plugin(AparienciaPlugin::make()->canCustomize(
                fn (): bool => (bool) Filament::auth()->user()?->can_manage_studio,
            ));
    }
}
