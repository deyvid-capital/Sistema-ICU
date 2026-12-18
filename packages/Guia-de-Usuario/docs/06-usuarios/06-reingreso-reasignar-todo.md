---
titulo: "Reingreso: reasignar todo"
permiso: Update:User
resumen: Devolver accesos y entregas a quien vuelve tras una baja.
---

Cuando registras un **Alta** de alguien que ya tuvo una **Baja**, el sistema detecta un reingreso. El alta **no** le devuelve nada sola: hay que usar **Reasignar todo** en su ficha.

## Qué verás al dar el alta

Tras crear el movimiento de **Alta**, aparece el aviso **Reingreso detectado**, con el cuerpo del estilo: "(nombre) tuvo una baja antes. Puedes devolverle … con «Reasignar todo» en su ficha." y el botón **Abrir su ficha**.

## Paso a paso

1. Abre la ficha del colaborador (**Personal › Usuarios › Acciones › Ver**, o **Editar**). El botón **Reasignar todo** solo aparece si está de Alta, tuvo una Baja antes y queda algo por devolver.

   ![Botón Reasignar todo en la ficha](img/reasignar-todo-01.webp)

2. Pulsa **Reasignar todo**. Confirma en el cuadro cuyo título es **Reasignar todo a (nombre)** y el aviso empieza con "Se le devolverá todo, sin excepción: …".

   ![Confirmación de Reasignar todo](img/reasignar-todo-02.webp)

3. Confirma con **Sí, reasignar todo**.

## Qué pasa después

- Si había algo que devolver: aviso **Reasignación completa**.
- Si no quedaba nada: **No había nada que reasignar**.
- Lo que hoy tiene otra persona (o no está disponible) **no se toca**; el sistema lo lista: "No se devolvió porque hoy lo tiene otra persona o no está disponible: …".

> [!AVISO]
> La acción reactiva **todos** sus accesos inactivos (software, licencias, sistemas, SharePoint, internet, escritorios virtuales, FortiToken, Azure AD y unidades compartidas) y reabre cargadores y excepciones de software cerrados con su última baja. No se elige uno a uno: es sin excepción, salvo lo que ya no esté libre.

> [!REGLA]
> En **equipos y celulares**, **Reasignar todo** reabre **únicamente** las entregas que fueron cerradas automáticamente por la **última Baja** (las recepciones manuales o firmadas nunca se deshacen solas).

> [!REGLA]
> Hace falta permiso para editar usuarios (`Update:User`). Sin él no verás el botón.
