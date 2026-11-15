# OBS-003 — Trabajo de UI guardado en un stash de `main` · Claude Code · 2026-11-15
Severidad: media
Dónde: repo de la app, `stash@{0}` («UI: estilos separados + fondo unificado sidebar/main»).
Qué pasa: contiene `theme.css` dividido en parciales y el fondo unificado hecho
con TemaService (`canvas.css`, `estilos.blade.php`). Lo segundo queda obsoleto
con el plugin; un stash se pierde con facilidad.
Propuesta: en T6, recuperar solo la división en parciales y descartar el resto.
El «fondo unificado» pasa a ser `sidebar_background` vacío en el plugin (D1).
Estado: asignada a T6
