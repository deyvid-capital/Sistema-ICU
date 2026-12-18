# A6. Revisión de la documentación del plan

Leídos `README.md` y los documentos 01–04. Nada de esto se editó en el plan.  
Versiones de `composer.lock` **coinciden** con las tablas de 02, 03 y 04. Commits de los repos: guía 46, apariencia 27, Breezy 779, Shield 1: coinciden.

## Bloqueantes o fáciles de pasar por alto

1. **Shield no tiene carpeta `database/`.**  
   El `composer.json` del paquete declara `CapitalSafi\Shield\Database\Factories\` → `database/factories`, pero esa ruta no existe. Las factories están en `tests/database/factories`. El plan 04 y el README («Qué se queda: `database/`») hay que corregirlos: no copiar un autoload a una carpeta vacía. El ICU no usa esas factories.

2. **`git subtree add` no puede escribir en un prefijo que ya existe.**  
   Hoy `packages/capitalsafi/documentacion-sistema-icu` y `filament-apariencia` son clones con `.git`. Hay que sacar esas carpetas del camino (moverlas fuera o borrar el clon) **antes** de `subtree add --prefix=packages/Guia-de-Usuario`. Si se hace `subtree` encima, falla. Alternativa más simple: copiar el árbol sin `.git` (se pierde el historial, igual que Breezy/Shield). El plan debería decir el orden exacto.

3. **Las pruebas de Shield son Pest (209) y Testbench.**  
   El 04 no menciona Pest ni Testbench. El sistema es PHPUnit. Meter `packages/Roles-y-Permisos/tests` en `phpunit.xml` sin convertir **no corre** esas Pest, y `Pest.php` escribe clases en `app/` del esqueleto. Ver `ayuda/A2-pruebas-filament-shield.md`. Hace falta una decisión: convertir, o correr solo `tests/CapitalSafi` + las del sistema.

4. **`HasAboutCommand` está confirmado.**  
   `InstalledVersions::getPrettyVersion('capitalsafi/filament-shield')` en `src/Concerns/HasAboutCommand.php:27`. Sin el paquete, `artisan about` puede fallar. El 04 lo dice bien.

5. **`config/app.php` no tiene `aliases`.**  
   El plan pide registrar `FilamentBreezy` y `FilamentShield` ahí. A3: nadie los usa sin `use`. Se puede omitir el alias. Si se registran, hay que **crear** la clave `aliases`.

6. **A1 ya está hecho** (los dos commits están en `origin/main`). El paso 0 del plan (suite completa en verde) **sigue sin evidencia**: la bitácora del 18 dice que la suite completa no se corrió.

## Huecos del plan (no bloquean, pero faltan)

7. **`.agente/` y `.avance/` de Apariencia, Breezy y Shield.**  
   El README solo habla de `.avance/` de la guía. Los otros tres tienen `.agente/` (specs, skills) y `.avance/`. Decidir si se versionan, se tiran o pasan a `Docs/`. Si se versiona `packages/` entero, esas carpetas entrarían al repo (hoy están dentro de clones ignorados).

8. **Qué se borra, lista incompleta.**  
   En los tres forks hay además: `.agente/`, `.avance/`, y en Shield `bootstrap/` de pruebas. Apariencia tiene `docs/MANTENIMIENTO.md` (el 02 sí deja `docs/`). Breezy ignora `docs` en su `.gitignore` propio.

9. **Suites PHPUnit nuevas.**  
   Solo la guía tiene suite `Documentacion`. 02/03/04 dicen «pruebas del módulo» pero no dicen si van a `phpunit.xml` como suites `Apariencia`, `Perfil`, `Roles` o a `tests/Feature`. Conviene copiar el modelo de la guía (ya usa `Tests\TestCase` de la app).

10. **Breezy: `config/`.**  
    No hay `config/filament-breezy.php` publicado en el sistema (sí `apariencia.php` y `filament-shield.php`). El provider del módulo tiene que seguir cargando `packages/Perfil-y-Seguridad/config`. El 03 no lo menciona.

11. **Apariencia: assets y `theme.css`.**  
    El 02 habla de `filament:assets`. `theme.css` no referencia la carpeta de Apariencia (los CSS van por asset publicado). El `@source` de Breezy sí hay que cambiarlo (el 03 lo dice). Falta `@source` / `@import` de Apariencia: no hay; no inventarlo.

12. **Passkeys en A5 y en el 03.**  
    El 03 pide verificar passkeys. El preset SAFI las tiene **apagadas**. La verificación debería ser: perfil, 2FA, sesiones y login 2FA. Passkeys solo si alguien las enciende.

13. **`UsersTable.php` staged** y `Docs/Modulos-Internos/` sin trackear. El paso 0/1 debería partir de un working tree limpio, o el primer commit de módulo se mezcla con ese cambio de tabla.

14. **Nombres de carpeta.**  
    `Guia-de-Usuario`, `Apariencia`, `Perfil-y-Seguridad`, `Roles-y-Permisos` encajan con `Docs/`. Namespaces y claves `filament-breezy` / `filament-shield` se quedan: de acuerdo, no renombrar.

15. **Guía: T5.**  
    El 01 cierra T5 de `TAREAS.md`. Correcto: deja de hacer falta el repo privado con versión fija.

16. **Orden Composer.**  
    `composer remove` de un path package con symlink: después hay que `dump-autoload`. El plan dice `composer remove` / `update` solo de lo tocado: bien. Tras el primer módulo, `packages/` deja de estar ignorada: `vendor/bin/sail bin pint --dirty` empezará a ver esos PHP.

17. **Provider de la guía.**  
    Hoy se descubren `DocumentacionServiceProvider` y `DocumentacionPanelProvider`. El 01 pide registrar los dos. El panel `/guia` deja de existir si falta el segundo.

18. **Cierre: instrucciones al otro equipo.**  
    Hoy cada PC clona 4 repos en `packages/capitalsafi/`. Tras el cambio: `git pull`, borrar esa carpeta vieja si quedó, `composer install`. El README lo dice. Añadir: no hace falta `git pull` dentro de cada plugin.

## Lo que está bien y no tocaría

- Un vendor, providers en `bootstrap/providers.php`, namespaces intactos.
- Guía y Apariencia primero; Shield al final.
- Licencias MIT de Breezy y Shield se quedan.
- Un módulo no usa `App\`; prueba `ModulosSinDependenciaDeAppTest` en el cierre.
- Versiones a pinear = las instaladas.

## Preferencia (no es un error)

Si `subtree` complica el paso 1–2, copiar el código sin historial también para la guía y Apariencia. Son 46 y 27 commits propios: se pueden conservar, pero el beneficio es archivo, no el día a día. El objetivo del usuario era un solo repo y un solo deploy.
