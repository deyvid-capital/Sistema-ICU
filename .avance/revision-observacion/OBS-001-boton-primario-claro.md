# OBS-001 — Botón primario poco legible en modo claro · Claude Code · 2026-11-15
Severidad: media
Dónde: cualquier botón primario («Nuevo equipo», «Acciones») en modo claro.
Qué pasa: cuando el tono 600 de la paleta no da contraste AA con texto blanco,
Filament usa el tono 400 con texto oscuro; el botón sale celeste claro. Pasa con
Azul SAFI y Azul Cielo.
Propuesta: en el CSS del plugin, forzar para botones rellenos el tono 700
(hover 800) con texto blanco, excepto advertencia.
Estado: resuelta en T4 para botones normales; la regla alcanza también a ToggleButtons (ver REV-T4 obs. 1)
