# Avance: PLAN-002 (marca centralizada) · **cerrado 2026-11-16** (T8 en producción, plan aparte)

Plan: `../.agente/planes/PLAN-002-marca-centralizada.md`

| Tarea | Qué | Estado | Responsable | Depende de | Revisión |
|---|---|---|---|---|---|
| T0 | Paquete de la guía, `composer install`, línea base y rama `retirar-tema-marca` | en curso: pasos 1–2 hechos; 3–5 pendientes (Docker/Sail) | Vladimir | — | — |
| T1 | Ruta segura para imágenes (`StudioImageProcessor`) | hecha | Auto | T0 | REV-P2-T1…T4 (corregida y aprobada) |
| T2 | Marca en el plugin: logos, alto, placa y favicon | hecha | Auto | T1 | REV-P2-T1…T4 (corregida y aprobada) |
| T3 | Evento `AparienciaActualizada` para auditoría | hecha | Auto | T2 | REV-P2-T1…T4 (corregida y aprobada) |
| T4 | Modo solo lectura para otros paneles (docs y test) | hecha | Auto | T2 | REV-P2-T1…T4 (test en verde) |
| T5 | App: `apariencia:importar-marca` | hecha | Auto | T3 | REV-P2-T5…T6 (16/16; obs. 4 baja) |
| T6 | App: retirar «Tema y colores» y «Marca e identidad» | hecha (app sin commit) | Auto | T5 | REV-P2-T5…T6 (corregida y aprobada) |
| T7 | Revisión final (seguridad, peso, visual, datos) | hecha | Claude Code | T6 | REV-P2-T7-2026-11-16 (aprobada; app 795/795, paquete 71/71) |
| T8 | Borrar datos antiguos en producción (plan aparte) | bloqueada | Vladimir | T7 + producción | — |

Decisiones D6–D10 aceptadas (2026-11-15): sin SVG, sin ICO (favicon desde un PNG), la guía usa el plugin en solo lectura, la tabla antigua se borra después de producción, y el plugin requiere `spatie/image`.

Observaciones abiertas que entran en este plan: OBS-002 (favicon en dos sitios: se resuelve con T6) y OBS-009 (seguridad de imágenes: T1 y T2).

---

# Avance — PLAN-001 (temas Capital SAFI) · **cerrado 2026-11-15**

Pendientes fuera de este plan: tag `v1.0.0` y GitHub (Vladimir), confirmar placa del logo (OBS-005), OBS-002 y OBS-003 (D4 / `main`). OBS-006 y tests REV-T6.1 hechos.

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
| T6.1 | CSS: badges, placeholders, un solo Guardar, logo_plate | hecha | Auto | T6 | REV-T6.1 (tests de obs. media añadidos) |
| T7 | Cierre: docs, traducciones, versión | hecha (tag pendiente) | Auto | T6.1 | REV-T7-2026-11-15 |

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

### PLAN-002 T5–T6 · Auto · 2026-11-15
Estado: por revisar (rama app `retirar-tema-marca`; Sail pendiente)
Archivos tocados (app):
- `ImportarMarcaAparienciaCommand` + `ImportarMarcaTest`
- Borrados: TemaColores, Marca, TemaService, observer, vistas, config/tema, tests viejos
- `AdminPanelProvider` respaldos fijos; `AnfitrionIcu` plugin solo lectura
- `AuditarApariencia` + `SeccionConfiguracion::Apariencia` + migración permisos
- Docs Configuracion-Tema-y-Marca apuntan al plugin
Verificación: `php -l` OK; `grep TemaService/TemaColores/Pages\Marca` solo enum @deprecated
  (+ AppearanceSetting en comandos legacy/T8 y tests de almacenamiento).
Notas: `AppearanceSetting` y tabla se conservan (T8). Listener registrado en AppServiceProvider.
Follow-up post-[Implement app T5-T6](41573090-5008-452c-8903-1dc87135bfcf): docs
`Plugin-Documentacion` y README de la guía ya no apuntan a `TemaService`.
Capítulo «Administración» del contenido de la guía: sin menciones a Tema/Marca
en el paquete (nada que editar ahí). Pint/tests siguen pendientes de Sail.

### PLAN-002 T1–T4 · Auto · 2026-11-15
Estado: por revisar (Sail/Docker no disponible para PHPUnit en esta sesión)
Archivos tocados (plugin):
- `src/Support/Images/*`, `Rules/ValidStudioImage`, `Enums/LogoPlate`, `Support/StudioBrand`,
  `Support/StudioAppearanceEvents`, `Events/AparienciaActualizada`
- Settings + migración `2026_11_16_000000_add_brand_logos_and_favicon_touch`
- Editor pestaña Marca, `AparienciaPlugin` logos, `StudioAssets` KEYS, styles/README
- Tests: `ImageProcessorTest`, `StudioBrandTest`, `ReadOnlyPanelTest`
- `composer.json` + lock: `spatie/image`
Verificación: `php -l` OK en clases nuevas; PHPUnit pendiente de Sail.
Notas: OBS-009 marcada resuelta en código. T5–T6 app en paralelo.
Auto-obs corregidas al vuelo: ValidStudioImage sin escribir disco; logo_plate string;
favicon genera par 32/180; perfiles excluyen marca.

### Post-cierre · OBS-008 modal Restablecer · Auto · 2026-11-15
Estado: hecha (hotfix; sin reabrir plan)
Archivos tocados: `StudioAppearanceEditor` (Actions reset/save con
`requiresConfirmation`), `es.json`/`ar.json`, CSS barra; eliminado `save-bar`
con `wire:confirm`.
Verificación: Docker/Sail no disponible; probar Restablecer → modal Filament.
Notas: OBS-008.

### Post-cierre · OBS-007 ToggleButtons tras reset · Auto · 2026-11-15
Estado: hecha (hotfix CSS/editor; sin reabrir plan)
Archivos tocados: `apariencia.css`, `StudioAppearanceEditor` (`edit_mode` required),
`ManagesStudioAppearance` (conserva edit_mode al reset); copia a `public/css/...`.
Verificación: Docker/Sail no disponible aquí; revisar visualmente Restablecer sin F5.
Notas: OBS-007 documentada.

### Post-cierre · tests REV-T6.1 + OBS-006 · Auto · 2026-11-15
Estado: hecha (sin reabrir plan)
Archivos tocados: `EditorsTest` (logo_plate + getFormActions); app `UserFactory` (teléfono local).
Verificación: PHPUnit paquete **49 OK** (387); `BajaDesdeUsuarioDesactivaAccesosTest` 4/4.
Notas: OBS-002/003 siguen de Vladimir (D4).

### T7 — Cierre · Auto · 2026-11-15
Estado: hecha (REV-T7; tag pendiente Vladimir)
Archivos tocados: `es.json`, `ar.json`, README, CHANGELOG; OBS-005 con `logo_plate`.
Verificación: PHPUnit en verde. Tag `v1.0.0` pendiente.
Notas / dudas: no se tocó «Tema y colores» de la app (D4).

### T6.1 — Ajustes CSS tras REV-T6 · Auto · 2026-11-15
Estado: hecha (REV-T6.1; tests de la obs. media añadidos después)
Archivos tocados: `apariencia.css`, páginas del editor, preview, `logo_plate`.
Verificación: capturas `t6.1/*`; tests logo_plate + Guardar único.
Notas / dudas: OBS-005 opción 2 en plugin.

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
