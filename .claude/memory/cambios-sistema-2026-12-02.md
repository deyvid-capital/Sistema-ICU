---
name: cambios-sistema-2026-12-02
description: "Bitácora 2026-12-02: Centro de Informes, C12 de la guía, recibos para varios equipos, selects legibles, aviso de fin de excepciones de software y Azure AD / unidades compartidas solo desde el usuario"
metadata:
  node_type: memory
  type: project
  originSessionId: 8f38e7e7-a589-4d3c-b4d8-9ef9909a6926
  modified: 2026-12-02T15:55:09.899Z
---

Continúa [[cambios-sistema-2026-11-27-12-01]]. El push lo hace el usuario.

- **Sistema (`main`), commit `2484b6e`:** cluster `InformesCluster` (/admin/informes) con Panel de control y 7 informes de solo lectura: Personal, Altas y bajas, Matriz de perfiles, Accesos (8 pestañas), Software y licencias (3 pestañas), Equipos y Celulares. Descarga CSV de lo filtrado (permiso `Export:Informe*` en custom_permissions) y Excel en la matriz; cada descarga queda en el registro de actividad (dominio `Informes`). Se borró `UserExporter`; la Matriz de perfiles salió del dashboard y la «Lista usuarios» de la tabla de usuarios. `Celular::asignacionActiva` es nueva. Plan y checklist: `Docs/Centro-de-Informes/`. Detalle y decisiones: [[centro-de-informes]].
- El usuario quitó a propósito los informes de firma digital y de seguridad y las tarjetas de indicadores. En la revisión se borraron los 4 métodos de `IndicadoresDeControl` que solo usaban esas tarjetas, junto con sus 2 pruebas (autorizado por el usuario). Se agregó `BusquedaYOrdenPorPersonaTest`. 69 pruebas del módulo en verde. Ese día no se corrió la suite completa.
- **Guía (paquete), commit `895227f`:** capítulo C12 Centro de Informes (11 capturas). Primeros pasos nombra el módulo en el menú. La prueba de permisos del contenido ahora acepta `View:<Página>` (páginas con HasPageShield) y los `custom_permissions`. Pendiente: `GuiaDemoSeeder` no siembra software ni licencias, así que la captura de Software y licencias sale vacía.

- **Recibos de equipo** (`f33b5df`, del usuario; `ada89b8`, correcciones mías): un recibo cubre varios equipos, con `equipos.recibo_equipo_id`. Se quitó el relation manager de recibos del equipo y se editó la migración original, así que hace falta `migrate:fresh`.
  - Corregí cuatro cosas: `syncEquipos` guarda equipo por equipo en una transacción (con `update()` masivo no quedaba auditoría); se rechaza un equipo que ya tiene otro recibo (antes se ignoraba en silencio); la ficha del equipo enlaza «Recibo de compra»; la búsqueda global vuelve a buscar por service tag.
  - Pendiente que decide el usuario: un recibo en la papelera sigue reteniendo sus equipos.
- **Selects legibles** (`79d83fb`, `0cc13d5`, `49f95a1`): CrudSelect de solo lectura en los clusters de Asignación y Celulares. Detalle: [[crudselect-componente]].
- `2c88381` tests al día con los cambios del usuario: la tarjeta de licencias del dashboard (activas e inactivas) y los datos técnicos obligatorios del celular.
- **Aviso de fin de excepciones de software** (`ba6301b`):
  - El comando `excepciones-software:avisar-fin` corre en el scheduler existente, cada hora de 08:00 a 18:00 (La Paz).
  - Avisa a los admins por campana y correo, con `NotifyExcepcionSoftware::finalizada()` y la preferencia «Eventos críticos», cuando una excepción **aprobada** llega a su `fecha_fin`. Avisa el mismo día de la fecha de fin.
  - Usa la columna `aviso_fin_enviado_at`, agregada en la migración original.
  - Si cambia la fecha de fin, el aviso se reprograma.
  - No se avisan las pendientes, las rechazadas ni las eliminadas.
  - La ficha muestra el estado del aviso.
- **Azure AD y unidades compartidas salen del cluster de Accesos** (pedido del usuario: se gestionan solo desde la ficha del usuario):
  - Se borraron `AzureAdResource` y `AccUdCompartidaResource`. Sus relation managers en la ficha del usuario tienen ahora el formulario, el infolist y la tabla, igual que se hizo con Cargos.
  - Sus permisos pasaron a `custom_permissions`.
  - Arreglos de paso:
    - Desde la ficha se podían registrar dos cuentas Azure AD para el mismo usuario. Ahora «Registrar cuenta» se oculta y se valida si ya hay una vigente.
    - El filtro «Local / Nube» tenía la clave mal escrita.
    - La fila del relation manager ya no lleva a la página del resource.
  - Tras borrar resources hay que correr `composer dump-autoload` (el classmap guarda las clases borradas) y `optimize:clear`.
- Pendiente de reemplazar con los mismos selectores: equipo (notas de salida y recepción, recibos) y usuario (unas 20 pantallas de accesos, licencias, software y movimientos). El usuario elige cuáles.

**Why:** constancia para el otro equipo del usuario.

**How to apply:** tras `git pull`, correr `vendor/bin/sail artisan migrate:fresh --seed` (cambió la migración de recibos) y `vendor/bin/sail pnpm run build`. Si no se rehace la base, al menos `vendor/bin/sail artisan db:seed --class=RolesPermissionsSeeder` para que super_admin reciba los permisos nuevos (Shield no los salta). Los roles los arma el usuario. Ver [[dashboard-widgets]].
