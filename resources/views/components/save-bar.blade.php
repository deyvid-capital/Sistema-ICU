@php
    $forUser = $forUser ?? false;
@endphp

<div class="fi-studio-save-bar" wire:key="studio-save-bar">
    <div class="fi-studio-save-bar__actions">
        <x-filament::button
            type="button"
            color="gray"
            icon="heroicon-m-arrow-uturn-left"
            wire:click="resetStudioAppearance"
            wire:confirm="{{ __('Go back to the default look? Your saved profiles are kept. Nothing changes until you save.') }}"
            wire:loading.attr="disabled"
            wire:target="resetStudioAppearance"
        >
            {{ __('Reset to default') }}
        </x-filament::button>

        <x-filament::button
            type="button"
            color="primary"
            icon="heroicon-m-check"
            wire:click="save"
            wire:loading.attr="disabled"
            wire:target="save"
        >
            {{ __('Save changes') }}
        </x-filament::button>
    </div>

    <p class="fi-studio-save-bar__hint">
        {{ $forUser
            ? __('Changes preview live on this page. Save to keep them for you.')
            : __('Changes preview live on this page. Save to apply them for everyone.') }}
    </p>
</div>
