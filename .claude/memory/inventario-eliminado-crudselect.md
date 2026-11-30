---
name: inventario-eliminado-crudselect
description: Limpieza de resources innecesarios — Inventario (2026-11-26) y Software por cargo (2026-11-29) eliminados; plan con los siguientes candidatos
metadata:
  node_type: memory
  type: project
  originSessionId: 33e22bc8-c914-4bee-aa89-8b95ca7e66f4
  modified: 2026-11-27T02:15:44.557Z
---

El 2026-11-26 el usuario pidió borrar el módulo Inventario (InventarioCluster, 4 resources y sus 4 importadores) por ineficiente. Los modelos, tablas y policies siguen: Equipo los usa por FK.

- EquipoForm usa `selectorDeCatalogo()` → CrudSelect con `optionsFromModel` + withCount de equipos (con eliminados); «Eliminar» solo si no hay equipos.
- Los permisos Create/Update/Delete de esos 4 modelos ya no salen de resources: están en `custom_permissions` de config/filament-shield.php.
- EquipoImporter crea el catálogo que falte (búsqueda sin distinguir mayúsculas) en vez de exigir que exista.
- Pendiente que el usuario dejó para después: badge/contador de equipos por opción.

## Software por cargo (2026-11-29)
Se borró el resource SoftwareCargos. El formulario de Cargo (CargoResource::form, que también usa Áreas → Cargos) tiene «Software del cargo», un multi-select que hace `dehydrated(false)` + `saveRelationshipsUsing` y crea o borra modelos SoftwareCargo uno por uno para que queden en la auditoría. Los permisos de SoftwareCargo están en custom_permissions.

## Siguientes candidatos (orden propuesto al usuario)
1. Virtuals + RecursoVpns → CrudSelect en el formulario de Acceso virtual (falta decidir si se ocultan los catálogos con estado=false).
2. CategoriasSoftware → CrudSelect en SoftwareForm (ojo: `codigo` = valor del enum CategoriasSoftware).
3. Cargos → ya existe el relation manager en Áreas; los campos de cargo en Usuario/Movimiento pasan a CrudSelect; el importador de cargos hay que reubicarlo.
4. Firmantes (oculto, revisar 6 referencias), CargadorCels + AsigCargadorCels dentro de Celulares.
5. Grande: las 9 tablas de acceso por usuario → una sola página «Reporte de accesos» (los relation managers del usuario ya las cubren).

**Why:** cargar un equipo obligaba a salir a Inventario para crear un modelo.
**How to apply:** no reintroducir resources para estos catálogos; mejoras van en el CrudSelect del formulario. Relacionado: [[dashboard-widgets]]
