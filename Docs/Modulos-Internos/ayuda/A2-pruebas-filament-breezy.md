# A2. Inventario de pruebas: Perfil y seguridad (Breezy)

Carpeta: `packages/capitalsafi/filament-breezy/tests/`  
Framework: **PHPUnit**. Varias clases usan `#[Test]` (`CapitalSafiPresetTest`, `RequiredTwoFactorTest`); el resto usa `public function …` sin prefijo `test_` (el `phpunit.xml.dist` del paquete las toma igual por estar en `tests/Feature`).

Todas extienden `CapitalSafi\Breezy\Tests\TestCase` → `Orchestra\Testbench\TestCase`.  
No se ejecutó nada.

## Cómo corre hoy el TestCase

`getPackageProviders`: Blade, Filament, Livewire, `BreezyServiceProvider`, fixture `TestPanelProvider` (panel `admin` de juguete).

`defineEnvironment`: sqlite `:memory:`, `TestUser`, `breezy.morph_type = morphs`.

Helpers: `createUsersTable($uuid)`, `createBreezySessionsTable($uuid)`.  
Fixtures: `CustomPersonalInfo`, `ExtraProfileSection`, `TestPanelProvider`, `TestUser`, `UserSecurityComponent`, `UuidUser`.

Al pasar a módulo: mismo criterio que la guía — `Tests\TestCase` + `RefreshDatabase` + `App\Models\User` (UUID real del ICU). El sqlite y `TestUser` sobran.

## Tabla

| Archivo | Nº | Testbench | Pest | ¿Ya cubierta en el sistema? | Propuesta |
|---|---|---|---|---|---|
| `tests/TestCase.php` | — | sí | no | no | Reescribir contra la app |
| `tests/Fixtures/*` | — | sí | no | no | Conservar solo si alguna prueba de configuración del plugin sigue necesitando un panel falso; si no, descartar |
| `Feature/AdminPiecesTest.php` | 7 | sí | no | no | **Mover.** Reset 2FA, cerrar sesiones, entradas de infolist: el ICU usa estas piezas en Seguridad del usuario |
| `Feature/CapitalSafiPresetTest.php` | 4 | sí | no | parcial | **Mover.** El sistema no afirma el preset (sin recovery, wizard, asset CSS) |
| `Feature/InitializationTest.php` | 1 | sí | no | parcial | **Descartar o dejar 1 prueba** de que el plugin arranca en el panel admin |
| `Feature/LivewireComponentNameTest.php` | 2 | sí | no | no | **Mover.** Alias Livewire de secciones propias |
| `Feature/MorphTypeTest.php` | 3 | sí | no | no | **Recortar.** El ICU ya migró a UUID; `package_stubs_create_integer_morphs` era del paquete reutilizable. Dejar UUID + valor inválido, o descartar con permiso |
| `Feature/MyProfileConfigurationTest.php` | 8 | sí | no | parcial | **Mover.** El ICU configura `readOnly`, `saveUsing`, `afterChange` (firma digital). `BreezyProfileSecurityTest` no cubre todos esos ganchos |
| `Feature/PersonalInfoTest.php` | 4 | sí | no | no | **Adaptar.** En el ICU el correo **no** se cambia desde Mi perfil (`readOnly: ['carnet', 'email']`). Estas 4 pruebas asumen el flujo original de Breezy |
| `Feature/RequiredTwoFactorTest.php` | 10 | sí | no | parcial | **Mover y adaptar.** El sistema ya tiene `DosFactoresMiddlewareTest` y `AuditoriaDosFactoresTest`; el paquete cubre panel ajeno, wizard vacío y evento de código malo |
| `Feature/TwoFactorConfigurationTest.php` | 7 | sí | no | parcial | **Mover.** Recovery desactivado, `canDisable`, UUID: alineado con el preset SAFI. El sistema tiene `TwoFactorRecoveryCodesDisabledTest` (parcial) |

**Total: 46 métodos** en 9 clases Feature. Cero Pest.

## Cruce con pruebas del sistema

| Prueba del sistema | Qué cubre |
|---|---|
| `tests/Feature/Filament/BreezyProfileSecurityTest.php` | Página de perfil, 2FA, sesiones, quién puede desactivar 2FA |
| `tests/Feature/Filament/MenuUsuarioPermisosTest.php` | `canAccessMyProfile` / permiso Mi perfil |
| `tests/Feature/Auth/DosFactoresMiddlewareTest.php` | Redirección al enrolamiento |
| `tests/Feature/Auth/AuditoriaDosFactoresTest.php` | Eventos de auditoría al configurar 2FA |
| `tests/Feature/Auth/TwoFactorRecoveryCodesDisabledTest.php` | Recovery no se guarda ni se acepta |
| `tests/Feature/Firma/CambioContrasenaFirmaTest.php` | Recifrado del `.p12` al cambiar contraseña (`afterChange`) |

Cobertura **parcial**: las del sistema prueban el ICU ya cableado; las del paquete prueban el plugin con un panel de juguete. Tras el movimiento, conviene no duplicar: dejar en el módulo lo que el sistema no tiene (preset, morph UUID, piezas admin, ganchos de perfil) y no reescribir las 46 si el sistema ya afirma el mismo flujo.

## Passkeys

El preset `BreezyPlugin::capitalSafi()` deja passkeys y Sanctum **apagados**. El `AdminPanelProvider` no los enciende. A5 pide captura de passkeys: en este sistema **no hay pantalla de passkeys**. Las pruebas del paquete tampoco cubren passkeys en `tests/Feature`.
