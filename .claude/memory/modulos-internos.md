---
name: modulos-internos
description: "2026-12-18: los 4 plugins propios dejaron de ser paquetes Composer y son módulos internos en packages/<Módulo> del repo sistema; reglas, trampas y qué falta"
metadata:
  node_type: memory
  type: project
  originSessionId: 21ef8cd6-3646-460d-93a4-3d4d3172f902
  modified: 2026-12-18T22:09:34.084Z
---

El 2026-12-18, a pedido del usuario («Opción B»), los 4 paquetes de `packages/capitalsafi/*` (cada uno con git, vendor y composer.json propios) pasaron a **módulos internos versionados en el repo del sistema**:

| Carpeta | Namespace | Antes |
|---|---|---|
| `packages/Guia-de-Usuario` | `SistemaIcu\Documentacion\` | deyvid-capital/documentacion-sistema-icu |
| `packages/Apariencia` | `CapitalSafi\Apariencia\` | capitalsafi/filament-apariencia |
| `packages/Perfil-y-Seguridad` | `CapitalSafi\Breezy\` | capitalsafi/filament-breezy |
| `packages/Roles-y-Permisos` | `CapitalSafi\Shield\` | capitalsafi/filament-shield |

Reglas: un solo `composer.json` (autoload PSR-4 raíz; las dependencias de los módulos pasaron al `require` raíz; `orchestra/testbench` en require-dev), un solo `vendor`, sin `repositories`; providers en `bootstrap/providers.php` **antes** de `AppServiceProvider`. No se renombraron namespaces, vistas, claves de config ni assets (`public/css/capitalsafi/...` sigue igual). Historial de cada repo viejo fusionado con merge estilo subtree (trailers `git-subtree-dir`). `.gitignore`: `packages/*/.avance/`, `vendor/`, `node_modules/`. Suites en `phpunit.xml`: Documentacion, Apariencia, PerfilSeguridad, RolesPermisos (Apariencia/Breezy/Shield corren con Testbench; la guía con la app). Suite completa: **1498 verdes**. `tests/Unit/ModulosSinDependenciaDeAppTest.php` falla si un módulo hace `use App\`.

Trampas:
- Los providers de `bootstrap/providers.php` cargan después de todos los de vendor; Shield necesitó `loadTranslationsFrom` en `packageRegistered()` (si no, el ícono del panel salía de una traducción cacheada vacía en `es`).
- `APP_LOCALE=es` del `.env` se filtra a Testbench en la suite combinada: los TestCase de los módulos fuerzan `en`.
- En Testbench `base_path()` es el esqueleto: rutas a vendor con `dirname(__DIR__, 3)`.
- Apariencia tuvo la misma trampa con su `es.json` (panel en inglés): ahora se registra en `packageRegistered()`. `tests/Feature/Modulos/TraduccionesDeModulosTest.php` comprueba los textos en español de los 3 módulos.
- Shield: los tests Pest se pasaron a PHPUnit; se borraron los de tenancy, EnforcePolicies y comandos seeder/setup (aprobado por el usuario).
- Pint `--dirty` ya ve los módulos (dejaron de estar ignorados).

Commits: 22aa4c2, dbe9787, 40b100f, 557206d, 58c419c, a77835a, f8da94c + cierre. Plan y detalle: `Docs/Modulos-Internos/`.

Hecho después (mismo día): borrados `packages/capitalsafi/` y los archivos de ayuda; Perfil y seguridad solo con `es`/`en`; Apariencia sin estilo «Suave». Pendiente: el usuario archiva los 4 repos de GitHub; revisión en navegador de /guia, Apariencia, Mi perfil y Roles. En la otra compu: `git pull`, borrar `packages/capitalsafi/`, `composer install`, `optimize:clear`, `filament:assets`, `pnpm run build`, reiniciar worker.

**Why:** centralizar las funcionalidades para mantenerlas mejor: un repo, un commit por cambio, sin clonar paquetes en cada equipo.

**How to apply:** el código de perfil/2FA, roles, apariencia y guía se toca en `packages/<Módulo>/`; sigue prohibido `use App\` ahí (el contacto con la app es por closures, contratos y config). Relacionado: [[plugin-apariencia]], [[plugin-breezy]], [[plugin-shield]], [[guia-usuario-avance]].
