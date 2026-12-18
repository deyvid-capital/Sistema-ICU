# A3. Usos de las fachadas sin `use`

Búsqueda de `FilamentBreezy::` y `FilamentShield::` en `app/`, `resources/views/`, `config/`, `routes/`, `database/`, `tests/` y `packages/` (sin `vendor/`). También Blade (`@php`, `{{ }}`).

## Resultado corto

**Ningún uso del alias global sin `use` en la aplicación.**  
Los alias `FilamentBreezy` y `FilamentShield` hoy los registra el descubrimiento de paquetes (`bootstrap/cache/packages.php`). `config/app.php` **no tiene** clave `aliases`.

Tras quitar los paquetes Composer, esos alias **dejan de existir** salvo que se registren a mano. Como nadie los usa sin `use`, se puede:

- no registrarlos (más limpio), o
- registrarlos igual, por si algún Blade o tinker los usa después.

## FilamentBreezy

| Dónde | Qué hay |
|---|---|
| `app/`, `resources/`, `config/`, `routes/`, `database/`, `tests/` | **Ninguno** |
| Blade | **Ninguno** |
| Paquete Breezy | Solo la definición: `src/Facades/FilamentBreezy.php`, `src/FilamentBreezy.php`, alias en `composer.json` |

El código del ICU habla con Breezy por `BreezyPlugin`, páginas y Livewire, no por la fachada.

## FilamentShield

Todos los usos en el **sistema** llevan `use CapitalSafi\Shield\Facades\FilamentShield;`:

| Archivo | Líneas |
|---|---|
| `tests/Feature/Filament/RolePermissionsFormTest.php` | 6 (`use`), 77, 138 |
| `tests/Feature/Filament/SeguridadPageTest.php` | 8 (`use`), 83, 87, 118 |
| `tests/Feature/Filament/UsuariosPanelWidgetTest.php` | 19 (`use`), 68, 69 |

En `app/` solo aparece `FilamentShieldPlugin` (no la fachada): `AdminPanelProvider.php` líneas 28 y 153.

Dentro del **módulo** Shield, los `FilamentShield::` de `src/` también tienen `use CapitalSafi\Shield\Facades\FilamentShield` (p. ej. `HasPageShield.php:7`, `PermissionCatalog.php:8`, `GenerateCommand.php:10`). Las pruebas Pest/PHPUnit del paquete igual: `use` de la fachada o de la clase `CapitalSafi\Shield\FilamentShield` (el manager, no el alias).

No hay usos en Blade.

## Conclusión para el plan 03 y 04

- No hace falta buscar y reemplazar alias sueltos en la app.
- Si el README pide registrar alias en `config/app.php`, hoy esa clave no existe: habría que crearla. No es obligatorio para que el ICU compile, según esta búsqueda.
