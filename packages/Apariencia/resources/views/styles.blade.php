@php
    use CapitalSafi\Apariencia\Support\StudioBrand;
    use CapitalSafi\Apariencia\Support\StudioTheme;

    $light = StudioTheme::surfaces();
    $dark = StudioTheme::surfaces(dark: true);
    $radii = StudioTheme::radii();
    $sidebarColors = [
        'light' => ['icon' => StudioTheme::sidebarColor('sidebar_icon_color'), 'active' => StudioTheme::sidebarColor('sidebar_active_color')],
        'dark' => ['icon' => StudioTheme::sidebarColor('sidebar_icon_color', dark: true), 'active' => StudioTheme::sidebarColor('sidebar_active_color', dark: true)],
    ];
    $backdropImage = StudioTheme::backdropImageUrl();
    $darkBackdropImage = StudioTheme::backdropImageUrl(dark: true);
    $touchIcon = StudioBrand::touchIconUrl();
@endphp

@if ($touchIcon)
    <link rel="apple-touch-icon" href="{{ $touchIcon }}">
@endif

{{-- Set before first paint so the skin never flashes. --}}
<script>
    (() => {
        const html = document.documentElement;
        const looks = {
            light: { skin: @js(StudioTheme::skin()), backdrop: @js(StudioTheme::backdrop()) },
            dark: { skin: @js(StudioTheme::skin(dark: true)), backdrop: @js(StudioTheme::backdrop(dark: true)) },
        };
        const applyMode = () => {
            const look = looks[html.classList.contains('dark') ? 'dark' : 'light'];
            html.dataset.studioSkin = look.skin;
            html.dataset.studioBackdrop = look.backdrop;
        };
        html.dataset.studioSidebar = @js(StudioTheme::sidebarStyle());
        html.dataset.studioLogoPlate = @js(StudioBrand::logoPlateActive() ? '1' : '0');
        applyMode();
        new MutationObserver(applyMode).observe(html, { attributes: true, attributeFilter: ['class'] });
        document.addEventListener('DOMContentLoaded', applyMode, { once: true });
    })();
</script>

<style id="apariencia-styles">
    :root {
        --studio-text-color: {{ StudioTheme::color('text_color') }};
        --studio-muted-text-color: {{ StudioTheme::color('muted_text_color') }};
        --studio-background: {{ $light['background'] }};
        --studio-surface: {{ $light['surface'] }};
        --studio-input: {{ $light['input'] }};
        --studio-border: {{ $light['border'] }};
        --studio-font-family: {!! StudioTheme::fontStack() !!};
        --studio-font-size: {{ StudioTheme::rootFontSize() }};
        --spacing: {{ StudioTheme::spacing() }};
        --radius-sm: {{ $radii['sm'] }};
        --radius-md: {{ $radii['md'] }};
        --radius-lg: {{ $radii['lg'] }};
        --radius-xl: {{ $radii['xl'] }};
        @if ($backdropImage)
            --studio-backdrop-image: {!! StudioTheme::cssUrl($backdropImage) !!};
        @endif
    }

    :root.dark {
        --studio-text-color: {{ StudioTheme::color('dark_text_color') }};
        --studio-muted-text-color: {{ StudioTheme::color('dark_muted_text_color') }};
        --studio-background: {{ $dark['background'] }};
        --studio-surface: {{ $dark['surface'] }};
        --studio-input: {{ $dark['input'] }};
        --studio-border: {{ $dark['border'] }};
        --studio-backdrop-image: {!! $darkBackdropImage ? StudioTheme::cssUrl($darkBackdropImage) : 'none' !!};
        @foreach (StudioTheme::grayPalette(dark: true) as $shade => $value)
            --gray-{{ $shade }}: {{ $value }};
        @endforeach
        @foreach (StudioTheme::SEMANTIC_COLORS as $name)
            @foreach (StudioTheme::darkColorPalette($name) as $shade => $value)
                --{{ $name }}-{{ $shade }}: {{ $value }};
            @endforeach
        @endforeach
    }

    html {
        font-size: var(--studio-font-size);
    }

    html,
    body,
    .fi-body {
        font-family: var(--studio-font-family);
    }

    /* Filament draws card/input borders as rings, so --tw-ring-color is the border. */
    .fi-body {
        background-color: var(--studio-background);
    }

    .fi-section:not(.fi-section-not-contained):not(.fi-aside):not(.fi-secondary),
    .fi-ta-ctn,
    .fi-wi-stats-overview-stat,
    .fi-modal-window,
    .fi-simple-main,
    .fi-dropdown-panel {
        background-color: var(--studio-surface);
        --tw-ring-color: var(--studio-border);
    }

    .fi-input-wrp:not(.fi-disabled) {
        background-color: var(--studio-input);
    }

    /*
     * Colores del sidebar elegidos en "Marca y barras". Solo se emiten si hay
     * un color definido; si no, manda el skin. El prefijo html[data-studio-skin]
     * body les da prioridad sobre las reglas de cada skin.
     */
    @foreach (['light' => 'html:not(.dark)', 'dark' => 'html.dark'] as $mode => $root)
        @if ($sidebarColors[$mode]['icon'])
            {{ $root }}[data-studio-skin] body .fi-sidebar .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn > .fi-icon,
            {{ $root }}[data-studio-skin] body .fi-sidebar .fi-sidebar-group-btn > .fi-icon {
                color: {{ $sidebarColors[$mode]['icon'] }};
            }
        @endif

        @if ($sidebarColors[$mode]['active'])
            {{ $root }}[data-studio-skin] body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
                background-color: color-mix(in oklab, {{ $sidebarColors[$mode]['active'] }} 14%, transparent);
            }

            {{ $root }}[data-studio-skin] body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-icon,
            {{ $root }}[data-studio-skin] body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-label {
                color: {{ $sidebarColors[$mode]['active'] }};
            }
        @endif
    @endforeach

    /* Leave focus and validation rings to Filament. */
    .fi-input-wrp:not(.fi-disabled):not(.fi-invalid):not(:focus-within) {
        --tw-ring-color: var(--studio-border);
    }
</style>
