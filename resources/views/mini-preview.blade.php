@php
    $statePath = $getStatePath();
    $isRtl = __('filament-panels::layout.direction') === 'rtl';
    $imageUrl = \CapitalSafi\Apariencia\Support\StudioTheme::backdropImageUrl();
    $darkImageUrl = \CapitalSafi\Apariencia\Support\StudioTheme::backdropImageUrl(dark: true);
@endphp

{{-- A small dashboard drawn with the theme being edited (light or dark), whatever mode the page is in. --}}
{{-- No double quotes inside x-data: they would end the attribute. --}}
<div
    x-data="{
        state: {},
        images: { light: @js($imageUrl ? \CapitalSafi\Apariencia\Support\StudioTheme::cssUrl($imageUrl) : 'none'), dark: @js($darkImageUrl ? \CapitalSafi\Apariencia\Support\StudioTheme::cssUrl($darkImageUrl) : 'none') },
        get imageCss() { return this.images[this.dark ? 'dark' : 'light'] },
        init() {
            this.state = $wire.get('{{ $statePath }}') ?? {}
            this.$watch('$wire.{{ $statePath }}', (value) => this.state = value ?? {})
        },
        get dark() { return this.state.edit_mode === 'dark' },
        pick(key) { return this.state[(this.dark ? 'dark_' : '') + key] },
        hex(value, fallback) { return /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(value ?? '') ? value : fallback },
        get skin() { return this.pick('skin') ?? 'classic' },
        get primary() { return this.hex(this.pick('primary'), '#003973') },
        get background() { return this.hex(this.pick('background'), this.dark ? '#0B1620' : '#F4F7FA') },
        get surface() { return this.hex(this.pick('surface'), this.dark ? '#122130' : '#FFFFFF') },
        get input() { return this.hex(this.pick('input'), this.surface) },
        get border() { return this.hex(this.pick('border'), this.dark ? '#22384A' : '#D3DDE6') },
        get text() { return this.hex(this.pick('text_color'), this.dark ? '#E8EEF3' : '#0F2437') },
        get muted() { return this.hex(this.pick('muted_text_color'), this.dark ? '#93A4B3' : '#5B6B7A') },
        canvasStyle() {
            return {
                backgroundColor: this.background,
                '--studio-backdrop-image': this.imageCss,
            }
        },
        panelStyle() {
            const style = { backgroundColor: this.surface, color: this.text }

            if (this.skin === 'soft') {
                style.boxShadow = `0 12px 26px -14px rgb(0 0 0 / ${this.dark ? 0.7 : 0.25})`
            } else {
                style.boxShadow = `0 0 0 1px ${this.border}, 0 1px 2px rgb(0 0 0 / 0.06)`
            }

            return style
        },
        buttonStyle() {
            return { backgroundColor: this.primary }
        },
        activeStyle() {
            return {
                backgroundColor: `color-mix(in oklab, ${this.primary} ${this.dark ? 30 : 18}%, transparent)`,
                color: this.text,
            }
        },
        sidebarStyle() {
            return { backgroundColor: this.background, color: this.text }
        },
    }"
    class="fi-studio-mini"
>
    <details class="fi-studio-mini-details" wire:ignore.self open>
        <summary class="fi-studio-mini-head">
            <span class="fi-studio-mini-title">{{ __('Preview') }}</span>
            <span class="fi-studio-profile-meta" x-text="dark ? @js(__('Dark theme')) : @js(__('Light theme'))"></span>
            <x-filament::icon icon="heroicon-m-chevron-down" class="fi-studio-mini-toggle-icon" />
        </summary>

        <div class="fi-studio-mini-content">
            <div class="fi-studio-mini-canvas" x-bind:style="canvasStyle()"
                x-bind:data-studio-backdrop="pick('backdrop') === 'image' && imageCss === 'none' ? 'none' : (pick('backdrop') ?? 'none')"
                dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
                <div class="fi-studio-mini-topbar" x-bind:style="panelStyle()">
                    <span class="fi-studio-mini-logo" x-bind:style="{ color: text }">{{ __('Dashboard') }}</span>
                    <span class="fi-studio-mini-search" x-bind:style="{ backgroundColor: input, boxShadow: `0 0 0 1px ${border}` }"></span>
                </div>

                <div class="fi-studio-mini-body">
                    <div class="fi-studio-mini-sidebar" x-bind:style="sidebarStyle()">
                        <span class="fi-studio-mini-nav" x-bind:style="activeStyle()">{{ __('Dashboard') }}</span>
                        <span class="fi-studio-mini-nav" x-bind:style="{ color: text }">{{ __('Customers') }}</span>
                        <span class="fi-studio-mini-nav" x-bind:style="{ color: text }">{{ __('Projects') }}</span>
                        <span class="fi-studio-mini-nav" x-bind:style="{ color: text }">{{ __('Settings') }}</span>
                    </div>

                    <div class="fi-studio-mini-main">
                        <div class="fi-studio-mini-stats">
                            <div class="fi-studio-mini-card" x-bind:style="panelStyle()">
                                <span class="fi-studio-mini-label" x-bind:style="{ color: muted }">{{ __('Customers') }}</span>
                                <strong>128</strong>
                                <span class="fi-studio-mini-line" x-bind:style="{ backgroundColor: primary }"></span>
                            </div>
                            <div class="fi-studio-mini-card" x-bind:style="panelStyle()">
                                <span class="fi-studio-mini-label" x-bind:style="{ color: muted }">{{ __('Projects') }}</span>
                                <strong>42</strong>
                                <span class="fi-studio-mini-line" x-bind:style="{ backgroundColor: '#1D9E75' }"></span>
                            </div>
                        </div>

                        <div class="fi-studio-mini-card fi-studio-mini-form" x-bind:style="panelStyle()">
                            <span class="fi-studio-mini-label" x-bind:style="{ color: muted }">{{ __('Name') }}</span>
                            <span class="fi-studio-mini-field" x-bind:style="{ backgroundColor: input, boxShadow: `0 0 0 1px ${border}` }"></span>
                            <span class="fi-studio-mini-button" aria-hidden="true" x-bind:style="buttonStyle()">{{ __('Save') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </details>
</div>
