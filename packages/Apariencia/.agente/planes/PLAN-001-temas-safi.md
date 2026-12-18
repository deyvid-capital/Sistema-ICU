# PLAN-001 — Temas Capital SAFI, editor por pestañas y revisión de estilos

- **Estado:** cerrado 2026-11-15 (ver `.avance/AVANCE.md`) · · creado 2026-11-15 · **v2** (decisiones de Vladimir incorporadas)
- **Pedido por:** Vladimir · **Revisor:** Claude Code
- **Tablero:** `../../.avance/AVANCE.md`

## Objetivo

1. Que `theme.css` de la app no interfiera con el plugin.
2. Quitar por completo el «Organizador del sidebar».
3. Dejar solo lo que este sistema necesita (menos estilos, menos fondos).
4. **Temas de Capital SAFI** que se eligen con un clic (claro + oscuro a la vez).
5. **Editor ordenado en pestañas**, con componentes propios, en vez de una sola
   pantalla larga.
6. Revisar que los estilos sean limpios y legibles en claro y en oscuro.

## Decisiones tomadas (Vladimir, 2026-11-15)

| # | Decisión |
|---|---|
| D1 | **El sidebar siempre tiene el mismo color que el fondo** («todo uno», sin línea divisoria). No existe color propio de sidebar. El fondo es un tono suave que combine con la paleta SAFI (lo define este plan). |
| D2 | Los estilos los elige el revisor: quedan **Clásico** y **Suave**. Se quitan Vidrio líquido, Neón y Minimalista. |
| D3 | Se eliminan los presets genéricos (Royal Indigo, etc.). |
| D4 | **No tocar «Tema y colores» de la app.** Vladimir lo retira después en `main`. Fuera de este plan. |
| D5 | Rediseñar el editor: pestañas, componentes propios, información mejor repartida. |

## Dirección de diseño

Limpio y sereno: un solo lienzo (fondo + sidebar), tarjetas blancas apenas
separadas, y el color de marca reservado para lo que importa (botón primario,
ítem activo, enlaces, foco). Nada de efectos.

### Lienzo base (común a todos los temas; contrastes ya calculados)

| | Claro | Oscuro |
|---|---|---|
| Fondo y sidebar | `#F4F7FA` (gris azulado muy suave) | `#0B1620` (azul noche, no negro puro) |
| Tarjetas | `#FFFFFF` | `#122130` |
| Campos | `#FFFFFF` | `#0F1C29` |
| Bordes | `#D3DDE6` | `#22384A` |
| Texto | `#0F2437` (azul muy oscuro, no negro) | `#E8EEF3` (blanco suave) |
| Texto secundario | `#5B6B7A` | `#93A4B3` |

Texto sobre tarjeta: 15.8:1 (claro) y 14.0:1 (oscuro). Secundario: 5.5:1 y 6.4:1.

### Uso de la paleta de marca (contraste medido)

| Color | Sobre fondo claro | Sobre fondo oscuro | Texto blanco encima |
|---|---|---|---|
| Azul SAFI `#003973` | 10.7 ✔ | **1.6 ✘** | 11.5 ✔ |
| Azul Confianza `#006B96` | 5.5 ✔ | 3.1 (solo íconos) | 5.9 ✔ |
| Azul Cielo `#0081C1` | 4.0 (solo íconos/botón) | 4.3 | 4.3 |
| Turquesa Lealtad `#008A83` | 3.9 | 4.3 | 4.2 |
| Turquesa Integridad `#42A6AC` | 2.7 ✘ | 6.3 ✔ | 2.9 ✘ |
| Turquesa Respeto `#48B9B2` | 2.2 ✘ | 7.7 ✔ | 2.4 ✘ |
| Verde Naturaleza `#13A538` | 3.0 | 5.6 ✔ | 3.3 |
| Verde Próspero `#9AC31C` | 1.9 ✘ | 8.9 ✔ | 2.1 ✘ |

Reglas que salen de la tabla:
- **Claro:** primarios oscuros (Azul SAFI, Azul Confianza). Los turquesas claros
  y el Verde Próspero solo como relleno suave o decoración, nunca como texto.
