# OBS-003 — Trabajo de UI guardado en un stash de `main` · Claude Code · 2026-11-15
Severidad: media
Dónde: repo de la app, `stash@{0}` («UI: estilos separados + fondo unificado sidebar/main»).
Qué pasa: contiene `theme.css` dividido en parciales y el fondo unificado hecho
con TemaService (`canvas.css`, `estilos.blade.php`). Lo segundo queda obsoleto
con el plugin; un stash se pierde con facilidad.
Propuesta: al volver a `main`, recuperar solo la división en parciales y descartar
el resto: el fondo unificado ya lo da el plugin (D1, sidebar = fondo).
Estado: abierta — fuera del PLAN-001 (D4: lo gestiona Vladimir en `main`)
