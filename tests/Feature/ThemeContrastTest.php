<?php

namespace CapitalSafi\Apariencia\Tests\Feature;

use CapitalSafi\Apariencia\Support\StudioTheme;
use CapitalSafi\Apariencia\Tests\TestCase;
use Filament\Support\Colors\Color;
use PHPUnit\Framework\Attributes\DataProvider;

class ThemeContrastTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function themesAndModes(): array
    {
        $cases = [];
        // Sin config() aquí: el DataProvider corre antes del bootstrap de Laravel.
        $config = require dirname(__DIR__, 2).'/config/apariencia.php';

        foreach (array_keys($config['themes'] ?? []) as $theme) {
            foreach (['light', 'dark'] as $mode) {
                $cases["{$theme}-{$mode}"] = [$theme, $mode];
            }
        }

        return $cases;
    }

    #[DataProvider('themesAndModes')]
    public function test_theme_meets_wcag_aa_contrast(string $themeKey, string $mode): void
    {
        $values = StudioTheme::themeValues($themeKey);
        $prefix = $mode === 'dark' ? 'dark_' : '';

        $background = $values["{$prefix}background"];
        $surface = $values["{$prefix}surface"];
        $text = $values["{$prefix}text_color"];
        $muted = $values["{$prefix}muted_text_color"];
        $border = $values["{$prefix}border"];
        $primary = $values["{$prefix}primary"];
        $active = $values["{$prefix}sidebar_active_color"] ?? $primary;

        $this->assertGreaterThanOrEqual(4.5, $this->ratio($text, $surface), 'texto / tarjeta');
        $this->assertGreaterThanOrEqual(4.5, $this->ratio($text, $background), 'texto / fondo');
        $this->assertGreaterThanOrEqual(4.5, $this->ratio($muted, $surface), 'secundario / tarjeta');
        $this->assertGreaterThanOrEqual(4.5, $this->ratio($muted, $background), 'secundario / fondo');
        $this->assertGreaterThanOrEqual(3.0, $this->ratio($active, $background), 'ítem activo / fondo');
        $this->assertGreaterThanOrEqual(1.25, $this->ratio($border, $surface), 'borde / tarjeta');

        $palette = Color::generatePalette($primary);
        $tone700 = $palette[700] ?? $primary;
        $this->assertGreaterThanOrEqual(4.5, $this->ratio('#FFFFFF', $tone700), 'botón tono 700 / blanco');
    }

    public function test_applying_a_theme_fills_light_and_dark_together(): void
    {
        $values = StudioTheme::themeValues('turquesa');

        $this->assertSame('turquesa', $values['theme']);
        $this->assertSame('#008A83', $values['primary']);
        $this->assertSame('#48B9B2', $values['dark_primary']);
        $this->assertSame('#F4F7FA', $values['background']);
        $this->assertSame('#0B1620', $values['dark_background']);
    }

    protected function ratio(string $a, string $b): float
    {
        return Color::calculateContrastRatio($a, $b);
    }
}
