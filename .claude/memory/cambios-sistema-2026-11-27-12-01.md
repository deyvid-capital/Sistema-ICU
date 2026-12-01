---
name: cambios-sistema-2026-11-27-12-01
description: "Bitácora 2026-11-27 al 2026-12-01: limpieza de resources con CrudSelect, celulares uuid/IMEI, Microsoft 365, área/cargo y fondo DAZA con CrudSelect; commits"
metadata:
  type: project
---

Continúa [[cambios-sistema-2026-11-25-26]]. Commits en `main` (el push lo hace el usuario):

- `05d2c9e` (11-26) CrudSelect sin temblor al hacer scroll (posición absoluta) y scrollbar delgado en todo el panel.
- `fcb8091` (11-27) Observaciones en Textarea en lugar de RichEditor (asignación y recepción de equipo); LicenciaUsuarioResource fuera del menú.
- `cd67dad`, `208febb`, `0d35df4`, `4898fe6` (11-29) Limpieza de resources: Software por cargo, máquinas virtuales y VPN, categorías de software, cargos, firmantes y cargadores de celular. Pasaron a CrudSelect o a relation managers. Nombres únicos en las migraciones originales. Detalle: [[inventario-eliminado-crudselect]].
- `55f3ca7`, `29620a7` (11-30) Celulares con id uuid, hasta dos IMEI en texto libre y sin papelera; cierre de asignaciones de celular al eliminar un usuario; observaciones escapadas en los PDF. Detalle: [[celulares-uuid-imeis-sin-papelera]].
- `bf82336`, `cc4d5ed` (11-30) Microsoft 365: sincronización de licencias en solo lectura vía Graph. Detalle: [[integracion-microsoft-365]].
- `cb228c9` (11-30) Zona horaria y locale en español por defecto; datos técnicos del celular obligatorios.
- `0b23097` (12-01) **Área y cargo del formulario de usuario con CrudSelect.** El cargo depende del área: filtra por ella, se crea dentro de ella y se limpia al cambiar de área. «Eliminar» solo sin uso (usuarios incluidos los eliminados; cargos, movimientos y software del cargo). Test: `UserAreaCargoCrudSelectTest`.
- `d985ae7` (12-01, del usuario) Fondo del acceso DAZA con CrudSelect (abreviatura única; eliminar solo sin accesos, ni eliminados). Test: `AccesoDazaFondosTest`.
- `7453e31`, `eb8b0ef`, `6e452c1` (12-01, del usuario) Formulario de celulares con datos obligatorios y mensajes de validación; tarjeta de licencias del dashboard (total, activas, inactivas); documentación de Filament Shield.

Nota: al correr `pint --dirty`, Pint también formatea los archivos que el usuario tiene a medio editar (el 12-01 quitó un `use` sin uso de `ResumenGeneralStats`). Avisarle cuando pase.

**Why:** constancia para el otro equipo del usuario.

**How to apply:** tras `git pull` en otro equipo, correr `vendor/bin/sail artisan migrate:fresh --seed` y `vendor/bin/sail pnpm run build`. Las reglas de commit siguen vigentes: [[commits-sin-co-authored-by]] y [[no-commit-sin-autorizacion]]. Patrón de los selects: [[crudselect-componente]].
