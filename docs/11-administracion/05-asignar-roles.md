---
titulo: Asignar roles a un usuario
permiso: ManageRoles:User
resumen: Dar o quitar roles a una persona desde su página Seguridad.
---

Los roles de cada persona se asignan en la página **Seguridad** de su ficha.

## Paso a paso

1. En **Personal › Usuarios**, abre la ficha de la persona y entra a **Seguridad**.
2. En la sección **Roles**, elige uno o varios roles de la lista. Para quitar uno, pulsa la **×** junto a su nombre.

   ![Página Seguridad de un usuario con la sección Roles resaltada](img/asignar-roles-01.webp)

3. Pulsa **Guardar cambios**.

> [!REGLA]
> Sin al menos un rol, la persona no puede entrar al panel.

> [!REGLA]
> Solo un super administrador puede dar o quitar el rol **Super Admin**, cambiar sus propios roles o cambiar los roles de otro super administrador. Y nadie puede quitarse **Super Admin** si es el único con acceso vigente: el sistema lo rechaza con «No puedes quitar el rol super_admin: no hay otro super administrador con acceso vigente…».
