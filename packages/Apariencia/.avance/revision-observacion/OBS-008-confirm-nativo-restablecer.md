# OBS-008 — `confirm()` nativo al restablecer · Auto · 2026-11-15
Severidad: media
Dónde: barra «Restablecer por defecto» del editor de apariencia.
Qué pasa: el botón usaba `wire:confirm`, que abre el diálogo nativo del navegador
(«localhost dice…»).
Propuesta / fix: Action Filament `resetAppearance` con `requiresConfirmation()`,
modal propio (heading + descripción) y el mismo `resetStudioAppearance()`.
Estado: resuelta.
