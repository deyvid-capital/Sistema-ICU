# PLAN-002: Marca centralizada en el plugin y retiro de «Tema y colores» / «Marca e identidad»

- **Estado:** cerrado 2026-11-16 (T1–T7 hechas; T8 en producción, plan aparte). Revisión final: `.avance/revision-observacion/REV-P2-T7-2026-11-16.md`.
- **Pedido por:** Vladimir · **Revisor:** Claude Code.
- **Tablero:** `../../.avance/AVANCE.md`.

## Objetivo

1. El plugin es **la única fuente** de la apariencia y de la marca del sistema:
   - colores y temas (ya lo hace);
   - **logo claro, logo oscuro**, alto del logo, placa del logo;
   - **favicon**.
2. Toda imagen subida pasa por una **ruta segura**:
   - se verifica el contenido real del archivo;
   - se vuelve a codificar;
   - se optimiza;
   - se borra cuando se reemplaza o se quita.
3. Se retiran de la app «Tema y colores», «Marca e identidad» y `TemaService`, en
   una **rama aparte** y sin perder la marca que ya está subida.

## Situación de partida (medida el 2026-11-15)

### La app (`main` en local, sin commit)

- `origin/main` (`22b2af6`) está al día y lleva fusionada la integración del plugin:
  - `composer.json` y `composer.lock` incluyen el plugin y el paquete de la guía;
  - el proveedor del panel registra `AparienciaPlugin`;
  - están `theme.css` (T1) y el teléfono de `UserFactory`.
- Respaldos:
  - `storage/app/respaldo-merge-2026-11-15/`;
  - el stash `filamizer: integracion del plugin (sin commit)`.

### Lo que hay hoy en la app y se va a retirar

| Pieza | Qué hace |
|---|---|
| `Configuracion/Pages/TemaColores.php` + `resources/views/filament/configuracion/{estilos,vista-previa}.blade.php` | Colores del panel, sidebar y topbar. |
| `Configuracion/Pages/Marca.php` (339 líneas) | Logo claro, logo oscuro, favicon (Media Library, colecciones `singleFile`), `alto_logo`, `fondo_logo` (`auto`/`claro`/`ninguno`). Auditoría con `AuditorConfiguracion`. |
| `Services/Configuracion/TemaService.php` + `config/tema.php` | Resuelve colores, logos y favicon con caché `rememberForever`. Respaldo: `images/Capital-Safi-SA-logo-.png` y `favicon.ico`. |
| `Models/AppearanceSetting` + `Observers/AppearanceSettingObserver` | Una fila única, con Media Library y columnas heredadas (`logo_claro`…). |
| `AdminPanelProvider` | `brandLogo`, `darkModeBrandLogo`, `brandLogoHeight` y `favicon` desde `TemaService`. El ítem «Configuraciones» enlaza con `TemaColores` y `Marca`. |
| `Support/Guia/AnfitrionIcu.php` (panel de la guía) | Usa `TemaService` para logos, colores y estilos. `logoParaPdf()` apunta al PNG fijo. |
| `Enums/SeccionConfiguracion` | Casos `TemaColores` y `Marca`; hay **filas de auditoría antiguas** que los usan. |
| Comandos `MigrarImagenesAMediaCommand` y `MoverArchivosCommand` | Recorren `AppearanceSetting`. |
| Tests | `TemaColoresPageTest`, `TemaColoresRenderTest`, `MarcaPageTest`, `Unit/Services/TemaServiceTest` y partes de `Auditoria/AuditoriaConfiguracionTest`. |
| Docs | `.Doc_Laravel_13/Documentacion Sistema/Configuracion-Tema-y-Marca/README.md`. El capítulo «Administración» de la guía (otro paquete). |

### Lo que ya tiene el plugin

- Favicon con respaldo y placa del logo (`logo_plate`, booleano).
- Borrado de imágenes sin uso y el comando `apariencia:limpiar`.

**Problema de seguridad (OBS-009):**
- El plugin acepta **favicon SVG** sin sanearlo.
- Los archivos se guardan **tal cual** (el `->image()` de Filament solo mira el MIME).
- Un SVG puede llevar JavaScript, y abrirlo directamente desde `/storage/...` lo ejecuta en el dominio del sistema (XSS almacenado).
- Hoy solo un `super_admin` puede subirlo, lo que reduce el riesgo pero no lo elimina.

## Principios

