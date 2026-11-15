@php
    $statePath = $getStatePath();
    $lightImage = \CapitalSafi\Apariencia\Support\StudioTheme::backdropImageUrl();
    $darkImage = \CapitalSafi\Apariencia\Support\StudioTheme::backdropImageUrl(dark: true);

    $previewConfig = [
        'spacing' => collect(config('apariencia.densities'))->map(fn ($d) => $d['spacing'])->all(),
        'radii' => collect(config('apariencia.radii'))->map(fn ($r) => collect($r)->only(['sm', 'md', 'lg', 'xl'])->all())->all(),
        'fontSizes' => collect(config('apariencia.font_sizes'))->map(fn ($s) => $s['size'])->all(),
        'semantic' => \CapitalSafi\Apariencia\Support\StudioTheme::SEMANTIC_COLORS,
    ];

    $messages = [
        'lowContrast' => __('Text on cards may be hard to read (contrast :ratio:1, aim for at least 4.5:1).'),
        'lowContrastDark' => __('Text on dark cards may be hard to read (contrast :ratio:1, aim for at least 4.5:1).'),
    ];
@endphp

<div
    x-data="{
        config: @js($previewConfig),
        messages: @js($messages),
        warnings: [],
        images: { light: @js($lightImage ? \CapitalSafi\Apariencia\Support\StudioTheme::cssUrl($lightImage) : 'none'), dark: @js($darkImage ? \CapitalSafi\Apariencia\Support\StudioTheme::cssUrl($darkImage) : 'none') },
        hexPattern: /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/,
        // Share of the picked color per shade; light shades mix with white, dark ones with black.
        mixes: { 50: [10, 'white'], 100: [20, 'white'], 200: [35, 'white'], 300: [55, 'white'], 400: [78, 'white'], 500: [100, 'white'], 600: [85, 'black'], 700: [70, 'black'], 800: [56, 'black'], 900: [44, 'black'], 950: [30, 'black'] },

        init() {
            this.$watch('$wire.{{ $statePath }}', (state) => this.apply(state))

            this.modeObserver = new MutationObserver(() => this.apply(this.$wire.get('{{ $statePath }}')))
            this.modeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })

            this.warnings = this.checkWarnings(this.$wire.get('{{ $statePath }}'))
        },

        destroy() {
            this.modeObserver?.disconnect()
        },

        apply(state) {
            if (! state) return

            const html = document.documentElement
            const root = html.style
            const isDark = html.classList.contains('dark')
            const prefix = isDark ? 'dark_' : ''

            this.setColor(root, '--studio-text-color', state[prefix + 'text_color'])
            this.setColor(root, '--studio-muted-text-color', state[prefix + 'muted_text_color'])

            for (const key of ['background', 'surface', 'input', 'border']) {
                this.setColor(root, `--studio-${key}`, state[prefix + key])
            }

            for (const name of this.config.semantic) {
                const color = state[prefix + name]

                if (! this.hexPattern.test(color ?? '')) continue

                for (const [shade, [share, base]] of Object.entries(this.mixes)) {
                    root.setProperty(`--${name}-${shade}`, share === 100 ? color : `color-mix(in oklab, ${color} ${share}%, ${base})`)
                }
            }

            for (const [shade, hex] of Object.entries(state[prefix + 'gray_palette'] ?? {})) {
                this.setColor(root, `--gray-${shade}`, hex)
            }

            if (this.config.spacing[state.density]) root.setProperty('--spacing', this.config.spacing[state.density])
            if (this.config.fontSizes[state.font_size]) root.setProperty('--studio-font-size', this.config.fontSizes[state.font_size])

            for (const [size, value] of Object.entries(this.config.radii[state.radius] ?? {})) {
                root.setProperty(`--radius-${size}`, value)
            }

            const fonts = [state.font_latin].filter(Boolean)
            // Pages without font fields, like My appearance, keep the current fonts.
            if (fonts.length) {
                fonts.forEach((font) => this.loadFont(font))
                root.setProperty('--studio-font-family', [...fonts.map((font) => `'${font}'`), 'ui-sans-serif', 'system-ui', 'sans-serif'].join(', '))
            }

            // Skins. A collapsible sidebar is a server-side panel option, so it only changes after saving.
            if (state[prefix + 'skin']) html.dataset.studioSkin = state[prefix + 'skin']
            if (state.sidebar_style && state.sidebar_style !== 'collapsible') html.dataset.studioSidebar = state.sidebar_style

            // An image backdrop can only be previewed once an image has been saved.
            const image = this.images[isDark ? 'dark' : 'light']
            root.setProperty('--studio-backdrop-image', image)
            const backdrop = state[prefix + 'backdrop']
            if (backdrop) html.dataset.studioBackdrop = (backdrop === 'image' && image === 'none') ? 'none' : backdrop

            this.warnings = this.checkWarnings(state)
        },

        checkWarnings(state) {
            if (! state) return []

            const warnings = []
            const lightText = state.text_color ?? state.gray_palette?.[950] ?? '#0F2437'
            const lightRatio = this.contrast(lightText, state.surface ?? '#FFFFFF')
            if (lightRatio && lightRatio < 4.5 && state.dark_mode !== 'dark') {
                warnings.push(this.messages.lowContrast.replace(':ratio', lightRatio.toFixed(1)))
            }

            const darkRatio = this.contrast(state.dark_text_color ?? '#E8EEF3', state.dark_surface ?? '#122130')
            if (darkRatio && darkRatio < 4.5 && state.dark_mode !== 'light') {
                warnings.push(this.messages.lowContrastDark.replace(':ratio', darkRatio.toFixed(1)))
            }

            return warnings
        },

        rgb(hex) {
            if (! this.hexPattern.test(hex ?? '')) return null
            let h = hex.slice(1)
            if (h.length === 3) h = [...h].map((c) => c + c).join('')

            return [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16))
        },

        luminance(hex) {
            const channels = this.rgb(hex)
            if (! channels) return null

            const [r, g, b] = channels.map((c) => {
                c /= 255
                return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4
            })

            return 0.2126 * r + 0.7152 * g + 0.0722 * b
        },

        contrast(a, b) {
            const la = this.luminance(a), lb = this.luminance(b)
            if (la === null || lb === null) return null

            return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05)
        },

        setColor(root, property, value) {
            if (this.hexPattern.test(value ?? '')) root.setProperty(property, value)
        },

        loadFont(font) {
            // Las fuentes incluidas en el paquete (Lato) ya están cargadas.
            if (@js(config('apariencia.local_fonts', [])).includes(font)) return
            if (document.querySelector(`link[data-studio-font='${font}']`)) return

            const link = document.createElement('link')
            link.rel = 'stylesheet'
            link.dataset.studioFont = font
            link.href = `https://fonts.googleapis.com/css2?family=${font.replaceAll(' ', '+')}:wght@300;400;500;600;700&display=swap`
            document.head.appendChild(link)
        },
    }"
    class="fi-studio-preview"
