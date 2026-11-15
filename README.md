# capitalsafi/filament-apariencia

Plugin de Filament 5 para personalizar la apariencia del panel **en tiempo de
ejecución**, sin compilar un tema: colores, fuentes, barra superior, favicon,
colores del sidebar, modo claro/oscuro, estilos (skins), fondos, perfiles
guardados y apariencia personal por usuario.

Es un **fork interno de Capital SAFI** de
[`filamizer/filamizer`](https://github.com/MohamedAbdallah-MA/filamizer)
(MIT, © Mohamed Abdallah), adaptado para Sistema ICU. Ver
[Mantenimiento del fork](#mantenimiento-del-fork) para traer mejoras del
original sin perder los cambios propios.

## Índice

- [Qué cambia respecto al original](#qué-cambia-respecto-al-original)
- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Registrar el plugin](#registrar-el-plugin)
- [Funciones](#funciones)
- [Imágenes: validaciones y limpieza](#imágenes-validaciones-y-limpieza)
- [Configuración](#configuración)
- [Comandos](#comandos)
- [Datos que guarda](#datos-que-guarda)
- [Tests](#tests)
- [Mantenimiento del fork](#mantenimiento-del-fork)
- [Licencias](#licencias)

## Qué cambia respecto al original

| Área | Original (`filamizer`) | Este fork |
|---|---|---|
| Idioma | Inglés y árabe | **Español** completo (`resources/lang/es.json`) |
| Fuente por defecto | Inter, siempre desde Google Fonts | **Lato local**, embebida en el paquete, sin internet. Las fuentes de Google siguen disponibles como opción |
| Fuente árabe | Se pedía a Google en cada página | Solo se carga en idiomas RTL |
| IDs de usuario | Solo enteros (UUID/ULID rompía el panel en PostgreSQL) | **Enteros, UUID y ULID** (`user_id` como texto) |
| Barra superior | La decidía el panel | **Activable** desde el editor; el menú de usuario se mueve con ella |
| Favicon | No | **Subida de favicon** con respaldo al del panel |
| Sidebar | Colores del skin | **Color de íconos** y **resaltado del ítem activo**, por modo |
| Imágenes | Quedaban en disco al reemplazarlas | **Se borran** al reemplazar, quitar o restablecer (si nadie más las usa) + comando de limpieza |
| Paleta por defecto | Royal Indigo | **Capital SAFI** (Azul SAFI `#003973`, gris Slate) |
| Acceso al editor | Ítem en el menú lateral | Ítem **«Apariencia del panel»** en el menú de usuario |

## Requisitos

- PHP 8.2 o superior, Filament 5 y su versión de Laravel (probado con Laravel 12
  en Testbench y Laravel 13 en Sistema ICU).
- `spatie/laravel-settings` con su repositorio por defecto (**base de datos**) y
  la tabla `settings`. El instalador puede publicar y ejecutar esa migración.
- Un disco público de Laravel (`public` por defecto) con `php artisan storage:link`
  para el favicon y las imágenes de fondo.

## Instalación

### Desde el repositorio de GitHub (recomendado para producción)

En el `composer.json` de la aplicación:

```json
"repositories": [
    { "type": "vcs", "url": "git@github.com:capitalsafi/filament-apariencia.git" }
],
"require": {
    "capitalsafi/filament-apariencia": "^1.0"
}
```

Las versiones salen de los **tags** del repositorio (`v1.0.0`, `v1.1.0`…). Si el
repositorio es privado, el servidor necesita acceso: una *deploy key* SSH o un
token en `auth.json` (`composer config --global github-oauth.github.com <token>`).
`auth.json` nunca se sube al repositorio de la aplicación.

### Desde una carpeta local (desarrollo)

```json
"repositories": [
    {
        "type": "path",
        "url": "packages/capitalsafi/filament-apariencia",
        "options": { "symlink": true }
    }
],
"require": {
    "capitalsafi/filament-apariencia": "@dev"
}
```

Composer crea un enlace en `vendor/capitalsafi/filament-apariencia`, así que los
cambios en la carpeta se ven al instante. La carpeta `packages/` debe estar en el
`.gitignore` de la aplicación: el paquete tiene su propio repositorio git.

### Después de instalar

```sh
composer require capitalsafi/filament-apariencia
php artisan apariencia:install --migrate   # publica config, assets y crea las tablas
php artisan storage:link                   # si aún no existe
```

`apariencia:install` solo ejecuta las migraciones del paquete (y la de la tabla
`settings` si falta); no corre migraciones pendientes de la aplicación. Se puede
ejecutar varias veces sin perder datos.

## Registrar el plugin

```php
use CapitalSafi\Apariencia\AparienciaPlugin;

$panel->plugins([
    AparienciaPlugin::make()
        // Obligatorio: sin esto nadie puede editar la apariencia global.
        ->canCustomize(fn (): bool => (bool) auth()->user()?->hasRole('super_admin')),
]);
```

Opciones:

| Método | Por defecto | Efecto |
|---|---|---|
| `canCustomize(Closure)` | nadie | Quién edita la apariencia global. Se vuelve a comprobar al guardar. |
| `settingsPage(bool)` | `true` | Página de apariencia global (`/admin/apariencia`). |
| `settingsNavigation(bool)` | `false` | Mostrar también esa página en el menú lateral (siempre está en el menú de usuario). |
| `personalAppearance(bool)` | `true` | Página «Mi apariencia» (`/admin/mi-apariencia`) para cada usuario. |

El plugin **toma el control** de: colores (`colors()`), fuente (`font()`), modo
oscuro, barra superior (`topbar()`), posición del menú de usuario, sidebar
plegable y favicon. Los valores que la aplicación haya definido antes en el panel
quedan reemplazados, salvo el **favicon**, que se usa de respaldo mientras no se
suba uno.

## Funciones

Todo se edita en **Menú de usuario → Apariencia del panel** y se previsualiza en
vivo antes de guardar.

### Estilo y color

- Paletas iniciales: **Capital SAFI** (por defecto), Azul corporativo, Índigo
  real, Verde bosque, Carmesí atardecer, Morado moderno, Ámbar y Pizarra.
- Color principal, colores de estado (éxito, advertencia, peligro, información),
  texto, texto secundario, tarjetas, campos, bordes y escala de grises (50–950).
- Cinco estilos: Clásico, Vidrio líquido, Neón, Suave y Minimalista.
- Fondos: color sólido, degradado, malla, aurora animada o imagen.
- **Claro y oscuro se guardan por separado**; «Copiar al tema oscuro/claro»
  duplica el estilo de un modo al otro.

### Lectura y diseño

- **Fuente**: Lato (local, por defecto) o cualquiera de Google Fonts listadas.
  Con Lato no se hace ninguna petición externa; con las demás, el navegador
  necesita internet y la CSP debe permitir `fonts.googleapis.com` y
  `fonts.gstatic.com`.
- Tamaño de texto, densidad, redondeo de esquinas y estilo del sidebar
  (clásico, flotante o plegable a íconos).

### Marca y barras

- **Mostrar barra superior**: con ella, el menú de usuario —y el selector de
  modo claro/oscuro— pasa arriba; sin ella, queda al pie del sidebar.
- **Favicon**: PNG, ICO o SVG (máx. 512 KB por defecto).
- **Íconos del sidebar** y **resaltado del ítem activo** (fondo, ícono y texto),
  por modo. Vacío = automático (gris del tema / color principal).

### Modo oscuro

- «Que cada usuario elija» muestra el selector claro / oscuro / sistema en el
  menú de usuario.
- **«Solo claro» y «Solo oscuro» ocultan ese selector** (comportamiento de
  Filament). Si el selector «desaparece», revisa este ajuste.

### Perfiles

Un perfil guarda un «look» completo (claro y oscuro) para aplicarlo después.
Los perfiles **no** guardan la marca (favicon ni barra superior), que es única del
sistema. Los del administrador se comparten con todos; cada usuario puede tener
los suyos en «Mi apariencia».

### Organizador del sidebar

Pestaña «Sidebar»: arrastrar ítems entre grupos, renombrar, cambiar íconos u
ocultar ítems. Ocultar solo quita el ítem del menú: **los permisos siguen
decidiendo** quién puede abrir cada página.

## Imágenes: validaciones y limpieza

| Imagen | Tipos | Tamaño máx. | Carpeta (disco `public`) |
|---|---|---|---|
| Favicon | PNG, ICO, SVG | 512 KB | `apariencia/marca` |
| Fondo (claro y oscuro) | PNG, JPG, WebP | 4096 KB | `apariencia/fondos` |

Reglas:

1. **Reemplazar** una imagen y guardar borra el archivo anterior del disco.
2. **Quitarla** y guardar también la borra.
3. **«Restablecer por defecto» + guardar** quita el favicon y las imágenes de
   fondo y borra sus archivos.
4. Un archivo **no se borra** si todavía lo usa un perfil guardado o la
   apariencia de algún usuario; se borra cuando se elimina ese perfil.
5. Solo se aceptan rutas **dentro de la carpeta configurada**: un valor
   manipulado (`../.env`, otra carpeta) se descarta y nunca se borra.
6. Las subidas que se abandonan sin guardar quedan en la carpeta temporal de
   Livewire (se limpia sola) o, si llegaron a moverse, las elimina
   `php artisan apariencia:limpiar`.

## Configuración

Para cambiar valores, publica la configuración:

```sh
php artisan vendor:publish --tag=apariencia-config
```

Claves principales de `config/apariencia.php`:

| Clave | Para qué |
|---|---|
| `themes` | Paletas iniciales (la primera, `capital_safi`). |
| `fonts.latin` | Fuentes disponibles. |
| `local_fonts` | Fuentes que el paquete sirve embebidas (`['Lato']`). |
| `brand_disk`, `brand_directory` | Disco y carpeta del favicon. |
| `backdrop_disk`, `backdrop_directory` | Disco y carpeta de las imágenes de fondo. |
| `favicon.max_kb`, `favicon.mime_types` | Validación del favicon. |
| `backdrop_image.max_kb` | Validación de las imágenes de fondo. |
| `navigation.locales` | Idiomas editables en el organizador del sidebar (`['es']`). |
| `user_keys` | Qué puede personalizar cada usuario en «Mi apariencia». |
| `defaults` | Valores por defecto (instalación y «Restablecer»). |

> Una configuración publicada se queda congelada: al actualizar el paquete,
> compara tu copia con la nueva para incorporar claves nuevas.

## Comandos

```sh
php artisan apariencia:install [--migrate] [--force] [--no-assets]
php artisan apariencia:limpiar [--dry-run]   # borra imágenes que nadie usa
```

## Datos que guarda

- **Tabla `settings`, grupo `studio`**: la apariencia global.
- **`studio_user_preferences`**: lo que cada usuario cambió en «Mi apariencia»
  (solo las diferencias respecto a la global).
- **`studio_profiles`**: perfiles guardados (`user_id` null = compartido).

Los nombres `studio_*` y el grupo `studio` vienen del paquete original y se
conservan a propósito para no perder datos.

## Tests

```sh
composer install
composer test        # PHPUnit + Orchestra Testbench, SQLite en memoria
composer format      # Laravel Pint
```

La suite cubre la instalación, los permisos, las páginas y las funciones del fork:
Lato local / Google, usuarios UUID y enteros, barra superior, selector de modo,
favicon con respaldo, borrado de imágenes al reemplazar/restablecer, rutas
inválidas, comando de limpieza, colores del sidebar, español y etiquetas del
organizador. GitHub Actions la ejecuta en cada push (`.github/workflows/tests.yml`).

En la aplicación, después de actualizar el paquete, corre también sus tests de
panel antes de desplegar.

## Mantenimiento del fork

Ver [`docs/MANTENIMIENTO.md`](docs/MANTENIMIENTO.md): cómo traer mejoras del
original (`upstream`), versionar con tags y actualizar la aplicación sin riesgo.

## Licencias

- Código: MIT. Ver [`LICENSE`](LICENSE) (autor original y modificaciones de
  Capital SAFI).
- Fuente Lato: SIL Open Font License 1.1. Ver
  [`resources/fonts/LATO-OFL.txt`](resources/fonts/LATO-OFL.txt).
