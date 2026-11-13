---
titulo: Asignar un cargador
permiso: Create:AsignacionCargador
resumen: Vincular un cargador disponible a un equipo, o tomar uno de otro equipo.
---

Asigna un cargador cuando el equipo necesita uno físico.

## Asignación normal

1. Entra a **Equipos › Asignación › Asig. Cargadores**.
2. Pulsa **Nueva asignación de cargador**.

   ![Botón Nueva asignación de cargador](img/asignar-cargador-01.webp)

3. Elige el **Equipo** (solo equipos que aún no tienen cargador asignado).
4. Elige el **Cargador** (solo aparecen en estado **Disponible**).
5. Completa la **Fecha de Alta** y pulsa **Crear**.

> [!REGLA]
> Solo se listan cargadores en estado «Disponible».

## Usar cargador de otro equipo

Cuando el equipo destino no tiene cargador libre y otro equipo (sin usuario asignado) sí tiene uno:

1. En el listado, pulsa **Usar cargador de otro equipo**.
2. Elige el **Equipo que necesita el cargador**.
3. Elige el **Cargador** (solo los que hoy están en otro equipo).
4. En **Qué pasa con este cargador**, elige **Prestado temporalmente** o **Cedido al equipo afectado**.
5. Pulsa **Confirmar**.

> [!AVISO]
> Si el equipo de origen tiene un usuario asignado, el sistema avisa en la campana con el título "No se puede usar ese cargador" y un enlace a esa asignación.

## Registrar cargador comprado

Si tomaste un cargador prestado o cedido y luego llega uno nuevo:

1. Abre la asignación activa del equipo (desde **Acciones › Ver** o **Editar**).
2. Pulsa **Registrar cargador comprado**.
3. Elige el **Cargador comprado** (debe estar **Disponible**).
4. Pulsa **Registrar**.

> [!NOTA]
> Si estaba **Prestado temporalmente**, el prestado vuelve al origen y el nuevo queda aquí. Si estaba **Cedido al equipo afectado**, el cedido se queda y el nuevo va al origen.