- **Seguridad:**
  - nunca se sirve el archivo que subió el usuario: se sirve una copia recodificada por el servidor;
  - el tipo se decide por el **contenido** (`finfo` + `getimagesize`), no por la extensión ni por el MIME que envía el navegador;
  - el nombre lo genera el servidor;
  - la carpeta es fija.
- **Rendimiento:**
  - logos en WebP con tamaño acotado;
  - favicon en PNG a tamaños estándar;
  - nombres únicos, para que el navegador pueda guardar en caché sin límite;
  - funciona igual con disco `public` o S3 (`Storage::url`).
- **Mantenimiento:**
  - el plugin no conoce la app: ofrece una API (`StudioBrand`) y un evento;
  - la app solo escucha el evento (auditoría) y configura el plugin (respaldos, permisos).
- **Datos:** no se borra nada antiguo hasta comprobar en producción que la marca se importó (T8).

## Decisiones (Vladimir, 2026-11-15: todas aceptadas según la recomendación)

| # | Pregunta | Recomendación |
|---|---|---|
| D6 | ¿Se aceptan **SVG**? | **No.** Para sanearlos hace falta una dependencia nueva (`enshrined/svg-sanitize`) y aun así es el punto más frágil. Si el logo original es SVG, se exporta a PNG en alta resolución. |
| D7 | ¿Se acepta **ICO**? | **No.** Se sube un PNG cuadrado (mínimo 180×180) y el plugin genera `favicon-32.png` y `apple-touch-icon-180.png`. Los navegadores actuales no necesitan `.ico`. |
| D8 | ¿El panel de la **guía** usa el plugin? | **Sí,** en modo solo lectura (`settingsPage(false)`, `personalAppearance(false)`): así hereda colores, logos y favicon sin código propio. |
| D9 | ¿Cuándo se borran la tabla `appearance_settings` y sus archivos? | **Después** de importar y comprobar en producción (T8, plan aparte). |
| D10 | El plugin pasa a requerir `spatie/image` (ya está en la app por Media Library, sin paquetes nuevos). ¿Aprobado? | **Sí.** Usa GD o Imagick, ambos presentes en el contenedor. |

## Orden

```
T0 ─► T1 ─► T2 ─► T3 ─┬─► T5 (app) ─► T6 (app) ─► T7 (revisión) ─► T8 (producción, después)
                      └─► T4 (plugin)
```

- T1 a T4 son del **plugin** y se hacen en orden, porque tocan los mismos archivos.
- T5 y T6 son de la **app**, en la rama `retirar-tema-marca`.
- Reparto sugerido: Auto hace T1–T6; Claude Code revisa cada una y cierra T7.

---

## T0: Preparación (Vladimir)

1. **Paquete de la guía:** clonar `https://github.com/deyvid-capital/documentacion-sistema-icu-.git` en `packages/documentacion-sistema-icu/`.
   - Sin él la app no arranca: el proveedor del panel usa `SistemaIcu\Documentacion`.
   - El agente no tiene credenciales de GitHub.
2. Instalar y regenerar:
   ```sh
   vendor/bin/sail composer install
   vendor/bin/sail artisan filament:assets
   vendor/bin/sail artisan migrate
   vendor/bin/sail pnpm run build
   ```
3. Correr la suite completa en `main` como **línea base**:
   - se esperan 3 fallos de `TemaColoresRenderTest`, por el tema antiguo desactivado;
   - anotar cualquier otro fallo.
4. Decidir si se hace commit de `main` (la fusión) o si la rama nueva sale del estado sin commit.
5. Crear la rama: `git switch -c retirar-tema-marca`.

**Avance 2026-11-15 (Claude Code):**
- pasos 1 y 2 hechos: paquete de la guía clonado (`6d468e2`) y enlazado con `composer update deyvid-capital/documentacion-sistema-icu capitalsafi/filament-apariencia`;
- `pnpm run build` funciona, no hay migraciones pendientes y `/admin`, `/guia` y `/admin/apariencia` cargan sin errores;
- faltan los pasos 3–5.

Nota: `composer install` solo no basta. El lock tenía referencias antiguas de los dos paquetes locales: guía `d16dfe4` y plugin `e7a7f1f`. Hay que actualizar **solo esos dos**: un `composer update` completo subiría más de 100 dependencias.

**Hecho cuando:**
- `composer install` no da errores;
- `/admin` y `/guia` cargan;
- la línea base de tests está anotada en `.avance/`.

---

## T1: Ruta segura para imágenes (plugin)

