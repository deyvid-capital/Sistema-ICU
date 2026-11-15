# Mantenimiento del fork

Este paquete es un fork de `filamizer/filamizer`. La idea es **recibir las
mejoras del original cuando nosotros decidamos**, probadas, sin que una
actualización llegue directo a producción.

## Remotos

```sh
git remote -v
# origin    git@github.com:capitalsafi/filament-apariencia.git   ← nuestro
# upstream  https://github.com/MohamedAbdallah-MA/filamizer.git  ← original
```

Si falta alguno:

```sh
git remote add origin git@github.com:capitalsafi/filament-apariencia.git
git remote add upstream https://github.com/MohamedAbdallah-MA/filamizer.git
```

## Publicar el repositorio por primera vez

1. Crear en GitHub el repositorio `capitalsafi/filament-apariencia` (privado o
   público), **vacío**, sin README.
2. Desde esta carpeta:

   ```sh
   git add -A
   git commit -m "Fork Capital SAFI: español, Lato local, UUID, topbar, favicon y colores del sidebar"
   git remote add origin git@github.com:capitalsafi/filament-apariencia.git
   git push -u origin main
   git tag v1.0.0 && git push origin v1.0.0
   ```

3. En la aplicación, cambiar el repositorio `path` por `vcs` (ver README,
   «Instalación») y requerir `"capitalsafi/filament-apariencia": "^1.0"`.
4. `composer update capitalsafi/filament-apariencia` y commitear el
   `composer.lock`.

## Traer cambios del original

```sh
git fetch upstream
git log --oneline main..upstream/main      # qué hay de nuevo
git merge upstream/main                    # o: git cherry-pick <commit>
```

Al resolver conflictos, tener en cuenta lo que este fork cambia (ver README,
«Qué cambia respecto al original»). Los puntos que más chocan:

| Archivo | Por qué |
|---|---|
| `src/AparienciaPlugin.php` | Topbar, favicon, fuente local, menú de usuario. |
| `src/Support/StudioTheme.php` | Getters y validaciones nuevas. |
| `src/Filament/StudioAppearanceEditor.php` | Sección «Marca y barras», fuente. |
| `config/apariencia.php` | Preset Capital SAFI, Lato, claves nuevas. |
| `resources/views/styles.blade.php` | Colores del sidebar, fuente secundaria. |
| `src/Navigation/StudioNavigation.php` | Etiquetas con respaldo entre idiomas. |
| `resources/lang/es.json` | Textos nuevos del original quedan en inglés hasta traducirlos. |

El original usa el namespace `Filamizer\`; al traer archivos nuevos hay que
renombrar a `CapitalSafi\Apariencia\` y `filamizer` → `apariencia`.

Después del merge:

```sh
composer test     # deben pasar todos
composer format
```

Si el original agrega textos nuevos, súmalos a `resources/lang/es.json`
(el test de idioma y una revisión visual lo detectan).

## Versionar

Usamos [SemVer](https://semver.org/lang/es/) con tags propios:

- `v1.0.1`: correcciones sin cambios de comportamiento.
- `v1.1.0`: funciones nuevas compatibles (por ejemplo, un merge del original).
- `v2.0.0`: cambios que obligan a tocar la aplicación (otra API, migraciones
  que no se pueden revertir, cambio de versión mayor de Filament).

```sh
git tag v1.1.0 && git push origin v1.1.0
```

Anotar cada versión en `CHANGELOG.md`.

## Actualizar la aplicación

Siempre en una rama, nunca en producción:

```sh
git switch -c actualizar-apariencia
composer update capitalsafi/filament-apariencia
php artisan apariencia:install --migrate
php artisan test --compact tests/Feature/Filament
```

Si todo pasa, merge y despliegue. En el servidor solo se ejecuta
`composer install --no-dev` (usa el `composer.lock` commiteado) y
`php artisan migrate --force`.
