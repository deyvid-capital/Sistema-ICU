# PLAN-001 — Temas Capital SAFI, limpieza y revisión de estilos

- **Estado:** activo · creado 2026-11-15
- **Pedido por:** Vladimir · **Revisor:** Claude Code
- **Tablero:** `../../.avance/AVANCE.md`

## Objetivo

1. Que `theme.css` de la app no interfiera con el plugin.
2. Quitar por completo el «Organizador del sidebar».
3. Reemplazar los presets genéricos por **temas de Capital SAFI** que se eligen
   con un clic (claro + oscuro a la vez); los ajustes a mano quedan como avanzado.
4. Revisar que los estilos sean adecuados para el sistema en claro y en oscuro.

## Decisiones pendientes (Vladimir)

Cada una tiene un valor por defecto; si no hay respuesta, se usa ese.

| # | Pregunta | Por defecto |
|---|---|---|
| D1 | ¿Los temas pueden dar al sidebar un color propio (como el antiguo «Corporativo SAFI», sidebar azul)? | **Sí.** Nueva clave `sidebar_background` (+ `dark_`); vacío = mismo color que el fondo (aspecto «todo uno»). |
| D2 | ¿Se mantienen los 5 estilos (Clásico, Vidrio líquido, Neón, Suave, Minimalista)? | **Dejar Clásico, Suave y Minimalista.** Vidrio y Neón se quitan del editor: no garantizan contraste AA. |
| D3 | ¿Se eliminan los presets genéricos (Royal Indigo, Forest Emerald…)? | **Sí**, solo temas SAFI. |
| D4 | ¿Se elimina de la app la página «Tema y colores» y su código de colores (TemaService)? | **Sí, al final (T6)**, conservando logos y la página Marca. |

## Orden y trabajo en paralelo

```
T0 ──► T1 (app)  ─────────────────────────────┐
   └─► T2 (plugin) ─► T3 ─► T4 ─► T5 ─► T6 ─► T7
```

- **T1 y T2 pueden ir a la vez** (uno en la app, otro en el plugin; no comparten archivos).
- T3, T4 y T5 tocan los mismos archivos del plugin: **uno a la vez**.
- Reparto sugerido con dos agentes: A = T1 → T4 (valores y test de contraste) → T6;
  B = T2 → T3 → T5. T7 lo cierra el revisor.

---

## T0 — Preparación (Vladimir)

1. Configurar identidad git en el equipo (`git config --global user.name/user.email`).
2. En el paquete, hacer el **commit de línea base** con el estado actual (pasos en
   `docs/MANTENIMIENTO.md`). Sin esto no se puede revisar el diff de cada tarea.
3. Responder D1–D4 (o aceptar los valores por defecto).

**Hecho cuando:** `git log` del paquete muestra el commit base y `git status` está limpio.

---

## T1 — `theme.css` de la app compatible con el plugin

**Repo:** app · **Archivo:** `resources/css/filament/admin/theme.css` (rama `prueba/filamizer`)

Problema: el plugin escala todo el panel con el tamaño base de `html`
(«Tamaño del texto») y recolorea superficies con variables. `theme.css` fija
tamaños en píxeles y algunos colores, que se quedan fuera de esos cambios.

Cambios:

1. `@theme { --text-sm: 13px; }` → `0.8125rem`.
2. Las 32 reglas `text-[Npx]` → `rem`:
   `10px→0.625rem`, `11px→0.6875rem`, `12px→0.75rem`, `13px→0.8125rem`,
   `14px→0.875rem`, `15px→0.9375rem`. Incluye las del bloque comentado de badges.
3. Página 2FA (`.icu-2fa-setup__*`): las tarjetas usan `bg-white/80`,
   `dark:bg-gray-900/60`, `border-gray-200`… → usar las variables del plugin
   `var(--studio-surface)` y `var(--studio-border)`. **No tocar**
   `__auth-card` ni `__qr`: son blancas a propósito (logo JPG y código QR).
4. Scrollbar de tabs: los `rgb(156 163 175 / …)` fijos → `color-mix` sobre
   `var(--gray-400)` para que sigan la escala de grises del tema.
5. No añadir reglas de color, fuente ni fondo: eso es del plugin.

Nota: en `main` hay un stash con este archivo dividido en parciales. Al
recuperarlo se aplica la misma conversión; `layout/canvas.css` y
`estilos.blade.php` dependen de TemaService y se descartan en T6.

**Hecho cuando:**
- `grep -c "px\]" theme.css` = 0 y no queda `13px` en `@theme`.
- Con «Tamaño del texto → Extra grande», etiquetas, tablas, sidebar y tabs crecen
  (captura antes/después en claro y oscuro).
- Con «Estándar» el panel se ve igual que antes (captura comparativa).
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
- `src/AparienciaServiceProvider.php`: quitar el `scoped(NavigationManager::class…)`
  y sus `use`. El panel vuelve a usar el menú de Filament tal cual.
- `src/Filament/Pages/ManageAppearance.php`: sin pestañas; el formulario es
  directamente el editor (`StudioAppearanceEditor::components(forUser: false)`
  bajo `statePath('studio')`). Revisar si `StudioAppearanceTab` sigue haciendo falta.
