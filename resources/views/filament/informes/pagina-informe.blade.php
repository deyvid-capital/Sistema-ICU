<x-filament-panels::page class="fi-informe-page">
    <div class="flex flex-col gap-y-4">
        @include('filament.informes.cabecera-informe', ['descripcion' => $descripcion, 'queHacer' => $queHacer])

        @if (count($tablas) > 1)
            <x-filament::tabs label="Pestañas del informe">
                @foreach ($tablas as $clave => $clase)
                    <x-filament::tabs.item
                        :active="$activa === $clave"
                        :icon="$clase::getIcono()"
                        :badge="$insignias[$clave] ?? null"
                        :badge-color="($insignias[$clave] ?? 0) > 0 ? 'danger' : 'gray'"
                        wire:click="$set('pestana', '{{ $clave }}')"
                        wire:key="informe-tab-{{ $clave }}"
                    >
                        {{ $clase::getEtiqueta() }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>
        @endif

        @livewire($componente, ['casos' => $casos], key('informe-' . $activa . '-' . ($casos ?? 'todos')))
    </div>
</x-filament-panels::page>
