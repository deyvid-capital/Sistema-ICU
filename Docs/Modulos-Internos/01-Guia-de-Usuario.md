# 1. Guía de usuario (`packages/Guia-de-Usuario`)

Panel `/guia` con la guía de usuario del sistema: capítulos en Markdown, capturas
automáticas, PDF según permisos y buscador.

| | |
|---|---|
| Carpeta anterior | `packages/capitalsafi/documentacion-sistema-icu` |
| Paquete Composer anterior | `deyvid-capital/documentacion-sistema-icu` (`dev-main`) |
| Repo anterior | `github.com/deyvid-capital/documentacion-sistema-icu-` (46 commits, propios) |
| Namespace | `SistemaIcu\Documentacion\` → `packages/Guia-de-Usuario/src/` |
| Providers | `DocumentacionServiceProvider`, `DocumentacionPanelProvider` |
| Historial | Se conserva con `git subtree` |

## Dependencias

Todas las que pide (`filament/filament`, `illuminate/support`, `spatie/browsershot`) ya están
en el `composer.json` raíz. **No se agrega ninguna.**

## Qué se queda en la carpeta

`src/`, `resources/`, `config/`, `docs/` (capítulos y capturas), `scripts/` (capturas con
Puppeteer), `tests/`, `AGENTS.md`, `TAREAS.md`, `README.md`, `CHANGELOG.md`, `HISTORIAL.md`,
`.agents/skills/` y el enlace `.claude/skills`.

Se borra: `composer.json`, `.git/`, `.gitignore` propio (sus reglas pasan al raíz).

## Referencias que cambian

| Archivo | Antes | Después |
|---|---|---|
| `composer.json` | `require` `deyvid-capital/documentacion-sistema-icu` y repo `path` | `autoload.psr-4` `SistemaIcu\\Documentacion\\` |
| `bootstrap/providers.php` | (descubrimiento automático) | Los dos providers |
| `resources/css/filament/admin/theme.css` | `vendor/deyvid-capital/documentacion-sistema-icu/…` (1 `@import`, 2 `@source`) | `packages/Guia-de-Usuario/…` |
| `phpunit.xml` (suite `Documentacion`) | `vendor/deyvid-capital/documentacion-sistema-icu/tests` | `packages/Guia-de-Usuario/tests` |
| `.gitignore` | `/packages/` | `/packages/capitalsafi/` (hasta el cierre) y `packages/*/.avance/` |
| `config/documentacion-icu.php`, `AnfitrionIcu` | Comentarios que nombran el paquete | Nombran el módulo |

El código del módulo ubica sus archivos con `dirname(__DIR__)`, así que no depende de la
carpeta donde esté.

## Verificación

- [x] `vendor/bin/sail artisan test --compact --testsuite=Documentacion` en verde (44).
- [ ] `/guia` abre, el menú lateral y el buscador funcionan, las imágenes cargan.
- [ ] Descargar el PDF de un capítulo.
- [ ] `vendor/bin/sail artisan guia:capturar 01-primeros-pasos --sin-preparar` funciona.
- [x] `pnpm run build` sin errores; las clases `guia-*` están en el tema compilado.
- [x] Suite completa en verde (1.208).
- [x] `composer.lock`: solo se quitó `deyvid-capital/documentacion-sistema-icu`.

## Después

- Tarea **T5** de la guía (pasar de `path` a repo privado con versión fija) **deja de hacer
  falta**: se cierra en `TAREAS.md`.
- `AGENTS.md` del módulo: los commits ya son del repo del sistema; la regla de no usar `App\`
  sigue.
