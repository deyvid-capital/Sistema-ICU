<?php

namespace CapitalSafi\Breezy\Tests\Feature;

use CapitalSafi\Breezy\BreezyPlugin;
use CapitalSafi\Breezy\Tests\TestCase;
use Filament\Panel;
use PHPUnit\Framework\Attributes\Test;

class InitializationTest extends TestCase
{
    #[Test]
    public function plugin_registers_and_boots_without_throwing(): void
    {
        $plugin = app(BreezyPlugin::class);
        $panel = Panel::make()->id('test');

        $plugin->register($panel);
        $plugin->boot($panel);

        $this->assertSame('filament-breezy', $plugin->getId());
    }
}
