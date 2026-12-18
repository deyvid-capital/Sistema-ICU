# Inventario: lo que el Sistema ICU tenía propio de Shield

Estado al 2026-12-02, antes del fork. Columna «Destino»: dónde quedó.

| Archivo de la app | Qué hacía | Destino |
|---|---|---|
| `app/Filament/Resources/Roles/RoleResource.php` | Heredaba el `RoleResource` de Shield: hidratación con 1 consulta, sin `live()`, buscador + filtro por módulo + estado, «Marcar / Limpiar todo» | `src/Traits/HasGroupedPermissionForm.php` (vista agrupada). **Eliminado** de la app. |
| `app/Filament/Resources/Roles/PermissionMatrix.php` | Catálogo precalculado, lista blanca del guardado, `resolvePermissions()` masivo | `src/Support/PermissionCatalog.php`. **Eliminado**. |
| `app/Filament/Resources/Roles/Pages/{Create,Edit,View,List}Role.php` | Guardado con lista blanca y 1–2 consultas | `src/Resources/Roles/Concerns/SyncsRolePermissions.php`. **Eliminados**. |
| `app/Models/Concerns/MemoizesPermissionChecks.php` | Memoria por instancia de `hasPermissionTo` (cada permiso distinto seguía costando ≈0,35 ms) | `src/Concerns/HasFastPermissionChecks.php` + `src/Support/PermissionSnapshot.php` (todos los permisos en 2 consultas). **Eliminado**. |
| `app/Listeners/InvalidarPermisosMemorizados.php` | `KeyForgotten` de la caché de Spatie → invalida la memoria | Listener en `FilamentShieldServiceProvider`. **Eliminado**. |
| `config/filament-shield.php` → `custom_permissions` | Lista plana con comentarios como grupos | Grupos con `description` y `entity` (la app sigue siendo dueña del config). |
| `app/Providers/Filament/AdminPanelProvider.php` | `FilamentShieldPlugin::make()` + columnas | `FilamentShieldPlugin::capitalSafi()` + `entityParents()` (PDF de equipo/celular → entregas). |
| 30 archivos con `use BezhanSalleh\FilamentShield\...` (páginas, widgets, tests) | `HasPageShield`, `HasWidgetShield`, `Utils`, facade | Solo cambio de namespace a `CapitalSafi\Shield\...`. |

Tests de la app que cubren lo portado:
`tests/Feature/Filament/RolePermissionsFormTest.php`,
`tests/Feature/Models/UserPermissionMemoizationTest.php`,
`tests/Feature/Filament/SeguridadPageTest.php`.
