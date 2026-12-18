# Especificación — capitalsafi/filament-apariencia

## Qué es

Plugin de Filament 5 que permite cambiar la apariencia del panel de **Sistema ICU**
(Capital SAFI) en tiempo de ejecución: temas, colores, fuente, barra superior,
favicon, modo claro/oscuro. Es un fork de `filamizer/filamizer` (MIT).

**Objetivo de producto:** que el administrador elija un **tema de Capital SAFI**
ya armado y casi nunca tenga que ajustar colores a mano; los ajustes finos siguen
existiendo, pero como opción avanzada.

## Dónde vive

- Módulo interno: `packages/Apariencia/` dentro del repo del Sistema ICU (desde
  2026-12-18; antes paquete con repo propio en `packages/capitalsafi/filament-apariencia/`).
- App: `/proyectos/Sistema-ICU` (Laravel 13, Filament 5.11, PostgreSQL, usuarios
  con **UUID**, Sail). Rama de trabajo de la app: `prueba/filamizer`.
- Registro en la app: `app/Providers/Filament/AdminPanelProvider.php`
  (`AparienciaPlugin::make()->canCustomize(...)`, solo `super_admin`).

## Mapa del código

| Ruta | Rol |
|---|---|
| `src/AparienciaPlugin.php` | Registra colores, fuente, topbar, favicon, páginas y menú de usuario en el panel. |
| `src/Support/StudioTheme.php` | Convierte los ajustes guardados en valores validados; `sanitizeValues()` es la última defensa al guardar. |
| `src/Support/StudioPreferences.php` | Ajustes globales + sobrescrituras por usuario. |
| `src/Support/StudioAssets.php` | Favicon e imágenes de fondo: validación de rutas y borrado de archivos sin uso. |
| `src/Settings/StudioSettings.php` | Propiedades guardadas (Spatie Settings, grupo `studio`). |
| `src/Filament/StudioAppearanceEditor.php` | El formulario del editor (global y personal). |
| `src/Filament/Pages/` | `ManageAppearance` (`/apariencia`) y `MyAppearance` (`/mi-apariencia`). |
| `config/apariencia.php` | Temas, fuentes, rangos y **valores por defecto**. |
| `resources/views/styles.blade.php` | CSS con variables que se inyecta en cada página. |
| `resources/dist/apariencia.css` | Hoja de estilos de los skins (se edita a mano; no hay build). |
| `resources/lang/es.json` | Traducciones. |
| `database/settings/` | Migraciones de ajustes (una por grupo de claves nuevas). |
| `tests/Feature/` | PHPUnit + Testbench (SQLite en memoria). |

## Reglas que no se rompen

1. **Claro y oscuro son independientes**: cada ajuste de color tiene su par `dark_`.
2. **Lato local por defecto**; ninguna petición a Google salvo que se elija otra fuente.
3. **IDs de usuario como texto** (UUID). Nunca comparar `user_id` con enteros.
4. **Imágenes sin residuos**: lo que se reemplaza o quita se borra del disco si
   nadie más lo usa; solo rutas dentro de su carpeta.
5. **Solo quien pasa `canCustomize`** edita la apariencia global; se revalida al guardar.
6. Se conservan las tablas `studio_*` y el grupo `studio` (datos existentes).
7. Una clave nueva de ajustes = propiedad en `StudioSettings` + default en config +
   migración en `database/settings/` + regla en `sanitizeValues()` + test.
8. **Sidebar y fondo comparten color** (un solo lienzo, sin línea divisoria).
9. Contraste mínimo **WCAG AA** (4.5:1 texto, 3:1 íconos y bordes de controles)
   en ambos modos para todo tema que se entregue.

## Paleta de marca Capital SAFI

| Nombre | Hex |
|---|---|
| Azul SAFI | `#003973` |
| Azul Cielo | `#0081C1` |
| Azul Confianza | `#006B96` |
| Turquesa Lealtad | `#008A83` |
| Turquesa Respeto | `#48B9B2` |
| Turquesa Integridad | `#42A6AC` |
| Verde Naturaleza | `#13A538` |
| Verde Próspero | `#9AC31C` |
| Gris SAFI | `#949494` |

No todos tienen que usarse en cada tema. La marca no define colores de
advertencia ni de peligro: se usan ámbar `#D97706` y rojo `#E11D48`.
