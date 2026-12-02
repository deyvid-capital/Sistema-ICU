# 2. Informes

Cada informe tiene: **para qué sirve**, **qué hacer** (los textos que se ven en pantalla), **filtros**, **columnas** y **formato de descarga**. Los filtros marcados con ★ vienen aplicados por defecto.

Filtros comunes a casi todos: **Área**, **Cargo** y **Estado del usuario** (Activo / De baja / Todos).

> "Usuario activo" = su último movimiento es **Alta** (`User::ultimoMovimiento`). "De baja" = su último movimiento es **Baja**. Es la misma regla que usa hoy *Lista usuarios*.

---

## 2.1 Personal

- **Para qué sirve:** lista de todas las personas registradas, con su área, cargo y situación.
- **Qué hacer:** use los filtros para quedarse con lo que necesita y pulse *Descargar CSV*.
- **Filtros:** Área, Cargo, Estado del usuario (★ Activo), Fondo, Rango de fecha de alta.
- **Columnas:** Nombre completo, Carnet, Correo, Celular, Área, Cargo, Estado, Fecha de alta, Fecha de baja.
- **Descarga:** CSV.
- **Reemplaza a:** la acción **Lista usuarios** de la tabla de usuarios (`UserExporter`). Con el filtro ★ Activo da exactamente la misma lista que hoy.

## 2.2 Altas y bajas

- **Para qué sirve:** historial de ingresos y salidas de personal.
- **Qué hacer:** elija un rango de fechas para ver los movimientos de ese periodo.
- **Filtros:** Tipo (Alta / Baja), ★ Rango de fechas (mes actual), Área, Cargo.
- **Columnas:** Fecha, Tipo, Persona, Área, Cargo, ¿Tiene PDF firmado?
- **Descarga:** CSV.

## 2.3 Matriz de perfiles

- **Para qué sirve:** qué accesos y qué software corresponde a cada cargo.
- **Qué hacer:** pulse *Descargar Excel* para obtener la matriz completa.
- **Pantalla:** vista previa en tabla (cargo, accesos, software) con búsqueda por cargo. La matriz no tiene columna de área, así que la vista previa tampoco.
- **Descarga:** **Excel (.xlsx)**, el mismo archivo de hoy (`ExportadorMatrizPerfilesXlsx`), descarga síncrona. Se mantiene el formato porque ya está diseñado así.
- **Reemplaza a:** la acción **Matriz de perfiles** de la pestaña Usuarios del dashboard (`PestanaUsuarios::matrizDePerfilesAction`).

## 2.4 Accesos

- **Para qué sirve:** quién tiene acceso a qué sistema o recurso.
- **Qué hacer:** revise la pestaña que necesite. Si ve un acceso **activo** de una persona **de baja**, avise a TI.
- **Pantalla:** pestañas por tipo: DAZA, Internet, SharePoint, Sistemas, Unidades compartidas, Virtual, VPN (Fortitoken), Azure AD.
- **Filtros:** Estado del acceso (Activo / Inactivo), Estado del usuario, Área, Cargo, y el atajo **"Solo personas de baja con acceso activo"**.
- **Columnas:** Persona, Área, Cargo, Estado del usuario, Recurso / nivel de acceso, Estado del acceso, Fecha.
- **Descarga:** CSV de la pestaña visible.
- **Implementado:** "Fecha" es la fecha propia del acceso cuando existe (DAZA e internet: `fecha`; sistemas: `fecha_inicio`, más "Hasta"); en las demás pestañas es la fecha de registro. En VPN solo se muestra el nombre del token: el `serial` **nunca** sale. "Ver casos" abre la primera pestaña con casos y cada pestaña muestra cuántos tiene.

## 2.5 Software y licencias

- **Para qué sirve:** software instalado por persona, excepciones a la regla por cargo y licencias Microsoft 365.
- **Qué hacer:** revise las excepciones **pendientes** y las licencias asignadas a personas de baja.
- **Pantalla:** pestañas: Software por persona, Excepciones, Licencias.
- **Filtros:** Estado de la excepción (Pendiente / Aprobada / Rechazada), Licencia, Estado del usuario, Área.
- **Columnas (Excepciones):** Persona, Software, Tipo, Desde, Hasta, Estado, Aprobada por.
- **Columnas (Licencias):** Licencia, Persona, Estado del usuario, Fecha de asignación, Origen (Microsoft 365 o manual).
- **Descarga:** CSV de la pestaña visible.
- **Implementado:** "Aprobada por" es quien **decidió** la excepción (`decidido_por_id`); la columna se llama "Decidida por" porque también vale para las rechazadas. Licencias tiene además los filtros Asignada (Sí / No) y Origen.

## 2.6 Equipos

- **Para qué sirve:** inventario de equipos, a quién están asignados, garantía y mantenimiento.
- **Qué hacer:** revise los equipos con garantía vencida o asignados a personas de baja.
- **Filtros:** Estado del equipo, Asignado / Libre, Garantía (Vigente / Por vencer / Vencida), Área del usuario, Último mantenimiento (más de X meses).
- **Columnas:** Service tag, Tipo, Modelo, Estado, Asignado a, Área, Fin de garantía, Último mantenimiento.
- **Descarga:** CSV.
- **Implementado:** la base no guarda un "tipo" de equipo; en su lugar va el **nombre del equipo** (`nombre_equipo`). Se agregó la columna Estado de la persona. Garantía "por vencer" = dentro de los próximos 90 días (`GarantiasPorVencerTable::DIAS_DE_AVISO`). Último mantenimiento: 6, 12 o 24 meses (incluye equipos sin ningún mantenimiento).

## 2.7 Celulares

- **Para qué sirve:** inventario de celulares y a quién están asignados.
- **Qué hacer:** revise los celulares asignados a personas de baja.
- **Filtros:** Estado, Asignado / Libre, Estado del usuario, Área.
- **Columnas:** Marca, Modelo, IMEI(s), Número, Estado, Asignado a, Área, Fecha de entrega.
- **Descarga:** CSV (IMEI con `preventFormulaInjection`).
- **Implementado:** la base no guarda número de línea ni estado del celular: **no hay columna Número** y el Estado se deduce de la asignación vigente (**Asignado / Libre**). Un solo IMEI por celular. Se agregó la columna Estado de la persona.