**Archivos nuevos:**
- `src/Support/Images/StudioImageProcessor.php`
- `src/Support/Images/ImageProfile.php` (enum o clase con los perfiles)
- `src/Support/Images/InvalidImageException.php`

**Perfiles (en `config/apariencia.php` → `images`):**

| Perfil | Entra | Sale | Límites |
|---|---|---|---|
| `logo` | PNG, JPEG, WebP | WebP, calidad 90, con transparencia; lado mayor ≤ 1024 px | ≤ 2 MB; ≤ 4096×4096 |
| `favicon` | PNG, WebP (cuadrado ±5 %) | PNG 32×32 y PNG 180×180 | ≤ 1 MB; mínimo 180×180; ≤ 2048×2048 |
| `backdrop` | PNG, JPEG, WebP | WebP, calidad 82; lado mayor ≤ 2560 px | ≤ 4 MB; ≤ 8000×8000 |

**Pasos del procesador, en este orden:**
1. Tamaño en bytes. Rechazar antes de leer el archivo.
2. `finfo_file()` sobre el **contenido** debe dar un MIME permitido. Además, comprobar que los primeros bytes son de PNG (`\x89PNG`), JPEG (`\xFF\xD8\xFF`) o WebP (`RIFF....WEBP`).
3. `getimagesize()` debe dar ancho y alto válidos y dentro de los límites, y como mucho **40 MP** (protege contra imágenes que se descomprimen hasta llenar la memoria). Se comprueba **antes** de cargar la imagen.
4. Cargar la imagen con `spatie/image` (GD; Imagick si está), recodificarla y redimensionarla.
   - La recodificación elimina EXIF, metadatos y cualquier contenido escondido (por ejemplo, PHP o HTML pegado a un PNG).
5. Nombre `{perfil}-{ulid}.{ext}`, en la carpeta configurada (`brand_directory` o `backdrop_directory`) del disco configurado, con visibilidad `public`.
6. Borrar el archivo temporal de Livewire.

**Mensajes de error en español** para cada caso: tipo, tamaño, dimensiones, imagen dañada y favicon no cuadrado.

**Ajustes en `config/apariencia.php`:**
- quitar `image/svg+xml` y los tipos ICO;
- límites por perfil;
- `images.driver`: `gd` o `imagick`, autodetectado.

**Tests** (`tests/Feature/ImageProcessorTest.php`), con archivos de prueba generados en el test, sin binarios en el repo:
- un PNG válido sale como WebP, más pequeño y sin EXIF;
- un PNG con `<?php` añadido al final: la salida no contiene `<?php`;
- un archivo de texto renombrado a `.png` se rechaza;
- un SVG se rechaza aunque se llame `.png`;
- 10000×10000 se rechaza **sin** cargar la imagen (memoria acotada);
- un favicon no cuadrado o de menos de 180 px se rechaza;
- el nombre de salida nunca contiene el nombre original;
- la ruta queda siempre dentro de la carpeta configurada.

**Hecho cuando:**
- todos los tests pasan;
- `composer.json` del plugin incluye `spatie/image` (D10).

---

## T2: Marca en el plugin: logos, alto, placa y favicon

**Ajustes nuevos** (migración de settings en `database/settings/`):
- `logo_light` y `logo_dark`: `?string`, rutas.
- `logo_height`: `?string`; el valor por defecto lo da la config (`2.5rem`).
- `logo_plate`: pasa de `bool` a `auto | always | never`.
  - Migración: `true` → `auto`, `false` → `never`.
  - `auto` pone placa solo en modo oscuro si el logo oscuro está vacío.
- `favicon`: ahora es un **par** (`favicon` → 32 px, `favicon_touch` → 180 px).

**API pública** `src/Support/StudioBrand.php`:
- `logoUrl(bool $dark = false): ?string`
  - en oscuro, sin logo oscuro, usa el claro;
  - si no hay ninguno, devuelve `null` y el panel mantiene su respaldo.
- `logoHeight(): ?string`.
- `faviconUrl(): ?string` y `touchIconUrl(): ?string`.
- `logoPath(bool $dark = false): ?string`: ruta local para el PDF.
  - Con un disco remoto descarga una copia temporal y la memoriza.
  - Devuelve `null` si no hay logo.
- Todo se lee de los settings una vez por petición (memo estático, que se limpia al guardar).

