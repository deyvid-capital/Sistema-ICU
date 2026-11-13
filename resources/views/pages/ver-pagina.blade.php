@php
    $pagina = $this->paginaActiva();
    $capitulo = $this->capituloActivo();
    $subtitulos = $this->subtitulos();
    $navegacion = $this->anteriorYSiguiente();
@endphp

<x-filament-panels::page>
    <div
        x-data="guiaPagina()"
        x-on:click="if ($event.target.matches('.guia-contenido img')) ampliada = $event.target.src"
        x-on:keydown.escape.window="ampliada = null"
        class="guia-layout"
    >
        <article class="guia-articulo">
            <p class="guia-kicker">
                @if ($capitulo->grupo)
                    <span>{{ $capitulo->grupo }}</span>
                    <span aria-hidden="true">›</span>
                @endif
                <span>{{ $capitulo->titulo }}</span>
            </p>

            <div class="guia-contenido fi-prose">
                {!! $pagina->html() !!}
            </div>

            <nav class="guia-pager" aria-label="Páginas cercanas">
                @if ($navegacion['anterior'])
                    <a href="{{ $navegacion['anterior']['url'] }}" class="guia-pager__enlace guia-pager__enlace--anterior">
                        <span class="guia-pager__etiqueta">Anterior</span>
                        <span class="guia-pager__titulo">{{ $navegacion['anterior']['titulo'] }}</span>
                    </a>
                @else
                    <span></span>
                @endif

                @if ($navegacion['siguiente'])
                    <a href="{{ $navegacion['siguiente']['url'] }}" class="guia-pager__enlace guia-pager__enlace--siguiente">
                        <span class="guia-pager__etiqueta">Siguiente</span>
                        <span class="guia-pager__titulo">{{ $navegacion['siguiente']['titulo'] }}</span>
                    </a>
                @endif
            </nav>
        </article>

        @if (count($subtitulos) >= 2)
            <aside class="guia-toc" aria-label="En esta página">
                <p class="guia-toc__titulo">En esta página</p>
                <ul class="guia-toc__lista">
                    @foreach ($subtitulos as $subtitulo)
                        <li class="guia-toc__item guia-toc__item--nivel-{{ $subtitulo['nivel'] }}">
                            <a
                                href="#{{ $subtitulo['ancla'] }}"
                                class="guia-toc__enlace"
                                :class="{ 'guia-toc__enlace--activo': activo === '{{ $subtitulo['ancla'] }}' }"
                            >
                                {{ $subtitulo['texto'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </aside>
        @endif

        <template x-teleport="body">
            <div
                x-show="ampliada"
                x-transition.opacity
                x-on:click="ampliada = null"
                class="fixed inset-0 z-50 flex cursor-zoom-out items-center justify-center bg-gray-950/80 p-6"
                style="display: none"
                role="dialog"
                aria-modal="true"
                aria-label="Captura ampliada"
            >
                <img :src="ampliada" alt="Captura ampliada" class="max-h-full max-w-full rounded-lg shadow-2xl" />
            </div>
        </template>
    </div>

    @script
    <script>
        Alpine.data('guiaPagina', () => ({
            ampliada: null,
            activo: null,
            observador: null,
            init() {
                const titulos = [...this.$el.querySelectorAll('.guia-contenido h2[id], .guia-contenido h3[id]')];

                if (titulos.length === 0) {
                    return;
                }

                this.activo = titulos[0].id;
                this.observador = new IntersectionObserver(
                    (entradas) => {
                        const visibles = entradas
                            .filter((entrada) => entrada.isIntersecting)
                            .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);

                        if (visibles[0]) {
                            this.activo = visibles[0].target.id;
                        }
                    },
                    { rootMargin: '-20% 0px -65% 0px', threshold: [0, 1] },
                );

                titulos.forEach((titulo) => this.observador.observe(titulo));
            },
            destroy() {
                this.observador?.disconnect();
            },
        }));
    </script>
    @endscript
</x-filament-panels::page>
