# Revisión y observaciones

Aquí se deja constancia de **qué se revisó** y **qué se observó**, para que el
avance de `.agente/` se pueda seguir sin releer el código.

## Dos tipos de archivo

- `REV-T?-aaaa-mm-dd.md` — veredicto del revisor sobre una tarea entregada.
- `OBS-nnn-titulo-corto.md` — algo que alguien notó y no era parte de su tarea
  (un fallo, una duda, una mejora). Se numera en orden.

## Plantilla de revisión

```
# REV-T? — título · revisor · fecha
Veredicto: aprobada | con cambios | rechazada
Verificado: (qué se ejecutó y qué dio)
Observaciones:
1. [alta|media|baja] archivo:línea — qué pasa y qué se espera
Siguiente paso:
```

## Plantilla de observación

```
# OBS-nnn — título · quién · fecha
Severidad: alta | media | baja
Dónde: archivo / pantalla (captura si es visual)
Qué pasa:
Propuesta:
Estado: abierta | asignada a T? | resuelta | descartada
```

Severidad: **alta** = rompe algo o deja texto ilegible; **media** = se ve o
funciona mal pero se puede usar; **baja** = pulido.
