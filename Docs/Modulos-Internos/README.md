# Módulos internos: de paquetes separados a carpetas del Sistema ICU

Decisión del usuario (2026-12-18): los cuatro plugins propios dejan de ser **paquetes
Composer con repositorio propio** y pasan a ser **módulos dentro del repositorio del Sistema
ICU**. Cada uno sigue en su carpeta, con su código separado, pero sin `.git`, sin `vendor` y
sin `composer.json` propios.

**Objetivo:** centralizar estas funcionalidades para mantenerlas mejor: un repositorio, un
`vendor`, un `git pull` y un despliegue.

## Antes y después

| | Antes | Después |
|---|---|---|
| Ubicación | `packages/capitalsafi/<paquete>/` | `packages/<Módulo>/` |
| Repositorios | 1 del sistema + 4 de los paquetes | Solo el del sistema |
| Dependencias | Cada paquete con su `composer.json`, `composer.lock` y `vendor` (~660 MB) | Todas en el `composer.json` raíz; un solo `vendor` |
| Carga del código | Repos `path` + enlace en `vendor/` + descubrimiento de Laravel | `autoload.psr-4` del `composer.json` raíz |
| Service providers | `extra.laravel.providers` de cada paquete | `bootstrap/providers.php` |
| `.gitignore` | `/packages/` ignorada: el código no viaja con el sistema | `packages/` versionada |
| Producción | Clonar 5 repos (o repos privados con versión fija, tarea T5 de la guía) | `git clone` + `composer install` |
| Otro equipo | `git pull` en 5 repos | Un `git pull` |

## Nombres de las carpetas

