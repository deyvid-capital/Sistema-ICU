---
titulo: Eliminar y restaurar
permiso:
  - Delete:AsignacionEquipo
  - Delete:AsignacionCargador
  - Delete:EntregaEquipo
  - Delete:RecepcionEquipo
  - Delete:NotaSalidaEquipo
  - Delete:NotaRecepcionEquipo
  - Delete:MantenimientoEquipo
  - Restore:AsignacionEquipo
  - Restore:AsignacionCargador
  - Restore:EntregaEquipo
  - Restore:RecepcionEquipo
  - Restore:NotaSalidaEquipo
  - Restore:NotaRecepcionEquipo
  - Restore:MantenimientoEquipo
  - ForceDelete:AsignacionEquipo
  - ForceDelete:AsignacionCargador
  - ForceDelete:EntregaEquipo
  - ForceDelete:RecepcionEquipo
  - ForceDelete:NotaSalidaEquipo
  - ForceDelete:NotaRecepcionEquipo
  - ForceDelete:MantenimientoEquipo
resumen: Quitar del listado una asignación, entrega, nota u otro registro y recuperarlo si hace falta.
---

Los registros de este capítulo (asignaciones, cargadores, entregas, recepciones, notas y mantenimientos) se pueden eliminar del listado y restaurar después. El borrado permanente es otra acción.

## Eliminar

1. Entra al listado del tipo de registro (por ejemplo **Asignación › Asig. Equipos**).
2. Pulsa **Acciones** en la fila y elige **Eliminar**.
3. Confirma.

Para varios a la vez: marca las casillas y usa **Acciones masivas → Eliminar seleccionados**.

## Ver y restaurar eliminados

1. Abre los **filtros** y, en **Estado del registro**, elige ver los eliminados.
2. Pulsa **Acciones** y elige **Restaurar** (o **Restaurar seleccionados** en masa).

## Eliminar permanentemente

Un registro ya eliminado muestra **Eliminar permanentemente**. Esta acción no se puede deshacer.

> [!AVISO]
> Si la asignación aún tiene entrega o recepción asociadas, el sistema muestra: "No se puede eliminar permanentemente" con el cuerpo "Todavía existen registros relacionados en \"entrega\"." (o `"recepcion"`). Elimina o reasigna esos registros primero.

> [!CONSEJO]
> Para sacar un equipo de uso sin borrar historia, **cierra la asignación** con fecha de baja en lugar de eliminarla.
