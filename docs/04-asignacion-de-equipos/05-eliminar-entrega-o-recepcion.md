---
titulo: Eliminar una entrega o recepción
permiso:
  - Delete:EntregaEquipo
  - Delete:RecepcionEquipo
resumen: Cómo eliminar definitivamente una entrega o una recepción y qué efecto tiene en el equipo.
---

Las entregas y recepciones de equipos **no tienen papelera**: al eliminar un registro, se borra definitivamente junto con sus documentos PDF y firmantes asociados.

## Eliminar una entrega

1. Entra a **Asignación › Entregas de equipo**.
2. En la fila de la entrega, pulsa **Acciones › Eliminar** y confirma.

Al eliminar una entrega abierta, el equipo vuelve automáticamente a estado **Sin asignar**.

> [!REGLA]
> Si la entrega ya tiene una recepción registrada, el sistema impide borrarla (*"Esta entrega ya tiene recepción. Elimina primero la recepción."*).

## Eliminar una recepción

1. Entra a **Asignación › Recepciones de equipo**.
2. En la fila de la recepción, pulsa **Acciones › Eliminar** y confirma.

Al eliminar una recepción, la entrega correspondiente **vuelve a quedar abierta** (y el equipo vuelve a estado **Asignado**), siempre que el equipo siga libre y no tenga entregas posteriores.

> [!AVISO]
> Esta acción no se puede deshacer. Si el documento tiene un PDF firmado o en proceso de firma digital, el sistema no permitirá eliminarlo.
