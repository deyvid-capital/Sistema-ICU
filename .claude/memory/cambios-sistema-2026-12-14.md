---
name: cambios-sistema-2026-12-14
description: "Bitácora 2026-12-14: Seguridad con un permiso por sección, menú de usuario con permisos propios (grupo «Menú de usuario»), títulos del registro de actividad, capítulo Administración de la guía con Configuraciones"
metadata:
  node_type: memory
  type: project
  originSessionId: 8ea96581-5ccb-4565-964c-09981eccd8fc
  modified: 2026-12-14T18:34:14.647Z
---

Continúa [[cambios-sistema-2026-12-13]].

- **Seguridad del usuario** (`db7018f`, del 2026-12-10/13):
  - `ManageSecurity:User` se dividió en 6 permisos, uno por sección: `PermisoSeguridadUsuario`, migración `2026_12_10_160944`.
  - La pestaña «Carpetas, AD, equipos y celulares» pasó a llamarse «Recursos».
  - Se arregló el error «El campo roles no está en la lista de valores permitidos» al guardar siendo el único super_admin.
- **Menú de usuario con permisos** (pedido del usuario: nadie ve una opción por defecto):
  - Enum `App\Enums\PermisoMenuUsuario` con `View:MiPerfil`, `View:MiApariencia`, `View:MiFirmaDigital`, `View:GuiaUsuario` y `Manage:AparienciaPanel`. Grupo «Menú de usuario» en `config/filament-shield.php`.
  - Migración `2026_12_14_141837_crear_permisos_del_menu_de_usuario`: los roles que ya existían reciben las 4 personales para no perder nada. Apariencia del panel solo va a super_admin, porque antes solo la veía él. Los roles nuevos empiezan sin ninguna.
  - Fork Breezy: `canAccessMyProfile(Closure)`. Fork Apariencia: `canUsePersonalAppearance(Closure)`. Sin este permiso también se ignora la apariencia propia que el usuario tenía guardada.
  - `canCustomize` ya no mira el rol: usa `Manage:AparienciaPanel`.
  - La guía (panel `guia`) exige `View:GuiaUsuario` en `User::canAccessPanel`. `MiFirmaDigital::canAccess` exige su permiso; la firma se sigue vinculando sola al iniciar sesión.
  - El enlace «Configuraciones» ahora considera también Microsoft 365 y Sincronización (`primeraConfiguracionVisible()`).
  - Configuraciones, Roles y Registro siguen con los permisos de sus propias pantallas.
- **Títulos del registro de actividad:**
  - Título y breadcrumb «Registro de actividad». El paquete usaba Str::title y salía «Registros De Actividad».
  - El detalle tiene un formulario propio, `Activitylogs/Schemas/ActivitylogForm.php`: evento con las etiquetas del sistema, descripción traducida (ya no «updated»), nombres de campo traducidos y botón «Ver registro afectado» (antes decía «Editar»).
  - Se quitaron del detalle las acciones de restaurar del paquete; nunca se mostraban, porque pedían `restore_activitylog`, que no existe.
  - Sujeto traducido («Usuario #…», no «User #…») con `EtiquetasActividad::sujeto()`, que usan la tabla, el detalle y el CSV.
  - «Firmas digitales» sin mayúsculas de más. **Pendiente, a decidir por el usuario:** otros ~20 recursos tienen el mismo problema («Entregas De Equipo»…) por `hasTitleCaseModelLabel` de Filament.
- **Guía:**
  - Capítulo 11 Administración completo: menú de usuario, mi apariencia, roles, asignar roles, apariencia del panel, registro y Configuraciones (Archivos, Correo, Firmas digitales, Ajustes de firma, Microsoft 365, Sincronización).
  - Páginas con los permisos nuevos y helpers de tests con `View:GuiaUsuario`.
  - `GuiaDemoSeeder` siembra el registro de actividad de ejemplo y un `MailSetting` ficticio (avisos@example.com); sin él, la captura de Correo mostraba la cuenta real del .env.
- **Tests:**
  - Nuevos: `MenuUsuarioPermisosTest` y 3 casos en `ActivitylogSeguridadTableTest`.
  - Ajustados: `MiFirmaDigitalPageTest` y `BreezyProfileSecurityTest`.
  - Suite `Documentacion` en verde.
- **Trampa:** en los tests, el rol super_admin creado con `conRol()` no tiene permisos. Cualquier test que abra perfil, apariencia, firma o guía necesita darle el permiso.

- **Commits (sin push):**
  - Sistema: `747db0d` (demo con actividad), `b69f79a` (menú con permisos y títulos) y `fa35096` (memoria).
  - Guía: `5cb3adf` y `88228f2`.
  - Breezy: `5eee2f7`. Apariencia: `7ac694b`.
  - Suite completa: 1158/1158 en verde.

**Why:** constancia para el otro equipo del usuario.

**How to apply:** tras `git pull` (sistema y los paquetes breezy, apariencia y documentación), correr `vendor/bin/sail artisan migrate`, `vendor/bin/sail artisan optimize:clear` y reiniciar el worker. Para dar el menú a un rol nuevo, marcar el grupo «Menú de usuario» en Roles y permisos.
