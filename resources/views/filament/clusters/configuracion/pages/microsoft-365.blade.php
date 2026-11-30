@php
    $configuracion = $this->configuracion();
    $estado = match (true) {
        ! $configuracion->activo => ['gray', 'Desactivada', 'ICU no se conecta con Microsoft 365.', 'heroicon-o-pause-circle'],
        $configuracion->ultima_prueba_ok === false => ['danger', 'Última prueba fallida', $configuracion->ultima_prueba_mensaje, 'heroicon-o-x-circle'],
        default => ['success', 'Activa', $configuracion->ultima_prueba_ok ? $configuracion->ultima_prueba_mensaje : 'Todavía no se probó la conexión.', 'heroicon-o-check-circle'],
    };
@endphp

<x-filament-panels::page>
    <x-filament::section>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <x-filament::icon :icon="$estado[3]" @class([
                    'h-8 w-8 shrink-0',
                    'text-success-600 dark:text-success-400' => $estado[0] === 'success',
                    'text-danger-600 dark:text-danger-400' => $estado[0] === 'danger',
                    'text-gray-400' => $estado[0] === 'gray',
                ]) />
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-base font-semibold text-gray-950 dark:text-white">Integración</span>
                        <x-filament::badge :color="$estado[0]">{{ $estado[1] }}</x-filament::badge>
                    </div>
                    @if (filled($estado[2]))
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $estado[2] }}</p>
                    @endif
                </div>
            </div>
            @if ($configuracion->ultima_prueba_en)
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Última prueba: {{ $configuracion->ultima_prueba_en->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }}
                </p>
            @endif
        </div>
    </x-filament::section>

    {{ $this->form }}
</x-filament-panels::page>
