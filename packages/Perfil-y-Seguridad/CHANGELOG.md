# Changelog

Todos los cambios notables de `capitalsafi/filament-breezy` se documentan aquí.

El formato se basa en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/).

## Unreleased

- **Módulo interno (2026-12-18):** pasa a `packages/Perfil-y-Seguridad/` del Sistema ICU, sin
  historial (el repo `deyvid-capital/filament-breezy` queda archivado). Pruebas en la suite
  `PerfilSeguridad`.

### Added

- `canAccessMyProfile(?Closure)`: limita quién abre «Mi perfil». Sin permiso, el enlace del menú de usuario desaparece y la página responde 403.
- `BreezyPlugin::capitalSafi()`: preset de la organización.
- «Mi perfil»: `personalInfo(fields, readOnly, saveUsing, columns, heading, description)`, `password(rules, requiresCurrent, afterChange, revealable, heading, description)`, `browserSessions(enabled, heading, description)`, `myProfileSections([...])`.
- Administración: `ResetTwoFactorAction`, `TerminateSessionsAction`, `TwoFactorStatusEntry`, `ActiveSessionsEntry`, `Support\UserSessions`, evento `SessionsTerminated`.
- `RequireTwoFactorSetup::class.':panel'` para exigir el 2FA desde un panel sin Breezy; `BreezyPlugin::current()`; `SetupTwoFactorPage::getUrl()`.
- Estilos del asistente (`resources/css/breezy.css`, registrados con `FilamentAsset`).
- API `BreezyPlugin::twoFactor(...)` con `recoveryCodes`, `canDisable`, `challengePage`, heading/description.
- Eventos `TwoFactorConfirmed`, `TwoFactorCodeFailed`, `TwoFactorDisabled`.
- Scopes `whereTwoFactorConfirmed` / `whereTwoFactorNotConfirmed` en el trait.
- Atribución MIT a Capital SAFI (mantenedor) junto a Jeff Greco y Jacobtims.

### Changed

- `twoFactor()` y las opciones nuevas conservan los valores que no se pasan (se puede encadenar sobre el preset).
- El scope por panel de `BreezySession` se decide al consultar; en paneles sin Breezy usa el panel por defecto.
- Identidad del fork: paquete `capitalsafi/filament-breezy`, namespace `CapitalSafi\Breezy`, plugin `BreezyPlugin`, proveedor `BreezyServiceProvider`.
- Tests migrados de Pest a PHPUnit 12 + Orchestra Testbench.
- Componentes de «Mi perfil» se registran por la clave de `myProfileComponents` (OBS-001).
- Config `breezy.morph_type` (`morphs` | `uuidMorphs` | `ulidMorphs`) leída por los stubs de migración.
- Textos `es` de la sección 2FA acortados (tono ICU).
- Eliminados `art/`, workflows de GitHub del original y `UPGRADING.md` del upstream.
