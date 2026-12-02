---
name: cambios-sistema-2026-12-02
description: "Bitácora 2026-12-02: Centro de Informes (módulo de informes de solo lectura) con su commit en el sistema y el capítulo C12 de la guía"
metadata:
  node_type: memory
  type: project
  originSessionId: 8f38e7e7-a589-4d3c-b4d8-9ef9909a6926
  modified: 2026-12-02T15:55:09.899Z
---

Continúa [[cambios-sistema-2026-11-27-12-01]]. El push lo hace el usuario.

- **Sistema (`main`), commit «Centro de Informes»:** cluster `InformesCluster` (/admin/informes) con Panel de control y 7 informes de solo lectura: Personal, Altas y bajas, Matriz de perfiles, Accesos (8 pestañas), Software y licencias (3 pestañas), Equipos y Celulares. Descarga CSV de lo filtrado (permiso `Export:Informe*` en custom_permissions) y Excel en la matriz; cada descarga queda en el registro de actividad (dominio `Informes`). Se borró `UserExporter`; la Matriz de perfiles salió del dashboard y la «Lista usuarios» de la tabla de usuarios. `Celular::asignacionActiva` es nueva. Plan y checklist: `Docs/Centro-de-Informes/`. Detalle y decisiones: [[centro-de-informes]].
- El usuario quitó a propósito los informes de firma digital y de seguridad y las tarjetas de indicadores. En la revisión se borraron los 4 métodos de `IndicadoresDeControl` que solo usaban esas tarjetas, junto con sus 2 pruebas (autorizado por el usuario). Se agregó `BusquedaYOrdenPorPersonaTest`. 69 pruebas del módulo en verde. Ese día no se corrió la suite completa.
- **Guía (paquete), commit `895227f`:** capítulo C12 Centro de Informes (11 capturas). Primeros pasos nombra el módulo en el menú. La prueba de permisos del contenido ahora acepta `View:<Página>` (páginas con HasPageShield) y los `custom_permissions`. Pendiente: `GuiaDemoSeeder` no siembra software ni licencias, así que la captura de Software y licencias sale vacía.

**Why:** constancia para el otro equipo del usuario.

**How to apply:** tras `git pull`, correr `vendor/bin/sail artisan db:seed --class=RolesPermissionsSeeder` para que super_admin reciba los permisos nuevos (Shield no los salta). Los roles los arma el usuario. Ver [[dashboard-widgets]].
