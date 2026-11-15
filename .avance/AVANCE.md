# Avance — PLAN-001 (temas Capital SAFI)

Plan: `../.agente/planes/PLAN-001-temas-safi.md` · Reglas: `../.agente/README.md`

Estados: `libre` → `en curso` → `por revisar` → `hecha` (solo el revisor) · `con cambios` (vuelve a quien la hizo) · `bloqueada`

| Tarea | Qué | Estado | Responsable | Depende de | Revisión |
|---|---|---|---|---|---|
| T0 | Identidad git y commit base del paquete | parcial: commit base `5a5b006` hecho | Vladimir | — | — |
| T1 | `theme.css` de la app compatible con el plugin | hecha | Auto | T0 | REV-T1-2026-11-15 (aprobada, 3 obs. bajas) |
| T2 | Quitar el «Organizador del sidebar» | hecha | Auto | T0 | REV-T2-2026-11-15 (aprobada, 3 obs. bajas) |
| T3 | Simplificar: solo Clásico y Suave, sin vidrio/neón/aurora/árabe | hecha | Auto | T2 | REV-T3-2026-11-15 (aprobada, 2 obs. bajas) |
| T4 | Temas Capital SAFI + lienzo unificado + test de contraste | hecha | Auto | T3 | REV-T4 reentrega aprobada (2 obs. bajas) |
| T5 | Editor por pestañas con componentes propios | hecha | Auto | T4 | REV-T5 reentrega aprobada (3 obs. bajas) |
| T6 | Revisión de estilos en claro y oscuro | hecha | Claude Code | T5 | REV-T6-2026-11-15 (2 medias, 2 bajas) |
| T6.1 | CSS: badges, placeholders, un solo Guardar, logo_plate | por revisar | Auto | T6 | — |
| T7 | Cierre: docs, traducciones, versión | por revisar | Auto | T6.1, OBS-005 | — |

## Decisiones

| # | Tema | Respuesta | Fecha |
|---|---|---|---|
| D1 | Color del sidebar | Siempre igual al fondo; fondo suave definido en el plan (`#F4F7FA` / `#0B1620`) | 2026-11-15 |
| D2 | Estilos disponibles | Los elige el revisor: Clásico y Suave | 2026-11-15 |
| D3 | Presets genéricos | Se eliminan | 2026-11-15 |
| D4 | «Tema y colores» de la app | No tocar; Vladimir lo retira después en `main` | 2026-11-15 |
| D5 | Editor | Rediseñar en pestañas con componentes propios (T5) | 2026-11-15 |

## Registro por tarea

Al tomar o entregar una tarea, añade aquí una entrada (lo más nuevo arriba):

```
### T? — título · quién · fecha
Estado: en curso | por revisar
Archivos tocados:
Verificación: (salida de tests, rutas de capturas)
Notas / dudas:
```

### T7 — Cierre · Auto · 2026-11-15
Estado: por revisar
Archivos tocados: `es.json` (41 claves huérfanas), `ar.json`, README, CHANGELOG; OBS-005 cerrada con `logo_plate`.
Verificación: PHPUnit en verde con T6.1. Tag de versión pendiente de Vladimir (`v1.0.0`).
Notas / dudas: no se publicó tag ni se tocó «Tema y colores» de la app (D4).

### T6.1 — Ajustes CSS tras REV-T6 · Auto · 2026-11-15
Estado: por revisar
Archivos tocados: `apariencia.css` (badges, placeholders, logo plate), `ManageAppearance`/`MyAppearance` (`getFormActions=[]`), preview decorativo, `logo_plate` (settings, migración, pestaña Marca, styles).
Verificación:
- PHPUnit: **47 OK**
- Capturas: `storage/app/ui-shots/t6.1/{light,dark}_equipos.png`, `t6.1/dark-login.png` (placa blanca detrás del logo)
Notas / dudas: OBS-005 resuelta con opción 2 del plugin (`logo_plate` default true).