| Módulo | Carpeta nueva | Carpeta anterior | Namespace (no cambia) | Repo anterior |
|---|---|---|---|---|
| Panel de la guía de usuario | `packages/Guia-de-Usuario` | `packages/capitalsafi/documentacion-sistema-icu` | `SistemaIcu\Documentacion\` | `deyvid-capital/documentacion-sistema-icu-` |
| Panel de apariencia | `packages/Apariencia` | `packages/capitalsafi/filament-apariencia` | `CapitalSafi\Apariencia\` | `deyvid-capital/filament-apariencia` |
| Perfil y seguridad del usuario | `packages/Perfil-y-Seguridad` | `packages/capitalsafi/filament-breezy` | `CapitalSafi\Breezy\` | `deyvid-capital/filament-breezy` |
| Roles y permisos | `packages/Roles-y-Permisos` | `packages/capitalsafi/filament-shield` | `CapitalSafi\Shield\` | `deyvid-capital/filament-shield` |

Los nombres siguen el estilo de `Docs/` (palabras con mayúscula inicial y guiones).

**Los namespaces, los nombres de vista (`filament-breezy::`, `filament-shield::`…), las
claves de configuración (`config('filament-shield…')`) y los nombres de assets
(`capitalsafi/filament-breezy`) no se cambian.** Renombrarlos tocaría cientos de archivos y
la base de datos (permisos, ajustes), sin ninguna ventaja. Solo cambia dónde vive el código.

## Estructura final

```
Sistema-ICU/
├── app/
├── packages/
│   ├── Guia-de-Usuario/        src, resources, config, docs, scripts, tests
│   ├── Apariencia/             src, resources, config, database, tests, LICENSE
│   ├── Perfil-y-Seguridad/     src, resources, config, database, routes, tests, LICENSE.md
│   └── Roles-y-Permisos/       src, resources, config, stubs, database, tests, LICENSE.md
├── vendor/                     el único vendor
└── composer.json               dependencias y autoload de los cuatro módulos
```

Cada módulo es una carpeta **solo con código**. Se borran: `vendor/`, `composer.lock`,
`.git/`, `composer.json` del paquete, y las herramientas de paquete suelto (phpstan,
rector, `phpunit.xml.dist`, testbench, `bin/`, `build/`, `package-lock.json`).

## Reglas que se mantienen

1. **Un módulo no usa `App\`.** Antes lo impedía el aislamiento del paquete; ahora lo vigila
   una prueba (`tests/Unit/ModulosSinDependenciaDeAppTest.php`) que falla si algún archivo
   de `packages/` importa `App\`. El sistema conecta con cada módulo por sus contratos y su
   configuración (por ejemplo, `AnfitrionIcu` para la guía).
2. **Licencias MIT:** Perfil y seguridad (Breezy) y Roles y permisos (Shield) son forks de
   paquetes públicos. Su `LICENSE.md` se queda en la carpeta del módulo.
3. **Las pruebas de cada módulo** corren en la suite del sistema (como ya hacía la guía con la
   suite `Documentacion`).
4. **`.avance/`** (notas de trabajo de Cursor, en los cuatro módulos) sigue sin subirse: pasa
   al `.gitignore` raíz como `packages/*/.avance/`. Las carpetas `.agente/` de Apariencia,
   Breezy y Shield (specs y skills) se versionan con el módulo, como `.agents/` de la guía.
5. **Pruebas:** cada módulo tiene su suite en `phpunit.xml` (`Documentacion`, `Apariencia`,
   `PerfilSeguridad`, `RolesPermisos`). La guía corre con `Tests\TestCase` de la app. Las
   pruebas propias de Apariencia, Breezy y Shield **siguen con Orchestra Testbench**, tal
   cual estaban (decisión del usuario, 2026-12-18): `orchestra/testbench` pasa al
   `require-dev` raíz (no va a producción) y cada una sigue probando el módulo aislado con
   su panel de prueba; la integración la prueban las de `tests/`. Las pruebas Pest (209 en Shield) se convierten a PHPUnit o se descartan si ya
   están cubiertas por pruebas del sistema; se decide con el usuario en ese módulo.

## Historial de git

- **Guía de usuario y Apariencia:** son propios. Su historial se conserva con una fusión al
  estilo `git subtree` (los commits del módulo pasan a ser antecesores del commit que lo trae,
  con el trailer `git-subtree-dir`). Se hace con comandos de bajo nivel (`read-tree --prefix`
  sobre un índice temporal + `commit-tree`) para **no tocar el índice ni otros cambios en
  curso** del usuario; `git subtree add` exige el árbol limpio. La carpeta vieja
  `packages/capitalsafi/<paquete>` no estorba: la ruta nueva es otra.
- **Breezy y Shield:** casi todo su historial es del paquete original (Breezy tiene 779
  commits ajenos; Shield, 1 commit). Se copia el código sin historial. El repo viejo queda
  archivado en GitHub como referencia.

## Orden de trabajo

De menor a mayor riesgo, **un commit por módulo** y la suite completa en verde antes y
después de cada uno:

| # | Módulo | Detalle | Estado |
|---|---|---|---|
| 0 | Suite completa de base | 2026-12-18: 1.208 pruebas en verde | [x] |
| 1 | Guía de usuario | [01-Guia-de-Usuario.md](01-Guia-de-Usuario.md) | [x] 2026-12-18, suite 1.208 en verde |
| 2 | Apariencia | [02-Apariencia.md](02-Apariencia.md) | [x] 2026-12-18, suite 1.280 en verde (72 del módulo) |
| 3 | Perfil y seguridad | [03-Perfil-y-Seguridad.md](03-Perfil-y-Seguridad.md) | [x] 2026-12-18, suite 1.326 en verde (46 del módulo) |
| 4 | Roles y permisos | [04-Roles-y-Permisos.md](04-Roles-y-Permisos.md) | [x] 2026-12-18, suite 1.498 en verde (172 del módulo) |
| 5 | Cierre | Ver abajo | [~] hecho lo del agente; faltan los pasos del usuario |

## Pasos comunes a cada módulo

1. Mover la carpeta: `packages/capitalsafi/<paquete>` → `packages/<Módulo>` (o `git subtree`
   si se conserva el historial).
2. Borrar `vendor/`, `composer.lock`, `.git/`, `composer.json` y las herramientas de paquete.
3. En el `composer.json` raíz:
   - Agregar el namespace en `autoload.psr-4` apuntando a `packages/<Módulo>/src/`.
   - Pasar a `require` las dependencias del módulo que el sistema no pida ya, **con la misma
     versión que está instalada** (ver cada documento).
   - Quitar el paquete de `require` y su repositorio `path`.
4. Registrar los providers en `bootstrap/providers.php`. Los alias globales de fachadas
   (`FilamentBreezy`, `FilamentShield`) **no se registran**: nadie los usa sin `use`
   (ver `ayuda/A3-fachadas.md`) y `config/app.php` no tiene clave `aliases`.
5. Actualizar las rutas que apuntaban a `vendor/<paquete>` o `packages/capitalsafi/…`
   (`theme.css`, `phpunit.xml`, comandos).
6. `composer remove <paquete>` / `composer update` solo de lo necesario, sin actualizar nada
   más. Comprobar con `git diff composer.lock` que no cambió ninguna otra versión.
7. `vendor/bin/sail artisan optimize:clear`, `filament:assets` si el módulo tiene assets, y
   `vendor/bin/sail pnpm run build` si toca estilos.
8. Pruebas del módulo y suite completa. Revisar la pantalla del módulo en el navegador.
9. Commit del sistema (sin push: lo hace el usuario).

## Cierre (paso 5)

- [x] `/packages/` ya no está en el `.gitignore`; solo queda `/packages/capitalsafi/`.
- [ ] Borrar `packages/capitalsafi/` (clones viejos con `.git` y `vendor`, unos 660 MB) y
  quitar `/packages/capitalsafi/` del `.gitignore`. **Lo decide el usuario.**
- [x] Sección `repositories` quitada del `composer.json` raíz.
- [x] Prueba `tests/Unit/ModulosSinDependenciaDeAppTest.php` (`f8da94c`).
- [x] Memoria actualizada (`.claude/memory`, nota `modulos-internos.md`, `686a99b`). Las
  skills de `.claude/` y `.cursor/` no citaban rutas viejas; las de cada módulo se
  corrigieron al moverlo.
- [ ] Revisar en el navegador `/guia`, Apariencia, Mi perfil y Roles.
- [ ] El usuario archiva en GitHub los cuatro repos viejos (no se borran).
- [ ] Borrar `AYUDA-TEMPORAL.md` y `ayuda/` cuando el usuario lo confirme.

### En la otra compu

```bash
git pull
rm -rf packages/capitalsafi            # clones viejos; ya no se usan
vendor/bin/sail composer install
vendor/bin/sail artisan optimize:clear
vendor/bin/sail artisan filament:assets
vendor/bin/sail pnpm run build
vendor/bin/sail artisan queue:restart
```
- Instrucciones para el otro equipo: `git pull`, borrar `packages/capitalsafi/`,
  `composer install`, `optimize:clear`, `pnpm run build`.

## Trampas encontradas al mover

- **Orden de carga de los providers.** Como paquetes, Laravel los descubría en orden
  alfabético y `capitalsafi/*` arrancaba **antes** que `filament/*`. Desde
  `bootstrap/providers.php` siempre van **después** de todos los paquetes de `vendor`. Shield
  falló por eso: el panel admin pide `filament-shield::filament-shield.nav.role.icon` al
  construirse, antes del boot de Shield, y el traductor guardaba el grupo vacío para `es`
  (13 pruebas de roles fallaban con «Svg … not found»). Arreglo: Shield registra sus
  traducciones ya en `packageRegistered()`. Si otro módulo muestra claves sin traducir,
  aplicar lo mismo.
- **`.env` del sistema dentro de Testbench.** En la suite conjunta, `APP_LOCALE=es` ya está
  cargado cuando corren las pruebas de los módulos; sus `TestCase` fijan `app.locale = en`.
- **`base_path()` en Testbench** apunta a la app esqueleto, no al sistema: las rutas al
  `vendor` raíz se escriben con `dirname(__DIR__, 3)`.
- **`git archive` respeta `export-ignore`:** en Breezy y Shield omitía `tests/` y otras
  carpetas; se copiaron aparte.
- **Commits:** el usuario puede tener cambios en el índice; los commits de módulos se hacen
  con rutas explícitas (`git commit -- <rutas>`).

## Riesgos

| Riesgo | Cómo se evita |
|---|---|
| `composer update` sube versiones sin querer | Actualizar solo los paquetes tocados y revisar el diff de `composer.lock` |
| Falta una dependencia que antes traía el paquete | Lista por módulo con la versión instalada; la suite completa lo detecta |
| Un provider deja de cargarse (antes se descubría solo) | Registro explícito en `bootstrap/providers.php`; `artisan about` y pruebas |
| Assets o estilos que apuntaban a `vendor/` | Rutas listadas por módulo; `pnpm run build` y revisión en el navegador |
| Shield usa `InstalledVersions` para `artisan about` | Se ajusta en su paso (ver 04) |
| Romper permisos (Shield es la base de todo el acceso) | Último en moverse, con la suite completa y prueba manual de roles |
