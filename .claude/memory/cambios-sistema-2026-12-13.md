---
name: cambios-sistema-2026-12-13
description: "Bitácora 2026-12-13: grupo Personal, movimientos solo en Movimientos, correo opcional, contraseña en Seguridad con ícono de recomendaciones, columna Rol; guía al día y buscador oculto con el menú plegado; MCP filament-plugins"
metadata:
  node_type: memory
  type: project
  originSessionId: 2dec74c2-fa8f-4940-a757-2e9ff33ffff9
  modified: 2026-12-13T23:29:45.739Z
---

Continúa [[cambios-sistema-2026-12-09]]. Trabajo en el equipo de casa (usuario `alber`).

- **Al empezar:**
  - El `git pull` de los paquetes no funciona desde aquí: HTTPS sin credenciales. Lo hace el usuario.
  - La memoria local estaba vieja. Se copió `.claude/memory` del repo a la memoria local.
- **Grupo del menú «Usuarios» → «Personal»:** el caso del enum se llama `GrupoNavegacion::Personal`. Incluye Usuarios, Áreas, Movimientos y Usuarios externos. En Shield la sección es «Personal».
- **Movimientos solo en su módulo** (decisión del usuario):
  - `CreateUser` ya no crea el Alta.
  - `EditUser` ya no tiene el interruptor `movimientoActual` ni su `beforeSave`/`afterSave`.
  - Un usuario nuevo queda sin movimientos y la tabla muestra «Sin movimientos».
  - La baja desde el formulario del usuario ya no existe: solo con un movimiento de Baja.
- **Correo opcional:**
  - El usuario pidió editar la migración raíz `2026_07_06_100001_create_users_table` (`nullable()->unique()`), no crear otra. Hay que correr `migrate:fresh --seed` en cada equipo, y eso borra los datos.
  - El formulario guarda null si se deja vacío.
  - El importador de usuarios sigue exigiendo el correo, porque es su clave de upsert.
  - La sincronización con Graph no toca a los usuarios sin correo.
- **Contraseña en Seguridad** (`ManageUserSeguridad`):
  - Sale de `UserForm`. Es la primera sección de Seguridad, al lado de Acceso; Sesiones activas pasa a ancho completo, igual que FortiToken.
  - Un solo campo (sin confirmación, pedido del usuario) con `Password::defaults()`.
  - Las recomendaciones van en un `hintAction`: ícono ⓘ con tooltip al pasar el mouse y modal al hacer clic.
  - Va con el permiso `ManageAccess:User`. No se creó un permiso propio.
  - Nueva regla `ProteccionSuperAdmin::puedeCambiarContrasena()`: nadie cambia aquí su propia contraseña (se hace en Mi perfil) y solo un super_admin cambia la de otro super_admin.
  - Al cambiar la contraseña se cierran las sesiones del usuario.
- **Columna Rol** (`roles.name`) en la tabla de usuarios: oculta por defecto y visible solo con `ManageRoles:User`, con eager load de `roles` solo en ese caso.
- **Pruebas:**
  - Nuevo `UsuarioContrasenaYMovimientosTest` y 2 casos de la columna Rol en `UsersTablePermissionChecksTest`.
  - La prueba del interruptor (`BajaDesdeUsuarioDesactivaAccesosTest`) ahora comprueba que guardar el usuario no da de baja.
  - Los archivos tocados están en verde. La suite completa no se corrió.
  - Trampa: en un `hintAction` el modal se comprueba con `mountAction(TestAction::make(...)->schemaComponent('password'))` y `assertMountedActionModalSee`; `assertSee` no ve el modal.
  - Trampa: `list-disc` no está en el tema compilado. Para listas dentro de un HtmlString se usa `<span class="block">• …</span>`.
- **Guía** (paquete, commits sin push):
  - `af12736`: capítulo «Personal», página nueva `04-contrasena.md` y renumeración 05–11.
  - `4352e8f`: campo único y el ícono ⓘ.
  - `c4454f6`: el buscador se oculta con el menú plegado (`x-show="$store.sidebar.isOpen"` en `buscador.blade.php`); textos de Navegar y Ver usuarios.
  - Las capturas del capítulo Personal están regeneradas. En las de los otros capítulos el menú todavía dice «Usuarios».
- **MCP:** se agregó `filament-plugins` (HTTP, alcance local en `~/.claude.json`) con el binario de la extensión, porque `claude` no está en el PATH: `~/.cursor-server/extensions/anthropic.claude-code-*/resources/native-binary/claude`. `codebase-memory` en `.mcp.json` apunta a `/home/deyvid/...` y falla en este equipo.
- **Pendientes:**
  - Regenerar las capturas de los demás capítulos (menú «Personal»).
  - Correr la suite completa.
  - `migrate:fresh --seed` en los dos equipos.

**Why:** constancia para el otro equipo del usuario.

**How to apply:** tras `git pull`, correr `vendor/bin/sail artisan migrate:fresh --seed` (borra los datos), `vendor/bin/sail artisan optimize:clear` y `vendor/bin/sail artisan view:clear`, y reiniciar el worker.
