---
titulo: Accesos a sistemas
permiso: ViewAny:AccesoSistema
resumen: Registrar el acceso de un colaborador a un sistema de la organización.
---

Indica a qué sistema entra cada persona, con qué usuario y con qué niveles de acceso. Una persona puede tener varios niveles en el mismo sistema, por ejemplo varios roles en Microsoft 365.

## Antes de empezar

Los **sistemas** (nombres del catálogo) se mantienen en recursos compartidos. Aquí asignas el acceso a un colaborador.

## Paso a paso

1. Entra a **Accesos › Accesos a sistemas**.

   ![Listado de accesos a sistemas](img/accesos-sistemas-01.webp)

2. Pulsa **Crear acceso a sistema**.
3. Elige el **Usuario** y el **Sistema**.
4. Opcional: escribe el **Usuario del sistema**.
5. Opcional: elige uno o varios **Niveles de acceso**. Si falta uno, créalo con **+ Crear** desde la misma lista.
6. Opcional: **Fecha de inicio** (viene con la fecha de hoy) y **Fecha de fin**.
7. Opcional: escribe **Observaciones**.
8. Deja **Activo** encendido y pulsa **Crear**.

   ![Formulario de nuevo acceso a sistema](img/accesos-sistemas-02.webp)

## Niveles de acceso

La lista de niveles es una sola para todos los sistemas. Desde el selector puedes:

- **Crear** un nivel nuevo. No se aceptan nombres repetidos, aunque cambien las mayúsculas.
- **Editar** el nombre de un nivel: el cambio se ve en todos los accesos que lo tienen.
- **Eliminar** un nivel que ningún acceso usa.

> [!NOTA]
> Crear, editar y eliminar niveles depende de los permisos del grupo **Niveles de acceso** en Roles y permisos.

> [!REGLA]
> Un usuario no puede tener dos veces el mismo sistema. El sistema muestra: "Este usuario ya tiene asignado este sistema."
