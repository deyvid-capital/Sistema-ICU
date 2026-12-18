# A4. Referencias a rutas viejas

Búsqueda de `packages/capitalsafi`, `vendor/capitalsafi`, `vendor/deyvid-capital` y `documentacion-sistema-icu`.  
**No se editó ningún archivo.** El cierre del plan actualiza memoria, skills y docs.

Alcance pedido: `.claude/`, `.cursor/`, `.agents/`, `AGENTS.md`, `CLAUDE.md`, `Docs/` (excepto `Docs/Modulos-Internos/`), `README.md`.  
Aparte se listan docs que **ya estaban desfasadas** (ruta sin `capitalsafi/`) y archivos de código que el plan ya nombra, para el cierre.

## Sin coincidencias

| Sitio | Resultado |
|---|---|
| `.cursor/` | ninguna (solo skills de Laravel Boost) |
| `.agents/` | no existe en la raíz |
| `AGENTS.md` | ninguna (guidelines de Boost) |
| `CLAUDE.md` | ninguna |
| `README.md` | ninguna (solo URLs de packagist.org/packages/laravel) |
| `.claude/skills/` | ninguna |

## `.claude/memory/` → ruta nueva

| Archivo:línea | Hoy | Ruta / texto nuevo |
|---|---|---|
| `MEMORY.md:10` | `packages/capitalsafi/documentacion-sistema-icu` | `packages/Guia-de-Usuario` |
| `MEMORY.md:16` | `packages/capitalsafi` (apariencia) | `packages/Apariencia` |
| `MEMORY.md:17` | `packages/capitalsafi` (Breezy) | `packages/Perfil-y-Seguridad` |
| `plugin-apariencia.md:3` | `packages/capitalsafi/` | `packages/Apariencia` |
| `plugin-apariencia.md:8` | `packages/capitalsafi/filament-apariencia/` + git propio + path/`@dev` + producción `vcs` | módulo interno; un solo repo; ya no hay `vcs` |
| `plugin-apariencia.md:14` | Path dev `packages/capitalsafi/filament-apariencia` | `packages/Apariencia` |
| `plugin-apariencia.md:41` | `sail exec -w …/packages/capitalsafi/filament-apariencia` | pruebas en la suite del sistema |
| `plugin-apariencia.md:47` | tocar código en esa carpeta | `packages/Apariencia/` |
| `plugin-breezy.md:3` | `packages/capitalsafi/filament-breezy` | `packages/Perfil-y-Seguridad` |
| `plugin-breezy.md:8` | misma carpeta | `packages/Perfil-y-Seguridad` |
| `plugin-breezy.md:10` | clonar en `packages/capitalsafi/` antes de `composer install`; `vcs` en producción | ya no clonar paquetes; un `composer install` |
| `plugin-shield.md:8` | `packages/capitalsafi/filament-shield` | `packages/Roles-y-Permisos` |
| `guia-usuario-avance.md:3` | `documentacion-sistema-icu en packages/` | módulo `packages/Guia-de-Usuario` |
| `guia-usuario-avance.md:11` | paquete Composer aparte + `packages/capitalsafi/documentacion-sistema-icu/` + `/packages/` en gitignore | módulo versionado en el sistema |
| `guia-usuario-avance.md:23` | clonar el repo del paquete en `packages/documentacion-sistema-icu/` | ya no; `packages/Guia-de-Usuario` |
| `guia-usuario-avance.md:25` | avance en `packages/documentacion-sistema-icu/.avance/` | `.avance` del módulo; commits del repo sistema |
| `guia-usuario-avance.md:34` | `packages/capitalsafi/documentacion-sistema-icu/` | `packages/Guia-de-Usuario/` |
| `guia-usuario-avance.md:39` | Pint `packages/documentacion-sistema-icu/src` | `packages/Guia-de-Usuario/src` (`--dirty` sí lo verá cuando deje de estar ignorado) |
| `commits-sin-co-authored-by.md:12` | paquetes p. ej. `packages/capitalsafi/documentacion-sistema-icu` | un solo repo; la regla de commits sigue |
| `control-acceso-seguridad-usuarios.md:24` | guía en `packages/capitalsafi/documentacion-sistema-icu` | `packages/Guia-de-Usuario` |
| `cambios-sistema-2026-11-25-26.md:22` | `packages/capitalsafi/documentacion-sistema-icu` | bitácora histórica; al cerrar, o se deja como historia o se anota la carpeta nueva |
| `cambios-sistema-2026-12-09.md:18` | igual | igual (histórico) |
| `navegacion-grupos-enum.md:19` | nombra skills de `documentacion-sistema-icu` y `filament-apariencia` | skills dentro de `packages/Guia-de-Usuario` y `packages/Apariencia` |
| `cambios-sistema-2026-12-03.md:23` | igual | igual |

