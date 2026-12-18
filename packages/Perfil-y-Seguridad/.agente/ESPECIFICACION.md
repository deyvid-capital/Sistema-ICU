# Especificación — capitalsafi/filament-breezy

## Qué es

Fork de `jeffgreco13/filament-breezy` (MIT, mantenido hoy por Jacobtims) para los
proyectos Filament de **Capital SAFI**. Breezy da la página «Mi perfil», el cambio de
contraseña, la autenticación de dos factores (2FA/MFA con app autenticadora),
las sesiones del navegador, passkeys y tokens de Sanctum.

En el Sistema ICU es el plugin **más personalizado**: hay 15 archivos de la app que lo
extienden, lo sobrescriben o lo rodean (ver `INVENTARIO-ICU.md`). Varias de esas
personalizaciones dependen de hacks (por ejemplo, `getName()` en cada componente para
que Livewire no choque con el alias del vendor) o tienen datos del ICU escritos a mano
(roles, logo, columna `requiere_2fa`, panel `admin`).

**Objetivo de producto:**

1. Que el comportamiento que hoy tiene el Sistema ICU sea el comportamiento **de serie**
   del plugin, sin clases de la app que hereden de Breezy.
2. Que cualquier proyecto nuevo de la organización lo instale con **una línea** y
   obtenga la misma experiencia (2FA estilo Microsoft Authenticator, sin códigos de
   recuperación, español, sesiones), y pueda **quitar o agregar** piezas con opciones
   simples.
3. Que el administrador de cada sistema gestione el 2FA y las sesiones de otros
   usuarios con piezas que trae el plugin (acciones y componentes listos).

## Dónde vive

- Módulo interno: `packages/Perfil-y-Seguridad/` dentro del repo del Sistema ICU (desde
  2026-12-18; antes paquete con git propio en `packages/capitalsafi/filament-breezy/`).
  - Remoto `upstream` = `https://github.com/jeffgreco13/filament-breezy.git` (original).
  - Remoto `origin` = `https://github.com/deyvid-capital/filament-breezy.git` (privado).
  - Rama de trabajo: `main` (sale de `3.x` del original). La rama `3.x` local queda como referencia del original.
  - `/packages/` está en el `.gitignore` del Sistema ICU.
- Base clonada: `3.x` (rama por defecto) del original en `fca79a6` (2026-11-22), `v3.2.8` + 16 commits
  de CI y dependencias JS. El Sistema ICU usa hoy `v3.2.8` desde Packagist.
- App de referencia: `/proyectos/Sistema-ICU` (Laravel 13, Filament 5, PHP 8.5,
  PostgreSQL, usuarios con **UUID**, Spatie Permission + Shield, Sail).

## Mapa del código heredado (upstream)

| Ruta | Rol |
|---|---|
| `src/BreezyCore.php` | El plugin: registra páginas, middleware, componentes y rutas. |
| `src/Concerns/Plugin/Has*.php` | Opciones fluidas por área (perfil, 2FA, sesiones, passkeys, Sanctum). |
| `src/Pages/MyProfilePage.php` | «Mi perfil»: lista de componentes Livewire. |
| `src/Pages/TwoFactorPage.php` | Desafío del código después del login. |
| `src/Middleware/MustTwoFactor.php` | Exige el desafío / el 2FA forzado. |
| `src/Livewire/*.php` | Secciones de «Mi perfil». |
| `src/Traits/TwoFactorAuthenticatable.php` | Trait para el modelo de usuario. |
| `src/Models/BreezySession.php` | Secreto 2FA por usuario y panel (tabla `breezy_sessions`). |
| `src/Agent.php` | Detección de navegador/plataforma para sesiones. |
| `database/migrations/*.stub` | `breezy_sessions`, `passkeys`. |
| `resources/views/` | Vistas de páginas y componentes. |
| `resources/lang/` | Traducciones: solo `es` (por defecto) y `en`; los demás idiomas del original se borraron el 2026-12-18. |
| `tests/` | Pest + Testbench (se convierten a PHPUnit en T1). |

## API objetivo (cómo se debe usar al terminar)

Un proyecto nuevo de la organización:

```php
use CapitalSafi\Breezy\BreezyPlugin;

->plugins([
    BreezyPlugin::capitalSafi(),   // perfil + 2FA SAFI + sesiones, en español
])
```

El Sistema ICU, con lo que tiene de propio:

