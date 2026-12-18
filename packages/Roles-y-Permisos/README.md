# capitalsafi/filament-shield

Roles y permisos ([spatie/laravel-permission](https://github.com/spatie/laravel-permission))
para paneles Filament de **Capital SAFI** / Sistema ICU.

Parte de [bezhansalleh/filament-shield](https://github.com/bezhanSalleh/filament-shield)
(MIT, base `4.3.1`). Este repositorio es el producto propio de Capital SAFI: se
evoluciona para el Sistema ICU; **no** se mantiene como fork sincronizado con el
original.

## Qué incluye

- **Permisos agrupados según dónde los ve el usuario**: menú lateral › grupo ›
  cluster, menú de usuario y otras pantallas, en el orden del menú. Buscador sin
  tildes, filtro por ubicación y por estado, contadores y «Marcar / Quitar» por
  sección.
- **Grupos de permisos personalizados** en `custom_permissions`, con descripción
  y la entidad a la que pertenecen.
- **Guardado seguro y rápido**: solo se guardan permisos conocidos, en 1–2
  consultas.
- **Consultas de permisos rápidas** (`HasFastPermissionChecks`): todos los
  permisos del usuario en 2 consultas por request, con las mismas respuestas que
  Spatie.

## Instalación (Sistema ICU)

Desde 2026-12-18 es un **módulo interno del Sistema ICU** (`packages/Roles-y-Permisos/`):
viaja con el repositorio del sistema y no tiene `composer.json`, `vendor` ni repositorio
propios (ver `Docs/Modulos-Internos/`). El `composer.json` raíz carga `CapitalSafi\\Shield\\`
desde `packages/Roles-y-Permisos/src/` y `bootstrap/providers.php` registra
`FilamentShieldServiceProvider`. Sus dependencias (`spatie/laravel-permission`,
`bezhansalleh/filament-plugin-essentials`, `spatie/laravel-package-tools`) están en el
`composer.json` raíz. `artisan about` muestra «módulo interno» como versión.

## Pruebas

PHPUnit con Orchestra Testbench (del `require-dev` raíz), aisladas, con sqlite en memoria.
Desde la raíz del sistema:

```bash
vendor/bin/sail artisan test --compact --testsuite=RolesPermisos
```

Las pruebas de tenancy, de `shield:setup`, de `shield:seeder` y de `enforcePolicies` se
quitaron (2026-12-18): el ICU no usa esas funciones.

Este módulo **reemplaza** a `bezhansalleh/filament-shield`: no pueden convivir.

## Uso

```php
use CapitalSafi\Shield\FilamentShieldPlugin;

->plugins([
    FilamentShieldPlugin::capitalSafi()
        ->entityParents([PdfEquipoResource::class => EntregaEquipoResource::class]),
])
```

Grupos de permisos personalizados y el trait del modelo `User`: ver
`.agente/ESPECIFICACION.md`.

## Desarrollo

Leer `.agente/README.md` antes de cambiar nada. Tests, PHPStan y Pint:
`.agente/skills/verificar.md`.
