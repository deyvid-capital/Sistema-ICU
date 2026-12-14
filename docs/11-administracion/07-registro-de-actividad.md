---
titulo: Registro de actividad
permiso: ViewAny:Activity
resumen: Revisar quién hizo qué y cuándo, filtrar y exportar el registro.
---

El **registro de actividad** guarda cada cambio en los datos (qué se creó, editó o eliminó) y cada evento de seguridad (ingresos, contraseñas incorrectas, cierres de sesión, bloqueos). Sirve para auditorías y para entender qué pasó con un registro.

## Ver el registro

1. Abre el menú de usuario y elige **Registro de actividad**.
2. Cada fila muestra el **Tipo** (el módulo), el **Evento**, el **Sujeto** (el registro afectado), el **Usuario** que lo hizo y la fecha en **Registrado en**. Lo más reciente aparece primero.

   ![Listado del registro de actividad con el botón Exportar CSV](img/registro-de-actividad-01.webp)

## Filtrar

1. Pulsa el icono del embudo, junto a **Buscar**.
2. Elige lo que necesites:
   - **Creado desde** y **Creado hasta**: un rango de fechas.
   - **Evento**: cambios en datos (creado, actualizado, eliminado, restaurado) o eventos de seguridad.
   - **Resultado del acceso**: **Exitoso**, **Fallido** o **Bloqueo**.
   - **Tipo**: el módulo, por ejemplo **Equipos** o **Seguridad y accesos**.
3. Pulsa **Aplicar filtros**.

   ![Panel de filtros del registro de actividad](img/registro-de-actividad-02.webp)

## Ver el detalle

Pulsa una fila para abrir el detalle. En **Cambios** se ve el valor **Anterior** y el **Nuevo** de cada dato que cambió. En los eventos de seguridad, en cambio, **Datos del evento** muestra el correo, la dirección IP y el navegador desde donde se intentó entrar.

Con **Ver registro afectado** abres el equipo, usuario o registro que cambió, si tienes permiso para verlo.

![Detalle de un cambio con los valores anterior y nuevo](img/registro-de-actividad-03.webp)

## Exportar

Pulsa **Exportar CSV**. Se descarga lo que la tabla está mostrando: si aplicaste filtros, solo esos registros; si no, el registro completo. Si no hay nada que exportar, el sistema avisa «No hay registros que exportar».

> [!REGLA]
> El registro es de solo lectura: nadie puede editar ni borrar lo que ya quedó registrado desde esta pantalla.
