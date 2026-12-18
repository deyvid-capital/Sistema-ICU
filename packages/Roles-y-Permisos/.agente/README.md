# .agente — fuente de verdad del proyecto

Todo agente (Claude Code, otro IDE con IA) o persona que trabaje en este plugin
empieza leyendo esta carpeta. Aquí está **qué es** el proyecto, **qué se decidió**
y **qué hay que hacer**. El estado de las tareas vive en `../.avance/`.

| Archivo | Contenido |
|---|---|
| `ESPECIFICACION.md` | Qué es el plugin, a dónde tiene que llegar, API y reglas que no se rompen. |
| `INVENTARIO-ICU.md` | Lo que el Sistema ICU tenía propio de Shield, archivo por archivo, y a dónde fue. |
| `CAMBIOS.md` | Bitácora de lo ya hecho (lo más nuevo arriba). |
| `planes/` | Un archivo por plan: tareas con archivos, criterios de aceptación y verificación. |
| `skills/` | Procedimientos repetibles (probar, portar algo de la app, agregar una opción, traer cambios del original). |

## Flujo de trabajo

1. Lee `ESPECIFICACION.md`, `INVENTARIO-ICU.md` y el plan activo en `planes/`.
2. En `../.avance/AVANCE.md`, toma **una** tarea libre: pon tu nombre y estado
   `en curso`. No tomes una tarea cuyos archivos choquen con otra `en curso`.
3. Haz solo lo que pide la tarea. Si descubres algo fuera de alcance, anótalo en
   `../.avance/revision-observacion/` en vez de arreglarlo de paso.
4. Verifica con la skill `skills/verificar.md` y pega el resultado en tu entrada
   de `AVANCE.md`. Sin evidencia, la tarea no pasa a `por revisar`.
5. Añade una línea en `CAMBIOS.md`.
6. El revisor (Claude Code o Vladimir) deja su veredicto en
   `../.avance/revision-observacion/`. Solo el revisor marca `hecha`.

## Skills

| Skill | Cuándo |
|---|---|
| `skills/verificar.md` | Antes de pasar cualquier tarea a `por revisar`. |
| `skills/portar-desde-la-app.md` | Al mover una personalización del Sistema ICU al plugin. |
| `skills/agregar-opcion.md` | Al agregar, quitar o cambiar una opción configurable del plugin. |
## Reglas

- **Español** en textos de interfaz, documentación y comentarios. La API pública
  (métodos del plugin) va en inglés, igual que Breezy y `filament-apariencia`.
- **Ningún `use App\...`** dentro del plugin. Si el plugin necesita algo del
  proyecto, se pide por configuración, closure u opción del plugin.
- Lo propio va en **archivos propios** cuando se pueda (traits, clases nuevas en
  `src/Support`, `src/Traits`, `src/Concerns`).
- Todo texto visible pasa por `__()` y tiene su entrada en `resources/lang/es/` y `en/`
  (bajo la clave `capitalsafi`). Solo se mantienen esos dos idiomas.
- Cada cambio de comportamiento lleva test **PHPUnit** (clase, no Pest) en `tests/CapitalSafi/`.
- **Seguridad de permisos** (`HasFastPermissionChecks`, guardado de roles): leer las
  reglas en `ESPECIFICACION.md` antes de tocar. Nada de caché estática por usuario.
- Este repo es el producto Capital SAFI: se mejora para el Sistema ICU; no se
  sincroniza con el Shield original.
- Nada de commits ni push sin que Vladimir lo pida.
- Node: **pnpm**, nunca npm.
