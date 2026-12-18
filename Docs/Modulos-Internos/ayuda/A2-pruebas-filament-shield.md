# A2. Inventario de pruebas: Roles y permisos (Shield)

Carpeta: `packages/capitalsafi/filament-shield/tests/`  
Hay **dos estilos**:

- `tests/CapitalSafi/*`: **PHPUnit** con `#[Test]`. Es lo propio del fork ICU.
- El resto (`Feature/`, `Plugin/`, `PluginTenancy/`): **Pest** (`it(`, `describe(`). Lo hereda el paquete original. `tests/Pest.php` asigna `TestCase` o `TenancyTestCase` según carpeta.

Todas las bases extienden Testbench. `TestCase` usa sqlite `:memory:`, factories en `tests/database/factories`, usuario fixture `Tests\Fixtures\Models\User`, y corre migraciones stub de Spatie desde `vendor/spatie/laravel-permission/…`.  
`permission.teams` en el ICU está en **`false`** (`config/permission.php`).

La memoria del plugin ya tenía pendiente **T6: Pest → PHPUnit** para Cursor. El sistema **no tiene Pest**. Convertir o no meter esas pruebas en la suite.

No se ejecutó nada. Conteos Pest = llamadas `it(` / `test(` al inicio de línea (sin expandir datasets `->with`).

## Tabla

| Archivo | Nº | Testbench | Pest | ¿Ya cubierta? | Propuesta |
|---|---|---|---|---|---|
| `TestCase.php` / `TenancyTestCase.php` / `Pest.php` | — | sí | Pest.php sí | no | No copiar Testbench. Tenancy: el ICU no usa equipos |
| `tests/database/*` (factories, migrations) | — | sí | no | no | Solo si se conservan pruebas aisladas; con la app se usan factories/seeders del ICU |
| `tests/Fixtures/**` (paneles, recursos de juguete, `SafiPanel`) | — | sí | mixto | no | **SafiPanel** sí hace falta para `PermissionGroupsTest`. El resto de fixtures del original, solo si se conservan esas Pest |
| `CapitalSafi/FastPermissionChecksTest.php` | 8 | sí | no | parcial | **Mover y adaptar.** `UserPermissionMemoizationTest` cubre la memoria en `User`; no todos estos casos (guard distinto, serialización, equipos/comodines) |
| `CapitalSafi/PermissionGroupsTest.php` | 15 | sí | no | parcial | **Mover y adaptar.** `RolePermissionsFormTest` cubre el formulario agrupado del ICU; no el fixture SafiPanel ni widget hijo |
| `Feature/Commands/CanGeneratePolicyTest.php` | 13 | sí | **sí** | no | Convertir solo si se sigue usando `shield:generate` de políticas. Si no, descartar con permiso |
| `Feature/Commands/GenerateCommandPolicyTest.php` | 5 | sí | **sí** | no | Igual |
| `Feature/Commands/SeederCommandTest.php` | 21 | sí | **sí** | no | El ICU siembra con `RolesPermissionsSeeder`, no con el seeder de Shield. Candidata a **descartar** |
| `Feature/Commands/SetupCommandTest.php` | 4 | sí | **sí** | no | Setup de paquete (`drop cascade` pgsql, etc.). Candidata a **descartar** |
| `Feature/Commands/SuperAdminCommandTest.php` | 15 | sí | **sí** | parcial | El ICU asigna super_admin en seeders/UI, no con ese comando. Descartar o dejar 1–2 si el comando sigue publicado |
| `Feature/EnforcePoliciesTest.php` | 6 | sí | **sí** | no | **Convertir** si las políticas se registran con `FilamentShield::enforcePolicies()`. Comprobar en el código de la app |
| `Feature/Permissions/CustomPermissionOptOutTest.php` | 9 | sí | **sí** | no | Convertir si se quiere seguir cubriendo el motor de claves |
| `Feature/Permissions/CustomPermissionTest.php` | 12 | sí | **sí** | parcial | El catálogo ICU usa `custom_permissions` agrupados |
| `Feature/Permissions/EntitiesPermissionsTest.php` | 6 | sí | **sí** | parcial | `RolePermissionsFormTest` ya lista entidades |
| `Feature/Permissions/FormatFaultToleranceTest.php` | 12 | sí | **sí** | no | Motor interno. Convertir o descartar con permiso |
| `Feature/Permissions/PermissionKeyBuilderTest.php` | 10 | sí | **sí** | no | Igual |
| `Feature/Permissions/PermissionKeyExamplesTest.php` | 3 | sí | **sí** | no | Igual |
| `Feature/Permissions/PermissionLabelingTest.php` | 21 | sí | **sí** | parcial | Etiquetas: el ICU usa las suyas en el formulario de roles |
| `Feature/Permissions/SeparatorCaseValidationTest.php` | 8 | sí | **sí** | no | Motor interno |
| `Feature/ResourceManageTest.php` | 6 | sí | **sí** | no | Recurso Manage de Shield original |
| `Plugin/PluginTest.php` | 14 | sí | **sí** | parcial | Preset/plugin: el ICU usa `FilamentShieldPlugin::capitalSafi()` |
| `Plugin/RoleResourceTest.php` | 15 | sí | **sí** | parcial | `RolePermissionsFormTest`, `SeguridadPageTest` |
| `PluginTenancy/PluginTest.php` | 8 | sí | **sí** | no | **Descartar.** Tenancy apagada |
| `PluginTenancy/RoleResourceTest.php` | 8 | sí | **sí** | no | **Descartar.** Tenancy |
| `PluginTenancy/SeederCommandTenancyTest.php` | 13 | sí | **sí** | no | **Descartar.** Tenancy |

**Totales aproximados:** 23 PHPUnit propias + 209 Pest = **232**.  
Pest: Feature commands 58, Feature permissions 81, Enforce 6, ResourceManage 6, Plugin 29, PluginTenancy 29.

## Cruce con pruebas del sistema

| Prueba del sistema | Qué cubre |
|---|---|
| `tests/Feature/Filament/RolePermissionsFormTest.php` | Catálogo vs formulario, grupos, guardar rol |
| `tests/Feature/Filament/SeguridadPageTest.php` | Permisos de UserResource y custom en Seguridad |
| `tests/Feature/Filament/UsuariosPanelWidgetTest.php` | Widgets descubiertos por Shield |
| `tests/Feature/Models/UserPermissionMemoizationTest.php` | `HasFastPermissionChecks` / snapshot |
| Muchas Feature de Filament | 403 / políticas por permiso |

## Recomendación para el paso 4

1. **Obligatorio:** adaptar `CapitalSafi/*` (23) a `Tests\TestCase` + `RefreshDatabase` + panel admin / `SafiPanel` si sigue haciendo falta.
2. **No meter las 209 Pest tal cual:** el sistema es PHPUnit; `Pest.php` declara helpers que escriben clases en `app/` del esqueleto Testbench (`declareAppClass`) — eso **rompería** el árbol real de la app.
3. Tenancy (29): descartar; `permission.teams = false`.
4. Comandos del original (setup/seeder/super-admin/generate): preguntar al usuario; el plan 04 pide comprobar `shield:generate` en una prueba, no conservar las 58.
5. El autoload del paquete apunta factories a `database/factories`, pero esa carpeta **no existe** (están en `tests/database/factories`). No copiar ese autoload al raíz.
