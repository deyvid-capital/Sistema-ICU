<?php

namespace CapitalSafi\Apariencia\Support;

use Filament\Enums\ThemeMode;
use Filament\Support\Colors\Color;
use Illuminate\Support\Facades\Storage;

/**
 * Single place that turns stored settings into safe, validated theme values.
 * Every getter falls back to the config defaults when a value is missing or
 * invalid, and never throws (so artisan works before the settings exist).
 */
class StudioTheme
{
    public const HEX_PATTERN = '/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/';

    public const SEMANTIC_COLORS = ['primary', 'success', 'warning', 'danger', 'info'];

    public const GRAY_SHADES = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];

    public static function value(string $key): mixed
    {
        return StudioPreferences::make()->value($key) ?? static::default($key);
    }

    public static function default(string $key): mixed
    {
        return config("apariencia.defaults.{$key}");
    }

    public static function isHex(mixed $value): bool
    {
        return is_string($value) && preg_match(self::HEX_PATTERN, $value) === 1;
    }

    public static function color(string $key): string
    {
        $value = static::value($key);

        return static::isHex($value) ? $value : static::default($key);
    }

    /**
     * @return array<int, string>
     */
    public static function grayPalette(bool $dark = false): array
    {
        $stored = static::value($dark ? 'dark_gray_palette' : 'gray_palette');
        $defaults = static::default($dark ? 'dark_gray_palette' : 'gray_palette');

        return collect(self::GRAY_SHADES)
            ->mapWithKeys(fn (int $shade) => [
                $shade => static::isHex($stored[$shade] ?? null) ? $stored[$shade] : $defaults[$shade],
            ])
            ->all();
    }

    /**
     * @return array{background: string, surface: string, input: string, border: string}
     */
    public static function surfaces(bool $dark = false): array
    {
        $prefix = $dark ? 'dark_' : '';

        return [
            'background' => static::color("{$prefix}background"),
            'surface' => static::color("{$prefix}surface"),
            'input' => static::color("{$prefix}input"),
            'border' => static::color("{$prefix}border"),
        ];
    }

    public static function latinFont(): string
    {
        return static::option('font_latin', 'fonts.latin');
    }

    public static function fontFor(?string $locale = null): string
    {
        return static::latinFont();
    }

    /**
     * Fuentes incluidas en el paquete (Lato): se sirven embebidas y nunca se
     * piden a Google Fonts.
     */
    public static function isLocalFont(?string $family = null): bool
    {
        return in_array($family ?? static::fontFor(), config('apariencia.local_fonts', []), true);
    }

    public static function fontStack(?string $locale = null): string
    {
        return collect([static::fontFor($locale)])
            ->map(fn (string $font) => "'{$font}'")
            ->push('ui-sans-serif', 'system-ui', 'sans-serif')
            ->implode(', ');
    }

    public static function rootFontSize(): string
    {
        return config('apariencia.font_sizes.'.static::option('font_size', 'font_sizes').'.size');
    }

    public static function spacing(): string
    {
        return config('apariencia.densities.'.static::option('density', 'densities').'.spacing');
    }

    /**
     * @return array{sm: string, md: string, lg: string, xl: string}
     */
    public static function radii(): array
    {
        $radius = config('apariencia.radii.'.static::option('radius', 'radii'));

        return collect($radius)->only(['sm', 'md', 'lg', 'xl'])->all();
    }

    public static function darkMode(): string
    {
        return static::option('dark_mode', 'dark_modes');
    }

    public static function hasDarkMode(): bool
    {
        return static::darkMode() !== 'light';
    }

    public static function isDarkModeForced(): bool
    {
        return static::darkMode() === 'dark';
    }

    public static function defaultThemeMode(): ThemeMode
    {
        return match (static::option('default_theme_mode', 'default_theme_modes')) {
            'light' => ThemeMode::Light,
            'dark' => ThemeMode::Dark,
            default => ThemeMode::System,
        };
    }

    public static function hasTopbar(): bool
    {
        return filter_var(static::value('topbar'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            ?? (bool) static::default('topbar');
    }

    /**
     * Alto del logo en CSS: entre 1 y 6 `rem`/`em`, o entre 16 y 96 `px`.
     */
    public static function isValidLogoHeight(mixed $value): bool
    {
        if (! is_string($value) || preg_match('/^(\d+(?:\.\d+)?)(rem|em|px)$/', $value, $match) !== 1) {
            return false;
        }

        [$min, $max] = $match[2] === 'px' ? [16, 96] : [1, 6];

        return (float) $match[1] >= $min && (float) $match[1] <= $max;
    }

    /**
     * @deprecated Usa StudioBrand::logoPlateActive().
     */
    public static function logoPlate(): bool
    {
        return StudioBrand::logoPlateActive();
    }

    public static function faviconUrl(): ?string
    {
        return StudioBrand::faviconUrl();
    }

    /**
     * Color de los íconos o del ítem activo del sidebar para un modo; null
     * significa "automático" (sigue al gris y al primario del tema).
     */
    public static function sidebarColor(string $key, bool $dark = false): ?string
    {
        $value = static::value(($dark ? 'dark_' : '').$key);

        return static::isHex($value) ? $value : null;
    }

    public static function skin(bool $dark = false): string
    {
        return static::option($dark ? 'dark_skin' : 'skin', 'skins');
    }

    public static function sidebarStyle(): string
    {
        return static::option('sidebar_style', 'sidebar_styles');
    }

    public static function isSidebarCollapsible(): bool
    {
        return static::sidebarStyle() === 'collapsible';
    }

    public static function backdrop(bool $dark = false): string
    {
        $backdrop = static::option($dark ? 'dark_backdrop' : 'backdrop', 'backdrops');

        // An image backdrop without an image falls back to the plain color.
        return $backdrop === 'image' && ! static::backdropImageUrl($dark) ? 'none' : $backdrop;
    }

    public static function backdropImageUrl(bool $dark = false): ?string
    {
        $path = static::value($dark ? 'dark_backdrop_image' : 'backdrop_image');

        if (! is_string($path) || $path === '') {
            return null;
        }

        return rescue(fn () => Storage::disk(config('apariencia.backdrop_disk'))->url($path), null, false);
    }

    /**
     * A quoted CSS url() that cannot break out of the string or the <style> tag.
     */
    public static function cssUrl(string $url): string
    {
        $safe = str_replace(['\\', '"', "\n", "\r", '<', '>'], ['%5C', '%22', '', '', '%3C', '%3E'], $url);

        return "url(\"{$safe}\")";
    }

    /**
     * Drop or clamp invalid values before saving. Hidden form fields are saved
     * but not validated, so this is the last line of defense on write.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function sanitizeValues(array $values): array
    {
        $options = [
            'skin' => 'skins', 'dark_skin' => 'skins', 'dark_backdrop' => 'backdrops', 'sidebar_style' => 'sidebar_styles', 'backdrop' => 'backdrops',
            'font_size' => 'font_sizes', 'density' => 'densities', 'radius' => 'radii',
            'dark_mode' => 'dark_modes', 'default_theme_mode' => 'default_theme_modes',
            'font_latin' => 'fonts.latin', 'theme' => 'themes',
        ];

        $clean = [];

        foreach ($values as $key => $value) {
            // Campos con opciones de un enum (p. ej. la placa del logo) entregan
            // la instancia, no el texto que se guarda.
            if ($value instanceof \BackedEnum) {
                $value = $value->value;
            }

            $default = config("apariencia.defaults.{$key}");

            // Claves eliminadas (perfiles / preferencias antiguas): se ignoran.
            if ($default === null && ! array_key_exists($key, config('apariencia.defaults', []))) {
                continue;
            }

            if (isset($options[$key])) {
                if ($value === null && $key === 'theme') {
                    $clean[$key] = null;
                } elseif (in_array($value, array_keys(config("apariencia.{$options[$key]}", [])), true)) {
                    $clean[$key] = $value;
                }
            } elseif (in_array($key, ['gray_palette', 'dark_gray_palette'], true)) {
                if (is_array($value)) {
                    $clean[$key] = collect(self::GRAY_SHADES)
                        ->mapWithKeys(fn (int $shade) => [$shade => static::isHex($value[$shade] ?? null) ? $value[$shade] : $default[$shade]])
                        ->all();
                }
            } elseif (in_array($key, ['topbar', 'allow_personal'], true)) {
                $boolean = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

                if ($boolean !== null) {
                    $clean[$key] = $boolean;
                }
            } elseif ($key === 'logo_plate') {
                if (in_array($value, ['auto', 'always', 'never'], true)) {
                    $clean[$key] = $value;
                } elseif (is_bool($value) || $value === 0 || $value === 1 || $value === '0' || $value === '1') {
                    $clean[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'auto' : 'never';
                }
            } elseif ($key === 'logo_height') {
                if (static::isValidLogoHeight($value)) {
                    $clean[$key] = $value;
                }
            } elseif (in_array($key, ['sidebar_icon_color', 'dark_sidebar_icon_color', 'sidebar_active_color', 'dark_sidebar_active_color'], true)) {
                // Opcionales: vacío = automático; cualquier otro valor debe ser hexadecimal.
                if (blank($value)) {
                    $clean[$key] = null;
                } elseif (static::isHex($value)) {
                    $clean[$key] = $value;
                }
            } elseif (in_array($key, StudioAssets::KEYS, true)) {
                $clean[$key] = StudioAssets::cleanPath($key, $value);
            } elseif (is_string($default) && str_starts_with($default, '#')) {
                if (static::isHex($value)) {
                    $clean[$key] = $value;
                }
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    /**
     * Valores planos (claro + oscuro) de un tema SAFI, fusionados con theme_base.
     *
     * @return array<string, mixed>
     */
    public static function themeValues(string $themeKey): array
    {
        $theme = config("apariencia.themes.{$themeKey}");

        if (! is_array($theme)) {
            $themeKey = 'safi';
            $theme = config('apariencia.themes.safi', []);
        }

        $values = ['theme' => $themeKey];

        foreach (['light' => '', 'dark' => 'dark_'] as $mode => $prefix) {
            $merged = [
                ...config("apariencia.theme_base.{$mode}", []),
                ...($theme[$mode] ?? []),
            ];

            foreach ($merged as $key => $value) {
                if ($key === 'gray') {
                    $values[$prefix === 'dark_' ? 'dark_gray_palette' : 'gray_palette'] = $value;

                    continue;
                }

                $values[$prefix.$key] = $value;
            }
        }

        return $values;
    }

    /**
     * The primary color scale (50–950) for the dark theme, in Filament's format.
     *
     * @return array<int, string>
     */
    public static function darkPrimaryPalette(): array
    {
        return static::darkColorPalette('primary');
    }

    public static function darkColorPalette(string $color): array
    {
        return rescue(fn () => Color::generatePalette(static::color('dark_'.$color)), [], false);
    }

    public static function googleFontsUrl(string $family): string
    {
        return 'https://fonts.googleapis.com/css2?family='.str_replace(' ', '+', $family).':wght@300;400;500;600;700&display=swap';
    }

    /**
     * A stored value that must be one of the keys of a config list.
     */
    protected static function option(string $key, string $configList): string
    {
        $value = static::value($key);
        $allowed = array_keys(config("apariencia.{$configList}", []));

        return in_array($value, $allowed, true) ? $value : static::default($key);
    }
}
