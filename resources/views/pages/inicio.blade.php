@php
    $grupos = $this->capitulosPorGrupo();
@endphp

<x-filament-panels::page>
    @forelse ($grupos as $grupo => $capitulos)
        <x-filament::section :heading="$grupo">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($capitulos as $capitulo)
                    <a
                        href="{{ \SistemaIcu\Documentacion\Filament\Pages\VerCapitulo::getUrl(['capitulo' => $capitulo->slug]) }}"
                        class="flex items-start gap-3 rounded-xl border border-gray-200 p-4 transition hover:border-primary-500 hover:bg-gray-50 dark:border-white/10 dark:hover:border-primary-400 dark:hover:bg-white/5"
                    >
                        @if ($capitulo->icono)
                            <x-filament::icon :icon="$capitulo->icono" class="h-6 w-6 shrink-0 text-primary-600 dark:text-primary-400" />
                        @endif

                        <div class="min-w-0">
                            <p class="font-medium text-gray-950 dark:text-white">{{ $capitulo->titulo }}</p>

                            @if ($capitulo->resumen)
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $capitulo->resumen }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </x-filament::section>
    @empty
        <x-filament::section icon="heroicon-o-information-circle" icon-color="gray">
            <x-slot name="heading">Aún no hay capítulos para tu perfil</x-slot>
            <x-slot name="description">
                La guía muestra los módulos a los que tienes acceso. Si crees que falta alguno, consulta a un administrador.
            </x-slot>
        </x-filament::section>
    @endforelse
</x-filament-panels::page>