**Panel** (`AparienciaPlugin::boot`), con el mismo patrón que el favicon actual:
- se lee el respaldo del panel (`getBrandLogo()`, `getDarkModeBrandLogo()`, `getBrandLogoHeight()`);
- se pone un closure que usa `StudioBrand` o, si no hay nada subido, el respaldo;
- render hook `HEAD_END` con `<link rel="apple-touch-icon">` cuando hay icono táctil.

**Editor, pestaña «Marca»:**

| Sección | Campos |
|---|---|
| Logo | Logo claro y logo oscuro (vista previa sobre fondo claro y sobre fondo oscuro), alto (regex `^\d+(\.\d+)?(rem\|px\|em)$`, entre 1 y 6 rem), placa (`Automática` / `Siempre` / `Nunca`). |
| Favicon | Un PNG cuadrado (vista previa a 16 px y 32 px). |
| Barra superior | Igual que ahora. |

- Las subidas pasan por `StudioImageProcessor` (T1) en `saveUploadedFileUsing`.
- Validación: `->rules([new ValidStudioImage(ImageProfile::Logo)])`, así el error sale en el campo.

**Borrado:**
- `StudioAssets::KEYS` suma `logo_light`, `logo_dark` y `favicon_touch`;
- reemplazar, quitar, restablecer y `apariencia:limpiar` cubren las claves nuevas;
- los perfiles siguen **sin** guardar la marca.

**Tests:**
- subir el logo claro cambia `brandLogo` del panel y se ve en el HTML;
- sin logo oscuro, el oscuro usa el claro;
- restablecer borra los 4 archivos;
- `logo_plate=auto` sin logo oscuro pone placa en oscuro;
- el alto inválido se rechaza;
- un perfil no guarda logos;
- el respaldo del panel se mantiene si no hay nada subido.

**Hecho cuando:**
- tests en verde;
- capturas de login, sidebar claro y oscuro, y pestaña del navegador con el favicon.

---

## T3: Evento para auditoría (plugin)

- Nuevo evento `CapitalSafi\Apariencia\Events\AparienciaActualizada` con:
  - `alcance`: `global` o `personal`;
  - `antes` y `despues` (settings sin rutas internas);
  - `archivos`: `subidos` y `eliminados` por clave;
  - `accion`: `guardado` o `restablecido`.
- Se lanza al guardar y al restablecer, en las dos páginas.
- No guarda nada por su cuenta: la app decide qué hacer con él.
- **Test:** `Event::fake()` comprueba el evento al guardar y al restablecer, con los archivos subidos y eliminados.

---

## T4: Uso en otros paneles (plugin; docs y test)

- Documentar en el README el modo **solo lectura**:
  ```php
  AparienciaPlugin::make()->settingsPage(false)->personalAppearance(false)
  ```
  El panel hereda colores, logos y favicon, y no muestra editor.
- **Test:** un segundo panel de prueba con ese modo muestra el logo y los colores, y no tiene las rutas `/apariencia` ni `/mi-apariencia`.

---

## T5: Importar la marca actual (app, rama `retirar-tema-marca`)

**Comando** `app/Console/Commands/ImportarMarcaAparienciaCommand.php`:

```
apariencia:importar-marca [--dry-run] [--force]
```

**Qué importa de `AppearanceSetting::actual()`:**
- Media `logo_claro`, `logo_oscuro` y `favicon`. Si no hay media, usa las columnas heredadas.
  - Cada archivo pasa por `StudioImageProcessor` y se guarda en los settings del plugin.
  - Un `.svg` o `.ico` no se importa: se avisa en la salida (D6 y D7) y se deja el respaldo.
- `alto_logo` → `logo_height`.
- `fondo_logo`: `auto` → `auto`, `claro` → `always`, `ninguno` → `never`.
- `tema`: `safi`, `confianza`, `turquesa` y `neutro` se aplican con `StudioTheme::themeValues()`.
- Los colores de sidebar y topbar **no** se importan (D1: el sidebar es igual al fondo).

**Reglas:**
- Es idempotente: no repite la importación si el plugin ya tiene la marca, salvo con `--force`.
- No borra nada de la tabla antigua.

**Tests** (`tests/Feature/Configuracion/ImportarMarcaTest.php`): importa los logos, mapea `fondo_logo`, salta el SVG con aviso, respeta `--dry-run`, una segunda ejecución no cambia nada.

---

## T6: Retirar «Tema y colores» y «Marca e identidad» (app, misma rama)

