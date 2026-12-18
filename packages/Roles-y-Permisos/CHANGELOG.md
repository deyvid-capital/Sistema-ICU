# Changelog

## Unreleased

- **Módulo interno (2026-12-18):** pasa a `packages/Roles-y-Permisos/` del Sistema ICU, sin
  historial (el repo `deyvid-capital/filament-shield` queda archivado). Pruebas Pest
  convertidas a PHPUnit en la suite `RolesPermisos`; fuera las de tenancy, `shield:setup`,
  `shield:seeder` y `enforcePolicies`. `artisan about` ya no consulta `InstalledVersions`.
- Identidad Capital SAFI: namespace `CapitalSafi\Shield`, paquete
  `capitalsafi/filament-shield`.
- Vista de roles agrupada por ubicación (`EntityLocator`, `PermissionCatalog`,
  `HasGroupedPermissionForm`).
- Grupos en `custom_permissions` (`CustomPermissionGroups`).
- Guardado con lista blanca y pocas consultas (`SyncsRolePermissions`).
- Consultas rápidas de permisos (`HasFastPermissionChecks`, `PermissionSnapshot`).
- Preset `FilamentShieldPlugin::capitalSafi()`.
- Corrección: claves de permiso de páginas/widgets por clase (no estáticas
  compartidas padre/hijo).
- Repo limpio: sin CI/docs del proyecto original, traducciones solo `es`/`en`,
  historial propio en `deyvid-capital/filament-shield`.

## Base

Derivado de [bezhansalleh/filament-shield](https://github.com/bezhanSalleh/filament-shield)
`4.3.1` (MIT).
