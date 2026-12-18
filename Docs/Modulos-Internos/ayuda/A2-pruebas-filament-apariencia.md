# A2. Inventario de pruebas: Apariencia

Carpeta: `packages/capitalsafi/filament-apariencia/tests/`  
Framework: **PHPUnit** (no Pest).  
Base: todas extienden `CapitalSafi\Apariencia\Tests\TestCase`, que extiende `Orchestra\Testbench\TestCase`.

No se ejecutó nada (regla de AYUDA-TEMPORAL). Conteos = métodos `public function test_*`.  
`ThemeContrastTest::test_theme_meets_wcag_aa_contrast` tiene data provider (6 temas × 2 modos = 12 casos) más otro método: en PHPUnit son 2 métodos / 13 ejecuciones.

## Cómo corre hoy el TestCase

`getPackageProviders`: Blade, Livewire, Filament (Actions, Forms, Infolists, Notifications, Schemas, Tables, Widgets, Support), `LaravelSettingsServiceProvider`, `SpatieLaravelSettingsPluginServiceProvider`, `AparienciaServiceProvider`, fixture `PanelProvider` (panel `studio`, no el `admin` del ICU).

`defineEnvironment`: sqlite `:memory:`, modelo `Tests\Fixtures\User`, guard extra `studio`, `settings.cache.enabled = false`, config `apariencia` cargada desde el paquete.

Helpers: `install()` llama `apariencia:install --migrate`; `createUsersTable()`, `manager()`, `setStudio()`.  
Fixtures: `PanelProvider`, `User`, `UuidUser`.  
Casi todos los Feature llaman `$this->install()` en `setUp`.

Al pasar a módulo hay que **tirar Testbench** y correr contra `Tests\TestCase` de la app + `RefreshDatabase`, igual que ya hace la guía (`GuiaUsuarioTest` usa `Tests\TestCase`). El panel de prueba `studio` no existe en el ICU: las pruebas de páginas deben usar el panel `admin` y los permisos del menú de usuario.

## Tabla

| Archivo | Nº | Testbench | Pest | ¿Ya cubierta en el sistema? | Propuesta |
|---|---|---|---|---|---|
| `tests/TestCase.php` | — | sí (`Orchestra`, `getPackageProviders`, `defineEnvironment`) | no | no | Reescribir para `Tests\TestCase` de la app; no copiar sqlite ni el panel `studio` |
| `tests/Fixtures/*` | — | sí (User mínimo, panel de paquete) | no | no | Descartar si las pruebas usan `App\Models\User` y el panel admin |
| `Feature/CapitalSafiTest.php` | 17 | sí | no | parcial | **Mover y adaptar.** El sistema cubre acceso (`MenuUsuarioPermisosTest`) y auditoría del evento, no Lato, favicon, UUID, comando `clean`, skins |
| `Feature/EditorsTest.php` | 15 | sí | no | parcial | **Mover y adaptar.** El sistema no prueba guardar pestañas, aplicar tema, ni que invitados no guarden |
| `Feature/ImageProcessorTest.php` | 7 | sí | no | no | **Mover.** Lógica pura de imágenes; no depende del panel ICU |
| `Feature/InstallationTest.php` | 6 | sí | no | no | **Adaptar o recortar.** `apariencia:install` era del paquete suelto. Dejar el preset SAFI/Lato; el instalador que publica assets y no toca migraciones ajenas pierde sentido si el módulo ya no se instala |
| `Feature/ReadOnlyPanelTest.php` | 1 | sí | no | parcial | **Mover y adaptar.** La guía usa el plugin en solo lectura (`AnfitrionIcu`) |
| `Feature/StudioBrandTest.php` | 13 | sí | no | parcial | **Mover y adaptar.** `ImportarMarcaTest` cubre importar marca vieja, no el editor ni el fallback de logo |
| `Feature/ThemeContrastTest.php` | 2 | sí (usa config del paquete; un test no necesita Laravel) | no | no | **Mover.** Contraste WCAG y valores del tema `turquesa` |

**Total: 61 métodos** en 7 clases Feature.

## Cruce con pruebas del sistema

| Prueba del sistema | Qué cubre | Qué no cubre del paquete |
|---|---|---|
| `tests/Feature/Filament/MenuUsuarioPermisosTest.php` | Quién ve Apariencia / Mi apariencia | El editor, temas, marca, assets |
| `tests/Feature/Configuracion/ImportarMarcaTest.php` | Comando de importar marca antigua | Subida desde `ManageAppearance` |
| `tests/Feature/Auditoria/AuditoriaConfiguracionTest.php` | El listener registra `AparienciaActualizada` | Que el editor dispare el evento |

Ninguna prueba del paquete está cubierta por completo. No descartar el lote entero.

## Notas para el paso 2 del plan

1. Añadir suite en `phpunit.xml` (como `Documentacion`) apuntando a `packages/Apariencia/tests`, o mover las clases a `tests/Feature/Apariencia`.
2. `InstallationTest` y el fixture `PanelProvider` son lo más ligado a Testbench.
3. El plan 02 dice «se quitan con permiso del usuario» las que solo tenían sentido aisladas: candidatas = instalador de paquete (`test_installer_leaves_unrelated_application_migrations_pending`, `test_non_interactive_install_does_not_migrate_unless_requested`, `test_unsupported_repository_returns_a_failure_instead_of_claiming_success`).
4. No hay Pest. No hay que convertir sintaxis.
