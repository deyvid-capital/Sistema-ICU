@php
    $statePath = $getStatePath();
    $isRtl = __('filament-panels::layout.direction') === 'rtl';
    $imageUrl = \CapitalSafi\Apariencia\Support\StudioTheme::backdropImageUrl();
    $darkImageUrl = \CapitalSafi\Apariencia\Support\StudioTheme::backdropImageUrl(dark: true);
@endphp

{{-- Vista previa fija: claro y oscuro lado a lado, actualizada en vivo. --}}
<div
    x-data="{
        state: {},
        images: {
            light: @js($imageUrl ? \CapitalSafi\Apariencia\Support\StudioTheme::cssUrl($imageUrl) : 'none'),
            dark: @js($darkImageUrl ? \CapitalSafi\Apariencia\Support\StudioTheme::cssUrl($darkImageUrl) : 'none'),
        },
        init() {
            this.state = $wire.get(@js($statePath)) ?? {}
            this.$watch('$wire.' + @js($statePath), (value) => this.state = value ?? {})
        },
        pick(mode, key) {
            return this.state[(mode === 'dark' ? 'dark_' : '') + key]
        },
        hex(value, fallback) {
            return /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(value ?? '') ? value : fallback
        },
        skin(mode) { return this.pick(mode, 'skin') ?? 'classic' },
        primary(mode) { return this.hex(this.pick(mode, 'primary'), mode === 'dark' ? '#0081C1' : '#003973') },
        background(mode) { return this.hex(this.pick(mode, 'background'), mode === 'dark' ? '#0B1620' : '#F4F7FA') },
        surface(mode) { return this.hex(this.pick(mode, 'surface'), mode === 'dark' ? '#122130' : '#FFFFFF') },
        input(mode) { return this.hex(this.pick(mode, 'input'), this.surface(mode)) },
        border(mode) { return this.hex(this.pick(mode, 'border'), mode === 'dark' ? '#22384A' : '#D3DDE6') },
        text(mode) { return this.hex(this.pick(mode, 'text_color'), mode === 'dark' ? '#E8EEF3' : '#0F2437') },
        muted(mode) { return this.hex(this.pick(mode, 'muted_text_color'), mode === 'dark' ? '#93A4B3' : '#5B6B7A') },
        canvasStyle(mode) {
            return {
                backgroundColor: this.background(mode),
                '--studio-backdrop-image': this.images[mode],
            }
        },
        panelStyle(mode) {
            const style = { backgroundColor: this.surface(mode), color: this.text(mode) }
            if (this.skin(mode) === 'soft') {
                style.boxShadow = `0 12px 26px -14px rgb(0 0 0 / ${mode === 'dark' ? 0.7 : 0.25})`
            } else {
                style.boxShadow = `0 0 0 1px ${this.border(mode)}, 0 1px 2px rgb(0 0 0 / 0.06)`
            }
            return style
        },
        buttonStyle(mode) { return { backgroundColor: this.primary(mode) } },
        activeStyle(mode) {
            return {
                backgroundColor: `color-mix(in oklab, ${this.primary(mode)} ${mode === 'dark' ? 30 : 18}%, transparent)`,
                color: this.text(mode),
            }
        },
        sidebarStyle(mode) { return { backgroundColor: this.background(mode), color: this.text(mode) } },
        backdropAttr(mode) {
            const image = this.images[mode]
            const backdrop = this.pick(mode, 'backdrop')
            return backdrop === 'image' && image === 'none' ? 'none' : (backdrop ?? 'none')
        },
    }"
    class="fi-studio-preview-pane"
>
    <div class="fi-studio-preview-pane__head">
        <span class="fi-studio-preview-pane__title">{{ __('Preview') }}</span>
    </div>

    <div class="fi-studio-preview-pane__pair" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
        @foreach (['light' => __('Light theme'), 'dark' => __('Dark theme')] as $mode => $modeLabel)
            <div class="fi-studio-preview-pane__mode" data-mode="{{ $mode }}">
                <span class="fi-studio-preview-pane__mode-label">{{ $modeLabel }}</span>
                <div
                    class="fi-studio-mini-canvas"
                    x-bind:style="canvasStyle(@js($mode))"
                    x-bind:data-studio-backdrop="backdropAttr(@js($mode))"
                >
                    <div class="fi-studio-mini-topbar" x-bind:style="panelStyle(@js($mode))">
                        <span class="fi-studio-mini-logo" x-bind:style="{ color: text(@js($mode)) }">{{ __('Dashboard') }}</span>
                        <span class="fi-studio-mini-search" x-bind:style="{ backgroundColor: input(@js($mode)), boxShadow: `0 0 0 1px ${border(@js($mode))}` }"></span>
                    </div>
                    <div class="fi-studio-mini-body">
                        <div class="fi-studio-mini-sidebar" x-bind:style="sidebarStyle(@js($mode))">
                            <span class="fi-studio-mini-nav" x-bind:style="activeStyle(@js($mode))">{{ __('Dashboard') }}</span>
                            <span class="fi-studio-mini-nav" x-bind:style="{ color: text(@js($mode)) }">{{ __('Customers') }}</span>
                            <span class="fi-studio-mini-nav" x-bind:style="{ color: text(@js($mode)) }">{{ __('Projects') }}</span>
                        </div>
                        <div class="fi-studio-mini-main">
                            <div class="fi-studio-mini-card" x-bind:style="panelStyle(@js($mode))">
                                <span class="fi-studio-mini-label" x-bind:style="{ color: muted(@js($mode)) }">{{ __('Customers') }}</span>
                                <strong>128</strong>
                                <span class="fi-studio-mini-line" x-bind:style="{ backgroundColor: primary(@js($mode)) }"></span>
                            </div>
                            <div class="fi-studio-mini-card fi-studio-mini-form" x-bind:style="panelStyle(@js($mode))">
                                <span class="fi-studio-mini-label" x-bind:style="{ color: muted(@js($mode)) }">{{ __('Name') }}</span>
                                <span class="fi-studio-mini-field" x-bind:style="{ backgroundColor: input(@js($mode)), boxShadow: `0 0 0 1px ${border(@js($mode))}` }"></span>
                                <span class="fi-studio-mini-button" aria-hidden="true" x-bind:style="buttonStyle(@js($mode))">{{ __('Save') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