### Reentrega T4+T5 (obs. REV) · Auto · 2026-11-15
Estado: hecha (reentrega aprobada)
Correcciones REV-T4:
1. alta — `.fi-btn:not(label)` para no pintar ToggleButtons
2. media — `theme_base.*.sidebar_icon_color = null` (aplicar tema limpia íconos)
3. media — migración: preset null + primario custom → `theme=null` sin pisar colores; install fresco → safi
4–5. bajas — ThemeContrast desde keys del config; tests apply theme / theme=null / limpia íconos
Correcciones REV-T5:
2. media — colores en Grid 2/3 cols; grupos no principales colapsados
3. media — preview móvil `order: 2` (debajo de pestañas)
4. baja — quitado hint duplicado de save-bar
5. baja — clase `fi-studio-mini-button` en preview
Extra T3 bajas: sin `ranges` vacío; eliminado `StudioAppearanceTab`
Verificación: PHPUnit **47 OK** (376); capturas `t5-fix-colores-{light,dark}.png`, `t5-fix-tema-mobile-400.png`, `t5-fix-texto-light.png`
Notas: T6/T7 siguen del revisor (es.json huérfanas y README → T7).

### T5 — Editor por pestañas · Auto · 2026-11-15
Estado: por revisar (reentrega arriba)
…

### T4 — Temas Capital SAFI · Auto · 2026-11-15
Estado: por revisar (reentrega arriba)
…

### T3 — Simplificar estilos y opciones · Auto · 2026-11-15
Estado: por revisar
Archivos tocados: config, StudioSettings, StudioTheme, StudioPreferences, StudioAppearanceEditor, AparienciaPlugin, styles/live/mini-preview, apariencia.css; eliminados liquid-glass y readability; migración `2026_11_15_100000_simplify_studio_settings_for_safi`; langs; tests.
Verificación:
- PHPUnit: **29 tests OK** (160 assertions)
- `apariencia.css` sin `glass|neon|minimal` (~809 líneas)
- Migración aplicada; defaults restaurados (OBS-004): Capital SAFI / Lato / md
- Capturas: `storage/app/ui-shots/t3-classic-{light,dark}_equipos.png`, `t3-soft-{light,dark}_equipos.png`
Notas / dudas: presets genéricos fuera; queda solo `capital_safi` hasta T4.

### T2 — Quitar organizador del sidebar · Auto · 2026-11-15
Estado: hecha (REV-T2 aprobada)
Archivos tocados: eliminados `src/Navigation/`, `NavigationLayoutEditor`, `StudioSidebarTab`, vistas `navigation-editor*`; editados service provider, `ManageAppearance`, `StudioSettings`, `StudioTheme`, `InteractsWithStudioSettings`, `config/apariencia.php`, `apariencia.css`, `es.json`/`ar.json`, tests, README, MANTENIMIENTO; nueva migración `2026_11_15_000000_remove_navigation_layout_from_studio_settings.php`.
Verificación:
- `rg -ni 'navigation_layout|StudioNavigation|navigation-editor|fi-studio-nav' src resources config tests` → vacío
- PHPUnit paquete: **27 tests OK** (148 assertions); se quitó el test del organizador
- Migración aplicada; `filament:assets` + `optimize:clear`
- Capturas: `storage/app/ui-shots/t2-light_apariencia.png`, `t2-dark_apariencia.png` (sin pestaña Sidebar; menú con grupo Equipos)
Notas / dudas: claves huérfanas del organizador → T3; `StudioAppearanceTab` sin uso → T5.

### T1 — theme.css compatible con el plugin · Auto · 2026-11-15
Estado: hecha (REV-T1 aprobada; obs. 1–2 aplicadas en el commit)
Archivos tocados: `resources/css/filament/admin/theme.css` (app, rama `prueba/filamizer`)
Verificación:
- `grep -c 'px]' theme.css` = 0; sin `13px` en `@theme`
- `vite build` OK (`theme-CCf8Drq-.css`)
- Capturas Equipos: `t1-sm-light/dark_equipos.png` y `t1-xl-light/dark_equipos.png`
- Footer 2FA y `__step` usan `var(--studio-border/surface, …)` con respaldo
Notas / dudas: captura 2FA pendiente (obs. 3 baja). Ver OBS-004 (ajustes locales ≠ defaults).

### Línea base · Claude Code · 2026-11-15
Paquete: 28 tests en verde. App: 211/214 en `tests/Feature/Filament`
(fallan 3 de `TemaColoresRenderTest`, esperado hasta T6). Nada commiteado.
