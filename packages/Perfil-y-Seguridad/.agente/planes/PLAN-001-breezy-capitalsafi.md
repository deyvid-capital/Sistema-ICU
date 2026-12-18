# PLAN-001: Breezy de Capital SAFI (personalizado, configurable y reutilizable)

- **Estado:** aprobado 2026-11-22 (D1–D9 aceptadas según la recomendación). En curso: T0.
- **Pedido por:** Vladimir · **Revisor:** Claude Code.
- **Tablero:** `../../.avance/AVANCE.md`.
- **Lectura previa:** `../ESPECIFICACION.md` y `../INVENTARIO-ICU.md`.

## Objetivo

1. Pasar al plugin **todo** lo que el Sistema ICU personalizó de Breezy, para que la
   app deje de heredar y sobrescribir clases del vendor.
2. Que cada pieza sea una **opción** con un valor por defecto de la organización:
   se puede quitar, agregar o cambiar sin escribir clases.
3. Que un proyecto nuevo de Capital SAFI tenga perfil + 2FA + sesiones con
   `BreezyPlugin::capitalSafi()` y nada más.
4. Que la administración del 2FA y de las sesiones de otros usuarios use piezas del
   plugin (acciones y componentes) en lugar de código copiado.

## Situación de partida (2026-11-22)

- El ICU usa `jeffgreco13/filament-breezy` `v3.2.8` desde Packagist.
- El clon está en `3.x` (rama por defecto) del original (`fca79a6`): `v3.2.8` + 16 commits que solo tocan
  CI, Dependabot y dependencias JS (esbuild, `@simplewebauthn/browser`). Sin cambios de PHP.
- El original exige `web-auth/webauthn-lib` aunque no se usen passkeys (OBS-003).
- Tests del original en **Pest**; las reglas de la organización piden PHPUnit.
- 15 archivos del ICU tocan Breezy (`INVENTARIO-ICU.md`). Tres componentes de «Mi perfil»
  dependen del hack `getName()` (OBS-001).

## Principios

- **Simple por defecto:** un preset (`capitalSafi()`) y opciones con nombres claros.
  Si para quitar algo hay que heredar una clase, la opción está mal diseñada.
- **El plugin no conoce la app:** recibe closures, nombres de clase o configuración,
  y avisa con eventos. Nunca `use App\...`.
- **Compatible con lo instalado:** mismas tablas, mismo ID de plugin, misma API
  `verify()`; los datos del ICU no se migran ni se pierden.
- **Seguridad primero:** el 2FA obligatorio no se puede eludir, todo código tiene
  límite de intentos, desactivar el 2FA se revalida en el servidor, y las acciones de
  administración se autorizan en el servidor, no solo se ocultan.
- **Sincronizable con el original:** los cambios propios van en archivos propios
  cuando se pueda (traits, clases nuevas), para que traer correcciones del upstream
  sea un cherry-pick pequeño (`skills/sincronizar-upstream.md`).

## Decisiones (Vladimir, 2026-11-22: todas aceptadas según la recomendación)

| # | Pregunta | Recomendación |
|---|---|---|
| D1 | Nombre del paquete | `capitalsafi/filament-breezy`, namespace `CapitalSafi\Breezy\`, clase del plugin `BreezyPlugin`. Igual que `capitalsafi/filament-apariencia`. Alternativa: un nombre en español (`filament-seguridad`), pero se pierde la referencia al original. |
| D2 | ID del plugin | **Conservar `filament-breezy`.** La app y la firma digital llaman a `filament('filament-breezy')->verify()`. El paquete reemplaza al original, nunca conviven. |
| D3 | Tablas | **Conservar `breezy_sessions` y `passkeys`.** Las instalaciones existentes no migran nada. |
| D4 | Idioma de la API | **Inglés** en métodos y opciones (como Breezy y Apariencia); **español** en textos, docs y comentarios. |
| D5 | Tests | **PHPUnit + Testbench**, convirtiendo los de Pest del original (regla de la organización). |
| D6 | Passkeys y Sanctum | **Se conservan apagados** en el preset; no se rediseñan en este plan. `web-auth/webauthn-lib` pasa a `suggest` solo si es viable sin romper (T1 lo evalúa; si no, se queda). |
| D7 | Repositorio | Privado `deyvid-capital/filament-breezy` (lo crea Vladimir). Producción por `vcs` + tag, igual que Apariencia. |
| D8 | Original | Remoto `upstream`. **Sin merges**: correcciones por cherry-pick revisado, porque el namespace cambia. |
| D9 | Apariencia | Integración **opcional**: si `CapitalSafi\Apariencia\Support\StudioBrand` existe, el asistente usa su logo y variables `--studio-*`; si no, el logo del panel y colores de Filament. Sin dependencia en `composer.json`. |

## Orden

```
T0 ─► T1 ─► T2 ─┬─► T3 ─┐
                ├─► T4 ─┼─► T6 ─► T7 (app) ─► T8 (revisión y versión)
                └─► T5 ─┘