>
    <div class="fi-studio-notice">
        <x-filament::icon icon="heroicon-o-eye" class="fi-studio-icon" />
        <span>
            {{ $this instanceof \CapitalSafi\Apariencia\Filament\Pages\MyAppearance
                ? __('Changes preview live on this page. Save to keep them for you.')
                : __('Changes preview live on this page. Save to apply them for everyone.') }}
        </span>
    </div>

    {{-- Keep changing diagnostics out of the form's flow: a contrast threshold can
         otherwise move the color picker underneath the pointer during a drag. --}}
    <details class="fi-studio-checks"
        x-bind:data-has-warnings="warnings.length > 0 ? 'true' : 'false'"
        x-on:click.outside="$el.open = false"
        x-on:keydown.escape.prevent.stop="$el.open = false">
        <summary>
            <span>{{ __('Preview checks') }}</span>
            <span class="fi-studio-checks-count" x-text="warnings.length" aria-live="polite" aria-atomic="true"></span>
        </summary>
        <div class="fi-studio-checks-panel">
            <p class="fi-studio-notice" x-show="! warnings.length">{{ __('No preview warnings.') }}</p>
            <template x-for="(warning, index) in warnings" :key="index">
                <div class="fi-studio-warning" data-studio-warning>
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" class="fi-studio-icon" />
                    <span x-text="warning"></span>
                </div>
            </template>
        </div>
    </details>
</div>
