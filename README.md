# capitalsafi/filament-apariencia

Plugin de Filament 5 para personalizar la apariencia del panel **en tiempo de
ejecución**, sin compilar un tema: temas Capital SAFI, colores, fuentes, barra
superior, favicon, colores del sidebar, modo claro/oscuro, estilos Clásico/Suave,
fondos (sólido o imagen), perfiles guardados y apariencia personal por usuario.

Paquete interno de Capital SAFI para Sistema ICU (MIT; atribución al autor
original en [`LICENSE`](LICENSE)).

## Índice

- [Características](#características)
- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Registrar el plugin](#registrar-el-plugin)
- [Funciones](#funciones)
- [Imágenes: validaciones y limpieza](#imágenes-validaciones-y-limpieza)
- [Configuración](#configuración)
- [Comandos](#comandos)
- [Datos que guarda](#datos-que-guarda)
- [Tests](#tests)
- [Mantenimiento](#mantenimiento)
- [Licencias](#licencias)

## Características

- **Español** completo (`resources/lang/es.json`) y árabe opcional.
- **Lato local** embebida (sin internet); fuentes de Google como opción.
- Usuarios con ID **entero, UUID o ULID** (`user_id` como texto).
- **Barra superior** activable; el menú de usuario se mueve con ella.
- **Favicon** subible con respaldo al del panel.
- Sidebar al color del fondo; **íconos** e **ítem activo** configurables.
- Imágenes **borradas** al reemplazar, quitar o restablecer si nadie las usa.
- **6 temas Capital SAFI** (claro+oscuro) y estilos **Clásico** / **Suave**.
- Editor por **pestañas** desde el menú de usuario («Apariencia del panel»).

## Requisitos

- PHP 8.2 o superior, Filament 5 y su versión de Laravel (probado con Laravel 12
  en Testbench y Laravel 13 en Sistema ICU).
- `spatie/laravel-settings` con su repositorio por defecto (**base de datos**) y
  la tabla `settings`. El instalador puede publicar y ejecutar esa migración.
- Un disco público de Laravel (`public` por defecto) con `php artisan storage:link`
  para el favicon y las imágenes de fondo.

## Instalación

`packages/` está en el `.gitignore` de la aplicación (p. ej. Sistema ICU). Cada
desarrollador clona este repositorio a mano en la ruta que Composer espera.

### Desarrollo en Sistema ICU (path + symlink)

Desde la **raíz de la aplicación** (no desde dentro de este paquete):

```bash
# 1. Clonar en la carpeta exacta que declara composer.json
git clone https://github.com/deyvid-capital/filament-apariencia.git \
  packages/capitalsafi/filament-apariencia

# 2. Enlazar el paquete (Sail)
vendor/bin/sail composer update capitalsafi/filament-apariencia

# 3. Instalar tablas/config/assets del plugin (primera vez o al actualizar)
vendor/bin/sail artisan apariencia:install --migrate
vendor/bin/sail artisan storage:link   # si aún no existe
vendor/bin/sail artisan filament:assets
```

Sin Sail, usa `composer update …` y `php artisan …` equivalentes.

La carpeta debe quedar así:

```text
packages/capitalsafi/filament-apariencia/   ← este repositorio
```

Composer crea un symlink en `vendor/capitalsafi/filament-apariencia`; los
cambios en la carpeta se ven al instante.

En el `composer.json` de la app (ya está en Sistema ICU):

```json
{
  "repositories": [
    {
      "name": "capitalsafi-filament-apariencia",
      "type": "path",
      "url": "packages/capitalsafi/filament-apariencia",
      "options": { "symlink": true }
    }
  ],
  "require": {
    "capitalsafi/filament-apariencia": "@dev"
  }
}
```

`apariencia:install` solo ejecuta las migraciones del paquete (y la de la tabla
`settings` si falta); no corre migraciones pendientes de la aplicación. Se puede
ejecutar varias veces sin perder datos.

### Producción (vcs + tag)

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/deyvid-capital/filament-apariencia.git" }
],
"require": {
    "capitalsafi/filament-apariencia": "^1.0"
}
```

Las versiones salen de los **tags** (`v1.0.0`, `v1.1.0`…). Si el repositorio es
privado: *deploy key* SSH o token en `auth.json`
(`composer config --global github-oauth.github.com <token>`). No subas
`auth.json` al repositorio de la aplicación.

Después de instalar por Composer en el servidor:

```sh
php artisan apariencia:install --migrate
php artisan storage:link
php artisan filament:assets
```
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
plegable, **logos** y **favicon**. Los valores que el panel haya definido antes
se usan de **respaldo** mientras no se suba nada en el editor.

### Solo lectura (otros paneles)

Para que un panel (por ejemplo la guía) herede colores, logos y favicon **sin**
mostrar el editor:

```php
AparienciaPlugin::make()
    ->settingsPage(false)
    ->personalAppearance(false)
```

API de marca para la app: `CapitalSafi\Apariencia\Support\StudioBrand`
(`logoUrl()`, `logoPath()`, `logoHeight()`, `faviconUrl()`, `touchIconUrl()`).

## Funciones

Todo se edita en **Menú de usuario → Apariencia del panel** y se previsualiza en
vivo antes de guardar.

### Temas y colores

- Seis temas Capital SAFI (un clic aplica **claro y oscuro**): Corporativo SAFI
  (defecto), Azul Confianza, Azul Cielo, Turquesa Lealtad, Verde Naturaleza y
  Neutro SAFI. Editar un color a mano deja el tema en «Personalizado».
- Color principal, estados, texto, tarjetas, campos, bordes, acentos del sidebar
  y escala de grises (50–950), por modo.
- Dos estilos: **Clásico** y **Suave**.
- Fondos: **color sólido** o **imagen**.
- Editor por pestañas: Tema · Colores · Texto y diseño · Marca · Perfiles.
  «Copiar al tema oscuro/claro» duplica el estilo de un modo al otro.

### Lectura y diseño

- **Fuente**: Lato (local, por defecto) o cualquiera de Google Fonts listadas.
  Con Lato no se hace ninguna petición externa; con las demás, el navegador
  necesita internet y la CSP debe permitir `fonts.googleapis.com` y
  `fonts.gstatic.com`.
- Tamaño de texto, densidad, redondeo de esquinas y estilo del sidebar
  (clásico o plegable a íconos).

### Marca y barras

- **Logo claro / logo oscuro**: se recodifican a WebP (lado mayor ≤ 1024 px).
  Sin logo oscuro, el claro se usa también en modo oscuro.
- **Alto del logo**: tamaño CSS entre 1 y 6 `rem`/`em` o entre 16 y 96 `px`
  (p. ej. `2.5rem`).
- **Placa clara detrás del logo**: Automática (solo en oscuro sin logo oscuro),
  Siempre o Nunca.
- **Mostrar barra superior**: con ella, el menú de usuario —y el selector de
  modo claro/oscuro— pasa arriba; sin ella, queda al pie del sidebar.
- **Favicon**: PNG o WebP cuadrado (≥ 180×180). El plugin genera 32×32 y el
  icono táctil 180×180 (`<link rel="apple-touch-icon">`), con el mismo
  identificador; el táctil se deduce del favicon al guardar. **Sin SVG ni ICO.**
- **Íconos del sidebar** y **resaltado del ítem activo** (fondo, ícono y texto),
  por modo. Vacío = automático (gris del tema / color principal).

### Modo oscuro

- «Que cada usuario elija» muestra el selector claro / oscuro / sistema en el
  menú de usuario.
- **«Solo claro» y «Solo oscuro» ocultan ese selector** (comportamiento de
  Filament). Si el selector «desaparece», revisa este ajuste.

### Perfiles

Un perfil guarda un «look» completo (claro y oscuro) para aplicarlo después.
Los perfiles **no** guardan la marca (logos, favicon, placa ni barra superior),
que es única del sistema. Los del administrador se comparten con todos; cada
usuario puede tener los suyos en «Mi apariencia».

## Imágenes: validaciones y limpieza

Toda subida pasa por `StudioImageProcessor`:

1. Tamaño en bytes.
2. Tipo por **contenido** (`finfo` y firma de PNG, JPEG o WebP). Un SVG, un ICO
   o un `.php` renombrado se rechazan aunque se llamen `.png`.
3. Dimensiones y **megapíxeles** con `getimagesize`, **antes** de abrir la
   imagen (una «bomba» de 20000×20000 se rechaza sin gastar memoria).
4. **Recodificación** con `spatie/image` (GD o Imagick): elimina metadatos y
   cualquier contenido pegado al archivo. PNG siempre con compresión máxima.
5. Nombre `{perfil}-{ulid}.{ext}` generado por el servidor.

Nunca se sirve el archivo original del usuario. Un archivo que pasa los
controles pero está dañado por dentro da un error en el campo, no un error 500.

| Imagen | Entra | Sale | Tamaño máx. | Megapíxeles máx. | Carpeta |
|---|---|---|---|---|---|
| Logo | PNG, JPEG, WebP | WebP ≤ 1024 px | 2 MB | 16 | `apariencia/marca` |
| Favicon | PNG, WebP cuadrado ≥ 180 | PNG 32 + PNG 180 | 1 MB | 4 | `apariencia/marca` |
| Fondo | PNG, JPEG, WebP | WebP ≤ 2560 px | 4 MB | 24 | `apariencia/fondos` |

Reglas:

1. **Reemplazar** una imagen y guardar borra el archivo anterior del disco.
2. **Quitarla** y guardar también la borra.
3. **«Restablecer por defecto» + guardar** quita logos, favicon e imágenes de
   fondo que ningún perfil use.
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
| `brand_disk`, `brand_directory` | Disco y carpeta de logos y favicon. |
| `backdrop_disk`, `backdrop_directory` | Disco y carpeta de las imágenes de fondo. |
| `images.driver` | `gd`, `imagick` o `null` (autodetecta). |
| `images.profiles.{logo,favicon,backdrop}` | Tipos, tamaño, dimensiones, megapíxeles, salida y calidad de cada imagen. |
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

Los nombres `studio_*` y el grupo `studio` se conservan a propósito para no
perder datos ya guardados.

## Tests

```sh
composer install
composer test        # PHPUnit + Orchestra Testbench, SQLite en memoria
composer format      # Laravel Pint
```

La suite cubre la instalación, los permisos, las páginas y las funciones propias:
Lato local / Google, usuarios UUID y enteros, barra superior, selector de modo,
favicon con respaldo, borrado de imágenes al reemplazar/restablecer, rutas
inválidas, comando de limpieza, colores del sidebar y textos en español.

En la aplicación, después de actualizar el paquete, corre también sus tests de
panel antes de desplegar.

## Mantenimiento

Ver [`docs/MANTENIMIENTO.md`](docs/MANTENIMIENTO.md): versionar con tags y
actualizar la aplicación sin riesgo.

## Licencias

- Código: MIT. Ver [`LICENSE`](LICENSE).
- Fuente Lato: SIL Open Font License 1.1. Ver
  [`resources/fonts/LATO-OFL.txt`](resources/fonts/LATO-OFL.txt).
