@php
    use CapitalSafi\Apariencia\Support\StudioTheme;

    $statePath = $getStatePath();
    $themes = config('apariencia.themes', []);
@endphp

<div
    class="fi-studio-theme-cards"
    x-data="{
        selected: null,
        init() {
            const state = $wire.get(@js($statePath)) ?? {}
            this.selected = state.theme ?? null
            this.$watch('$wire.' + @js($statePath), (value) => {
                this.selected = value?.theme ?? null
            })
        },
    }"
>
    <div class="fi-studio-theme-cards__grid">
        @foreach ($themes as $key => $theme)
            @php
                $values = StudioTheme::themeValues($key);
                $light = [
                    'primary' => $values['primary'] ?? null,
                    'background' => $values['background'] ?? null,
                    'surface' => $values['surface'] ?? null,
                ];
                $dark = [
                    'primary' => $values['dark_primary'] ?? null,
                    'background' => $values['dark_background'] ?? null,
                    'surface' => $values['dark_surface'] ?? null,
                ];
            @endphp
            <x-apariencia::theme-card
                :theme-key="$key"
                :label="__($theme['label'] ?? $key)"
                :description="isset($theme['description']) ? __($theme['description']) : null"
                :light="$light"
                :dark="$dark"
                x-bind:class="{ 'fi-studio-theme-card--selected': selected === @js($key) }"
                x-bind:aria-pressed="selected === @js($key) ? 'true' : 'false'"
            />
        @endforeach
    </div>
</div>