- `src/Settings/StudioSettings.php`: quitar `$navigation_layout`.
- `src/Support/StudioTheme.php` (`sanitizeValues`) y
  `src/Concerns/InteractsWithStudioSettings.php`: quitar `navigation_layout`.
- `config/apariencia.php`: quitar el bloque `navigation` y el default `navigation_layout`.
- `resources/dist/apariencia.css`: quitar el bloque `.fi-studio-nav*`
  (≈ líneas 781–1025; confirmar límites antes de cortar).
- `resources/lang/es.json` y `ar.json`: quitar las claves que solo usaba el
  organizador (Add group, Delete group, Drag to move, Sidebar Builder, …).
- Nueva migración en `database/settings/`: `deleteIfExists('studio.navigation_layout')`.
  La migración histórica `2026_10_23…add_navigation_layout…` **no se borra**.
- Tests: quitar `test_sidebar_labels_saved_in_other_languages_are_kept`; en
  `EditorsTest` quitar `assertSee('Sidebar Builder')`.
- `README.md` y `docs/MANTENIMIENTO.md`: quitar la sección y la fila del organizador.

No confundir con lo que **se queda**: estilo del sidebar (clásico / flotante /
plegable) y los colores de íconos e ítem activo.

**Hecho cuando:**
- `grep -rniE "navigation_layout|StudioNavigation|navigation-editor|fi-studio-nav" src resources config tests` no devuelve nada.
- La página `/admin/apariencia` carga sin pestaña «Sidebar» y el menú lateral de
  la app muestra sus grupos originales («Equipos»).
- Suite del paquete en verde.

---

## T3 — Temas completos (claro + oscuro) y selector de tema

**Repo:** plugin · depende de T2 y de D1, D3

Hoy un preset solo trae colores de un modo y el oscuro se deriva del gris. Un
tema SAFI debe definir **los dos modos** y, si D1 = sí, el sidebar.

1. Nuevo formato en `config/apariencia.php → themes`:

   ```php
   'safi' => [
       'label' => 'Corporativo SAFI',
       'description' => 'Sidebar en Azul SAFI, acentos en Azul Cielo.',
       'light' => [ 'primary', 'success', 'warning', 'danger', 'info',
                    'background', 'surface', 'input', 'border',
                    'text_color', 'muted_text_color',
                    'sidebar_background', 'sidebar_icon_color', 'sidebar_active_color',
                    'gray' => [50…950] ],
       'dark'  => [ …las mismas claves… ],
   ],
   ```
2. Si D1 = sí: claves `sidebar_background` y `dark_sidebar_background`
   (propiedad, default `null`, migración, `sanitizeValues`, `theme_keys`,
   regla CSS en `styles.blade.php`). El texto del sidebar se elige por contraste
   contra ese fondo (blanco o `text_color`), igual que hacía TemaService.
3. Editor: nueva primera sección **«Tema»** con una tarjeta por tema (nombre,
   descripción y muestras de color de ambos modos). Elegir un tema rellena
   **claro y oscuro a la vez**. Sustituye al selector «Paleta inicial».
4. Las secciones de color actuales pasan a «Personalización completa». Si se
   cambia un color a mano, el tema queda marcado como «Personalizado».
5. «Restablecer por defecto» = volver al tema por defecto (`safi`).
6. Perfiles y «Mi apariencia» siguen funcionando con las claves nuevas.

**Hecho cuando:**
- Test: elegir un tema guarda todos sus valores de claro y de oscuro.
- Test: cambiar un color a mano deja `preset = null` («Personalizado»).
- Test: `sidebar_background` inválido se descarta; vacío = automático.
- Captura de la sección «Tema» en claro y oscuro.

---

## T4 — Definir los temas de Capital SAFI

**Repo:** plugin · depende de T3

Valores **de partida** (el implementador los ajusta hasta pasar el test de contraste):

| Clave | Tema | Primario claro | Primario oscuro | Sidebar claro (D1) | Carácter |
|---|---|---|---|---|---|
| `safi` (defecto) | Corporativo SAFI | Azul SAFI `#003973` | Azul Cielo `#0081C1` | `#003973` | Institucional |
| `confianza` | Azul Confianza | `#006B96` | `#0081C1` | blanco | Sobrio, sidebar claro |
| `cielo` | Azul Cielo | `#0081C1` | `#0081C1` | blanco | Más luminoso |
| `turquesa` | Turquesa Lealtad | `#008A83` | Turquesa Respeto `#48B9B2` | `#006B96` | Acentos turquesa |
| `naturaleza` | Verde Naturaleza | `#13A538` | Verde Próspero `#9AC31C` | blanco | Verde |
| `neutro` | Neutro SAFI | `#003973` | `#0081C1` | blanco | Grises a partir de Gris SAFI `#949494` |

Comunes a todos: éxito `#13A538`, información `#0081C1`, advertencia `#D97706`,
peligro `#E11D48`. Gris: Slate, salvo `neutro`.

