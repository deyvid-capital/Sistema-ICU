# A5. Fotos de cómo se ve hoy

Tarea marcada para el **usuario, en el navegador**. Carpeta destino: `ayuda/capturas-antes/`.

## Estado

**No hay capturas guardadas.** Hace falta sesión iniciada; no se usaron credenciales.

Comprobado el 2026-12-18:

- La app responde en `http://localhost` (Sail, puerto 80).
- `http://localhost/admin/login` carga (título «Acceso - ICU»).
- Sin login, `/guia`, apariencia, perfil y roles redirigen al acceso.

Las herramientas del navegador del agente no pudieron completar la navegación autenticada en esta sesión.

## URLs para las capturas (cuando haya sesión)

Panel admin: prefijo `/admin`. Guía: `/guia`.

| Pedido | URL / cómo llegar |
|---|---|
| `/guia` portada, un capítulo, menú plegado | `http://localhost/guia` |
| Apariencia: ajustes | `http://localhost/admin/apariencia` (slug `apariencia`) |
| Apariencia: panel con el tema aplicado | cualquier pantalla de `/admin` (p. ej. escritorio) |
| Mi perfil: datos, 2FA, sesiones | `http://localhost/admin/mi-perfil` |
| Login con código 2FA | usuario con 2FA ya confirmado; el desafío va después de la contraseña |
| Roles: lista y un rol abierto | `http://localhost/admin/shield/roles` (`config/filament-shield.php` → slug `shield/roles`) |

## Passkeys

A5 pide también **passkeys** en Mi perfil. En este sistema **no están activas**:

- `BreezyPlugin::capitalSafi()` deja passkeys y Sanctum apagados.
- `AdminPanelProvider` no llama a `->passkeys()`.

En la captura de Mi perfil deberían verse: información personal, contraseña, 2FA y sesiones del navegador. Si aparece un bloque de passkeys, sería un cambio respecto de hoy.

## Nombres sugeridos

```
ayuda/capturas-antes/
  guia-portada.png
  guia-capitulo.png
  guia-menu-plegado.png
  apariencia-ajustes.png
  apariencia-panel.png
  perfil-datos.png
  perfil-2fa.png
  perfil-sesiones.png
  login-2fa.png
  roles-lista.png
  roles-editar.png
```
