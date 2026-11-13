@php
    $grupos = $this->capitulosPorGrupo();
@endphp

<x-filament-panels::page>
    <div class="guia-portada">
        <header class="guia-portada__intro">
            <p class="guia-portada__texto">
                Cómo usar el Sistema ICU, paso a paso. Solo ves los módulos a los que
                tienes acceso. También puedes elegir una página en el menú de la izquierda
                o buscar arriba.
            </p>
        </header>

        @forelse ($grupos as $grupo => $capitulos)
            <section class="guia-indice-grupo" aria-labelledby="guia-grupo-{{ \Illuminate\Support\Str::slug($grupo) }}">
                <h2 id="guia-grupo-{{ \Illuminate\Support\Str::slug($grupo) }}" class="guia-indice-grupo__titulo">
                    {{ $grupo }}
                </h2>

                <div class="guia-indice-capitulos">
                    @foreach ($capitulos as $capitulo)
                        @php($paginas = $this->paginasVisibles($capitulo))
                        <article class="guia-indice-capitulo">
                            <a href="{{ $this->urlDeCapitulo($capitulo) }}" class="guia-indice-capitulo__cabecera">
                                @if ($capitulo->icono)
                                    <x-filament::icon
                                        :icon="$capitulo->icono"
                                        class="guia-indice-capitulo__icono"
                                    />
                                @endif
                                <span class="min-w-0">
                                    <span class="guia-indice-capitulo__nombre">{{ $capitulo->titulo }}</span>
                                    @if ($capitulo->resumen)
                                        <span class="guia-indice-capitulo__resumen">{{ $capitulo->resumen }}</span>
                                    @endif
                                </span>
                            </a>

                            @if ($paginas !== [])
                                <ul class="guia-indice-paginas">
                                    @foreach ($paginas as $pagina)
                                        <li>
                                            <a href="{{ $this->urlDePagina($capitulo, $pagina) }}" class="guia-indice-pagina">
                                                <span class="guia-indice-pagina__titulo">{{ $pagina->titulo }}</span>
                                                @if ($pagina->resumen)
                                                    <span class="guia-indice-pagina__resumen">{{ $pagina->resumen }}</span>
                                                @endif
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="guia-portada__vacio">
                <p class="font-medium text-gray-950 dark:text-white">Aún no hay capítulos para tu perfil</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    La guía muestra los módulos a los que tienes acceso. Si crees que falta alguno, consulta a un administrador.
                </p>
            </div>
        @endforelse
    </div>
</x-filament-panels::page>
