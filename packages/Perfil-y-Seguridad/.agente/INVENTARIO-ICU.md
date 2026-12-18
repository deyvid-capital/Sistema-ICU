# Inventario: lo que el Sistema ICU personalizó de Breezy

Medido el 2026-11-22 sobre `main` del Sistema ICU (`2b36535`), con Breezy `v3.2.8`.
**Estado:** todo lo de esta lista se portó al plugin y se retiró de la app en T7 (rama `breezy-capitalsafi`).
Rutas relativas a la raíz de la app. La columna «Destino» dice en qué tarea del
PLAN-001 pasa al plugin.

## Registro en el panel

`app/Providers/Filament/AdminPanelProvider.php`

- `BreezyCore::make()` con:
  - `myProfile(shouldRegisterUserMenu: true, userMenuLabel: 'Mi perfil', shouldRegisterNavigation: false, navigationGroup: 'Configuración', hasAvatars: false, slug: 'mi-perfil')`
  - `passwordUpdateRules([Password::default()], requiresCurrentPassword: true)`
  - `enableTwoFactorAuthentication(force: false, action: TwoFactorChallenge::class, scopeToPanel: true)`
  - `enableBrowserSessions()`
  - `myProfileComponents([...])` con los tres componentes propios.
- Ruta propia `/configurar-2fa` → `SetupTwoFactor` (nombre `auth.setup-two-factor`).
- `authMiddleware([Authenticate::class, EnsureTwoFactorWhenRequired::class])`.

`app/Providers/AppServiceProvider.php`

- `BreezySession::observe(BreezySessionObserver::class)`.
- `Livewire::component('two-factor-page', TwoFactorChallenge::class)` y
  `Livewire::component('two_factor_authentication', TwoFactorAuthentication::class)`.

## 2FA

| Archivo | Qué hace | Destino |
|---|---|---|
| `app/Filament/Pages/Auth/SetupTwoFactor.php` (193 l.) | Asistente de enrolamiento en 2 pasos (instalar Microsoft Authenticator → escanear QR → código). Límite 5 intentos. Audita éxito y fallo. Panel `admin` escrito a mano. | T3 |
| `resources/views/filament/pages/auth/setup-two-factor.blade.php` | Vista del asistente: logo Capital SAFI fijo, logo de Microsoft Authenticator, insignias App Store / Google Play, cerrar sesión. | T3, T6 |
| `resources/css/filament/admin/theme.css` (l. 245–370) | Estilos `.icu-2fa-setup*`, con variables `--studio-*` y respaldo. | T6 |
| `public/images/{Microsoft-Authenticator-logo.jpg, logo-app-store.png, logo-play-store.png}` | Imágenes del asistente. | T3 (revisar licencia de las insignias) |
| `app/Filament/Pages/Auth/TwoFactorChallenge.php` | Desafío post-login sin códigos de recuperación; botón cancelar = logout; audita códigos incorrectos. | T2 |
| `app/Livewire/Profile/TwoFactorAuthentication.php` | Sección de «Mi perfil»: solo `super_admin`, `admin_ti`, `admin` pueden desactivar; oculta regenerar códigos y la lista de códigos. Hack `getName()`. | T2 |
| `resources/views/vendor/filament-breezy/livewire/two-factor-authentication.blade.php` | Vista sobrescrita con textos cortos en español y sin códigos. | T2 |
| `app/Http/Middleware/EnsureTwoFactorWhenRequired.php` | Si `requiere_2fa` y no confirmó → redirige al asistente. Rutas permitidas con nombre `filament.admin.*` fijo. | T3 |
| `app/Models/User.php` (l. 434–470) | Sobrescribe `enableTwoFactorAuthentication`, `generateRecoveryCodes`, `reGenerateRecoveryCodes`, `destroyRecoveryCode` para no guardar códigos. Columna `requiere_2fa`. | T2 |
| `app/Observers/BreezySessionObserver.php` | Fuerza `two_factor_recovery_codes = null` al guardar. | T2 |
| `app/Services/Firma/AbrirCredencialesFirma.php` | Usa `filament('filament-breezy')->verify(code, user)` para pedir el código al firmar. | Se queda en la app; la API `verify()` debe seguir existiendo. |

