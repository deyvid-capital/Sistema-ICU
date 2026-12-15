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
  - **Sin migración** (decisión del usuario, que acepta `migrate:fresh --seed` porque los datos son de prueba): `shield:generate`, dentro de `RolesPermissionsSeeder`, crea los permisos desde `custom_permissions` y super_admin los recibe todos. Los demás roles empiezan sin ninguno. La migración `2026_12_14_141837` se creó y luego se borró, y su fila se quitó de `migrations` en dev.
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
- **Títulos en español en todos los módulos:**
  - Trait `App\Filament\Concerns\EtiquetasEnEspanol` en los 35 recursos. Filament usaba `Str::ucwords` («Entregas De Equipo»). El plural lleva mayúscula solo al inicio, porque es el título de la lista y de las migas; el singular va todo en minúscula, porque Filament lo mete en frases («Crear recibo de equipo», «Editar …», títulos de modales).
  - Fork Shield: `RoleResource` hace lo mismo, y el panel le pasa `modelLabel('rol')`/`pluralModelLabel('roles')`, así que el botón dice «Crear rol».
  - Etiqueta «Documento Recibo» → «Documento del recibo».
  - Trampa: el título del modal de `CreateAction` usa el `ucwords` de la propia acción, no el del recurso.
  - Se regeneraron las 93 capturas de la guía. Suite completa 1159/1159 y `Documentacion` 44/44. Sin commit.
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

- **2026-12-15, Accesos a sistemas con varios niveles** (decisiones del usuario: varios niveles por acceso, una sola lista para todos los sistemas, solo en Sistemas; DAZA y Wi-Fi siguen igual):
  - Migración raíz `2026_07_06_100005` (el usuario ya había puesto `usuario_sistema` y `fecha_inicio` como nullable): tabla `niveles_acceso` y pivote `acceso_sistema_nivel`. Se quitó la columna `nivel_acceso` de `accesos_sistemas`.
  - Modelo `NivelAcceso` con factory, `NivelAccesoSeeder` (los 27 niveles del usuario, idempotente) y `NivelAccesoPolicy`. Grupo «Niveles de acceso» en `custom_permissions`.
  - `AccesoSistema::nivelesAcceso()` y el accessor `niveles_texto` («A, B»), que usan la Matriz de perfiles, el PDF de movimientos y el informe de accesos.
  - Formulario: `AccesoSistemaForm::selectorDeNiveles()` (CrudSelect múltiple, `dehydrated(false)` y `saveRelationshipsUsing` con sync). También lo usa el relation manager de Sistemas. Usuario del sistema, fecha de inicio y nivel son opcionales.
  - `InventarioAccesosSeeder` guarda cada nivel del CSV en el catálogo (antes los unía en un texto de 100 caracteres y mandaba el resto a observaciones) y corrige «Adminstrador» y «Aministrador».
  - Factory: `AccesoSistema::factory()->conNiveles('A', 'B')`. Test nuevo: `AccesoSistemaNivelesTest`.
  - El usuario descartó las policies que `shield:generate` había reescrito (perdían los métodos de Seguridad). **Trampa:** nunca correr `shield:generate` sin `--ignore-existing-policies`.

**Why:** constancia para el otro equipo del usuario.

**How to apply:** tras `git pull` (sistema y los paquetes breezy, apariencia, shield y documentación), correr `vendor/bin/sail artisan migrate:fresh --seed` (borra los datos de prueba), `vendor/bin/sail artisan optimize:clear` y reiniciar el worker. Para dar el menú a un rol nuevo, marcar el grupo «Menú de usuario» en Roles y permisos.
