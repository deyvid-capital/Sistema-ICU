# 3. Perfil y seguridad del usuario (`packages/Perfil-y-Seguridad`)

Mi perfil, autenticación de dos pasos (TOTP y códigos de recuperación), passkeys (apagadas en el preset SAFI), sesiones
y el asistente de configuración del 2FA. Es un fork de `jeffgreco13/filament-breezy`.

| | |
|---|---|
| Carpeta anterior | `packages/capitalsafi/filament-breezy` |
| Paquete Composer anterior | `capitalsafi/filament-breezy` (`@dev`) |
| Repo anterior | `github.com/deyvid-capital/filament-breezy` (779 commits, casi todos del original) |
| Namespace | `CapitalSafi\Breezy\` → `packages/Perfil-y-Seguridad/src/` |
| Provider | `BreezyServiceProvider` |
| Alias | `FilamentBreezy` → `CapitalSafi\Breezy\Facades\FilamentBreezy` |
| Historial | No se conserva: se copia el código. El repo viejo queda archivado |
| Licencia | MIT: `LICENSE.md` se queda en la carpeta |

## Dependencias que pasan al `composer.json` raíz

| Paquete | Instalada | Restricción en el raíz |
|---|---|---|
| `bacon/bacon-qr-code` | 3.1.1 | `^3.0` |
| `pragmarx/google2fa` | 9.1.0 | `^9.0` |
| `mobiledetect/mobiledetectlib` | 4.11.0 | `^4.8` |
| `web-auth/webauthn-lib` | 5.3.17 | `^5.0` |
| `spatie/laravel-package-tools` | 1.93.3 | (ya agregada con Apariencia) |

## Qué se queda en la carpeta

`src/`, `resources/` (`css/`, `dist/`, `js/`, `lang/`, `views/`), `config/`, `database/`,
`routes/`, `tests/`, `LICENSE.md`, `README.md`, `CHANGELOG.md`, `SECURITY.md`.

Se borra: `vendor/` (241 MB), `composer.json`, `composer.lock`, `package.json`,
`package-lock.json`, `bin/`, `build/`, `phpstan*.neon*`, `phpunit.xml.dist`, `.git/`.

## Puntos de atención

- **JS compilado:** `resources/dist/filament-breezy.js` ya viene compilado. Se deja así (no
  hace falta un `npm` por carpeta). Si algún día se cambia el JS fuente, se compila desde el
  Vite del sistema.
- **Assets:** registrados como `capitalsafi/filament-breezy`; la ruta pública
  `public/css/capitalsafi/filament-breezy/` no cambia. Tras mover: `filament:assets`.
- **`theme.css`:** `@source '../../../../packages/capitalsafi/filament-breezy/resources/**/*'`
  pasa a `packages/Perfil-y-Seguridad/resources/**/*`.
- **Alias `FilamentBreezy`:** no se registra; nadie lo usa sin `use` (A3).
- **Configuración:** el sistema no publica `config/filament-breezy.php`; el provider debe
  seguir cargando `packages/Perfil-y-Seguridad/config/`.
- **Listeners de la app** (`AuditarDosFactores`) escuchan eventos de este módulo: verificar que
  siguen disparándose (pruebas de `tests/Feature/Auth`).

## Verificación

- [ ] Login con 2FA, códigos de recuperación y cierre de sesiones (passkeys solo si se encienden).
- [ ] Mi perfil y el asistente de configuración del 2FA se ven bien.
- [x] Pruebas de `tests/Feature/Auth` y `BreezyProfileSecurityTest` (en la suite completa).
- [x] Pruebas propias: 46 en la suite `PerfilSeguridad`, con Testbench; `TestCase` con idioma fijo en inglés.
- [x] `composer.lock`: solo se quita `capitalsafi/filament-breezy`.
- [x] Assets publicados idénticos; `pnpm run build` sin errores. Sanctum no hace falta (tokens apagados en el preset).
- [x] Suite completa en verde (1.326).
- [x] Código copiado sin historial con `git archive` + `tests/` (excluida por `export-ignore`); 130 archivos, idénticos al repo original salvo el `TestCase`.