- **Oscuro:** primarios claros (Azul Cielo, Turquesa Respeto/Integridad, Verde
  Próspero). **Azul SAFI nunca como acento** en oscuro.
- Botón relleno: usar el tono 700 de la paleta generada para que el texto blanco
  cumpla AA (resuelve OBS-001).

## Orden y trabajo en paralelo

```
T0 ──► T1 (app) ───────────────────────────────┐
   └─► T2 ─► T3 ─► T4 ─► T5 ─► T6 ────────────► T7
```

- **T1 y T2 pueden ir a la vez** (app y plugin; no comparten archivos).
- T2 → T6 tocan los mismos archivos del plugin: **uno a la vez**, en orden.
- Reparto sugerido con dos agentes: A = T1, luego apoya con capturas y pruebas;
  B = T2 → T3 → T4 → T5. T6 y T7 los cierra el revisor.

---

## T0 — Preparación (Vladimir)

1. Configurar identidad git (`git config --global user.name` / `user.email`).
2. Commit de **línea base** del paquete con el estado actual (pasos en
   `docs/MANTENIMIENTO.md`). Sin esto no se puede revisar el diff de cada tarea.

**Hecho cuando:** `git log` del paquete muestra el commit base y `git status` está limpio.

---

## T1 — `theme.css` de la app compatible con el plugin

**Repo:** app · **Archivo:** `resources/css/filament/admin/theme.css` (rama `prueba/filamizer`)

El plugin escala el panel con el tamaño base de `html` y recolorea superficies
con variables. `theme.css` fija tamaños en píxeles y algunos colores que se
quedan fuera de esos cambios.

1. `@theme { --text-sm: 13px; }` → `0.8125rem`.
2. Las 32 reglas `text-[Npx]` → `rem`: `10px→0.625rem`, `11px→0.6875rem`,
   `12px→0.75rem`, `13px→0.8125rem`, `14px→0.875rem`, `15px→0.9375rem`.
   Incluye las del bloque comentado de badges.
3. Página 2FA (`.icu-2fa-setup__*`): `bg-white/80`, `dark:bg-gray-900/60`,
   `border-gray-200`… → `var(--studio-surface)` y `var(--studio-border)`.
   **No tocar** `__auth-card` ni `__qr`: son blancas a propósito (logo JPG y QR).
4. Scrollbar de tabs: `rgb(156 163 175 / …)` fijos → `color-mix` sobre `var(--gray-400)`.
5. No añadir reglas de color, fuente ni fondo: eso es del plugin.

Nota: el stash de `main` (archivo dividido en parciales) lo gestiona Vladimir
junto con D4; al recuperarlo se aplica la misma conversión.

**Hecho cuando:**
- `grep -c "px\]" theme.css` = 0 y no queda `13px` en `@theme`.
- Con «Tamaño del texto → Extra grande» crecen etiquetas, tablas, sidebar y tabs
  (capturas antes/después, claro y oscuro).
- Con «Estándar» el panel se ve igual que antes.
- `vite build` sin errores.

---

## T2 — Quitar el «Organizador del sidebar»

**Repo:** plugin

Borrar:
- `src/Navigation/` (`StudioNavigation.php`, `StudioNavigationManager.php`)
- `src/Filament/Components/NavigationLayoutEditor.php`
- `src/Filament/StudioSidebarTab.php`
- `resources/views/navigation-editor.blade.php`, `navigation-editor-item.blade.php`

Editar:
- `src/AparienciaServiceProvider.php`: quitar `scoped(NavigationManager::class…)` y sus `use`.
- `src/Filament/Pages/ManageAppearance.php`: sin la pestaña «Sidebar».
- `src/Settings/StudioSettings.php`: quitar `$navigation_layout`.
- `src/Support/StudioTheme.php` (`sanitizeValues`) y
  `src/Concerns/InteractsWithStudioSettings.php`: quitar `navigation_layout`.
- `config/apariencia.php`: quitar el bloque `navigation` y el default `navigation_layout`.
- `resources/dist/apariencia.css`: quitar el bloque `.fi-studio-nav*`
  (≈ líneas 781–1025; confirmar límites antes de cortar).
- `resources/lang/es.json` y `ar.json`: quitar las claves que solo usaba el organizador.
- Nueva migración en `database/settings/`: `deleteIfExists('studio.navigation_layout')`.
  La migración histórica `2026_10_23…` **no se borra**.
