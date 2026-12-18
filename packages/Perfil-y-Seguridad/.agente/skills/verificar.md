# Skill: verificar un cambio

Todo corre dentro de Sail, desde la raíz de la app (`/proyectos/Sistema-ICU`).
En el host no hay Node ni PHP utilizables.

## 1. Tests del paquete

```sh
vendor/bin/sail artisan test --compact --testsuite=PerfilSeguridad
```

- Un solo test: `--filter=nombre_del_test`.
- Formato: `vendor/bin/sail bin pint packages/Perfil-y-Seguridad --format agent`.

## 2. Aplicar cambios del paquete en la app (desde T7)

```sh
vendor/bin/sail artisan filament:assets      # si cambió resources/css o resources/images
vendor/bin/sail artisan optimize:clear       # si cambió config, vistas o traducciones
vendor/bin/sail artisan migrate --no-interaction   # si hay migraciones nuevas
```

## 3. Tests de la app relacionados

```sh
vendor/bin/sail artisan test --compact tests/Feature/Auth
vendor/bin/sail artisan test --compact --filter='Breezy|Seguridad|DosFactores|TwoFactor|UsuariosPanel|Firma'
```

Suite completa (≈10 min, en segundo plano; sin `memory_limit` sale con 137):

```sh
vendor/bin/sail php -d memory_limit=1G artisan test --compact
```

Compara contra la línea base anotada en `../../.avance/AVANCE.md`. Todo fallo que no
esté ahí es regresión.

## 4. Compilar `theme.css` de la app (solo si se tocó)

```sh
vendor/bin/sail exec -u sail laravel.test bash -lc 'cd /var/www/html && ./node_modules/.bin/vite build'
```

pnpm no tiene red en el contenedor; por eso se llama al binario de Vite. Nunca npm.

## 5. Capturas

Mismos scripts que usa Apariencia (`storage/app/ui-shots/` de la app, ignorada por git):

```sh
vendor/bin/sail exec -u sail laravel.test node storage/app/ui-shots/shot.mjs light /admin/mi-perfil /admin/configurar-2fa
vendor/bin/sail exec -u sail laravel.test node storage/app/ui-shots/shot.mjs dark  /admin/mi-perfil /admin/configurar-2fa
```

Para ver el asistente hace falta un usuario de prueba con 2FA exigido y sin confirmar.
Las credenciales las da Vladimir; no se escriben en el repositorio. Al terminar, dejar
ese usuario como estaba (quitar `requiere_2fa` o resetear su 2FA).

## 6. Comprobaciones rápidas de la frontera

```sh
grep -rn "use App\\\\" packages/Perfil-y-Seguridad/src packages/Perfil-y-Seguridad/resources   # vacío
grep -rn "Jeffgreco13" packages/Perfil-y-Seguridad/src packages/Perfil-y-Seguridad/tests        # vacío desde T1
```

## Evidencia mínima para pasar a «por revisar»

- Salida de (1) con el total de tests.
- Si se tocó la app: salida de (3).
- Si hay cambio visual: capturas en **claro y oscuro**.
- Salida de (6).
