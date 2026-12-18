---
name: doc-icu-arquitectura
description: "Usar al crear o modificar el código PHP del plugin documentacion-sistema-icu (la guía de usuario del Sistema ICU como paquete Composer aparte): estructura del paquete, proveedores, panel de Filament, contrato con el sistema anfitrión, configuración, lector de contenido, PDF y tests. También al cambiar el contrato con el sistema anfitrión o el lector de contenido."
---

# Plugin de documentación: arquitectura

Antes de empezar lee `README.md`, `AGENTS.md` y tu tarea en `TAREAS.md`, en la raíz del
paquete. Esta skill resume las reglas que no se negocian.

## Qué es

Un paquete Composer privado (`deyvid-capital/documentacion-sistema-icu`, namespace
`SistemaIcu\Documentacion`) con la guía de usuario del Sistema ICU: un panel de Filament en
`/guia`, el contenido en Markdown, las capturas y el PDF. Es solo para este sistema.

Vive en `packages/documentacion-sistema-icu/` dentro del proyecto del sistema, con su
propio repositorio git; Composer lo enlaza en `vendor/deyvid-capital/`. Todos los comandos
se corren desde la raíz del Sistema ICU.

Stack del anfitrión: PHP 8.5, Laravel 13, Filament 5, Livewire 4, Tailwind 4, PostgreSQL,
Redis, Sail. Permisos con Filament Shield (`ViewAny:Equipo`, `Create:Equipo`…).

## Mapa del paquete

| Carpeta | Qué hay |
|---|---|
| `src/Contenido/` | `Guia` (lee `docs/` numerado con frontmatter), `Capitulo`, `Pagina`, `Permisos`, `RenderizadorMarkdown` |
| `src/Filament/Pages/` | `Inicio` y `VerPagina`; `Concerns/DescargaGuiaEnPdf` |
| `src/Http/Controllers/` | Imágenes autenticadas y descarga del PDF |
| `src/Pdf/` | `GuiaPdf` (qué entra, clave, generar, limpiar), `GeneradorPdf` (Browsershot), `GenerarGuiaPdfJob` |
| `src/Console/` | `guia:capturar`, `guia:preparar-demo` (interno), `guia:limpiar-pdf` |
| `src/Contracts/Anfitrion.php` | El único contrato con el sistema |
| `src/DocumentacionServiceProvider.php` | Configuración, contenido, vistas, comandos, tarea programada |
| `src/DocumentacionPanelProvider.php` | El panel `guia` y su menú |
| `resources/views/` | Vistas con prefijo `documentacion-icu::` |
| `docs/`, `scripts/`, `tests/` | Contenido, script de capturas y tests |

La versión que funcionaba dentro del sistema, con la edición desde el navegador, está en
la rama `guia-usuario-base` del Sistema ICU. Sirve de referencia; no se fusiona.

**La edición desde el navegador no está en esta versión**, por decisión del usuario. No la
reintroduzcas sin que la pida.

## Regla 1: ningún `use App\...`

El plugin no conoce al sistema. Hay un solo punto de contacto, `Contracts\Anfitrion`, que
el sistema implementa en `App\Support\Guia\AnfitrionIcu`:

| Método | Para qué |
|---|---|
| `personalizarPanel(Panel)` | Tema, logo, colores, fuentes y middleware propio (2FA) |
| `disco()` | Disco confidencial de los PDF |
| `urlDelSistema()` | Destino de "Volver al sistema" |
| `logoParaPdf()` | Ruta del logo de la portada del PDF |
| `avisar($usuario, …)` | Aviso por la campana del sistema |

Lo demás va por `config/documentacion-icu.php`: `anfitrion`, `modelo_usuario`, `demo`
(seeder, base, usuario de demostración) y `pdf`.

- Si el paquete necesita algo nuevo del sistema, **agrega un método al contrato**, con su
  versión en `AnfitrionPorDefecto` y en `AnfitrionIcu`. Nunca un `use App\...`.
- Los usuarios se tipan como `Illuminate\Foundation\Auth\User`; para buscarlos,
  `config('documentacion-icu.modelo_usuario')::query()`.
- El seeder de demostración (`Database\Seeders\GuiaDemoSeeder`) vive en el sistema porque
  usa sus modelos. El paquete solo conoce su nombre por configuración.

