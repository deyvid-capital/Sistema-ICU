<?php

namespace CapitalSafi\Apariencia\Settings;

use Spatie\LaravelSettings\Settings;

class StudioSettings extends Settings
{
    public ?string $theme = null;

    // Semantic colors
    public string $primary;

    public string $text_color;

    public string $muted_text_color;

    public string $dark_text_color;

    public string $dark_muted_text_color;

    public string $success;

    public string $warning;

    public string $danger;

    public string $info;

    // Neutral scale (50–950)
    public array $gray_palette = [];

    // Light surfaces
    public string $background;

    public string $surface;

    public string $input;

    public string $border;

    // Dark surfaces
    public string $dark_background;

    public string $dark_surface;

    public string $dark_input;

    public string $dark_border;

    // Typography
    public string $font_latin;

    public string $font_size;

    // Layout
    public string $density;

    public string $radius;

    // Dark mode
    public string $dark_mode;

    public string $default_theme_mode;

    // Skins
    public string $skin;

    public string $sidebar_style;

    public string $backdrop;

    public ?string $backdrop_image = null;

    // Per-theme values (the light theme uses the plain keys above)
    public string $dark_primary;

    // Allow users to open "My appearance"
    public bool $allow_personal = true;

    public string $dark_skin;

    public string $dark_backdrop;

    public ?string $dark_backdrop_image = null;

    public string $dark_success;

    public string $dark_warning;

    public string $dark_danger;

    public string $dark_info;

    public array $dark_gray_palette = [];

    // Capital SAFI: barra superior, marca y colores del sidebar
    public bool $topbar = false;

    public ?string $logo_light = null;

    public ?string $logo_dark = null;

    public ?string $logo_height = '2.5rem';

    /** @var string auto|always|never */
    public string $logo_plate = 'auto';

    public ?string $favicon = null;

    public ?string $favicon_touch = null;

    public ?string $sidebar_icon_color = null;

    public ?string $dark_sidebar_icon_color = null;

    public ?string $sidebar_active_color = null;

    public ?string $dark_sidebar_active_color = null;

    public static function group(): string
    {
        return 'studio';
    }

    /**
     * The fields edited by the appearance form, in storage order.
     *
     * @return array<int, string>
     */
    public static function fields(): array
    {
        return array_keys(config('apariencia.defaults', []));
    }
}