```php
BreezyPlugin::capitalSafi()
    ->myProfile(slug: 'mi-perfil', userMenuLabel: 'Mi perfil')
    ->personalInfo(
        fields: [/* TextInput de nombres, apellidos, carnet (solo lectura), teléfono */],
        readOnly: ['email', 'carnet'],
        saveUsing: fn (User $user, array $data) => ...,   // arma `name` desde nombres + apellidos
    )
    ->password(
        rules: [Password::default()],
        requiresCurrent: true,
        afterChange: fn (User $user, string $actual, string $nueva, string $hash) => ..., // recifrar .p12
    )
    ->twoFactor(
        required: fn (User $user): bool => $user->requiere_2fa,
        canDisable: fn (User $user): bool => $user->hasAnyRole(['super_admin', 'admin_ti', 'admin']),
        recoveryCodes: false,
        setupWizard: true,
        authenticatorApps: [AuthenticatorApp::microsoft()],
    )
    ->browserSessions()
    ->passkeys(false)
    ->sanctumTokens(false);
```

Y en la página de seguridad de un usuario (administración), piezas listas:

```php
TwoFactorStatusEntry::make(),        // «Activa y confirmada» / «Sin confirmar» / «No configurada»
ResetTwoFactorAction::make(),        // borra el 2FA del usuario y dispara el evento
ActiveSessionsEntry::make(),         // lista de sesiones con navegador, IP y hace cuánto
TerminateSessionsAction::make(),     // cierra todas las sesiones del usuario
```

La API exacta la fija cada tarea; lo de arriba es la dirección. Lo importante:
**cada pieza se prende o apaga con una opción**, con valores por defecto de la
organización, y nada del ICU queda escrito dentro del plugin.

## Frontera con el proyecto anfitrión

El plugin no conoce la app. Lo que hoy está escrito a mano pasa a ser configurable:

| Hoy en el ICU | En el plugin |
|---|---|
| `$user->requiere_2fa` | `twoFactor(required: Closure)` |
| Roles `super_admin`, `admin_ti`, `admin` | `twoFactor(canDisable: Closure)` |
| `AuditorSeguridad` (auditoría) | Eventos: `TwoFactorConfirmed`, `TwoFactorCodeFailed`, `TwoFactorReset`, `SessionsTerminated` |
| `RecifrarCertificadoFirma` al cambiar contraseña | `password(afterChange: Closure)`, dentro de la transacción |
| Logo `images/Capital-Safi-SA-logo-.png` | Logo del panel; si `filament-apariencia` está instalado, `StudioBrand` (opcional, sin dependencia dura) |
| Panel `admin` en rutas y URLs | Panel actual (`Filament::getCurrentPanel()`) |
| Campos `nombres`, `apellidos`, `carnet`, `telefono` | `personalInfo(fields:, readOnly:, saveUsing:)` |
| `ProteccionSuperAdmin::puedeCerrarSesiones` | `TerminateSessionsAction::make()->authorize(Closure)` |
| CSS `.icu-2fa-setup*` en `theme.css` | CSS del plugin, registrado con `FilamentAsset`, con variables de `filament-apariencia` y respaldo |

## Reglas que no se rompen

1. **Ningún `use App\...`** en `src/`, `resources/` ni `config/`.
2. **IDs de usuario como texto**: funciona igual con enteros y con UUID. Las
   migraciones permiten elegir `morphs` o `uuidMorphs` (`config('breezy.morph_type')`).
3. **Se conservan las tablas** `breezy_sessions` y `passkeys` y el ID del plugin
   `filament-breezy`, para que las instalaciones existentes no pierdan datos (D2, D3).
4. **Sin códigos de recuperación** en el preset `capitalSafi()`: no se generan, no se
   guardan, no se muestran. Quien pierda el teléfono lo resuelve un administrador.
   Otros proyectos pueden activarlos con `recoveryCodes: true`.
5. **El 2FA obligatorio no se puede eludir**: mientras no esté confirmado, solo se
   permite la pantalla de configuración, cerrar sesión y las peticiones de Livewire.
6. **Límite de intentos** en todo formulario que verifique un código (5 por minuto).
7. **Toda opción nueva** = método fluido + valor en el preset + traducción `es` + test
   (ver `skills/agregar-opcion.md`).
8. **Español por defecto**; solo se conservan `es` y `en` (decisión del usuario, 2026-12-18).
9. Contraste **WCAG AA** en claro y oscuro para toda vista nueva.
10. No se agregan dependencias nuevas sin aprobación de Vladimir.

## Fuera de alcance de la primera versión

- Rediseñar passkeys y tokens de Sanctum: siguen como en el original, apagados en el preset.
- Otros segundos factores (correo, SMS). Se anotan como idea si se piden.
- Avatares.