`plugin-shield.md` no está en el índice de `MEMORY.md` (sí apariencia, Breezy y guía). Da igual para el movimiento; al reescribir memoria se puede enlazar.

## `Docs/` (excepto Modulos-Internos)

| Archivo:línea | Hoy | Después |
|---|---|---|
| `Docs/Centro-de-Informes/06-plan-de-implementacion.md:55` | «paquete `documentacion-sistema-icu`» | módulo Guía de usuario |
| `Docs/Plugin-Documentacion-SistemaICU/README.md:1` | plugin `documentacion-sistema-icu` | documento de **plan ya superado** (igual que `Docs/Guia-SistemaICU`) |
| mismo, `:4-5` | `packages/documentacion-sistema-icu/` | `packages/Guia-de-Usuario/` |
| `:25` | repo privado aparte | ya no |
| `:70` | nombre Composer | histórico |
| `:78` | carpeta `documentacion-sistema-icu/` | histórico |
| `:108` | path + git ignorado | histórico |
| `:119` | versión `^1.0` en producción | ya no hace falta (T5 de la guía se cierra) |
| `:322-325` | decisiones 2026-11-13 de paquete aparte | anotar que el 2026-12-18 se revirtió a módulo interno |

## Fuera del alcance A4, pero hay que tocarlos en el cierre o en cada paso

Estos no estaban en la lista de A4; el plan ya los nombra o conviene no olvidarlos.

### Código / config del sistema (cada paso)

| Archivo:línea | Hoy | Después |
|---|---|---|
| `composer.json` require + `repositories` path | los 4 paquetes | autoload PSR-4; ver cada documento |
| `phpunit.xml:15` | `vendor/deyvid-capital/documentacion-sistema-icu/tests` | `packages/Guia-de-Usuario/tests` |
| `resources/css/filament/admin/theme.css:2` | `@import` vendor guía | `packages/Guia-de-Usuario/…` |
| `theme.css:5` | `@source packages/capitalsafi/filament-breezy/…` | `packages/Perfil-y-Seguridad/…` |
| `theme.css:9-10` | `@source` vendor guía | `packages/Guia-de-Usuario/…` |
| `config/documentacion-icu.php:7` | comentario «paquete deyvid-capital/…» | módulo |
| `app/Support/Guia/AnfitrionIcu.php:18` | «paquete documentacion-sistema-icu» | módulo |
| `.gitignore:30` | `/packages/` | versionar `packages/`; ignorar `packages/*/.avance/` |
| `bootstrap/cache/packages.php` | discovery de los 4 | se regenera al quitar paquetes |

No hay `vendor/capitalsafi` en el código de la app: Composer enlaza path, y Filament publica assets con el nombre `capitalsafi/filament-*`.

### Docs viejas ya desfasadas (ruta sin `capitalsafi/`)

| Archivo:línea | Hoy |
|---|---|
| `.Doc_Laravel_13/Documentacion Sistema/Guia-de-Usuario/README.md:8-9` | paquete aparte en `packages/documentacion-sistema-icu/` |
| mismo, `:15-17` | README/AGENTS/TAREAS bajo esa carpeta |
| mismo, `:63` | «Clonar ahí el repositorio del paquete» |
| `.Doc_Laravel_13/Documentacion Sistema/Configuracion-Tema-y-Marca/README.md:5` | `packages/capitalsafi/filament-apariencia/README.md` |

`.Doc_Laravel_13/` no estaba en la lista de A4. Si el cierre actualiza «memoria y skills», conviene incluir también `Docs/` de la guía y, si se sigue usando, `.Doc_Laravel_13/`.

## Skills dentro de los paquetes

A4 no pidió buscar dentro de `packages/`. Ahí hay skills y `.agente/` con las rutas viejas (p. ej. `filament-shield/.agente/skills/verificar.md` hace grep sobre `packages/capitalsafi/filament-shield/src`). Eso se corrige al mover cada módulo, no en el cierre de memoria del sistema.
