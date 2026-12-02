{{-- Bloque «Para qué sirve / Qué hacer» de cada página del Centro de Informes. Recibe $descripcion y $queHacer. --}}
<x-filament::section compact class="fi-informe-cabecera">
    <dl class="grid gap-1 text-sm">
        <div>
            <dt class="inline font-semibold text-gray-950 dark:text-white">Para qué sirve:</dt>
            <dd class="inline text-gray-600 dark:text-gray-300">{{ $descripcion }}</dd>
        </div>
        <div>
            <dt class="inline font-semibold text-gray-950 dark:text-white">Qué hacer:</dt>
            <dd class="inline text-gray-600 dark:text-gray-300">{{ $queHacer }}</dd>
        </div>
    </dl>
</x-filament::section>
