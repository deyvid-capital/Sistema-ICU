# capitalsafi/filament-breezy

Perfil («Mi perfil»), autenticación de dos factores y sesiones de navegador para paneles Filament de **Capital SAFI**.

Fork de [`jeffgreco13/filament-breezy`](https://github.com/jeffgreco13/filament-breezy) (MIT). Mantenedor: Capital SAFI. Autores originales: Jeff Greco y Jacobtims.

## Instalación

Desde 2026-12-18 es un **módulo interno del Sistema ICU** (`packages/Perfil-y-Seguridad/`):
viaja con el repositorio del sistema y no tiene `composer.json`, `vendor` ni repositorio
propios (ver `Docs/Modulos-Internos/`). El `composer.json` raíz carga `CapitalSafi\\Breezy\\`
desde `packages/Perfil-y-Seguridad/src/` y `bootstrap/providers.php` registra
`BreezyServiceProvider`. Sus dependencias (`bacon/bacon-qr-code`, `pragmarx/google2fa`,
`mobiledetect/mobiledetectlib`, `web-auth/webauthn-lib`) están en el `composer.json` raíz.

Tras `composer install` en un equipo nuevo o en el servidor:

```bash
php artisan migrate          # tablas breezy_sessions y passkeys (ya existen en el ICU)
php artisan filament:assets  # copia CSS/JS a public/css|js/capitalsafi/filament-breezy
```

`resources/dist/filament-breezy.js` va ya compilado; si se cambia el JS fuente, se compila
desde el Vite del sistema (el `bin/build.js` del paquete no se trajo).

## Pruebas

Corren con Orchestra Testbench (del `require-dev` raíz), aisladas, con su panel de prueba.
Desde la raíz del sistema:

```bash
vendor/bin/sail artisan test --compact --testsuite=PerfilSeguridad
```

## Uso mínimo

```php
use CapitalSafi\Breezy\BreezyPlugin;

->plugins([
    BreezyPlugin::make()->myProfile(),
])
```

El ID del plugin sigue siendo `filament-breezy` (compatible con `filament('filament-breezy')->verify()`). Las tablas `breezy_sessions` y `passkeys` se conservan.

## Configuración

Publicar config (opcional):

```bash
php artisan vendor:publish --tag=filament-breezy-config
```

`breezy.morph_type`: `morphs` (enteros), `uuidMorphs` (UUID, como Sistema ICU) o `ulidMorphs`.

## Tailwind

En el `theme.css` del panel:

```css
@source '../../../../packages/Perfil-y-Seguridad/resources/**/*';
```

## Atribución

Copyright original © Jeff Greco / Jacobtims. Este fork se distribuye bajo la misma licencia MIT; ver `LICENSE.md`.

La API de opciones del preset `capitalSafi()` y el resto de personalizaciones se documentan al cerrar el plan (T8).
