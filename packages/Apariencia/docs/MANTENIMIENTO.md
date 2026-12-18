# Mantenimiento del paquete

Guía para versionar `capitalsafi/filament-apariencia` y actualizarlo en la
aplicación sin riesgo.

## Remoto

```sh
git remote -v
# origin  https://github.com/deyvid-capital/filament-apariencia.git
```

## Versionar

Usamos [SemVer](https://semver.org/lang/es/) con tags propios:

- `v1.0.1`: correcciones sin cambios de comportamiento.
- `v1.1.0`: funciones nuevas compatibles.
- `v2.0.0`: cambios que obligan a tocar la aplicación (otra API, migraciones
  que no se pueden revertir, cambio de versión mayor de Filament).

```sh
composer test
composer format
git tag v1.1.0 && git push origin v1.1.0
```

Anotar cada versión en `CHANGELOG.md`.

## Actualizar la aplicación

Siempre en una rama, nunca en producción:

```sh
git switch -c actualizar-apariencia
composer update capitalsafi/filament-apariencia
php artisan apariencia:install --migrate
php artisan test --compact tests/Feature/Filament
```

Si todo pasa, merge y despliegue. En el servidor solo se ejecuta
`composer install --no-dev` (usa el `composer.lock` commiteado) y
`php artisan migrate --force`.
