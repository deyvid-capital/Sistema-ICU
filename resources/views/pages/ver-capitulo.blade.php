@php
    $secciones = $this->seccionesVisibles();
    $activa = $this->seccionActiva();
    $reglas = $activa->reglasHtml();
@endphp

<x-filament-panels::page>
    {{-- Clic en una captura: se amplía sobre la página. Escape o clic fuera la cierra. --}}
    <div
        x-data="{ ampliada: null }"
        x-on:click="if ($event.target.matches('.guia-contenido img')) ampliada = $event.target.src"
        x-on:keydown.escape.window="ampliada = null"
        class="flex flex-col gap-y-6"
    >
        @if (count($secciones) > 1)
            <x-filament::tabs label="Secciones del capítulo">
                @foreach ($secciones as $seccion)
                    <x-filament::tabs.item
                        tag="a"
                        :href="$this->urlDeSeccion($seccion)"
                        :active="$seccion->slug === $activa->slug"
                    >
                        {{ $seccion->titulo }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>
        @endif

        <x-filament::section :heading="$activa->titulo">
            <div class="guia-contenido fi-prose max-w-none">
                {!! $activa->cuerpoHtml() !!}
            </div>
        </x-filament::section>

        @if ($reglas)
            <x-filament::section icon="heroicon-o-scale" icon-color="warning">
                <x-slot name="heading">Reglas</x-slot>

                <div class="guia-contenido fi-prose max-w-none">
                    {!! $reglas !!}
                </div>
            </x-filament::section>
        @endif

        <template x-teleport="body">
            <div
                x-show="ampliada"
                x-transition.opacity
                x-on:click="ampliada = null"
                class="fixed inset-0 z-50 flex cursor-zoom-out items-center justify-center bg-gray-950/80 p-6"
                style="display: none"
            >
                <img :src="ampliada" alt="Captura ampliada" class="max-h-full max-w-full rounded-lg shadow-2xl" />
            </div>
        </template>
    </div>
</x-filament-panels::page>
