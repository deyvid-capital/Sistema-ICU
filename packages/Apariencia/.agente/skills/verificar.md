# Skill: verificar un cambio

Todo corre dentro de Sail, desde la raíz de la app (`/proyectos/Sistema-ICU`).
En el host no hay Node ni PHP utilizables.

## 1. Tests del paquete (≈10 s)

```sh
vendor/bin/sail exec -u sail laravel.test bash -lc \
  'cd /var/www/html/packages/capitalsafi/filament-apariencia && vendor/bin/phpunit'
```

Un solo test: añadir `--filter=nombre_del_test`. Formato: `vendor/bin/pint`
(misma carpeta).

## 2. Aplicar cambios del paquete en la app

```sh
vendor/bin/sail artisan migrate --no-interaction        # si hay migraciones nuevas
vendor/bin/sail artisan filament:assets                 # si cambió resources/dist/*.css
vendor/bin/sail artisan optimize:clear                  # si cambió config o vistas
```

## 3. Tests de panel de la app (≈9 min; correr en segundo plano)

```sh
vendor/bin/sail artisan test --compact tests/Feature/Filament
```

Referencia actual: 211/214. Los 3 que fallan son de `TemaColoresRenderTest`
(tema antiguo desactivado; se resuelven en T6). Cualquier otro fallo es regresión.

## 4. Compilar `theme.css` de la app (solo si se tocó)

```sh
vendor/bin/sail exec -u sail laravel.test bash -lc \
  'cd /var/www/html && ./node_modules/.bin/vite build'
```

pnpm no tiene red en el contenedor; por eso se llama al binario de Vite. Nunca npm.

## 5. Capturas (Puppeteer dentro del contenedor)

Scripts en `storage/app/ui-shots/` de la app (carpeta ignorada por git):

```sh
# página completa visible: modo y rutas
vendor/bin/sail exec -u sail laravel.test node storage/app/ui-shots/shot.mjs light /admin/equipos/equipos /admin/apariencia
vendor/bin/sail exec -u sail laravel.test node storage/app/ui-shots/shot.mjs dark  /admin/equipos/equipos

# una sección del editor por su título
vendor/bin/sail exec -u sail laravel.test node storage/app/ui-shots/section.mjs light /admin/apariencia "Marca y barras" marca-light

# menú de usuario abierto
vendor/bin/sail exec -u sail laravel.test node storage/app/ui-shots/menu.mjs light nombre
```

Salen en `storage/app/ui-shots/*.png`. Las credenciales de prueba las da Vladimir;
no se escriben en el repositorio. Los dropdowns de Filament abren con `mousedown`.

Cada login del script crea una sesión del usuario de prueba; se cierran desde
Mi perfil → sesiones del navegador.

## 6. Cambiar ajustes sin usar la interfaz (para probar)

```sh
vendor/bin/sail artisan tinker --execute '$s = app(CapitalSafi\Apariencia\Settings\StudioSettings::class); $s->fill(["topbar" => true])->save();'
```

Dejar siempre los ajustes como estaban al terminar.

## Evidencia mínima para pasar a «por revisar»

- Salida de (1) con el total de tests.
- Si hay cambio visual: capturas en **claro y oscuro**.
- Si se tocó la app: resultado de (3).