- Tests: quitar `test_sidebar_labels_saved_in_other_languages_are_kept`; en
  `EditorsTest` quitar `assertSee('Sidebar Builder')`.
- `README.md` y `docs/MANTENIMIENTO.md`: quitar la sección y la fila del organizador.

**Hecho cuando:**
- `grep -rniE "navigation_layout|StudioNavigation|navigation-editor|fi-studio-nav" src resources config tests` no devuelve nada.
- `/admin/apariencia` carga y el menú lateral muestra sus grupos originales («Equipos»).
- Suite del paquete en verde.

---

## T3 — Simplificar: solo lo que este sistema usa

**Repo:** plugin · depende de T2

Quitar (código, opciones del editor, CSS, traducciones, defaults y tests):

| Se quita | Queda |
|---|---|
| Estilos Vidrio líquido, Neón, Minimalista | **Clásico** (defecto) y **Suave** |
| Ajustes de vidrio y brillo: `glass_*`, `glow_intensity` (+ `dark_`) | — |
| Vista `liquid-glass.blade.php` y su render hook; `readability.blade.php` si solo servía al vidrio | — |
| Fondos degradado, malla y aurora; `backdrop_color_1..3`, `backdrop_angle`, `aurora_*`, `backdrop_intensity`, `backdrop_palettes` | **Color sólido** e **Imagen** |
| Presets genéricos y `neutral_palettes` que no se usen | Temas SAFI (T4) |
| Fuente árabe (`font_arabic`, `fonts.arabic`, lógica RTL de fuente secundaria) | Fuente única |
| «Estilos que cada usuario puede elegir» (`user_skins`) | Un interruptor: **permitir «Mi apariencia»** (`allow_personal`) |

Reglas:
- Por cada clave de ajustes eliminada: quitar la propiedad de `StudioSettings`,
  su default, su entrada en `user_keys`/`theme_keys`/`ranges` y añadir una
  migración de ajustes que haga `deleteIfExists`.
- Un valor guardado que ya no exista (p. ej. `skin = glass`) debe caer al
  defecto sin error (`StudioTheme::option()` ya lo hace: comprobar con test).
- Perfiles y preferencias de usuario antiguos con claves eliminadas se ignoran
  al aplicarlos, sin fallar.
- El sidebar deja de ser «tarjeta»: su fondo es el del lienzo (D1). Revisar las
  reglas de `apariencia.css` que le ponen `--studio-surface`, borde o sombra.
  El estilo de sidebar «Flotante» se quita si rompe el aspecto «todo uno».

**Hecho cuando:**
- El editor ya no muestra ninguna opción eliminada.
- Test: ajustes guardados con valores eliminados no rompen ni el panel ni el editor.
- `apariencia.css` baja de tamaño y no contiene `data-studio-skin='glass'|'neon'|'minimal'`.
- Suite en verde; capturas de listado en claro y oscuro con Clásico y con Suave.

---

## T4 — Temas de Capital SAFI

**Repo:** plugin · depende de T3

### Formato en `config/apariencia.php → themes`

```php
'safi' => [
    'label' => 'Corporativo SAFI',
    'description' => 'Azul institucional con acentos en Azul Cielo.',
    'light' => ['primary' => '#003973', 'info' => '#0081C1', /* … */],
    'dark'  => ['primary' => '#0081C1', /* … */],
],
```

Cada modo hereda de un bloque `theme_base.light` / `theme_base.dark` (el lienzo
de la sección «Dirección de diseño» + colores de estado + escala de grises), y
solo declara lo que cambia. Un tema nuevo se crea con 6–8 líneas.

### Temas (valores de partida)

