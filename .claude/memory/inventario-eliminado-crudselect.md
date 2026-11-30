---
name: inventario-eliminado-crudselect
description: Limpieza de resources innecesarios — Inventario (2026-11-26); Software por cargo, Virtual/VPN, Categorías, Cargos, Firmantes y Cargadores de celular (2026-11-29) eliminados; plan con los siguientes candidatos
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

## Virtual y VPN (2026-11-29, sin commit hasta que el usuario revise)
Resources Virtuals y RecursoVpns borrados; AccesoVirtualForm usa CrudSelect. Decisión del usuario: los inactivos se muestran marcados «(inactiva)/(inactivo)» con ícono NoSymbol, no se ocultan. Se agregó `getOptionLabelFromRecordUsing()` a CrudSelect. Nombres únicos validados en el modal (la BD no tiene índice único).

## Tanda del 2026-11-29 (sin commit; el usuario revisa antes)
- Índices únicos lower(nombre) en modelos_laptops, microprocesadores, memorias_ram, tarjetas_video, virtuales y recursos_vpn (migración 2026_11_30_024335) + regla App\Rules\NombreUnicoSinMayusculas en los formularios.
- CategoriasSoftware → CrudSelect en SoftwareForm; el código se genera del nombre (con sufijo si choca) y no cambia; no se eliminan categorías del enum ni con software.
- Cargos → todo en Áreas → Cargos (RM con formulario, tabla, infolist y «Software del cargo»); «Importar cargos» en el listado de Áreas. Se pierde la búsqueda global de cargos.
- Firmantes → trait App\Filament\Resources\Concerns\GestionaFirmantesDelDocumento; los 6 RM quedan de 2 líneas.
- CargadorCels + AsigCargadorCels → Celulares → Cargadores (RM nuevo) con CrudSelect de cargadores libres; el serial (PK) se valida contra eliminados también.
- Todos sus permisos van en custom_permissions.

## Pendiente grande
Las 9 tablas de acceso por usuario (AccUdCompartidas, AccesoDazas, AccesoInternets, AccesoSharepoints, AccesoSistemas, AccesoVirtuals, AzureAds, SoftwareUsuarios, LicenciasUsuarios) → una página «Reporte de accesos». Sus Schemas/Tables los reutilizan los RM del usuario y de los catálogos; requiere decisiones del usuario antes de empezar.

**Why:** cargar un equipo obligaba a salir a Inventario para crear un modelo.
**How to apply:** no reintroducir resources para estos catálogos; mejoras van en el CrudSelect del formulario. Relacionado: [[dashboard-widgets]]
