# .agente — fuente de verdad del proyecto

Todo agente (Claude Code, otro IDE con IA) o persona que trabaje en este plugin
empieza leyendo esta carpeta. Aquí está **qué es** el proyecto, **qué se decidió**
y **qué hay que hacer**. El estado de las tareas vive en `../.avance/`.

| Archivo | Contenido |
|---|---|
| `ESPECIFICACION.md` | Qué es el plugin, cómo está armado, reglas que no se rompen. |
| `CAMBIOS.md` | Bitácora de lo ya hecho (lo más nuevo arriba). |
| `planes/` | Un archivo por plan: tareas con archivos, criterios de aceptación y verificación. |
| `skills/` | Procedimientos repetibles (cómo probar, cómo capturar pantallas…). |

## Flujo de trabajo

1. Lee `ESPECIFICACION.md` y el plan activo en `planes/`.
2. En `../.avance/AVANCE.md`, toma **una** tarea libre: pon tu nombre y estado
   `en curso`. No tomes una tarea cuyos archivos choquen con otra `en curso`
   (cada tarea lista los archivos que toca).
3. Haz solo lo que pide la tarea. Si descubres algo fuera de alcance, anótalo en
   `../.avance/revision-observacion/` en vez de arreglarlo de paso.
4. Verifica con la skill `skills/verificar.md` y pega el resultado en tu entrada
   de `AVANCE.md`. Sin evidencia, la tarea no pasa a `por revisar`.
5. Añade una línea en `CAMBIOS.md`.
6. El revisor (Claude Code o Vladimir) deja su veredicto en
   `../.avance/revision-observacion/`. Solo el revisor marca `hecha`.

## Reglas

- **Español** en textos de interfaz, documentación y comentarios.
- No tocar `vendor/` ni el código de la app salvo que la tarea lo diga.
- Todo texto visible pasa por `__()` y tiene su entrada en `resources/lang/es.json`.
- Cada cambio de comportamiento lleva test en `tests/Feature/`.
- Nada de commits ni push sin que Vladimir lo pida.
- Node: **pnpm**, nunca npm.