| Clave | Nombre | Primario claro | Primario oscuro | Ítem activo del sidebar (claro / oscuro) |
|---|---|---|---|---|
| `safi` (defecto) | Corporativo SAFI | Azul SAFI `#003973` | Azul Cielo `#0081C1` | `#003973` / `#48B9B2` |
| `confianza` | Azul Confianza | `#006B96` | `#0081C1` | `#006B96` / `#42A6AC` |
| `cielo` | Azul Cielo | `#0081C1` | `#0081C1` | `#006B96` / `#0081C1` |
| `turquesa` | Turquesa Lealtad | `#008A83` | `#48B9B2` | `#008A83` / `#48B9B2` |
| `naturaleza` | Verde Naturaleza | `#13A538` | `#9AC31C` | `#13A538` / `#9AC31C` |
| `neutro` | Neutro SAFI | `#003973` | `#0081C1` | grises a partir de Gris SAFI `#949494`, fondo `#F6F6F7` / `#121416` |

Comunes: éxito `#13A538`, información `#0081C1`, advertencia `#D97706`,
peligro `#E11D48`.

### Tareas

1. Escribir `theme_base` y los 6 temas; `defaults` = `safi`.
2. Aplicar un tema rellena **claro y oscuro a la vez**. `preset` y `dark_preset`
   se unifican en una sola clave `theme` (migración: valor desconocido → `safi`).
3. Cambiar un color a mano deja `theme = null` («Personalizado»).
4. «Restablecer por defecto» = tema `safi`.
5. **Test de contraste** `tests/Feature/ThemeContrastTest.php`, para todo tema y modo
   (con `Filament\Support\Colors\Color::calculateContrastRatio`):
   - texto / tarjeta ≥ 4.5 · texto / fondo ≥ 4.5
   - texto secundario / tarjeta ≥ 4.5 · secundario / fondo ≥ 4.5
   - ítem activo e íconos del sidebar / fondo ≥ 3
   - tono 700 del primario con texto blanco ≥ 4.5 (botón)
   - borde / tarjeta ≥ 1.25
6. Botón relleno: tono 700 (hover 800) con texto blanco, salvo advertencia (OBS-001).

**Hecho cuando:** el test de contraste pasa para 6 temas × 2 modos, y hay una
captura del listado de Equipos por tema y modo (12 capturas).

---

## T5 — Editor por pestañas con componentes propios

**Repo:** plugin · depende de T4

Hoy todo está en una columna larga con un interruptor «rápida / completa».
Se reemplaza por pestañas; cada una cabe en una pantalla sin scroll largo.

### Estructura de la página `/admin/apariencia`

```
┌ Apariencia del panel ───────────────────── [Restablecer] [Guardar cambios] ┐
│ [ Tema ] [ Colores ] [ Texto y diseño ] [ Marca ] [ Perfiles ]             │
├──────────────────────────────────────────────┬─────────────────────────────┤
│  contenido de la pestaña                     │  Vista previa (fija)        │
│                                              │  claro │ oscuro             │
└──────────────────────────────────────────────┴─────────────────────────────┘
```

| Pestaña | Contenido |
|---|---|
| **Tema** | Tarjetas de temas (una por tema). Modo: claro / oscuro / que cada usuario elija, y modo por defecto. Es lo único que la mayoría tocará. |
| **Colores** | Selector Claro \| Oscuro arriba. Grupos plegables: Principal y estados · Fondo, tarjetas, campos y bordes · Texto · Sidebar (íconos, ítem activo). Botón «Copiar al otro modo». |
| **Texto y diseño** | Fuente, tamaño del texto, densidad, redondeo, estilo (Clásico / Suave), sidebar plegable. |
| **Marca** | Barra superior, favicon, imagen de fondo (claro y oscuro). |
| **Perfiles** | Perfiles guardados (aplicar, guardar, eliminar) y el interruptor «permitir Mi apariencia». |

### Componentes propios (Blade, en `resources/views/components/`)

- `theme-card` — nombre, descripción, muestras de color de ambos modos, mini
  vista previa y marca de «seleccionado». Clic = aplicar el tema.
- `color-row` — etiqueta + selector de color + valor hex + aviso de contraste
  si baja de AA.
- `preview` — vista previa fija a la derecha, claro y oscuro lado a lado; se
  actualiza en vivo (reutiliza `live-preview` / `mini-preview`).
- `save-bar` — acciones siempre visibles (arriba; en móvil, fija abajo).

### Reglas

- Se elimina el interruptor «Configuración rápida / Personalización completa».
- La pestaña activa se conserva al guardar y al recargar (`persistTabInQueryString`).
- Un error de validación abre la pestaña (y el modo) donde está el campo.
- Los campos ocultos por pestaña o por modo se siguen guardando
  (`dehydratedWhenHidden`), como hoy.
