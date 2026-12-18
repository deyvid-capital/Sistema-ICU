# 2. Apariencia (`packages/Apariencia`)

Panel de apariencia: temas SAFI, marca (logo, colores, tipografía) y ajustes guardados con
`spatie/laravel-settings`.

| | |
|---|---|
| Carpeta anterior | `packages/capitalsafi/filament-apariencia` |
| Paquete Composer anterior | `capitalsafi/filament-apariencia` (`@dev`) |
| Repo anterior | `github.com/deyvid-capital/filament-apariencia` (27 commits, propios) |
| Namespace | `CapitalSafi\Apariencia\` → `packages/Apariencia/src/` |
| Provider | `AparienciaServiceProvider` |
| Historial | Se conserva con `git subtree` |

## Dependencias que pasan al `composer.json` raíz

Con la versión que hoy está instalada:

| Paquete | Instalada | Restricción en el raíz |
|---|---|---|
| `filament/spatie-laravel-settings-plugin` | 5.12.3 | `^5.0` |
| `spatie/laravel-settings` | 3.10.3 | `^3.4` |
| `spatie/image` | 3.9.10 | `^3.6` |
| `spatie/laravel-package-tools` | 1.93.3 | `^1.93` |

## Qué se queda en la carpeta

`src/`, `resources/` (`dist/` con el CSS compilado, `fonts/`, `lang/`, `views/`), `config/`,
`database/` (`migrations/` y `settings/`), `tests/`, `docs/`, `LICENSE`, `README.md`,
`CHANGELOG.md`, `SECURITY.md`.

Se borra: `vendor/` (147 MB), `composer.json`, `composer.lock`, `phpunit.xml.dist`, `.git/`.

## Puntos de atención

- **Assets:** se registran con `package: 'capitalsafi/filament-apariencia'` y se publican
  en `public/css/capitalsafi/filament-apariencia/`. El nombre no cambia, así que la ruta
  pública tampoco. Tras mover: `vendor/bin/sail artisan filament:assets`.
- **Migraciones de ajustes** (`database/settings`): se cargan desde el provider. Comprobar que
  `migrate:status` no las muestra como pendientes.
- **Pruebas propias** (`tests/`): hoy usan testbench. Se adaptan para correr con la app (o se
  pasan a `tests/Feature/Apariencia`). Las pruebas que solo tenían sentido aisladas se
  quitan con permiso del usuario.

## Verificación

- [ ] Pantalla de apariencia: cambiar tema y marca, y ver el cambio en el panel.
- [ ] `ImportarMarcaAparienciaCommand` funciona.
- [ ] `filament:assets` y `pnpm run build` sin errores; estilos iguales.
- [ ] `git diff composer.lock`: solo cambia el paquete quitado.
- [ ] Suite completa en verde.
