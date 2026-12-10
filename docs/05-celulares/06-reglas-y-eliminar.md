---
titulo: Reglas y eliminar
permiso:
  - Delete:Celular
  - Delete:EntregaCelular
  - Delete:RecepcionCelular
resumen: Reglas del flujo Entrega → Recepción en celulares y eliminación definitiva sin papelera.
---

## Reglas del flujo Entrega → Recepción

Las entregas y recepciones de celulares aplican las mismas validaciones que los equipos (sin estado de equipo ni accesorios):

> [!REGLA]
> **Celular ya entregado:** un celular solo puede tener una entrega activa a la vez; en el selector solo aparecen celulares libres.

> [!REGLA]
> **Usuario dado de baja o eliminado:** los usuarios en la papelera no aparecen en el selector. Si eliges un usuario dado de baja, verás *"El usuario está dado de baja. Registra su reingreso antes de entregarle un celular."*

> [!REGLA]
> **Fecha futura:** no se permiten fechas futuras. Verás *"La fecha de entrega no puede ser futura."* o *"La fecha de recepción no puede ser futura."*

> [!REGLA]
> **Recepción anterior a la entrega:** verás *"La fecha de recepción no puede ser anterior a la entrega (dd/mm/aaaa)."*

> [!REGLA]
> **Entrega anterior a la última recepción:** verás *"El celular se recibió el dd/mm/aaaa. La nueva entrega no puede ser anterior a esa fecha."*

> [!REGLA]
> **PDF firmado o en firma digital:** las acciones **Editar** y **Eliminar** no aparecen en pantalla (*"El documento tiene un PDF firmado o en firma digital; ya no se puede modificar ni eliminar."*).

## Eliminar

El módulo de celulares **no tiene papelera**: eliminar un celular, una entrega o una recepción es definitivo.

- **Celular:** un celular con entregas o cargadores asociados **no se puede eliminar**.
- **Entrega:** si la entrega ya tiene recepción, la acción **Eliminar** no aparece; primero debes eliminar la recepción (*"Esta entrega ya tiene recepción. Elimina primero la recepción."*).
- **Recepción:** eliminar una recepción reabre la entrega correspondiente (si el celular sigue libre y no tiene entregas posteriores) y borra sus PDF y firmantes.
