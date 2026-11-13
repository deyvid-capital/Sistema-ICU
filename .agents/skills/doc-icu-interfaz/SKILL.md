---
name: doc-icu-interfaz
description: "Usar al construir o cambiar la pantalla de la guía de usuario del plugin documentacion-sistema-icu: páginas y vistas Blade de Filament, menú lateral, índice de la página, anterior/siguiente, buscador, bloques destacados, visor de capturas, estilos CSS, modo oscuro y plantilla del PDF."
---

# Plugin de documentación: la pantalla

Lee primero `AGENTS.md`, la tarea T2 de `TAREAS.md` y la skill `doc-icu-arquitectura`
(frontera con el sistema y seguridad).

## Modelo: la documentación de Filament

La referencia es el sitio de documentación de Filament: una página por tema, menú lateral
por secciones, índice de la página a la derecha, enlaces anterior/siguiente, buscador y
mucho aire. Se copia la **organización**, no la marca.

**Libertad de diseño, misma paleta.** El usuario lo dejó claro: la pantalla es propia del
plugin. Puedes crear componentes Blade nuevos, cambiar el menú lateral o reemplazar
componentes de Filament si el resultado es mejor. Lo único fijo es que **los colores salen
de la paleta del sistema** (y su logo y tipografía), para que se sienta parte de él.

```text
┌──────────────┬──────────────────────────────────────┬───────────────┐
│ [logo]       │ Equipos › Registrar un equipo        │ En esta página│
│ Buscar…      │ # Registrar un equipo                │  Antes de…    │
│ PRIMEROS     │ Resumen de la página                 │  Paso a paso  │
│  Entrar      │ ## Antes de empezar                  │  Reglas       │
│ EQUIPOS      │ [captura]                            │ [Descargar    │
│ ▸Registrar   │ ← Ver y buscar     Editar y estado → │  PDF]         │
└──────────────┴──────────────────────────────────────┴───────────────┘
```

## Piezas

| Pieza | Regla |
|---|---|
| Menú lateral | Componente propio `menu` (ver "Menú lateral" abajo): grupo → capítulo con icono → páginas, plegable en los dos niveles. No se usa el menú de Filament. |
| Índice de la página | Subtítulos `##` y `###` del Markdown, con ancla. Se oculta en pantallas angostas y si la página tiene menos de dos subtítulos. Resalta la sección visible al desplazarse. |
| Anterior / siguiente | Recorre las páginas **visibles para el usuario**, cruzando capítulos. Nunca enlaza algo que daría 404. |
| Migas | Guía de usuario › grupo › capítulo › página. |
| Buscador | Índice construido en el servidor **con lo visible para el usuario**. Nunca envíes al navegador títulos ni texto de páginas que no puede ver. |
| Bloques destacados | `> [!NOTA]`, `> [!CONSEJO]`, `> [!AVISO]`, `> [!REGLA]`: recuadro con icono y color propios. |
| Capturas | Con borde y esquinas redondeadas; clic para ampliar; Escape o clic fuera cierra. |
| Portada | Tarjetas de los capítulos visibles, por grupo; estado vacío si no hay ninguno. |
| Acciones | "Descargar PDF", para todos. |

## Menú lateral

El menú **no** es el de Filament: es el componente `documentacion-icu::menu`
(`resources/views/components/menu.blade.php`), con los datos de `Contenido\Menu`. Se
pinta desde `DocumentacionPanelProvider::menu()` en el gancho `SIDEBAR_NAV_START`, debajo
del buscador. El constructor de navegación de Filament se deja vacío a propósito.

Patrón único, igual para todos los capítulos:

```text
GRUPO                        se pliega
  [icono] Capítulo       ⌄   se pliega
      │ Página
      │ Página activa
```

- **Nada que hacer al agregar un capítulo:** aparece solo, con su `grupo` e `icono` del
  `index.md`. Sin `grupo` va a "General"; sin `icono`, usa el de libro. No hay casos
  especiales para capítulos de una sola página ni para grupos de un solo capítulo.
- **Estado:** el capítulo de la página abierta y su grupo se muestran desplegados; los
  demás capítulos, plegados. Lo que la persona pliega o despliega se recuerda en su
  navegador (`localStorage`, clave `guia:menu`).
