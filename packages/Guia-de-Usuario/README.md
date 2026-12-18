# documentacion-sistema-icu

Guía de usuario del **Sistema ICU**, como paquete aparte. Aporta una pantalla propia en
`/guia` donde cada persona ve solo lo que su rol permite, con capturas generadas
automáticamente y descarga en PDF.

El Sistema ICU solo lo instala y lo configura: aquí viven las pantallas, el contenido, las
capturas, el PDF y los tests.

## Qué trae

| Carpeta | Contenido |
|---|---|
| `docs/` | **El contenido**: un capítulo por carpeta, con sus textos `.md`, su receta de capturas y sus imágenes |
| `src/Contenido/` | Lector del contenido y regla de permisos |
| `src/Filament/`, `resources/views/` | Las pantallas de la guía |
| `src/Pdf/` | PDF según permisos, generado en cola |
| `src/Console/` | `guia:capturar`, `guia:limpiar-pdf` |
| `src/Contracts/Anfitrion.php` | Lo único que el sistema debe aportar |
| `scripts/capturar.mjs` | Capturas con Chrome (Puppeteer) |
| `tests/` | Tests, con contenido de prueba en `tests/Fixtures/docs/` |
| `.agents/skills/` | Instrucciones para agentes de IA que trabajen en el paquete |

## Cómo se conecta con el Sistema ICU

1. `composer.json` del sistema requiere `deyvid-capital/documentacion-sistema-icu`.
2. `config/documentacion-icu.php` indica la clase anfitriona, el modelo de usuario y los
   datos de demostración.
3. `App\Support\Guia\AnfitrionIcu` implementa `Contracts\Anfitrion`: tema y colores del
   panel, disco confidencial, avisos por la campana y logo del PDF.
4. `Database\Seeders\GuiaDemoSeeder` crea los datos ficticios de las capturas.
5. El tema del sistema (`resources/css/filament/admin/theme.css`) importa
   `resources/css/documentacion.css` y declara `@source` hacia este paquete.

El paquete no usa ninguna clase `App\...`.

## Desarrollo

El paquete se trabaja dentro del sistema, en `packages/capitalsafi/documentacion-sistema-icu/`,
con su propio repositorio git. Composer lo enlaza desde ahí. En un equipo nuevo, clonar este
repositorio en esa carpeta **antes** de `composer install` del sistema.

Todos los comandos se corren **desde la raíz del Sistema ICU**, con Sail:

> **Antes de correr tests:** `vendor/bin/sail artisan config:clear`. Con la configuración
> cacheada (`bootstrap/cache/config.php`) los tests ignoran `phpunit.xml` y borran la base
> de desarrollo.

```bash
# Tests del paquete
vendor/bin/sail artisan test --compact --testsuite=Documentacion

# Formato del código
vendor/bin/sail bin pint packages/capitalsafi/documentacion-sistema-icu/src packages/capitalsafi/documentacion-sistema-icu/tests --format agent

# Capturas (solo en desarrollo; usa la base ficticia guia_demo)
vendor/bin/sail artisan guia:capturar            # todos los capítulos
vendor/bin/sail artisan guia:capturar equipos    # uno

# Tras tocar estilos o clases de las vistas
vendor/bin/sail pnpm run build

# Tras tocar el job del PDF
vendor/bin/sail artisan queue:restart
```

## Estado (2026-11-25)

| Capítulo | Estado |
|---|---|
| Primeros pasos, Equipos (con Recibos), Inventario, Asignación de equipos, Celulares, Usuarios | Hechos y revisados |
| Accesos | Hecho; observaciones C5-1 a C5-4 abiertas |
| Software y licencias, Recursos compartidos, Firma digital, Documentos PDF, Panel de inicio, Administración | Pendientes |

59 capturas con el tema actual del sistema, más 15 de Accesos. Suite del paquete: 43 tests.

- Lo que falta y cómo se reparte: [TAREAS.md](TAREAS.md).
- Qué se hizo, dónde y qué se decidió: [HISTORIAL.md](HISTORIAL.md).
- Reglas para trabajar en el paquete: [AGENTS.md](AGENTS.md).
