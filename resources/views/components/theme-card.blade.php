@props([
    'themeKey',
    'label',
    'description' => null,
    'light' => [],
    'dark' => [],
    'selected' => false,
])

@php
    $lightPrimary = $light['primary'] ?? '#003973';
    $lightBg = $light['background'] ?? '#F4F7FA';
    $lightSurface = $light['surface'] ?? '#FFFFFF';
    $darkPrimary = $dark['primary'] ?? '#0081C1';
    $darkBg = $dark['background'] ?? '#0B1620';
    $darkSurface = $dark['surface'] ?? '#122130';
@endphp

<button
    type="button"
    {{ $attributes->class([
        'fi-studio-theme-card',
        'fi-studio-theme-card--selected' => $selected,
    ]) }}
    wire:click="applyStudioTheme(@js($themeKey))"
    wire:loading.attr="disabled"
    wire:target="applyStudioTheme"
    aria-pressed="{{ $selected ? 'true' : 'false' }}"
    x-bind:class="{ 'fi-studio-theme-card--selected': selected === @js($themeKey) }"
    x-bind:aria-pressed="selected === @js($themeKey) ? 'true' : 'false'"
>
    <span class="fi-studio-theme-card__previews" aria-hidden="true">
        <span class="fi-studio-theme-card__mini" style="background-color: {{ $lightBg }}">
            <span class="fi-studio-theme-card__mini-sidebar" style="background-color: {{ $lightBg }}; border-color: {{ $lightPrimary }}"></span>
            <span class="fi-studio-theme-card__mini-card" style="background-color: {{ $lightSurface }}; box-shadow: inset 0 0 0 1px {{ $lightPrimary }}33"></span>
            <span class="fi-studio-theme-card__mini-dot" style="background-color: {{ $lightPrimary }}"></span>
        </span>
        <span class="fi-studio-theme-card__mini fi-studio-theme-card__mini--dark" style="background-color: {{ $darkBg }}">
            <span class="fi-studio-theme-card__mini-sidebar" style="background-color: {{ $darkBg }}; border-color: {{ $darkPrimary }}"></span>
            <span class="fi-studio-theme-card__mini-card" style="background-color: {{ $darkSurface }}; box-shadow: inset 0 0 0 1px {{ $darkPrimary }}55"></span>
            <span class="fi-studio-theme-card__mini-dot" style="background-color: {{ $darkPrimary }}"></span>
        </span>
    </span>

    <span class="fi-studio-theme-card__body">
        <span class="fi-studio-theme-card__title">{{ $label }}</span>
        @if (filled($description))
            <span class="fi-studio-theme-card__description">{{ $description }}</span>
        @endif
        <span class="fi-studio-theme-card__swatches" aria-hidden="true">
            <span class="fi-studio-theme-card__swatch" style="background-color: {{ $lightPrimary }}"></span>
            <span class="fi-studio-theme-card__swatch" style="background-color: {{ $darkPrimary }}"></span>
            <span class="fi-studio-theme-card__swatch" style="background-color: {{ $lightBg }}; box-shadow: inset 0 0 0 1px rgb(0 0 0 / 0.12)"></span>
            <span class="fi-studio-theme-card__swatch" style="background-color: {{ $darkBg }}; box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.18)"></span>
        </span>
    </span>

    <span class="fi-studio-theme-card__badge" x-show="selected === @js($themeKey)" x-cloak>{{ __('Selected') }}</span>
</button>
