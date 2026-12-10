---
titulo: Reglas y errores comunes
permiso: ViewAny:EntregaEquipo
resumen: Validaciones del flujo Entrega → Recepción y recepciones automáticas del sistema.
---

El sistema protege la integridad del inventario impidiendo entregas duplicadas o fechas inconsistentes. Si una regla no se cumple, verás el mensaje debajo del campo o en un aviso.

## Reglas del flujo Entrega → Recepción

> [!REGLA]
> **Equipo ya entregado:** un equipo solo puede tener una entrega activa a la vez. Solo aparecen disponibles los equipos en estado **Sin asignar**.

> [!REGLA]
> **Fecha futura:** no se permiten fechas futuras. Verás *"La fecha de entrega no puede ser futura."* o *"La fecha de recepción no puede ser futura."*

> [!REGLA]
> **Recepción anterior a la entrega:** la devolución no puede ser anterior al día de entrega (sí puede ser el mismo día). Verás *"La fecha de recepción no puede ser anterior a la entrega (dd/mm/aaaa)."*

> [!REGLA]
> **Entrega anterior a la última recepción:** una nueva entrega del mismo equipo no puede tener una fecha anterior a su última recepción.

> [!REGLA]
> **Usuario dado de baja o en la papelera:** no se puede entregar un equipo a un usuario inactivo o eliminado (*"El usuario está en la papelera."*).

> [!REGLA]
> **Equipo no disponible:** no se puede entregar un equipo en mantenimiento, resguardo, baja o papelera (*"El equipo está en la papelera."*).

> [!REGLA]
> **Equipo y usuario fijos en una entrega:** para cambiar el equipo o el usuario de una entrega ya creada, debes eliminar la entrega y volver a registrarla.

> [!REGLA]
> **Entrega con recepción no se elimina:** si la entrega ya tiene devolución, verás *"Esta entrega ya tiene recepción. Elimina primero la recepción."*

> [!REGLA]
> **PDF firmado o en firma digital:** cuando el documento está firmado o en proceso de firma, no se puede editar ni eliminar. Verás *"El documento tiene un PDF firmado o en firma digital; ya no se puede modificar ni eliminar."*

## Recepciones automáticas

En tres situaciones el sistema cierra la entrega y crea la **recepción automáticamente** sin que tengas que llenar el formulario:

- **Baja del colaborador:** al registrar un movimiento de **Baja** en **Usuarios › Movimientos**.
- **Cambio de estado del equipo:** cuando un equipo asignado pasa a mantenimiento, resguardo o baja.
- **Usuario eliminado:** cuando se manda al colaborador a la papelera.

En el listado de **Recepciones de equipo**, la columna **Origen** indica si la recepción fue manual o automática, y el campo de observaciones registra el motivo.
