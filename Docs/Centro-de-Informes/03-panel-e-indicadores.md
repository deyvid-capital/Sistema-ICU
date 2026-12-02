# 3. Panel de control

`PanelDeControl` es la **primera página** del Centro de Informes: gráficos y un resumen general.

## Distribución

```
┌──────────────────────────────────────────────────────────────┐
│  Centro de Informes · Panel de control                       │
│  "Resumen visual del personal, los accesos, los equipos      │
│   y la seguridad."                                           │
├──────────────────────────────┬───────────────────────────────┤
│ Altas y bajas por mes        │ Eventos de seguridad por mes  │
├──────────────────────────────┼───────────────────────────────┤
│ Accesos activos por área     │ Equipos por estado            │
├──────────────────────────────┴───────────────────────────────┤
│ Resumen general: personas activas, equipos, celulares,       │
│ licencias en uso, software                                   │
└──────────────────────────────────────────────────────────────┘
```

Todos los widgets usan `HasWidgetShield`, `$pollingInterval = null` y viven en `app/Filament/Clusters/Informes/Widgets`.

> Las tarjetas de **Indicadores de control** e **Indicadores de seguridad** se quitaron del panel. Los atajos `?casos=` de cada informe siguen disponibles; sus conteos reutilizan `App\Support\Informes\IndicadoresDeControl`.

## Gráficos

| Gráfico | Tipo | Fuente | Reutiliza |
|---|---|---|---|
| Altas y bajas por mes (12 meses) | Barras agrupadas | `movimientos` | `ConstruyeSeriesMensuales` |
| Eventos de seguridad por mes (6 meses) | Línea por resultado | `activity_log` (Seguridad) | `ConstruyeSeriesMensuales` |
| Accesos activos por área | Barras horizontales | tablas de accesos | — |
| Equipos por estado | Dona | `equipos` | Lógica de `EquiposPorEstadoChart` |

Reglas de los gráficos: títulos en forma de pregunta o afirmación clara ("¿Cuántas personas entraron y salieron cada mes?"), sin más de 6 colores, leyenda abajo, sin decimales.

### Detalles de implementación

- **Asignación "sin cerrar"** de equipos y celulares: `fecha_fin` nula.
- **Reingresos:** una persona con Baja y luego Alta es **activa** (último movimiento).
- **Eventos de seguridad por mes:** una línea por resultado (exitoso, fallido, bloqueo).
