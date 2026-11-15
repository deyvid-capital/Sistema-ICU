# OBS-005 — El logo pierde legibilidad en modo oscuro · Claude Code · 2026-11-15
Severidad: media
Dónde: login y cabecera del sidebar en modo oscuro (`t6/dark-login.png`, `t6/dark_admin.png`).
Qué pasa: el logo es azul oscuro sobre transparente. El tema antiguo de la app
ponía una placa blanca detrás en barras oscuras (`placaDeLogo` en TemaService);
con el plugin ese CSS ya no se inyecta.
Propuesta (elegir una):
1. Subir un logo para modo oscuro en la página Marca de la app (ya existe el campo).
2. Añadir al plugin, en la pestaña Marca, «Placa clara detrás del logo en modo
   oscuro» (`logo_plate`, booleano).
Estado: resuelta en plugin — opción 2: `logo_plate` (default true) en pestaña Marca;
placa blanca detrás de `.fi-logo` en modo oscuro (`data-studio-logo-plate=1`).
Vladimir puede subir además un logo oscuro en la app si lo prefiere.
