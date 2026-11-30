@php
    use App\Enums\EstadoSincronizacionGraph;
    use App\Models\GraphSyncRun;

    $general = $this->resumenGeneral();
    $corrida = $this->corrida();
    $activa = $this->pestanaActiva();
    $zona = config('app.display_timezone');
    $duracion = fn (?int $s): string => $s === null ? '—' : ($s >= 60 ? intdiv($s, 60).' min '.($s % 60).' s' : $s.' s');
    $grupos = ['licencias' => 'Licencias', 'usuarios' => 'Usuarios', 'asignaciones' => 'Asignaciones'];
    $colores = [
        'success' => 'border-success-600 dark:border-success-400',
        'warning' => 'border-warning-500 dark:border-warning-400',
        'danger' => 'border-danger-600 dark:border-danger-400',
        'info' => 'border-info-600 dark:border-info-400',
    ];
@endphp

<x-filament-panels::page>
    <div @if ($general['en_curso']) wire:poll.5s @endif class="flex flex-col gap-6">
        @unless ($this->integracionActiva())
            <x-filament::callout color="gray" icon="heroicon-o-pause-circle" heading="La integración está desactivada">
                <x-slot name="description">
                    Actívala en Configuración → Microsoft 365 para poder sincronizar.
                </x-slot>
            </x-filament::callout>
        @endunless

        {{-- Cuatro datos visibles sin abrir una tabla --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-filament::section compact>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Última correcta</p>
                <p class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">
                    {{ $general['ultima_correcta']?->finalizada_en?->timezone($zona)->format('d/m/Y H:i') ?? 'Nunca' }}
                </p>
            </x-filament::section>
            <x-filament::section compact>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Estado de la última</p>
                <div class="mt-1">
                    @if ($general['ultima'])
                        <x-filament::badge :color="$general['ultima']->estado->getColor()" :icon="$general['ultima']->estado->getIcon()" size="lg">
                            {{ $general['ultima']->estado->getLabel() }}
                        </x-filament::badge>
                    @else
                        <span class="text-lg font-semibold text-gray-950 dark:text-white">—</span>
                    @endif
                </div>
            </x-filament::section>
            <x-filament::section compact>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Duración de la última</p>
                <p class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $duracion($general['ultima']?->duracion_segundos) }}</p>
            </x-filament::section>
            <x-filament::section compact>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">En curso</p>
                <div class="mt-1 flex items-center gap-2 text-lg font-semibold text-gray-950 dark:text-white">
                    @if ($general['en_curso'])
                        <x-filament::loading-indicator class="h-5 w-5 text-info-600" />
                        Sincronización en curso
                    @else
                        No
                    @endif
                </div>
            </x-filament::section>
        </div>

        {{-- Resumen de la corrida elegida --}}
        @if ($corrida)
            @php($estado = $corrida->estado)
            <div class="rounded-xl border-l-4 {{ $colores[$estado->getColor()] ?? '' }}">
                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex flex-wrap items-center gap-2">
                            <span>Corrida #{{ $corrida->getKey() }} · {{ $corrida->tipo->getLabel() }}</span>
                            <x-filament::badge :color="$estado->getColor()" :icon="$estado->getIcon()">{{ $estado->getLabel() }}</x-filament::badge>
                            @if ($corridaId !== null)
                                <x-filament::link tag="button" wire:click="$set('corridaId', null)" size="sm">Ver la última</x-filament::link>
                            @endif
                        </div>
                    </x-slot>
                    <x-slot name="description">
                        {{ $corrida->iniciada_en?->timezone($zona)->format('d/m/Y H:i') }}
                        · {{ $corrida->programada ? 'Programada' : 'Lanzada por '.($corrida->disparadaPor?->name ?? '—') }}
                        @if ($corrida->finalizada_en) · {{ $duracion($corrida->duracion_segundos) }} @endif
                    </x-slot>

                    @if ($estado === EstadoSincronizacionGraph::Parcial)
                        <p class="mb-4 text-sm text-warning-700 dark:text-warning-400">
                            Lo que aparece en los contadores quedó guardado. Lo que falló está en Incidencias
                            @if ($corrida->catalogo_completo === false) — el catálogo no se leyó entero y no se desactivó ninguna licencia @endif
                            @if ($corrida->usuarios_completos === false) — no se leyeron todos los usuarios; los que faltaron no se tocaron @endif.
                        </p>
                    @elseif ($estado === EstadoSincronizacionGraph::Fallida && $corrida->error_resumen)
                        <p class="mb-4 text-sm text-danger-700 dark:text-danger-400">
                            {{ $corrida->error_resumen }}
                            @if ($corrida->request_id) <span class="text-gray-500">(request-id {{ $corrida->request_id }})</span> @endif
                        </p>
                    @elseif ($estado === EstadoSincronizacionGraph::EnCurso)
                        <p class="mb-4 text-sm text-info-700 dark:text-info-400">Leyendo Microsoft 365… Los contadores se actualizan mientras avanza.</p>
                    @endif

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        @foreach ($grupos as $grupo => $titulo)
                            <div class="rounded-lg bg-gray-50 p-4 dark:bg-white/5">
                                <p class="mb-2 text-sm font-semibold text-gray-950 dark:text-white">{{ $titulo }}</p>
                                <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                                    @foreach (GraphSyncRun::CONTADORES[$grupo] as $clave => $etiqueta)
                                        <dt class="text-gray-600 dark:text-gray-400">{{ $etiqueta }}</dt>
                                        <dd class="text-end font-medium tabular-nums text-gray-950 dark:text-white">{{ $corrida->contador($clave) }}</dd>
                                    @endforeach
                                </dl>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            </div>
        @else
            <x-filament::section>
                <x-filament::empty-state icon="heroicon-o-cloud" heading="Todavía no hay sincronizaciones" description="Usa «Sincronizar todo» para leer el catálogo y las asignaciones de Microsoft 365." />
            </x-filament::section>
        @endif

        {{-- Pestañas de la corrida --}}
        <div class="flex flex-col gap-y-4">
            <x-filament::tabs label="Detalle de la sincronización">
                @foreach ($this::PESTANAS as $clave => $clase)
                    <x-filament::tabs.item
                        :active="$activa === $clave"
                        :icon="$clase::getIcono()"
                        wire:click="$set('pestana', '{{ $clave }}')"
                        wire:key="sincronizacion-tab-{{ $clave }}"
                    >
                        {{ $clase::getEtiqueta() }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>

            @livewire($this::PESTANAS[$activa], ['corridaId' => $corrida?->getKey()], key('sincronizacion-'.$activa.'-'.($corrida?->getKey() ?? 0).'-'.($corrida?->updated_at?->timestamp ?? 0)))
        </div>
    </div>
</x-filament-panels::page>
