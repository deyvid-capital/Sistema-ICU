---
titulo: Dar de alta o de baja
permiso: Update:User
resumen: Cambiar el estado de un colaborador en la organización y qué implica una baja.
---

Da de **Alta** o de **Baja** a un colaborador cuando entra o sale de la organización. Puedes hacerlo desde la edición del usuario o registrando un **movimiento**.

## Desde la edición del usuario

1. Abre **Usuarios › Usuarios** y entra a **Editar** el colaborador.
2. Cambia el interruptor a **Alta** o **Baja**.
3. Pulsa **Guardar cambios**. El sistema crea un movimiento de ese tipo.

> [!REGLA]
> El interruptor **Alta** / **Baja** **no aparece al crear** un usuario; solo al editarlo.

## Desde Movimientos

1. Entra a **Usuarios › Movimientos** y pulsa **Nuevo movimiento**.
2. Elige el **Usuario**, el **Tipo** (Alta o Baja), la **Fecha** y el **Cargo**.
3. Pulsa **Crear**.

> [!AVISO]
> Una **Baja** no solo deja constancia: el sistema **desactiva todos sus accesos** (software, licencias, SharePoint, sistemas, internet, escritorios, FortiToken, Azure AD y unidades compartidas) y **cierra sus asignaciones** de equipo, celular y cargador (y excepciones de software) con la fecha de la baja. Al terminar muestra el aviso **Baja procesada**. Un **Alta** posterior **no reactiva nada por sí sola**; para devolverlo usa **Reasignar todo** en su ficha (página **Reingreso: reasignar todo**). Eliminar el movimiento de baja tampoco revierte la cascada.

> [!CONSEJO]
> Usa **Movimientos** cuando necesites dejar fija la fecha y el cargo del alta o la baja.

> [!NOTA]
> Al procesar una **Baja**, el sistema registra la **recepción automática** de los equipos y celulares entregados al colaborador (en Recepciones aparecerán con origen **Automática: baja del colaborador**). Consulta **Reglas y errores comunes** en Asignación de equipos y **Reingreso: reasignar todo** para más detalles.