- **Aspecto:** usa las clases del menú de Filament (`fi-sidebar-group`,
  `fi-sidebar-item`, `fi-sidebar-sub-group-items`…) y su componente
  `x-filament-panels::sidebar.item` para las páginas, así hereda tema y paleta. Lo propio
  (botón del capítulo y flecha) está en `documentacion.css`, clases `guia-menu__*`.
- **Permisos:** `Menu::para($usuario)` solo devuelve lo visible. No añadas al componente
  enlaces que no salgan de ahí.
- **No volver a `NavigationBuilder`** con `NavigationItem`/`childItems`: Filament no
  permite plegar un ítem con hijos y trata distinto cada caso.
- Para cambiar el menú se edita el componente y, si cambian los datos, `Menu` y su test
  (`tests/GuiaMenuTest.php`).

## Reglas de implementación

- **Filament como base, no como límite.** El panel sigue siendo de Filament (sesión,
  tema, acciones, notificaciones). Usa sus componentes cuando sirvan
  (`x-filament::section`, `x-filament::badge`, `x-filament::icon`…) y crea los tuyos en
  `resources/views/components/` cuando no. Revisa los que ya existen antes de crear otro.
- **Interacción con Alpine**, que ya viene con Filament. No agregues librerías de
  JavaScript.
- **El contenido se pinta con `fi-prose`** más la clase propia `guia-contenido`.
- **Estilos propios** en `resources/css/documentacion.css`, con clases prefijadas
  `guia-`. Usa los colores del tema (`primary`, `gray`, `success`, `warning`, `danger`),
  nunca valores fijos: el sistema permite cambiar su paleta desde Configuración y la
  guía debe cambiar con ella.
- **Modo claro y oscuro** en todo: cada clase de color lleva su variante `dark:`.
- **Anchos:** el texto no supera unos 75 caracteres por línea; las capturas pueden usar
  todo el ancho de la columna.
- **Teléfono:** el índice de la derecha desaparece, el menú pasa al cajón de Filament y
  nada desborda en horizontal.
- **Accesibilidad:** las capturas llevan texto alternativo que describe la pantalla; los
  bloques destacados no dependen solo del color (llevan icono y etiqueta); todo se alcanza
  con teclado; el foco es visible.
- **Enlaces** con rutas con nombre o `Pagina::getUrl()`, nunca URL escritas a mano.
- **Textos de la interfaz en español**, en segunda persona ("Descargar mi guía").

## Seguridad en las vistas

- El HTML del contenido sale ya saneado del lector; es lo único que se imprime con
  `{!! !!}`. Todo lo demás, con `{{ }}`.
- Las imágenes apuntan a la ruta autenticada del plugin, con un parámetro de versión para
  la caché.
- La página vuelve a comprobar el permiso en cada petición; una vista nunca decide por sí
  misma qué se puede ver.

## Tailwind y compilación

El sistema compila su tema con Tailwind 4. Su `resources/css/filament/admin/theme.css` ya
importa `documentacion.css` y declara `@source` hacia `resources/views/` y `src/` del
paquete. Después de tocar clases o estilos:

```bash
vendor/bin/sail pnpm run build
```

Si un cambio de estilo no se ve, casi siempre falta ese paso; dilo en el informe.

## Plantilla del PDF

- Es HTML propio, sin Tailwind ni Filament: estilos en un `<style>` dentro de la plantilla.
- Está en `resources/views/pdf/guia.blade.php`. Portada, índice y un bloque por capítulo;
  cada capítulo empieza en página nueva. Aquí los colores sí son fijos.
- Las capturas van incrustadas como `data:` porque Chrome genera el PDF sin sesión.
- Evita cortes feos: `page-break-inside: avoid` en capturas y recuadros,
  `page-break-after: avoid` en títulos.
- Al cambiar la plantilla, sube `GuiaPdf::VERSION_DE_PLANTILLA` para invalidar los PDF ya
  generados.

## Verificar

No des por buena una pantalla sin verla.

- Con sesión de navegador disponible (herramientas de Chrome): abre `/guia`, revisa claro,
  oscuro y ancho de teléfono, y lee la consola.
- Sin navegador: agrega una captura temporal a una receta, corre `guia:capturar` y lee la
  imagen. Quita la captura temporal después.
- PDF: genéralo y rasteriza las páginas dentro del contenedor con `gs` (el equipo no tiene
  `pdftoppm`).

Los tests cubren permisos y flujo, no el aspecto. En el informe distingue lo que viste de
lo que solo pasó tests.
