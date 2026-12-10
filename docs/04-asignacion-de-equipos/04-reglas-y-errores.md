---
titulo: Reglas y errores comunes
permiso: ViewAny:EntregaEquipo
resumen: Validaciones del flujo Entrega → Recepción y recepciones automáticas del sistema.
---

El sistema protege la integridad del inventario impidiendo entregas duplicadas o fechas inconsistentes. Si una regla no se cumple, verás el mensaje debajo del campo o en un aviso.

## Reglas del flujo Entrega → Recepción

> [!REGLA]
> **Equipo ya entregado o no disponible:** un equipo solo puede tener una entrega activa a la vez. En el selector solo aparecen equipos en estado **Sin asignar** (los que están en mantenimiento, resguardo, baja o en la papelera no aparecen en la lista).

> [!REGLA]
> **Usuario dado de baja o eliminado:** los usuarios en la papelera no aparecen en el selector. Si eliges un usuario dado de baja, verás *"El usuario está dado de baja. Registra su reingreso antes de entregarle un equipo."*

> [!REGLA]
> **Fecha futura:** no se permiten fechas futuras. Verás *"La fecha de entrega no puede ser futura."* o *"La fecha de recepción no puede ser futura."*

> [!REGLA]
> **Recepción anterior a la entrega:** la devolución no puede ser anterior al día de entrega (sí puede ser el mismo día). Verás *"La fecha de recepción no puede ser anterior a la entrega (dd/mm/aaaa)."*

> [!REGLA]
> **Entrega anterior a la última recepción:** una nueva entrega del mismo equipo no puede tener una fecha anterior a su última recepción. Verás *"El equipo se recibió el dd/mm/aaaa. La nueva entrega no puede ser anterior a esa fecha."*

> [!REGLA]
> **Equipo y usuario fijos en una entrega:** para cambiar el equipo o el usuario de una entrega ya creada, debes eliminar la entrega y volver a registrarla.

> [!REGLA]
> **Entrega con recepción no se elimina:** cuando una entrega ya tiene devolución, la acción **Eliminar** no aparece en pantalla (primero debes eliminar la recepción). Si se intenta por otra vía, el sistema responde *"Esta entrega ya tiene recepción. Elimina primero la recepción."*

> [!REGLA]
> **PDF firmado o en firma digital:** cuando el documento está firmado o en proceso de firma, las acciones **Editar** y **Eliminar** no aparecen en pantalla. Como resguardo, el sistema también bloquea el cambio con *"El documento tiene un PDF firmado o en firma digital; ya no se puede modificar ni eliminar."*

## Recepciones automáticas

En tres situaciones el sistema cierra la entrega y crea la **recepción automáticamente** sin que tengas que llenar el formulario:

- **Baja del colaborador:** al registrar un movimiento de **Baja** en **Usuarios › Movimientos**.
- **Cambio de estado del equipo:** cuando un equipo asignado pasa a mantenimiento, resguardo o baja.
- **Usuario eliminado:** cuando se manda al colaborador a la papelera.

En el listado de **Recepciones de equipo**, la columna **Origen** indica si la recepción fue manual o automática, y el campo de observaciones registra el motivo.
