---
titulo: Movimientos de alta y baja
permiso: ViewAny:Movimiento
resumen: Registrar y consultar altas y bajas de colaboradores.
---

Un movimiento deja constancia de que un usuario entró (**Alta**) o salió (**Baja**) de la organización en una fecha y con un cargo.

## Ver movimientos

1. Entra a **Personal › Movimientos**.

   ![Listado de movimientos](img/movimientos-01.webp)

2. Filtra por **Tipo de movimiento** (Alta o Baja) si lo necesitas.

## Registrar un movimiento

1. Pulsa **Nuevo movimiento**.

   ![Botón Nuevo movimiento](img/movimientos-02.webp)

2. Elige el **Usuario**, el **Tipo** (Alta o Baja), la **Fecha** y el **Cargo**.
3. Pulsa **Crear**.

   ![Formulario de movimiento](img/movimientos-03.webp)

> [!AVISO]
> Si eliges **Baja**, el sistema desactiva los accesos del colaborador y cierra sus asignaciones. Muestra el aviso **Baja procesada**. Un **Alta** de quien ya tuvo baja avisa **Reingreso detectado**, pero **no** le devuelve nada sola: usa **Reasignar todo** en su ficha (páginas **Dar de alta o de baja** y **Reingreso: reasignar todo**).

> [!NOTA]
> El listado muestra la columna **Firma** (por ejemplo "Sin PDF"): el formulario PDF del movimiento y su firma se explican en el capítulo de **Documentos PDF**.

> [!NOTA]
> Es el único lugar donde se registran altas y bajas: crear o editar un usuario no genera movimientos.

> [!AVISO]
> Si el usuario está en la papelera, el sistema avisa "No se puede asignar" y no crea el movimiento.

> [!NOTA]
> La **Baja** registra la **recepción automática** de los equipos y celulares del colaborador (con origen **Automática: baja del colaborador** en Recepciones). Ver **Reglas y errores comunes** en Asignación de equipos y **Reingreso: reasignar todo**.
