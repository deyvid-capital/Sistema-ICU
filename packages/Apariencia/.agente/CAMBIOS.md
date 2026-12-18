# Bitácora de cambios

Lo más nuevo arriba. Una línea por cambio: fecha · quién · qué · tarea.

## 2026-11-16
- Claude Code · T7 aprobada (REV-P2-T7): seguridad (PHP pegado, SVG, bomba de 20000 px, rutas manipuladas), peso (favicon de 137 KB a 1,9 KB), capturas en claro y oscuro, barra superior, guía y PDF. App 795/795, paquete 71/71. **PLAN-002 cerrado.** README y CHANGELOG (`v1.0.0` / `v1.1.0`) al día.

## 2026-11-15
- Claude Code · Corrige las observaciones de REV-P2 (suite 71/71) y un fallo nuevo: la placa del logo no se guardaba (enum descartado en `sanitizeValues`). Icono táctil deducido del favicon, PNG comprimido, archivo dañado como error de campo, reset sin evento, `StudioBrand` sin memo estático. En la app: un solo listener de auditoría. T1–T6 hechas.
- Claude Code · Revisión de PLAN-002 (REV-P2-T1…T4, REV-P2-T5…T6). T5 hecha; el resto con cambios. Altas: suite del paquete en rojo (helpers de test), `favicon_touch` no se guarda, una subida inválida borra la imagen válida, auditoría registrada dos veces. OBS-009 fusionada (había dos archivos).
- Auto · PLAN-002 T1–T6: plugin (imágenes seguras, StudioBrand, evento, solo
  lectura) + app rama `retirar-tema-marca` (importar-marca, retiro Tema/Marca,
  auditoría Apariencia). T7 pendiente de Sail/revisión; T8 producción después.
- Auto · PLAN-002 T1–T4 (plugin): `StudioImageProcessor`, marca (`StudioBrand`),
  evento `AparienciaActualizada`, modo solo lectura; tests ImageProcessor /
  StudioBrand / ReadOnlyPanel. App T5–T6 en paralelo (rama `retirar-tema-marca`).
- Claude Code · PLAN-002 aprobado (D6–D10 según la recomendación). T0 pasos 1–2: guía clonada y enlazada (actualización parcial del lock solo con los dos paquetes locales); el build de Vite vuelve a funcionar.
- Claude Code · PLAN-002 (borrador): marca centralizada en el plugin, ruta segura de imágenes y retiro de «Tema y colores» / «Marca e identidad» de la app. OBS-009 (imágenes sin recodificar y SVG). En la app, `main` se puso al día con `origin` y lleva fusionada la integración del plugin, sin commit.
- Claude Code · Fix: la vista previa en vivo generaba la escala 50–950 mezclando con negro/blanco y el servidor usa `Color::generatePalette` (solo conserva el tono; luminosidad fija por tono). Con primarios oscuros (Azul SAFI) el `--primary-700` del botón Guardar salía casi negro hasta refrescar. `live-preview.blade.php` ahora replica la fórmula OKLCH de Filament (verificado: mismo valor que el servidor).
- Claude Code · Fix: error de Alpine en las tarjetas de tema (`@js($key)` dentro de los atributos de `<x-apariencia::theme-card>` no se compila y llegaba literal al navegador). Los `x-bind` pasan a `theme-card.blade.php`; test de regresión `test_theme_cards_render_valid_alpine_expressions`.
- Claude Code · T6.1 y T7 aprobadas (REV-T6.1, REV-T7). **PLAN-001 cerrado.** Pendientes: tag, tests de logo_plate, OBS-005/002/003/006.
- Claude Code · Reentrega de T4 y T5 aprobada. T6 hecha (REV-T6): sin observaciones altas; nueva T6.1 (CSS de badges y textos de relleno) y OBS-005 (logo en oscuro).
- Claude Code · Revisión de T3 (aprobada), T4 y T5 (con cambios): REV-T3, REV-T4, REV-T5. Fallo alto: las opciones de ToggleButtons se ven todas seleccionadas.
- Claude Code · 2026-12-18: se quita «Suave» y el selector de estilo; queda solo Clásico (pedido del usuario). Panel en español otra vez (traducciones registradas en `packageRegistered`).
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
