---
titulo: Crear o editar un rol
permiso:
  - Create:Role
  - Update:Role
resumen: Elegir los permisos de un rol, ordenados según dónde se usan.
---

Al crear o editar un rol eliges sus permisos. Están agrupados según dónde los ve la persona: el menú lateral, los grupos del menú, el menú de usuario y otras pantallas.

## Paso a paso

1. En **Roles y permisos**, pulsa **Crear rol** o **Editar** en el rol que quieras cambiar.
2. Escribe el **Nombre** del rol. Deja **Guard** como está.
3. Busca los permisos que necesitas:
   - **Buscar**: escribe parte del nombre de un módulo o de un permiso.
   - **Ubicación**: muestra solo **Menú lateral**, **Menú de usuario** u **Otras pantallas**.
   - **Estado**: muestra solo lo que tiene **Con permisos asignados** o lo que está **Sin permisos**.
4. Marca los permisos. En cada módulo, **Seleccionar todos** marca todas sus casillas; en cada grupo, **Marcar** y **Quitar** hacen lo mismo con todo el grupo.

   ![Edición de un rol con el buscador, Marcar todo y Seleccionar todos resaltados](img/crear-o-editar-rol-01.webp)

5. Pulsa **Guardar cambios** al pie de la página (o **Crear**, si es un rol nuevo).

El contador de arriba (por ejemplo, «2 / 482 asignados») te dice cuántos permisos tiene el rol.

## Qué significa cada permiso

| Permiso | Qué permite |
|---|---|
| **Ver el listado de registros** | Ver el módulo en el menú y su tabla. |
| **Ver un registro en particular** | Abrir el detalle de un registro. |
| **Crear** | Registrar nuevos. |
| **Actualizar** | Editar los existentes. |
| **Eliminar un registro en particular** | Mandarlo a la papelera. |
| **Restaurar…** / **Forzar eliminación…** | Recuperar de la papelera o borrar para siempre. |

Algunos módulos tienen permisos propios, con un nombre que explica qué hacen (por ejemplo, **Subir PDF de equipo firmado a mano**).

## Permisos de la página Seguridad del usuario

El grupo **Seguridad de usuarios** tiene un permiso por sección de la página **Seguridad** de cada usuario: **Acceso**, **Roles**, **2FA**, **Sesiones**, **FortiToken** y **Notificaciones**. Con uno de ellos ya se puede entrar a la página, pero solo se ven las secciones permitidas.

## Permisos del menú de usuario

El grupo **Menú de usuario** decide qué opciones personales ve cada rol: **Mi perfil**, **Mi apariencia**, **Mi firma digital**, **Guía de usuario** y **Apariencia del panel**. Un rol nuevo empieza sin ninguna: márcalas para que sus personas las vean.

**Configuraciones**, **Roles y permisos** y **Registro de actividad** aparecen en el menú según los permisos de sus propias pantallas.

> [!AVISO]
> Los cambios en un rol afectan de inmediato a todas las personas que lo tienen.

> [!CONSEJO]
> Para revisar un rol rápido, elige **Estado › Con permisos asignados**: solo verás lo que ya tiene marcado.

## Eliminar un rol

Pulsa **Borrar** en la fila del rol (o arriba a la derecha, dentro del rol) y confirma.

> [!AVISO]
> Las personas que tenían ese rol pierden sus permisos al instante. Si era su único rol, ya no podrán entrar al panel.
