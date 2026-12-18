# REV-T6.1 — Ajustes de CSS tras REV-T6 · Claude Code · 2026-11-15
Veredicto: aprobada
Verificado (commit `4cdccfc`, capturas frescas del revisor en claro y oscuro):
- Badges «Sin asignar» de ancho natural en el listado y en la vista de Equipos.
- Ícono del Service Tag en línea con el texto.
- «Sin observaciones» / «—» con el color secundario del tema (legible en claro).
- Un solo botón de guardar: `getFormActions(): []` en `ManageAppearance` y `MyAppearance`.
- Botones de la vista previa decorativos.
- `logo_plate`: propiedad, default `true`, migración `2026_11_15_210000` aplicada,
  regla en `sanitizeValues`, interruptor en la pestaña Marca. En oscuro el logo
  queda sobre placa blanca en login y sidebar.
- Suite del paquete: 47 tests en verde.
Observaciones:
1. [media] `logo_plate` y `getFormActions()` no tienen test (regla 7 de la
   especificación). Faltan: «con `logo_plate` activo, la página emite
   `data-studio-logo-plate='1'`» y «el editor no muestra el Guardar de Filament».
   → **Resuelta** (Auto): `test_styles_emit_logo_plate_data_attribute_when_enabled` y
   `test_appearance_editors_hide_filament_form_save_action` en `EditorsTest`.
2. [baja] OBS-005 era una decisión de Vladimir; se implementó la opción 2 (placa en
   el plugin). Es la recomendable, pero queda pendiente su confirmación.
3. [baja] Con placa, el logo del login se ve algo más pequeño: el relleno se resta
   del alto configurado. Aceptable.
