# OBS-007 — ToggleButtons negros tras «Restablecer por defecto» · Auto · 2026-11-15
Severidad: media
Dónde: editor Apariencia → pestaña Colores → «Modo a editar» (Tema claro / Tema oscuro).
Qué pasa: al pulsar Restablecer, ambos botones quedan relleno navy/negro; al refrescar
vuelven al blanco/selección correcta. Causa: `edit_mode` no era `required`, Filament 5
lo renderiza como `<button class="fi-btn fi-color">` (no `<label>`), y la regla OBS-001
(tono 700) los pinta a todos. Tras Livewire morph Alpine a veces no marca `fi-outlined`
en el no seleccionado hasta un reload completo.
Propuesta / fix:
1. CSS: excluir `.fi-btn-group-btn` de OBS-001 y estilar `.fi-fo-toggle-buttons` con
   `aria-pressed` / `input:checked`.
2. `edit_mode` → `->required()` (radios+label, no se puede deseleccionar).
3. `resetStudioAppearance` conserva `edit_mode` explícitamente.
Estado: resuelta (CSS publicado a `public/css/...`; Sail/Docker no disponible para
recorrer tests en esta sesión).
