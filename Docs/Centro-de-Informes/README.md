# Centro de Informes — Plan general

## Objetivo

Dar a las áreas de control (riesgos, auditoría, gerencia) un lugar **de solo lectura** dentro del Sistema ICU para:

- **Ver** los datos de todo el sistema en informes claros.
- **Filtrar** y **descargar** lo que ven en **CSV** o **PDF**.
- **Entender de un vistazo** el estado del sistema con un **panel propio** de indicadores y estadísticas.

Principios guía: **solo lectura de verdad, lenguaje simple, cada pantalla dice qué hacer, todo por permisos**.

> ⚠️ **Regla de oro:** el Centro de Informes **nunca modifica datos**. No se construye con Resources (que traen crear, editar y borrar), sino con páginas de informe. La escritura no está oculta: **no existe**.

## Decisiones tomadas

| Tema | Decisión |
|---|---|
| Ubicación | **Cluster** dentro del panel admin, no un panel aparte (se reutiliza login, 2FA, apariencia y sesiones) |
| Nombre | **Centro de Informes** (cluster `InformesCluster`, ruta `/admin/informes`). Engloba riesgos, auditoría y cualquier área que necesite reportes |
| Acceso | **Solo por permisos**, asignables desde *Roles y permisos*. Cada informe tiene su permiso de **ver** y su permiso de **descargar** por separado. El sistema **solo crea los permisos y se los da a super_admin**; los roles y su asignación los hace el administrador desde el panel |
| Indicadores | Los propuestos en [documento 3](03-panel-e-indicadores.md). Se revisarán después para aumentar o quitar |
| Exportación | CSV síncrono con el mismo formato del CSV de actividad (BOM, `;`, sin fórmulas). PDF síncrono con hoja y letra ajustadas al contenido (hasta 2.000 filas) |
| Acciones que se mudan | **Matriz de perfiles** (hoy en el dashboard) y **Lista usuarios** (hoy en la tabla de usuarios) se retiran de su lugar actual y pasan al Centro de Informes. `UserExporter` se **elimina**: su consulta pasa al informe de Personal |
| Experiencia | Cada pantalla explica **para qué sirve** y **qué hacer** en una o dos frases, sin vueltas ([documento 5](05-experiencia-de-usuario.md)) |

## Mapa del módulo

```mermaid
flowchart LR
    R[Roles y permisos] -->|View / Export| C
    subgraph C[Centro de Informes]
        P[Panel de control<br/>indicadores + gráficos]
        I1[Personal]
        I2[Altas y bajas]
        I3[Matriz de perfiles]
        I4[Accesos]
        I5[Software y licencias]
        I6[Equipos]
        I7[Celulares]
    end
    P -.->|gráficos| I1 & I4 & I5 & I6 & I7
    I1 & I2 & I4 & I5 & I6 & I7 -->|Descargar| CSV[(CSV)]
    I1 & I2 & I3 & I4 & I5 & I6 & I7 -->|Descargar| PDF[(PDF)]
    I3 -->|Descargar| XLSX[(Excel)]
```

## Documentos de este plan

| # | Documento | Contenido |
|---|---|---|
| 1 | [Estructura y permisos](01-estructura-y-permisos.md) | Cluster, carpetas, clases base y permisos asignables |
| 2 | [Informes](02-informes.md) | Cada informe: qué muestra, filtros, columnas y qué hacer |
| 3 | [Panel e indicadores](03-panel-e-indicadores.md) | Panel propio, indicadores de riesgo y gráficos |
| 4 | [Exportación](04-exportacion.md) | CSV, Excel de la matriz, auditoría de descargas y PDF |
| 5 | [Experiencia de usuario](05-experiencia-de-usuario.md) | Reglas para que las pantallas se entiendan sin ayuda |
| 6 | [Plan de implementación](06-plan-de-implementacion.md) | Fases, tareas y pruebas, en orden (lista de avance) |
| 7 | [Decisiones y pendientes](07-decisiones-pendientes.md) | Lo decidido, lo que falta decidir y riesgos |

## Alcance

- **Incluye:** informes de solo lectura de personal, movimientos, accesos, software, licencias, equipos y celulares; panel con gráficos y resumen; descarga CSV; mudanza de *Matriz de perfiles* y *Lista usuarios*.
- **No incluye (por ahora):** informes programados por correo, informes de firma digital ni de seguridad, edición de cualquier dato.