## Perfil

| Archivo | Qué hace | Destino |
|---|---|---|
| `app/Livewire/Profile/PersonalInfo.php` | Campos `nombres`, `apellidos`, `carnet` (solo lectura), `email` (solo lectura), `telefono` (único). Arma `name`. Impide cambiar el correo. Hack `getName()`. | T4 |
| `resources/views/livewire/profile/personal-info.blade.php` | Sección con encabezado y descripción en español. | T4 |
| `app/Livewire/Profile/UpdatePassword.php` | Campos con `revealable()`. En la misma transacción vuelve a cifrar la contraseña del certificado `.p12` (`RecifrarCertificadoFirma`). Hack `getName()`. | T4 |
| `resources/views/vendor/filament-breezy/livewire/update-password.blade.php` | Texto de reglas de contraseña. | T4 |
| `resources/views/vendor/filament-breezy/livewire/browser-sessions.blade.php` | Encabezado y descripción en español. | T4 |

## Administración de otros usuarios

| Archivo | Qué hace | Destino |
|---|---|---|
| `app/Filament/Resources/Users/Pages/ManageUserSeguridad.php` (pestañas «2FA» y «Sesiones») | Estado del 2FA, toggle `requiere_2fa`, acción «Resetear / quitar 2FA» (`breezySessions()->withoutGlobalScopes()->delete()` + auditoría), lista de sesiones activas y «Cerrar todas las sesiones» (protegido por `ProteccionSuperAdmin`). | T5 (las piezas); la página sigue en la app. |
| `app/Support/Sessions/UserSessions.php` | `active(User)` y `terminate(User)` sobre la tabla `sessions`, usando `Agent` de Breezy. | T5 |
| `app/Filament/Widgets/UsuariosPanel/UsuariosTab.php` | Columna y filtro «2FA confirmado» con una consulta copiada de `BreezySession::isConfirmed`. | T5 (scope en el trait) |

## Base de datos

| Migración | Qué hace | Destino |
|---|---|---|
| `2026_08_18_193218_create_breezy_sessions_table.php` | Publicada del original. | — (ya existe) |
| `2026_08_18_193219_alter_breezy_sessions_table.php` | Quita `guard`, `ip_address`, `user_agent`, `expires_at`. | — |
| `2026_08_18_201840_change_breezy_authenticatable_columns_to_uuid.php` | `morphs` → `uuidMorphs` en `breezy_sessions` y `passkeys`. | T1 (opción `morph_type` en los stubs) |
| `2026_08_24_140509_strip_two_factor_recovery_codes_from_breezy_sessions.php` | Vacía los códigos de recuperación guardados. | — (dato ya limpio) |

## Tests del ICU que cubren esto (deben seguir en verde en T7)

- `tests/Feature/Auth/AuditoriaDosFactoresTest.php`
- `tests/Feature/Auth/DosFactoresMiddlewareTest.php`
- `tests/Feature/Auth/TwoFactorRecoveryCodesDisabledTest.php`
- `tests/Feature/Filament/BreezyProfileSecurityTest.php`
- `tests/Feature/Filament/UsuariosPanelWidgetTest.php`
- `tests/Feature/Filament/Seguridad*Test.php`, `FortitokenSeguridadTabTest.php`
- Los de firma digital que piden el código 2FA.

## Otros

- `resources/views/vendor/filament-breezy/filament/pages/my-profile.blade.php`: copia sin cambios de la
  vista original, que no se había listado. Montaba las secciones por clase y anulaba el arreglo de
  OBS-001. Retirada en T7.

- `theme.css` l. 4: `@source '../../../../vendor/jeffgreco13/filament-breezy/resources/**/*';`
  → cambia a la ruta del paquete nuevo en T7.
- La memoria `control-acceso-seguridad-usuarios` dice que el middleware redirige a
  «mi-perfil»; hoy redirige al asistente `/configurar-2fa` (OBS-004).