**Borrar:**
- `app/Filament/Clusters/Configuracion/Pages/TemaColores.php` y `Marca.php`.
- `resources/views/filament/configuracion/estilos.blade.php`, `vista-previa.blade.php` y `muestras-marca.blade.php` (solo los usa `TemaColores`).
- `resources/views/filament/clusters/configuracion/pages/marca.blade.php` y `tema-colores.blade.php`.
- `app/Services/Configuracion/TemaService.php` y `app/Observers/AppearanceSettingObserver.php`, y su registro en `AppServiceProvider`.
- `config/tema.php`, tras comprobar con `grep "config('tema"` que no queda ningún uso.
- Tests: `TemaColoresPageTest`, `TemaColoresRenderTest`, `MarcaPageTest` y `Unit/Services/TemaServiceTest`.
  - Al pedir el retiro, Vladimir autoriza borrarlos. Se confirma en la revisión.

**Editar:**
- `AdminPanelProvider`:
  - quitar `brandLogo`, `darkModeBrandLogo`, `brandLogoHeight` y `favicon` de `TemaService`;
  - dejar solo los **respaldos fijos**: `->brandLogo(asset('images/Capital-Safi-SA-logo-.png'))`, `->favicon(asset('favicon.ico'))` y `->brandLogoHeight('2.5rem')`;
  - en «Configuraciones», quitar `TemaColores` y `Marca` de la lista y del `visible()`;
  - quitar los `use` que sobren.
- `AnfitrionIcu` (guía, D8):
  - quitar `TemaService` y el hook de estilos;
  - registrar `AparienciaPlugin` en modo solo lectura;
  - `logoParaPdf()` → `StudioBrand::logoPath() ?? public_path('images/Capital-Safi-SA-logo-.png')`.
- Listener `app/Listeners/AuditarApariencia.php`: escucha `AparienciaActualizada` y llama a `AuditorConfiguracion` con una sección nueva, `SeccionConfiguracion::Apariencia`.
- `SeccionConfiguracion`:
  - **mantener** los casos `TemaColores` y `Marca`, marcados `@deprecated`, porque los usan filas de auditoría antiguas;
  - añadir `Apariencia`.
- Comandos `MigrarImagenesAMediaCommand` y `MoverArchivosCommand`: quitar la parte de `AppearanceSetting` o dejarla detrás de un `class_exists`, según lo que quede tras revisar su uso.
- Permisos de Shield: Shield los genera a partir de las páginas, así que no están escritos en los seeders. Hace falta:
  - una migración que borra `View:TemaColores` y `View:Marca` de `permissions` (y de `role_has_permissions`);
  - comprobar que `RolesPermissionsSeeder` no los vuelve a crear.
- `AuditoriaConfiguracionTest`: los casos de marca y tema pasan a probar el listener.
- Docs:
  - `.Doc_Laravel_13/.../Configuracion-Tema-y-Marca/README.md` → «la apariencia vive en el plugin; ver su README»;
  - avisar al agente de la guía para el capítulo «Administración».

**No tocar** en esta tarea: el modelo `AppearanceSetting`, su migración y su tabla, ni la carpeta de logos antiguos (T8).

**Hecho cuando:**
- `grep -rn "TemaService\|TemaColores\|Pages\\\\Marca" app resources routes tests` solo devuelve los casos `@deprecated` del enum;
- la suite completa da la línea base de T0, sin los 3 fallos de `TemaColoresRenderTest`;
- capturas de `/admin` y `/guia` en claro y oscuro con el logo importado;
- el PDF de la guía muestra el logo.

---

## T7: Revisión final (Claude Code)

- **Seguridad**, en vivo:
  - subir un PNG políglota, un SVG con `<script>`, un `.php` renombrado y una imagen de 20000 px;
  - comprobar el rechazo o la recodificación;
  - comprobar que ninguna ruta sale de su carpeta.
- **Peso:** tamaños antes y después de los logos importados.
- **Visual:** login, sidebar, topbar activada, guía y PDF, en claro y oscuro.
- **Datos:** importar dos veces, restablecer y limpiar; no queda ningún archivo huérfano.
- Comparar la suite completa con la línea base.
- Actualizar el README del plugin (sección Marca e imágenes) y CHANGELOG (`v1.1.0`).

---

## T8: Limpieza de datos antiguos (después, en producción; plan aparte)

Solo cuando `apariencia:importar-marca` se haya ejecutado en producción y la marca se vea bien:
1. Migración que borra `appearance_settings`, sus filas de `media` y los archivos de logo y favicon antiguos.
2. Borrar el modelo `AppearanceSetting` y las referencias que queden.
