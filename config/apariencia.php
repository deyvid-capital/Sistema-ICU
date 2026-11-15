<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dashboard Theme Presets
    |--------------------------------------------------------------------------
    |
    | Predefined visual design systems for the Filament panel. Dark surfaces
    | are derived from each theme's gray scale (950, 900, 900, 800).
    |
    */

    'themes' => [
        'capital_safi' => [
            'label' => 'Capital SAFI',
            'primary' => '#003973',
            'success' => '#13A538',
            'warning' => '#D97706',
            'danger' => '#E11D48',
            'info' => '#0081C1',
            'background' => '#F8FAFC',
            'surface' => '#FFFFFF',
            'input' => '#FFFFFF',
            'border' => '#E2E8F0',
            'gray' => [
                50 => '#F8FAFC',
                100 => '#F1F5F9',
                200 => '#E2E8F0',
                300 => '#CBD5E1',
                400 => '#94A3B8',
                500 => '#64748B',
                600 => '#475569',
                700 => '#334155',
                800 => '#1E293B',
                900 => '#0F172A',
                950 => '#020617',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fonts
    |--------------------------------------------------------------------------
    |
    | Font families available in the editor. Lato is embedded; the rest load
    | from Google Fonts when chosen.
    |
    */

    'fonts' => [
        // Lato se sirve desde el propio paquete (ver local_fonts); el resto se
        // descarga de Google Fonts, así que requiere internet y CSP que lo permita.
        'latin' => [
            'Lato' => 'Lato (local, sin internet)',
            'Inter' => 'Inter',
            'Geist' => 'Geist',
            'Plus Jakarta Sans' => 'Plus Jakarta Sans',
            'Manrope' => 'Manrope',
            'DM Sans' => 'DM Sans',
            'Figtree' => 'Figtree',
            'Outfit' => 'Outfit',
            'Poppins' => 'Poppins',
            'Lexend' => 'Lexend',
            'Nunito Sans' => 'Nunito Sans',
            'Roboto' => 'Roboto',
            'Open Sans' => 'Open Sans',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Font Sizes
    |--------------------------------------------------------------------------
    |
    | Applied as the root (html) font size. Filament sizes everything in rem,
    | so the whole interface scales together.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Fuentes locales
    |--------------------------------------------------------------------------
    |
    | Familias que el paquete incluye embebidas (resources/dist/apariencia-fonts.css)
    | y que por tanto no se piden a Google Fonts.
    |
    */

    'local_fonts' => ['Lato'],

    'font_sizes' => [
        'sm' => ['label' => 'Small / Compact', 'size' => '93.75%'],
        'md' => ['label' => 'Medium / Standard', 'size' => '100%'],
        'lg' => ['label' => 'Large / Enhanced Readability', 'size' => '106.25%'],
        'xl' => ['label' => 'Extra Large / High Accessibility', 'size' => '112.5%'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Density & Corner Radius
    |--------------------------------------------------------------------------
    |
    | Density overrides Tailwind's --spacing variable; radius overrides the
    | --radius-* variables used by Filament's compiled theme.
    |
    */

    'densities' => [
        'compact' => ['label' => 'Compact', 'spacing' => '0.225rem'],
        'comfortable' => ['label' => 'Comfortable', 'spacing' => '0.25rem'],
        'spacious' => ['label' => 'Spacious', 'spacing' => '0.275rem'],
    ],

    'radii' => [
        'none' => ['label' => 'Square', 'sm' => '0', 'md' => '0', 'lg' => '0', 'xl' => '0'],
        'sm' => ['label' => 'Subtle', 'sm' => '0.125rem', 'md' => '0.1875rem', 'lg' => '0.25rem', 'xl' => '0.375rem'],
        'md' => ['label' => 'Standard', 'sm' => '0.25rem', 'md' => '0.375rem', 'lg' => '0.5rem', 'xl' => '0.75rem'],
        'lg' => ['label' => 'Rounded', 'sm' => '0.375rem', 'md' => '0.5625rem', 'lg' => '0.75rem', 'xl' => '1.125rem'],
        'xl' => ['label' => 'Extra Rounded', 'sm' => '0.5rem', 'md' => '0.75rem', 'lg' => '1rem', 'xl' => '1.5rem'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Dark Mode
    |--------------------------------------------------------------------------
    */

    'dark_modes' => [
        'toggle' => 'Let users switch',
        'light' => 'Light only',
        'dark' => 'Dark only',
    ],

    'default_theme_modes' => [
        'system' => 'Follow system',
        'light' => 'Light',
        'dark' => 'Dark',
    ],

    /*
    |--------------------------------------------------------------------------
    | Skins, Sidebar & Backdrop
    |--------------------------------------------------------------------------
    |
    | Skins are pre-built styles in resources/dist/apariencia.css, scoped
    | under html[data-studio-skin]. They switch at runtime without a rebuild.
    |
    */

    'skins' => [
        'classic' => 'Classic',
        'soft' => 'Soft',
    ],

    'sidebar_styles' => [
        'classic' => 'Classic',
        'collapsible' => 'Collapsible to icons',
    ],

    'backdrops' => [
        'none' => 'Plain color',
        'image' => 'Image',
    ],

    // Disk and folder for uploaded backdrop images.
    'backdrop_disk' => 'public',

    'backdrop_directory' => 'apariencia/fondos',

    /*
    |--------------------------------------------------------------------------
    | Marca: favicon
    |--------------------------------------------------------------------------
    |
    | Al reemplazar o quitar el favicon (o una imagen de fondo) el archivo
    | anterior se borra del disco, salvo que lo siga usando otro ajuste, un
    | perfil guardado o la apariencia personal de algún usuario.
    |
    */

    'brand_disk' => 'public',

    'brand_directory' => 'apariencia/marca',

    'favicon' => [
        'max_kb' => 512,
        'mime_types' => ['image/png', 'image/x-icon', 'image/vnd.microsoft.icon', 'image/svg+xml'],
    ],

    'backdrop_image' => [
        'max_kb' => 4096,
    ],

    'ranges' => [
    ],

    /*
    |--------------------------------------------------------------------------
    | Personal Appearance
    |--------------------------------------------------------------------------
    |
    | The admin's settings are everyone's default. When allow_personal is true,
    | users can override these keys on the "My appearance" page.
    |
    */

    'user_keys' => [
        'skin', 'font_size',
        'text_color', 'muted_text_color', 'dark_text_color', 'dark_muted_text_color',
        'primary', 'background', 'surface', 'input', 'border',
        'dark_primary', 'dark_background', 'dark_surface', 'dark_input', 'dark_border',
        'backdrop', 'dark_skin', 'dark_backdrop',
    ],

    // The colors that are set separately for each theme mode.
    'theme_keys' => [
        'light' => ['sidebar_icon_color', 'sidebar_active_color', 'text_color', 'muted_text_color', 'skin', 'backdrop', 'backdrop_image', 'preset', 'success', 'warning', 'danger', 'info', 'gray_palette', 'primary', 'background', 'surface', 'input', 'border'],
        'dark' => ['dark_sidebar_icon_color', 'dark_sidebar_active_color', 'dark_text_color', 'dark_muted_text_color', 'dark_skin', 'dark_backdrop', 'dark_backdrop_image', 'dark_preset', 'dark_success', 'dark_warning', 'dark_danger', 'dark_info', 'dark_gray_palette', 'dark_primary', 'dark_background', 'dark_surface', 'dark_input', 'dark_border'],
    ],

    'profiles' => [
        'max_per_user' => 20,
        'name_max_length' => 40,
    ],

    /*
    |--------------------------------------------------------------------------
    | Defaults
    |--------------------------------------------------------------------------
    |
    | Used by the settings migration and as the fallback for any missing or
    | invalid stored value.
    |
    */

    'defaults' => [
        'text_color' => '#020617',
        'muted_text_color' => '#64748B',
        'dark_text_color' => '#FFFFFF',
        'dark_muted_text_color' => '#94A3B8',
        'preset' => 'capital_safi',
        'primary' => '#003973',
        'success' => '#13A538',
        'warning' => '#D97706',
        'danger' => '#E11D48',
        'info' => '#0081C1',
        'gray_palette' => [
            50 => '#F8FAFC',
            100 => '#F1F5F9',
            200 => '#E2E8F0',
            300 => '#CBD5E1',
            400 => '#94A3B8',
            500 => '#64748B',
            600 => '#475569',
            700 => '#334155',
            800 => '#1E293B',
            900 => '#0F172A',
            950 => '#020617',
        ],
        'background' => '#F8FAFC',
        'surface' => '#FFFFFF',
        'input' => '#FFFFFF',
        'border' => '#E2E8F0',
        'dark_background' => '#020617',
        'dark_surface' => '#0F172A',
        'dark_input' => '#0F172A',
        'dark_border' => '#1E293B',
        'font_latin' => 'Lato',
        'font_size' => 'md',
        'density' => 'comfortable',
        'radius' => 'md',
        'dark_mode' => 'toggle',
        'default_theme_mode' => 'system',
        'skin' => 'classic',
        'sidebar_style' => 'classic',
        'backdrop' => 'none',
        'backdrop_image' => null,
        'dark_primary' => '#003973',
        'allow_personal' => true,
        'dark_skin' => 'classic',
        'dark_backdrop' => 'none',
        'dark_backdrop_image' => null,
        'dark_preset' => 'capital_safi',
        'dark_success' => '#13A538',
        'dark_warning' => '#D97706',
        'dark_danger' => '#E11D48',
        'dark_info' => '#0081C1',
        'dark_gray_palette' => [
            50 => '#F8FAFC',
            100 => '#F1F5F9',
            200 => '#E2E8F0',
            300 => '#CBD5E1',
            400 => '#94A3B8',
            500 => '#64748B',
            600 => '#475569',
            700 => '#334155',
            800 => '#1E293B',
            900 => '#0F172A',
            950 => '#020617',
        ],

        // Capital SAFI: barra superior, favicon y colores del sidebar. Los
        // colores del sidebar en null siguen a los del tema (gris y primario).
        'topbar' => false,
        'favicon' => null,
        'sidebar_icon_color' => null,
        'dark_sidebar_icon_color' => null,
        'sidebar_active_color' => null,
        'dark_sidebar_active_color' => null,
    ],

];
