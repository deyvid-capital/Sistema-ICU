# Bitácora de cambios

Lo más nuevo arriba. Una línea por cambio: fecha · quién · qué · tarea.

## 2026-11-15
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
