# Avance — PLAN-001 (temas Capital SAFI)

Plan: `../.agente/planes/PLAN-001-temas-safi.md` · Reglas: `../.agente/README.md`

Estados: `libre` → `en curso` → `por revisar` → `hecha` (solo el revisor) · `bloqueada`

| Tarea | Qué | Estado | Responsable | Depende de | Revisión |
|---|---|---|---|---|---|
| T0 | Identidad git y commit base del paquete | parcial: commit base `5a5b006` hecho | Vladimir | — | — |
| T1 | `theme.css` de la app compatible con el plugin | hecha | Auto | T0 | REV-T1-2026-11-15 (aprobada, 3 obs. bajas) |
| T2 | Quitar el «Organizador del sidebar» | hecha | Auto | T0 | REV-T2-2026-11-15 (aprobada, 3 obs. bajas) |
| T3 | Simplificar: solo Clásico y Suave, sin vidrio/neón/aurora/árabe | por revisar | Auto | T2 | — |
| T4 | Temas Capital SAFI + lienzo unificado + test de contraste | por revisar | Auto | T3 | — |
| T5 | Editor por pestañas con componentes propios | por revisar | Auto | T4 | — |
| T6 | Revisión de estilos en claro y oscuro | bloqueada | revisor | T5 | — |
| T7 | Cierre: docs, traducciones, versión | bloqueada | revisor | T6 | — |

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

### T5 — Editor por pestañas · Auto · 2026-11-15
Estado: por revisar
Archivos tocados: `StudioAppearanceEditor` (Tabs tema/colores/texto/marca/perfiles), `ManagesStudioAppearance` (applyStudioTheme + abrir pestaña en error), vistas `components/{save-bar,theme-card,theme-cards,color-row,preview}`, CSS, langs, `EditorsTest`.
Verificación:
- PHPUnit: **44 tests OK** (353 assertions); tests de guardar entre pestañas y error en Colores→oscuro
- Sin «Configuración rápida / Personalización completa»
- Capturas: `t5-{tema,colores,texto,marca,perfiles}-{light,dark}.png` + `t5-tema-mobile-400.png`
Notas / dudas: «Mi apariencia» solo Tema / Colores / Texto; Marca y Perfiles quedan en el editor global.

### T4 — Temas Capital SAFI · Auto · 2026-11-15
Estado: por revisar
Archivos tocados: `config/apariencia.php` (theme_base + 6 temas), `StudioTheme`, `StudioSettings`, `StudioAppearanceEditor`, migración `2026_11_15_200000_replace_presets_with_safi_themes`, `ThemeContrastTest`, `InstallationTest`, `apariencia.css` (botón tono 700/800), langs.
Verificación:
- PHPUnit: **42 tests OK** (332 assertions); ThemeContrast 13/13
- Migración aplicada; defaults restaurados a `safi`
- Capturas Equipos 6×2: `storage/app/ui-shots/t4-{safi,confianza,cielo,turquesa,naturaleza,neutro}-{light,dark}_equipos.png`
Notas / dudas: en claro, `naturaleza.sidebar_active_color` = `#0E7A2A` (no `#13A538`) para cumplir AA 3:1 sobre `#F4F7FA`.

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
