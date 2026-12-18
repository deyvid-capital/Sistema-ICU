@php
    $urlBusqueda = route('filament.guia.buscar');
@endphp

<div
    x-data="{
        consulta: '',
        abierto: false,
        cargando: false,
        resultados: [],
        temporizador: null,
        url: @js($urlBusqueda),
        async buscar() {
            const q = this.consulta.trim();
            if (q.length < 2) {
                this.resultados = [];
                return;
            }
            this.cargando = true;
            try {
                const respuesta = await fetch(this.url + '?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                this.resultados = respuesta.ok ? await respuesta.json() : [];
            } catch (e) {
                this.resultados = [];
            } finally {
                this.cargando = false;
            }
        },
        alEscribir() {
            clearTimeout(this.temporizador);
            this.temporizador = setTimeout(() => this.buscar(), 200);
        },
    }"
    class="guia-buscador"
    {{-- Solo con el menú lateral completo: plegado no hay espacio para escribir. --}}
    x-show="$store.sidebar.isOpen"
    x-effect="if (! $store.sidebar.isOpen) { abierto = false }"
    @keydown.escape.window="abierto = false; consulta = ''"
>
    <label class="sr-only" for="guia-buscar">Buscar en la guía</label>
    <div class="guia-buscador__campo">
        <x-filament::icon icon="heroicon-m-magnifying-glass" class="guia-buscador__icono" />
        <input
            id="guia-buscar"
            type="search"
            x-model="consulta"
            x-on:input="alEscribir()"
            x-on:focus="abierto = true"
            placeholder="Buscar en la guía…"
            autocomplete="off"
            class="guia-buscador__input"
        />
    </div>

    <div
        x-show="abierto && consulta.trim().length >= 2"
        x-transition
        class="guia-buscador__resultados"
        style="display: none"
        role="listbox"
        aria-label="Resultados de búsqueda"
    >
        <p x-show="cargando" class="guia-buscador__vacio" style="display: none">Buscando…</p>

        <template x-if="! cargando && resultados.length === 0">
            <p class="guia-buscador__vacio">Sin coincidencias en lo que puedes ver.</p>
        </template>

        <template x-for="resultado in resultados" :key="resultado.capitulo + '/' + resultado.pagina">
            <a
                :href="resultado.url"
                class="guia-buscador__item"
                role="option"
                x-on:click="abierto = false"
            >
                <span class="guia-buscador__item-titulo" x-text="resultado.titulo"></span>
                <span class="guia-buscador__item-meta" x-text="resultado.capitulo_titulo"></span>
            </a>
        </template>
    </div>
</div>
