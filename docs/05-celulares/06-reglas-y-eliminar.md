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
> **Celular ya entregado:** un celular solo puede tener una entrega activa a la vez.

> [!REGLA]
> **Fechas válidas:** no se permiten fechas futuras; la recepción no puede ser anterior a su entrega, y una entrega nueva no puede ser anterior a la última recepción de ese celular.

> [!REGLA]
> **Usuario activo:** no se puede entregar un celular a un usuario dado de baja o en la papelera.

> [!REGLA]
> **PDF firmado o en firma digital:** un documento firmado o en proceso de firma no se puede editar ni eliminar.

## Eliminar

El módulo de celulares **no tiene papelera**: eliminar un celular, una entrega o una recepción es definitivo.

- **Celular:** un celular con entregas o cargadores asociados **no se puede eliminar**.
- **Entrega:** una entrega que ya tiene recepción no se puede eliminar; primero debes eliminar la recepción.
- **Recepción:** eliminar una recepción reabre la entrega correspondiente (si el celular sigue libre y no tiene entregas posteriores) y borra sus PDF y firmantes.