Comprobación antes de terminar: `grep -rn "App\\\\" src resources` no devuelve nada.

## Regla 2: seguridad igual que hoy

Estas garantías ya tienen tests; al mudar, los tests se mudan con ellas y deben pasar.

- Lo que el usuario no puede ver responde **404**, igual que lo que no existe. La
  comprobación se repite en cada petición de Livewire, no solo al montar (`#[Locked]`).
- Sin permiso declarado, lo ve cualquier usuario del panel. Con permisos, basta uno. Una
  página exige además el permiso de su capítulo.
- Las imágenes se sirven por ruta autenticada, nunca desde `public/`. Los nombres se
  validan con expresión regular (sin `..`).
- El Markdown se convierte con `html_input => strip` y `allow_unsafe_links => false`.
- El PDF se identifica por un hash del contenido visible. La clave **nunca** llega por
  URL: se recalcula con el usuario en sesión.
- Los PDF van al disco confidencial que indica el anfitrión.
- El plugin no crea permisos nuevos.

## Regla 3: convenciones del proyecto

- Código, comentarios, nombres de clases y métodos en **español**, como el original
  (`capituloVisible`, `paginasVisiblesPara`).
- Llaves siempre; tipos de retorno y de parámetros explícitos; promoción de propiedades en
  el constructor; PHPDoc con formas de arreglo en vez de comentarios en línea.
- Clases de valor `final readonly`.
- Componentes de Filament con `::make()`. Acciones solo desde `Filament\Actions\`.
  Diseño (`Section`, `Grid`) desde `Filament\Schemas\Components\`.
- `$view` es `protected string`, no estático. `$navigationIcon` es
  `string | BackedEnum | null`.
- Todo se corre por Sail: `vendor/bin/sail artisan …`, `vendor/bin/sail pnpm …` (pnpm,
  nunca npm). Tras tocar PHP: `vendor/bin/sail bin pint --dirty --format agent`.
- No agregues dependencias a ningún `composer.json` o `package.json` sin aprobación del
  usuario. Tampoco borres tests.
- No hagas commits salvo que el usuario lo pida.

## Proveedores

`DocumentacionServiceProvider` registra la configuración, el singleton `Guia` (con la
carpeta `docs/` del paquete), el contrato `Anfitrion`, las vistas, los comandos y la
limpieza semanal de PDF. `DocumentacionPanelProvider` define el panel `guia`; al final
llama a `Anfitrion::personalizarPanel()`. Los dos se descubren solos por `composer.json`
(`extra.laravel.providers`).

Rutas dentro del paquete: `DocumentacionServiceProvider::raiz('docs')`. Nunca
`base_path()` ni `resource_path()` para archivos propios.

## Colas y tiempos

El job del PDF usa `timeout = 180` y `tries = 2`. No lo subas: la cola del sistema
reintenta a los 210 s (`REDIS_QUEUE_RETRY_AFTER`). Tras cambiar un job, el sistema
necesita `queue:restart`.

## Tests

- PHPUnit, no Pest. Están en `tests/` del paquete y **corren con la aplicación del
  sistema** (extienden su `Tests\TestCase` y usan su modelo de usuario y sus roles):

  ```bash
  vendor/bin/sail artisan test --compact --testsuite=Documentacion
  ```

- Usan contenido de prueba (`tests/Fixtures/docs/`); solo los tests de integridad leen el
  contenido real.
- Cubren: permisos y 404, imágenes, lector, PDF (con `GeneradorPdf` simulado), guardas de
  los comandos e integridad del contenido real (permisos que existen como policy, archivos
  presentes, capturas citadas que existen y ninguna que sobre).
- Suite completa del sistema: `vendor/bin/sail php -d memory_limit=1G artisan test --compact`
  (sin el límite de memoria termina con código 137). Tarda unos 15 minutos: córrela en
  segundo plano. Está en verde, así que todo fallo es una regresión.

## Al terminar una tarea

1. Pint.
2. Tests del área que tocaste, y la suite completa si cerraste una fase.
3. `grep` de `App\` en `src/` y `resources/`.
4. Si cambió algo que el usuario debe saber para desplegar (migración, `pnpm run build`,
   `queue:restart`), dilo en el informe.
5. Di con claridad qué verificaste y qué no.
