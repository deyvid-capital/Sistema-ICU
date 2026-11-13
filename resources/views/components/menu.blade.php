{{--
    Menú lateral de la guía. Reemplaza al menú de Filament para que todos los
    capítulos sigan el mismo patrón y se puedan plegar:

        GRUPO                      (se pliega)
          [icono] Capítulo     ⌄   (se pliega)
              │ Página
              │ Página activa

    Usa las clases del menú de Filament (fi-sidebar-*), así hereda el tema y la
    paleta del sistema. Lo que el usuario pliega se recuerda en su navegador.
    Los datos llegan ya filtrados por permisos desde Contenido\Menu.
--}}
@props([
    'grupos' => [],
    'capituloActivo' => null,
    'paginaActiva' => null,
    'enInicio' => false,
    'urlInicio',
    'urlSistema',
])

@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;
    use Illuminate\View\ComponentAttributeBag;
    use SistemaIcu\Documentacion\Filament\Pages\VerPagina;

    use function Filament\Support\generate_icon_html;

    // El capítulo de la página abierta y su grupo se muestran siempre desplegados.
    $clavesActivas = [];

    foreach ($grupos as $grupo) {
        if (in_array($capituloActivo, array_column($grupo['capitulos'], 'slug'), true)) {
            $clavesActivas = [$grupo['clave'], 'c:'.$capituloActivo];
        }
    }
@endphp

<ul
    x-data="{
        plegado: {},
        init() {
            try {
                this.plegado = JSON.parse(localStorage.getItem('guia:menu') ?? '{}') ?? {};
            } catch (error) {
                this.plegado = {};
            }

            for (const clave of @js($clavesActivas)) {
                this.plegado[clave] = false;
            }
        },
        abierto(clave, porDefecto) {
            return clave in this.plegado ? ! this.plegado[clave] : porDefecto;
        },
        alternar(clave, porDefecto) {
            this.plegado[clave] = this.abierto(clave, porDefecto);

            try {
                localStorage.setItem('guia:menu', JSON.stringify(this.plegado));
            } catch (error) {}
        },
    }"
    class="fi-sidebar-nav-groups guia-menu"
>
    <li class="fi-sidebar-group">
        <ul class="fi-sidebar-group-items">
            <x-filament-panels::sidebar.item
                :active="$enInicio"
                :icon="Heroicon::OutlinedHome"
                label="Inicio"
                :url="$urlInicio"
            />
        </ul>
    </li>

    @foreach ($grupos as $grupo)
        @php
            $idGrupo = 'guia-menu-'.md5($grupo['clave']);
        @endphp

        <li
            class="fi-sidebar-group fi-collapsible"
            x-bind:class="{ 'fi-collapsed': ! abierto(@js($grupo['clave']), true) }"
        >
            <div
                class="fi-sidebar-group-btn"
                x-on:click="alternar(@js($grupo['clave']), true)"
            >
                <span class="fi-sidebar-group-label">{{ $grupo['etiqueta'] }}</span>

                <x-filament::icon-button
                    color="gray"
                    :icon="Heroicon::ChevronUp"
                    :label="$grupo['etiqueta']"
                    :aria-controls="$idGrupo"
                    x-bind:aria-expanded="abierto({{ \Illuminate\Support\Js::from($grupo['clave']) }}, true)"
                    x-on:click.stop="alternar({{ \Illuminate\Support\Js::from($grupo['clave']) }}, true)"
                    class="fi-sidebar-group-collapse-btn"
                />
            </div>

            <ul
                id="{{ $idGrupo }}"
                x-show="abierto(@js($grupo['clave']), true)"
                x-collapse.duration.200ms
                class="fi-sidebar-group-items"
            >
                @foreach ($grupo['capitulos'] as $capitulo)
                    @php
                        $esActivo = $capitulo['slug'] === $capituloActivo;
                        $idCapitulo = 'guia-menu-'.md5($capitulo['clave']);
                        $paginaMarcada = $esActivo
                            ? ($paginaActiva ?? ($capitulo['paginas'][0]['slug'] ?? null))
                            : null;
                    @endphp

                    <li
                        @class([
                            'fi-sidebar-item guia-menu__capitulo',
                            'fi-sidebar-item-has-active-child-items' => $esActivo,
                        ])
                        x-bind:class="{ 'guia-menu__capitulo--plegado': ! abierto(@js($capitulo['clave']), @js($esActivo)) }"
                    >
                        <button
                            type="button"
                            class="fi-sidebar-item-btn guia-menu__capitulo-btn"
                            aria-controls="{{ $idCapitulo }}"
                            x-bind:aria-expanded="abierto(@js($capitulo['clave']), @js($esActivo))"
                            x-on:click="alternar(@js($capitulo['clave']), @js($esActivo))"
                        >
                            {{ generate_icon_html($capitulo['icono'], attributes: (new ComponentAttributeBag)->class(['fi-sidebar-item-icon']), size: IconSize::Large) }}

                            <span class="fi-sidebar-item-label">{{ $capitulo['titulo'] }}</span>

                            {{ generate_icon_html(Heroicon::ChevronDown, attributes: (new ComponentAttributeBag)->class(['guia-menu__flecha']), size: IconSize::Small) }}
                        </button>

                        <ul
                            id="{{ $idCapitulo }}"
                            x-show="abierto(@js($capitulo['clave']), @js($esActivo))"
                            x-collapse.duration.200ms
                            @if (! $esActivo) style="display: none" data-guia-plegado @endif
                            class="fi-sidebar-sub-group-items"
                        >
                            @foreach ($capitulo['paginas'] as $pagina)
                                <x-filament-panels::sidebar.item
                                    :active="$pagina['slug'] === $paginaMarcada"
                                    :first="$loop->first"
                                    :last="$loop->last"
                                    grouped
                                    sub-grouped
                                    :label="$pagina['titulo']"
                                    :url="VerPagina::getUrl(['capitulo' => $capitulo['slug'], 'pagina' => $pagina['slug']])"
                                />
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
        </li>
    @endforeach

    <li class="fi-sidebar-group">
        <div class="fi-sidebar-group-btn">
            <span class="fi-sidebar-group-label">Sistema</span>
        </div>

        <ul class="fi-sidebar-group-items">
            <x-filament-panels::sidebar.item
                :icon="Heroicon::OutlinedArrowUturnLeft"
                label="Volver al sistema"
                :url="$urlSistema"
            />
        </ul>
    </li>
</ul>
