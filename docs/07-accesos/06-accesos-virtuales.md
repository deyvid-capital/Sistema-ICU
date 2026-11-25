---
titulo: Accesos virtuales
permiso: ViewAny:AccesoVirtual
resumen: Asignar una máquina virtual y, si aplica, un recurso VPN.
---

Asigna un escritorio virtual al colaborador. El recurso VPN es opcional.

## Antes de empezar

Las **máquinas virtuales** y los **recursos VPN** se mantienen en el catálogo de recursos compartidos.

## Paso a paso

1. Entra a **Accesos › Accesos virtuales**.

   ![Listado de accesos virtuales](img/accesos-virtuales-01.webp)

2. Pulsa **Crear acceso virtual**.
3. Elige el **Usuario**.
4. Revisa el indicador **FortiToken** (solo lectura).
5. Elige la **Máquina virtual**.
6. Opcional: elige el **Recurso VPN**.
7. Deja **Activo** encendido y pulsa **Crear**.

   ![Formulario de nuevo acceso virtual](img/accesos-virtuales-02.webp)

> [!NOTA]
> El **FortiToken** se gestiona en la ficha de seguridad del colaborador.

> [!REGLA]
> No se puede repetir la misma combinación de usuario, máquina virtual y recurso VPN.