- En pantallas angostas la vista previa pasa debajo y las pestañas hacen scroll horizontal.
- «Mi apariencia» usa el mismo editor con menos pestañas: **Tema**, **Colores** y
  **Texto** (solo tamaño). Sin Marca ni fuente.
- Todo texto nuevo en `es.json`.

**Hecho cuando:**
- Cada pestaña se ve completa a 1440×900 sin más de un scroll corto.
- Test: guardar desde cada pestaña conserva los valores de las demás.
- Test: un error en «Colores → Oscuro» abre esa pestaña y ese modo.
- Capturas de las 5 pestañas en claro y oscuro, y una a 400 px de ancho.

---

## T6 — Revisión de estilos en claro y oscuro

**Repo:** plugin · depende de T5 · la hace el revisor

Con el tema `safi`; muestreo con `turquesa` y `neutro`; estilos Clásico y Suave.

Pantallas: login · escritorio · listado (Equipos) · crear · ver · modal de
importación · menú de usuario · Mi perfil · `/admin/apariencia`.

Lista de control por pantalla y modo:
- [ ] Sidebar y fondo se leen como una sola superficie, sin línea ni salto de color.
- [ ] Tarjetas se separan del fondo con borde fino o sombra suave, no ambas marcadas.
- [ ] Botón primario: texto blanco legible; secundarios y de peligro distinguibles.
- [ ] Campos: borde visible en reposo, foco claro, error legible.
- [ ] Tablas: cabecera, filas alternas, hover y fila seleccionada.
- [ ] Badges de estado legibles.
- [ ] Sidebar: ítem activo evidente; íconos y grupos legibles.
- [ ] Modales, dropdowns y notificaciones con borde/sombra suficientes.
- [ ] Con barra superior activada, nada se solapa y la barra usa el mismo lienzo.
- [ ] Con «Extra grande» y densidad «Compacta» nada se corta.
- [ ] El modo oscuro no usa negro puro ni blanco puro en áreas grandes.

Cada hallazgo va a `../../.avance/revision-observacion/` con captura.

**Hecho cuando:** lista completa para `safi` en ambos modos y sin observaciones
abiertas de severidad alta.

---

## T6.1 — Ajustes de CSS tras la revisión (REV-T6)

**Repo:** plugin · **Archivo:** `resources/dist/apariencia.css`

1. Badges de ancho natural y ícono en línea con el texto (tablas e infolists):
   ```css
   .fi-ta-text-item:has(> .fi-icon), .fi-in-text-item:has(> .fi-icon) { display: flex; align-items: center; gap: .375rem; }
   .fi-ta-text.fi-ta-text-has-badges > .fi-badge, .fi-in-text.fi-in-text-has-badges > .fi-badge { width: fit-content; max-width: 100%; }
   ```
2. Textos de relleno con el color secundario del tema:
   `.fi-in-placeholder, .fi-ta-placeholder { color: var(--studio-muted-text-color); }`
3. Editor: dejar un solo botón de guardar (quitar las acciones del formulario de
   la página) y marcar los botones de la vista previa como decorativos.

**Hecho cuando:** capturas del listado y de la vista de Equipos en claro y oscuro
con «Sin asignar» de ancho natural y el ícono junto al Service Tag; suite en verde.

---

## T7 — Cierre

- `es.json` sin claves huérfanas (hoy 40) ni textos en inglés en el editor.
- README: quitar estilos, fondos y presets eliminados; documentar temas y pestañas.
- Resolver o cerrar OBS-005 (logo en oscuro).
- README, `docs/MANTENIMIENTO.md`, `CHANGELOG.md` y `ESPECIFICACION.md` al día.
- Suite del paquete en verde; tests de panel de la app sin regresiones
  (referencia: 211/214; los 3 de `TemaColoresRenderTest` son de D4).
- Tag de versión.

## Fuera de alcance

- Retirar «Tema y colores», TemaService y el stash de `main` (D4: lo hace Vladimir).
- Cambiar logos o la página Marca de la app.
- Publicar el repositorio en GitHub (pasos en `docs/MANTENIMIENTO.md`).
