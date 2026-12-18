# 4. Roles y permisos (`packages/Roles-y-Permisos`)

Pantalla de roles y permisos, permisos agrupados por ubicación, grupos en
`custom_permissions`, generación de políticas y las consultas rápidas de permisos
(`HasFastPermissionChecks`). Es un fork de `bezhansalleh/filament-shield`.

**Es el módulo más delicado:** todo el control de acceso del sistema pasa por aquí. Se
mueve el último.

| | |
|---|---|
| Carpeta anterior | `packages/capitalsafi/filament-shield` |
| Paquete Composer anterior | `capitalsafi/filament-shield` (`@dev`) |
| Repo anterior | `github.com/deyvid-capital/filament-shield` (1 commit) |
| Namespace | `CapitalSafi\Shield\` → `packages/Roles-y-Permisos/src/` (el `Database\Factories` del paquete apunta a una carpeta que no existe; no se copia) |
| Provider | `FilamentShieldServiceProvider` |
| Alias | `FilamentShield` → `CapitalSafi\Shield\Facades\FilamentShield` |
| Historial | No se conserva: se copia el código. El repo viejo queda archivado |
| Licencia | MIT: `LICENSE.md` se queda en la carpeta |

## Dependencias que pasan al `composer.json` raíz

| Paquete | Instalada | Restricción en el raíz |
|---|---|---|
| `spatie/laravel-permission` | 8.5.2 | `^8.0` |
| `bezhansalleh/filament-plugin-essentials` | 1.3.0 | `^1.0` |
| `spatie/laravel-package-tools` | 1.93.3 | (ya agregada con Apariencia) |

## Qué se queda en la carpeta

`src/`, `resources/lang/`, `config/`, `stubs/` (políticas y seeder), `tests/`, `.agente/`,
`LICENSE.md`, `README.md`, `CHANGELOG.md`.

Se borra: `vendor/` (272 MB), `composer.json`, `composer.lock`, `bootstrap/` (de las pruebas
aisladas), `phpstan*.neon*`, `phpunit.xml.dist`, `pint.json`, `rector.php`, `.git/`.

## Puntos de atención

- **Pruebas (hecho 2026-12-18, decisión del usuario: borrar lo que no se usa y conservar lo
  importante):** línea base en el paquete viejo 219 ok + 13 omitidas. Se quitaron 60 que
  prueban funciones que el ICU no usa: tenancy (29, `permission.teams = false`),
  `shield:setup` (4), `shield:seeder` (21) y `enforcePolicies` (6). Las 149 Pest restantes
  (motor de claves, etiquetas, `shield:generate`, `shield:super-admin`, `resources.manage`,
  plugin y recurso de roles) se convirtieron a PHPUnit con el mismo número de casos. Suite
  `RolesPermisos`: 172 (23 propias + 149). Las ayudas de `Pest.php` (`declareAppModel`…)
  pasaron a métodos del `TestCase`; las migraciones de Spatie se leen del `vendor` raíz.

- **`HasAboutCommand`**: ya no usa `InstalledVersions`; la versión dice «módulo interno»
  (hecho).
- **Stubs:** los comandos de Shield buscan `stubs/` relativo al módulo; comprobar
  `shield:generate` en una prueba.
- **La configuración** `config/filament-shield.php` del sistema no cambia.
- **Seeder de permisos:** después de mover, correr `RolesPermissionsSeeder` en una base de
  prueba y comparar el número de permisos con el de antes (no debe cambiar).

## Verificación

- [ ] Roles y permisos: la pantalla abre, los grupos se ven igual y guardar un rol funciona.
- [x] Un usuario sin permiso recibe 403 donde corresponde (pruebas de políticas, en la suite completa).
- [x] `vendor/bin/sail artisan about` sin errores.
- [x] `UserPermissionMemoizationTest`, `RolePermissionsFormTest` y `SeguridadPageTest` en verde (tras arreglar el orden de las traducciones).
- [x] `composer.lock`: solo se quita `capitalsafi/filament-shield`. Pasan al raíz `spatie/laravel-permission` y `bezhansalleh/filament-plugin-essentials`; la sección `repositories` desaparece.
- [x] Suite completa en verde (1.498).
