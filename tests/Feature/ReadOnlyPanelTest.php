<?php

namespace CapitalSafi\Apariencia\Tests\Feature;

use CapitalSafi\Apariencia\AparienciaPlugin;
use CapitalSafi\Apariencia\Support\StudioBrand;
use CapitalSafi\Apariencia\Tests\TestCase;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Support\Facades\Storage;

class ReadOnlyPanelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
    }

    public function test_read_only_panel_inherits_brand_without_editor_routes(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('apariencia/marca/logo-claro.webp', 'webp');
        $this->setStudio([
            'logo_light' => 'apariencia/marca/logo-claro.webp',
            'primary' => '#008A83',
        ]);
        StudioBrand::flush();

        $panel = Panel::make()
            ->id('guia-test')
            ->path('guia-test')
            ->login(false)
            ->brandLogo('/images/fallback-guia.png')
            ->plugin(
                AparienciaPlugin::make()
                    ->settingsPage(false)
                    ->personalAppearance(false),
            );

        Filament::registerPanel($panel);
        Filament::setCurrentPanel($panel);
        $panel->register();
        $panel->boot();

        $this->assertStringContainsString('logo-claro.webp', (string) $panel->getBrandLogo());
        $this->assertFalse($panel->hasPlugin('apariencia') && $panel->getPlugin('apariencia')->hasSettingsPage());
        $this->assertFalse($panel->getPlugin('apariencia')->hasPersonalAppearance());

        // Sin páginas de editor registradas en este panel.
        $paths = collect($panel->getPages())->map(fn (string $page) => $page)->implode(' ');
        $this->assertStringNotContainsString('ManageAppearance', $paths);
        $this->assertStringNotContainsString('MyAppearance', $paths);
    }
}
