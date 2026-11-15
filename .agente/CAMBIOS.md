# Bitácora de cambios

Lo más nuevo arriba. Una línea por cambio: fecha · quién · qué · tarea.

## 2026-11-15
- Claude Code · T6.1 y T7 aprobadas (REV-T6.1, REV-T7). **PLAN-001 cerrado.** Pendientes: tag, tests de logo_plate, OBS-005/002/003/006.
- Claude Code · Reentrega de T4 y T5 aprobada. T6 hecha (REV-T6): sin observaciones altas; nueva T6.1 (CSS de badges y textos de relleno) y OBS-005 (logo en oscuro).
- Claude Code · Revisión de T3 (aprobada), T4 y T5 (con cambios): REV-T3, REV-T4, REV-T5. Fallo alto: las opciones de ToggleButtons se ven todas seleccionadas.
- Auto · T3: solo Clásico/Suave; sin vidrio/neón/minimal/aurora/árabe; `user_skins` → `allow_personal`; lienzo sidebar=fondo; OBS-004 resuelta.
- Auto · T1: obs. bajas del REV-T1 (footer 2FA + respaldos `--studio-*`) aplicadas en el commit.
- Claude Code · Revisión de T1 y T2: aprobadas (REV-T1, REV-T2). T3 desbloqueada. OBS-004 abierta.
- Auto · T2: se elimina el organizador del sidebar (código, CSS, traducciones, tests y docs). Migración `deleteIfExists('studio.navigation_layout')`.
- Auto · T1 (app): `theme.css` pasa tamaños de `px` a `rem`; superficies 2FA y scrollbar de tabs usan variables del plugin.
- Claude Code · PLAN-001 v2: decisiones D1–D5 de Vladimir (sidebar = fondo, solo Clásico y Suave, sin presets genéricos, no tocar «Tema y colores», editor por pestañas). Nueva T3 (simplificar) y T5 (editor). Sin cambios de código.
- Claude Code · Se crean `.agente/` y `.avance/` con el PLAN-001. Sin cambios de código.

## 2026-11-09 — creación del fork (Claude Code)
- Renombrado de `filamizer/filamizer` a `capitalsafi/filament-apariencia`
  (namespace `CapitalSafi\Apariencia`, rutas `/apariencia` y `/mi-apariencia`).
- Traducción completa al español (206 textos).
- Lato embebida como fuente por defecto; Google Fonts opcional; fuente árabe solo en RTL.
- `user_id` como texto (int, UUID, ULID).
- Barra superior activable; el menú de usuario se mueve con ella.
- Favicon subible con respaldo al del panel.
- Colores de íconos y de ítem activo del sidebar, por modo.
- Borrado de imágenes sin uso + comando `apariencia:limpiar`.
- Preset por defecto «Capital SAFI».
- El organizador del sidebar conserva etiquetas guardadas en otros idiomas.
- Tests: 28 (13 originales + 15 del fork). README y `docs/MANTENIMIENTO.md`.