Oscuro, punto de partida para los temas azules (tomado de los temas que ya tenía
la app): fondo `#041421`, tarjetas `#0A2233`, campos `#0A2233`, borde `#16364D`,
texto `#FFFFFF`, texto secundario `#9DB2C4`, sidebar `#041E36`.

Tareas:
1. Escribir los 6 temas en `config/apariencia.php`; `defaults` = tema `safi`.
2. Quitar los presets genéricos (D3) y actualizar `InstallationTest`.
3. **Test de contraste** (`tests/Feature/ThemeContrastTest.php`) que recorre todos
   los temas y modos con `Filament\Support\Colors\Color::calculateContrastRatio`:
   - texto / tarjeta ≥ 4.5 · texto secundario / tarjeta ≥ 4.5
   - texto / fondo ≥ 4.5 · texto del sidebar / fondo del sidebar ≥ 4.5
   - ítem activo e íconos del sidebar / fondo del sidebar ≥ 3
   - borde de campos / tarjeta ≥ 1.3 (que se distinga)
4. Migración de ajustes: si el `preset` guardado ya no existe, pasar a `safi`.

**Hecho cuando:** el test de contraste pasa para los 6 temas × 2 modos y hay una
captura de «Equipos» (listado) por tema y modo (12 capturas).

---

## T5 — Revisión de estilos en claro y oscuro

**Repo:** plugin · depende de T4 y de D2

Revisar con el tema `safi` y repetir un muestreo con `turquesa` y `neutro`.

Pantallas: login · escritorio · listado (Equipos) · crear · ver · modal de
importación · menú de usuario · Mi perfil · `/admin/apariencia`.

Lista de control por pantalla y modo:
- [ ] Botón primario: texto blanco legible (hoy en claro sale celeste con texto
      oscuro cuando el tono 600 no da contraste; fijar tono 700/800).
- [ ] Botones secundarios, de peligro y deshabilitados distinguibles.
- [ ] Campos: borde visible en reposo, foco claro, error en rojo legible.
- [ ] Tablas: cabecera, filas alternas, hover y fila seleccionada.
- [ ] Badges de estado (éxito, advertencia, peligro, información) legibles.
- [ ] Tarjetas se separan del fondo (borde o sombra) en ambos modos.
- [ ] Sidebar: ítem activo evidente; íconos y grupos legibles.
- [ ] Modales, dropdowns y notificaciones con borde/sombra suficientes.
- [ ] Con barra superior activada, nada se solapa.
- [ ] Con «Extra grande» y densidad «Compacta» nada se corta.

Además:
- D2: retirar del editor los estilos que no cumplan (Vidrio líquido, Neón) y su
  CSS, o dejarlos fuera de las opciones.
- Quitar del editor lo que no aplica a este sistema (fuente árabe ya está oculta;
  revisar fondos «aurora»/«malla» según D2).

Cada hallazgo va a `../../.avance/revision-observacion/` con captura; los
arreglos se hacen en esta misma tarea si son de CSS/valores del tema.

**Hecho cuando:** lista de control completa para `safi` en ambos modos, sin
observaciones abiertas de severidad alta, y capturas adjuntas.

---

## T6 — Retirar el tema antiguo de la app

**Repo:** app · depende de T5 y de D4 = sí · **requiere confirmación expresa**

- Quitar la página `Configuracion/Pages/TemaColores.php`, las vistas
  `configuracion/estilos.blade.php`, `vista-previa.blade.php`,
  `muestras-marca.blade.php`, y de `TemaService` todo lo de colores.
- **Conservar** logos y la página Marca (`logoClaro`, `logoOscuro`, `altoLogo`,
  `placaDeLogo`, favicon de respaldo).
- `config/tema.php`: dejar solo `logo` y `favicon`.
- Tests: borrar o adaptar `TemaColoresPageTest`, `TemaColoresRenderTest` y las
  partes de color de `TemaServiceTest`.
- Menú de usuario: «Configuraciones» debe abrir la primera página que siga existiendo.
- Favicon: hoy se puede subir en Marca **y** en el plugin (gana el del plugin).
  Dejar uno solo o documentar la prioridad.
- Stash de `main`: aplicar solo la división en parciales de `theme.css` (+ T1);
  descartar `canvas.css` y los cambios de `estilos.blade.php`.

**Hecho cuando:** `tests/Feature/Filament` en verde completo (214 o los que
queden) y no hay referencias a `coloresDelPanel`, `variablesCss` ni `--icu-`.

---

## T7 — Cierre

- `es.json` sin claves huérfanas ni textos en inglés en el editor.
- README, `docs/MANTENIMIENTO.md`, `CHANGELOG.md` y `ESPECIFICACION.md` al día.
- Suite del paquete y tests de panel de la app en verde.
- Tag `v1.0.0` (o `v1.1.0` si ya se publicó la base).

## Fuera de alcance

- Rediseñar componentes de Filament más allá de colores, bordes y sombras.
- Cambiar logos o la página Marca.
- Publicar el repositorio en GitHub (lo hace Vladimir; pasos en `docs/MANTENIMIENTO.md`).
