# Skill: verificar un cambio

Todo corre dentro de Sail, desde la raíz de la app (`/proyectos/Sistema-ICU`).

## 1. Tests y Pint del módulo

```sh
vendor/bin/sail artisan test --compact --testsuite=RolesPermisos
vendor/bin/sail bin pint packages/Roles-y-Permisos --format agent
```

- Solo lo propio del fork: añadir `--filter=CapitalSafi`.
- Ya no hay PHPStan ni Pest propios (módulo interno desde 2026-12-18).

## 2. Aplicar en la app

```sh
vendor/bin/sail artisan optimize:clear      # si cambió config, traducciones o vistas
```

## 3. Tests de la app relacionados

```sh
vendor/bin/sail php -d memory_limit=1G artisan test --compact \
  tests/Feature/Filament/RolePermissionsFormTest.php \
  tests/Feature/Models/UserPermissionMemoizationTest.php \
  tests/Feature/Filament/SeguridadPageTest.php
```

Suite completa (≈10 min; nunca dos corridas a la vez):
`vendor/bin/sail php -d memory_limit=1G artisan test --compact`.

## 4. Ver el catálogo del ICU sin abrir el navegador

```sh
vendor/bin/sail artisan tinker --execute '
Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel("admin"));
foreach (app(CapitalSafi\Shield\Support\PermissionCatalog::class)->sections() as $s) {
    echo $s["description"], PHP_EOL;
    foreach ($s["rows"] as $r) { echo "   - ", $r["label"], PHP_EOL; }
}'
```

## 5. Capturas

`storage/app/ui-shots/shot.mjs` de la app (claro y oscuro), página
`/admin/shield/roles/{id}/edit`. Credenciales: las da Vladimir; no se escriben aquí.

## 6. Frontera

```sh
grep -rn "use App\\\\" packages/Roles-y-Permisos/src            # vacío
grep -rn "BezhanSalleh\\\\FilamentShield" packages/Roles-y-Permisos/src app tests config   # vacío
```

## Evidencia mínima para «por revisar»

Salida de (1) con totales; si se tocó la app, (3); si hay cambio visual, capturas; (6).