```

- T1 y T2 van solas: tocan el núcleo (`BreezyPlugin`, trait, proveedor).
- T3, T4 y T5 se pueden hacer en paralelo **si** cada una agrega sus opciones en su
  propio `Concerns/Plugin/Has*.php` y no editan los mismos archivos. Si chocan, en orden.
- T7 es la única que toca la app, en una rama propia.

---

## T0: Preparación (Vladimir)

1. Aceptar o cambiar D1–D9 (anotar la respuesta en `.avance/AVANCE.md`).
2. Crear el repositorio privado y agregarlo como `origin`:
   ```sh
   cd packages/capitalsafi/filament-breezy
   git remote add origin https://github.com/deyvid-capital/filament-breezy.git
   ```
3. Commit base **sin cambios de código**: el original tal cual + `.agente/` + `.avance/`.
   Así el primer diff de T1 muestra solo lo propio.
4. Línea base de la app (en segundo plano, ≈10 min):
   ```sh
   vendor/bin/sail php -d memory_limit=1G artisan test --compact tests/Feature/Auth tests/Feature/Filament
   ```
   Anotar total y fallos en `.avance/AVANCE.md`. Cualquier fallo posterior que no esté
   en la línea base es regresión.

**Hecho cuando:** decisiones anotadas, commit base en `origin`, línea base anotada.

---

## T1: Identidad del paquete y base de pruebas

**Archivos:** `composer.json`, `src/**` (namespace), `phpunit.xml.dist`, `tests/**`,
`config/breezy.php` (nuevo), `database/migrations/*.stub`, `README.md`, `LICENSE.md`,
`CHANGELOG.md`, `.github/`, `art/`, `package.json`.

1. `composer.json`:
   - `name`: `capitalsafi/filament-breezy` (D1); autores: Capital SAFI (mantenedor),
     Jeff Greco y Jacobtims (autores originales, atribución MIT).
   - Namespace `CapitalSafi\Breezy\`; `extra.laravel.providers` al proveedor nuevo.
   - `require` con `php: ^8.4`, `filament/filament: ^5.0`, `illuminate/contracts: ^13.0`
     (solo lo que usa la organización).
   - `replace: { "jeffgreco13/filament-breezy": "self.version" }` para que Composer
     nunca instale los dos.
   - Quitar Pest de `require-dev`; agregar `phpunit/phpunit: ^12`.
2. Renombrar `BreezyCore` → `BreezyPlugin` (D1) y `FilamentBreezyServiceProvider` →
   `BreezyServiceProvider`. ID del plugin sigue `filament-breezy` (D2). Prefijo de
   vistas y traducciones: `filament-breezy::` se conserva (compatibilidad de vistas
   publicadas).
3. **Arreglar el choque de nombres de Livewire (OBS-001):** registrar cada componente
   con el nombre que ya usa la clave de `myProfileComponents` y dejar que una clase
   que herede conserve ese nombre, de modo que nadie tenga que escribir `getName()`.
4. `config/breezy.php` con `morph_type` (`morphs` | `uuidMorphs`, por defecto `morphs`)
   y los stubs de migración leyendo ese valor.
5. Convertir los tests de Pest a PHPUnit (`tests/Feature/`), con `TestCase` de Testbench,
   SQLite en memoria y un usuario de prueba con **UUID** y otro con entero.
6. Evaluar D6: ¿se puede mover `web-auth/webauthn-lib` a `suggest` y cargar passkeys
   solo si está instalado? Si exige tocar muchos archivos, se deja y se anota.
7. Quitar `art/` y los workflows de GitHub del original (o adaptarlos a PHPUnit).
8. README: qué es, instalación (path y vcs), atribución. Se completa en T8.

**Hecho cuando:**
- `grep -rn "Jeffgreco13" src resources config tests` vacío.
- `vendor/bin/phpunit` dentro del paquete en verde, con ambos tipos de ID.
- Un componente que hereda `PersonalInfo` sin `getName()` se registra y se renderiza
  (test).

---

## T2: 2FA configurable (núcleo)

**Archivos:** `src/Concerns/Plugin/HasTwoFactorAuthentication.php`,
`src/Traits/TwoFactorAuthenticatable.php`, `src/Models/BreezySession.php`,
`src/Livewire/TwoFactorAuthentication.php`, `src/Pages/TwoFactorPage.php`,
`resources/views/livewire/two-factor-authentication.blade.php`,
`resources/views/filament/pages/two-factor.blade.php`, `src/Events/*` (nuevos),
`resources/lang/es/default.php`, tests.

1. Opción única `twoFactor(...)` que reemplaza a `enableTwoFactorAuthentication(...)`
   (se conserva este último como alias para compatibilidad):
   - `enabled: bool = true`
   - `recoveryCodes: bool = true` (el preset pone `false`)
   - `canDisable: ?Closure = null` (`null` = cualquiera puede desactivar el suyo)
   - `challengePage: string = TwoFactorPage::class`
   - `scopeToPanel: bool = true`
2. Con `recoveryCodes: false`:
   - el trait no genera ni guarda códigos (lo que hoy hacen `User` y `BreezySessionObserver`);
   - el desafío post-login no muestra «usar código de recuperación» ni lo acepta;
   - «Mi perfil» no muestra ni regenera códigos.
3. Con `canDisable`: el botón «Desactivar» solo aparece si la closure da `true`, y la
   acción lo **revalida** en el servidor (`abort_unless`).
4. Eventos (sin listeners en el plugin): `TwoFactorConfirmed($user)`,
   `TwoFactorCodeFailed($user, $context)` (`challenge` | `setup` | `profile`),
   `TwoFactorDisabled($user, $actor)`. Se disparan una sola vez por intento.
5. Desafío post-login: botón cancelar = cerrar sesión (como el ICU).
6. Vista de la sección en «Mi perfil» con los textos cortos del ICU (`es`), con encabezado
   y descripción configurables.
7. Scope `whereTwoFactorConfirmed()` / `whereTwoFactorNotConfirmed()` en el trait, para
   que la app deje de copiar la consulta (`UsuariosTab`).

**Tests:** códigos apagados (no se guardan, no se aceptan, no se muestran);
`canDisable` oculto y rechazado en servidor; cada evento una vez; un código malo en el
desafío dispara un solo `TwoFactorCodeFailed`; scopes con UUID.

**Hecho cuando:** los tests nuevos pasan y `TwoFactorRecoveryCodesDisabledTest` del ICU
se puede reescribir solo con opciones del plugin (se comprueba en T7).

---

## T3: 2FA obligatorio y asistente de configuración

**Archivos:** `src/Concerns/Plugin/HasRequiredTwoFactor.php` (nuevo),
`src/Middleware/RequireTwoFactorSetup.php` (nuevo), `src/Pages/SetupTwoFactorPage.php`
(nuevo), `src/Support/AuthenticatorApp.php` (nuevo),
`resources/views/filament/pages/setup-two-factor.blade.php` (nuevo),
`resources/images/` (nuevo), tests.

1. `twoFactor(required: bool|Closure = false, setupWizard: bool = true, authenticatorApps: array = [...])`.
   - `required` recibe el usuario: el ICU pasa `fn ($u) => $u->requiere_2fa`; otro
     proyecto puede pasar `true` (todos) o un rol.
2. Middleware propio que el plugin registra solo si `required` está activo:
   - si es obligatorio y no está confirmado → redirige al asistente;
   - rutas permitidas calculadas **del panel actual** (no `filament.admin.*` fijo, OBS-002):
     el asistente, cerrar sesión, `livewire.update`, `livewire.upload-file`;
   - «Mi perfil» queda bloqueado mientras tanto.
3. Página del asistente, ruta `{panel}/configurar-2fa`, portada de `SetupTwoFactor`:
   - pasos: instalar app → escanear QR / copiar clave → código de 6 dígitos;
   - límite de 5 intentos por minuto;
   - eventos de T2 (`setup`);
   - logo: `StudioBrand` si existe (D9), si no el del panel; nunca una ruta fija;
   - cerrar sesión al pie.
4. `AuthenticatorApp`: nombre, logo y enlaces de tienda. Fábricas `microsoft()` y
   `google()`; el preset usa `microsoft()`. Un proyecto puede pasar otra app o ninguna
   (en ese caso el paso 1 se salta).
5. Imágenes del asistente dentro del paquete (`resources/images/`), servidas con
   `FilamentAsset`. **Revisar** que las insignias de App Store / Google Play y el logo de
   Microsoft Authenticator se usen según sus guías de marca; si hay duda, usar solo texto
   y enlace (anotarlo como observación).

**Tests:** con `required` el usuario sin 2FA es redirigido desde cualquier página del
panel y desde «Mi perfil»; puede cerrar sesión; tras confirmar entra; con `required`
falso no hay redirección; funciona en un panel que no se llama `admin`; límite de
intentos; app autenticadora configurable y paso 1 omitido sin apps.

**Hecho cuando:** los tests pasan y `DosFactoresMiddlewareTest` del ICU se cumple con el
middleware del plugin (se comprueba en T7).

---

## T4: «Mi perfil» configurable

**Archivos:** `src/Concerns/Plugin/HasMyProfile.php`, `src/Livewire/PersonalInfo.php`,
`src/Livewire/UpdatePassword.php`, `src/Livewire/BrowserSessions.php`,
`resources/views/livewire/{personal-info,update-password,browser-sessions}.blade.php`,
tests.

1. `personalInfo(fields: array|Closure|null, readOnly: array = [], saveUsing: ?Closure = null)`:
   - `fields`: componentes del formulario (por defecto, nombre y correo del original);
   - `readOnly`: se muestran deshabilitados y **nunca** se guardan, aunque el cliente
     los envíe (hoy el ICU lo asegura a mano con el correo);
   - `saveUsing`: para armar campos derivados (el ICU arma `name` con nombres + apellidos).
2. `password(rules:, requiresCurrent:, afterChange: ?Closure)`:
   - `afterChange($user, $actual, $nueva, $hashNuevo)` corre **dentro de la misma
     transacción** que guarda la contraseña; si lanza, no se cambia nada (el ICU lo usa
     para volver a cifrar el certificado de firma);
   - campos con `revealable()`;
   - se regenera `remember_token` y se renueva el hash de sesión (como hoy).
3. Encabezado y descripción de cada sección configurables (`heading`, `description`),
   con los textos del ICU como valor del preset.
4. `myProfileSections([...])` para elegir **qué secciones** salen y **en qué orden**
   (`personal_info`, `update_password`, `two_factor_authentication`, `browser_sessions`,
   `passkeys`, `sanctum_tokens`), sin tener que heredar `MyProfilePage`.

**Tests:** campo de solo lectura enviado por el cliente no se guarda; `saveUsing` recibe
los datos; `afterChange` que falla deja la contraseña anterior; secciones apagadas no
aparecen ni responden.

---

## T5: Piezas para administrar a otros usuarios

**Archivos:** `src/Support/UserSessions.php` (nuevo), `src/Filament/Actions/*` (nuevo),
`src/Filament/Infolists/*` (nuevo), `src/Events/SessionsTerminated.php`, tests.

1. `UserSessions::for($user)->active()` y `->terminate()`, genérico sobre la tabla de
   sesiones configurada (portado de `app/Support/Sessions/UserSessions.php`). Si el
   driver no es `database`, `active()` devuelve vacío y la acción no se muestra.
2. `ResetTwoFactorAction`: borra el 2FA del usuario en todos los paneles
   (`withoutGlobalScopes`), pide confirmación, dispara `TwoFactorDisabled($user, $actor)`.
3. `TerminateSessionsAction`: cierra todas las sesiones, dispara
   `SessionsTerminated($user, $actor, $cantidad)`; acepta `->authorize(Closure)` (el ICU
   pasa `ProteccionSuperAdmin::puedeCerrarSesiones`).
4. `TwoFactorStatusEntry` y `ActiveSessionsEntry` para formularios e infolists, con
   escape de HTML en todo dato de la sesión (navegador, IP).
5. Todas las acciones se **autorizan en el servidor** además de ocultarse.

**Tests:** reset borra en todos los paneles y dispara el evento; sin autorización la
acción responde 403 aunque se llame directo; sesiones con user-agent malicioso se
muestran escapadas; driver distinto de `database`.

---

## T6: Estilos, preset y traducciones

**Archivos:** `resources/css/breezy.css` (nuevo), `src/BreezyPlugin.php` (preset),
`resources/lang/es/default.php`, `src/BreezyServiceProvider.php`.

1. Portar `.icu-2fa-setup*` de `theme.css` a `resources/css/breezy.css` con prefijo
   `fi-breezy-` (sin `icu`), variables `--studio-*` con respaldo de Filament, y
   registrarlo con `FilamentAsset` (luego `artisan filament:assets`).
2. `BreezyPlugin::capitalSafi()`: reúne los valores de la organización:
   perfil `mi-perfil` / «Mi perfil», sin avatares, `Password::default()` con contraseña
   actual, 2FA sin códigos de recuperación + asistente Microsoft Authenticator, sesiones
   del navegador, passkeys y Sanctum apagados. Todo se puede sobrescribir encadenando.
3. `es`: completar todas las claves nuevas y revisar las del original (tono del ICU,
   «usted» en perfil como hoy; decidir con Vladimir si el asistente pasa de «tú» a «usted»).
4. Capturas en **claro y oscuro**: asistente (pasos 1 y 2), desafío, «Mi perfil»
   completo, con Apariencia instalado y sin él.

**Hecho cuando:** contraste AA en las capturas; el preset solo da el mismo resultado
visual que hoy el ICU.

---

## T7: Conectar en el Sistema ICU (app, rama `breezy-capitalsafi`)

1. `composer.json` de la app: repositorio `path` `packages/capitalsafi/filament-breezy`
   (symlink, `@dev`), quitar `jeffgreco13/filament-breezy`. Actualizar **solo** ese
   paquete en el lock. **Requiere aprobación de Vladimir** (cambia dependencias).
2. `AdminPanelProvider`: `BreezyPlugin::capitalSafi()` + las opciones del ICU (ver
   `ESPECIFICACION.md`). Quitar la ruta `/configurar-2fa` y `EnsureTwoFactorWhenRequired`
   de `authMiddleware`.
3. Listener de la app para los eventos → `AuditorSeguridad` (mismos registros que hoy).
4. `ManageUserSeguridad` y `UsuariosTab` usan las piezas de T5 y los scopes de T2.
5. `AbrirCredencialesFirma` sigue con `filament('filament-breezy')->verify()` (D2).
6. Retirar: `SetupTwoFactor`, `TwoFactorChallenge`, `Livewire/Profile/*`,
   `EnsureTwoFactorWhenRequired`, `BreezySessionObserver`, `UserSessions`, vistas en
   `resources/views/vendor/filament-breezy/` y `filament/pages/auth/setup-two-factor`,
   métodos de códigos en `User`, bloque `.icu-2fa-setup*` de `theme.css`, registros en
   `AppServiceProvider`, imágenes de `public/images` que pasaron al plugin.
7. `theme.css`: `@source` hacia el paquete nuevo; `vite build`.
8. Tests del ICU adaptados (mismas aserciones de comportamiento, nombres de clase nuevos).
9. Suite completa en verde (`memory_limit=1G`).

**Hecho cuando:** `grep -rn "Jeffgreco13" app config resources tests` vacío; suite
completa en verde; capturas del asistente, del desafío y de «Mi perfil» iguales a hoy.

---

## T8: Revisión final y versión (Claude Code + Vladimir)

1. Revisión de seguridad: eludir el 2FA obligatorio (rutas, Livewire, «Mi perfil»),
   desactivar el 2FA sin permiso llamando la acción directo, fuerza bruta del código,
   campos de solo lectura, XSS en la lista de sesiones.
2. README completo: instalación path/vcs, preset, cada opción con ejemplo, eventos,
   piezas de administración, cómo convivir con Apariencia, tabla de compatibilidad.
3. CHANGELOG y tag `v1.0.0` (Vladimir). En producción: `vcs` + `^1.0`.
4. Memoria del proyecto (`.claude/memory/plugin-breezy.md`) al día.
