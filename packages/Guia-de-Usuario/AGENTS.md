# Instrucciones para agentes

Este módulo es la guía de usuario del Sistema ICU. Vive en `packages/Guia-de-Usuario/`,
dentro del repositorio del sistema (desde 2026-12-18 ya no tiene repositorio propio; ver
`Docs/Modulos-Internos/`). Lee [README.md](README.md) para la estructura y [TAREAS.md](TAREAS.md)
para saber qué hay que hacer y quién hace qué.

## Antes de tocar nada

1. Elige tu tarea en `TAREAS.md` y respeta su columna **Archivos**: no edites archivos de
   otra tarea. Si necesitas un cambio fuera de tus archivos, anótalo en tu informe.
2. Lee la skill que la tarea indica, en `.agents/skills/<nombre>/SKILL.md`:

   | Skill | Cuándo |
   |---|---|
   | `doc-icu-arquitectura` | Código PHP del paquete, conexión con el sistema, tests |
   | `doc-icu-interfaz` | Pantallas, vistas, estilos, plantilla del PDF |
   | `doc-icu-contenido` | Escribir capítulos y páginas |
   | `doc-icu-capturas` | Recetas de capturas y datos ficticios |

## Reglas que no se negocian

- **Ningún `use App\...` en `src/` ni en `resources/`.** Lo que el paquete necesite del
  sistema entra por `Contracts\Anfitrion` o por `config/documentacion-icu.php`.
- **Lo que el usuario no puede ver responde 404.** Nunca se envía al navegador un título,
  texto, enlace o imagen de algo que su rol no permite. Vale para menú, buscador,
  anterior/siguiente y PDF.
- **Capturas nunca a mano y nunca con datos reales.** Solo con `guia:capturar`, contra la
  base `guia_demo`.
- **Misma paleta que el sistema.** Colores desde el tema (`primary`, `gray`…), nunca
  valores fijos. La disposición y los componentes de la pantalla son libres.
- **No agregar dependencias** (`composer.json`, `package.json`) sin aprobación del usuario.
- **No borrar tests** sin aprobación. Todo fallo es una regresión: la suite está en verde.
- **Un commit por tarea completada, en el repositorio del Sistema ICU**, solo con archivos
  de este módulo (y de su conexión con el sistema si la tarea lo pide), con los tests del
  módulo en verde. Mensaje en español: primera línea corta, debajo la lista de lo principal
  y la tarea de `TAREAS.md`. **Nunca push** (lo hace el usuario) y nunca reescribir
  historia (`--amend`, `rebase`, `reset`).
- **`.avance/` es local** (avance y revisión): está ignorada y no se sube.
- Código y comentarios en español. PHP con llaves siempre, tipos explícitos y PHPDoc.
- Todo se corre desde la raíz del Sistema ICU con Sail y pnpm (nunca npm).
- **Antes de cualquier test, `vendor/bin/sail artisan config:clear`.** Con la configuración
  cacheada los tests borran la base de desarrollo (pasó el 2026-11-25).

## Al terminar

1. Pint y los tests del paquete (comandos en el README).
2. `grep -rn "App\\\\" src resources` no devuelve nada.
3. Marca la tarea en `TAREAS.md` y escribe un informe corto: qué hiciste, qué verificaste,
   qué no pudiste verificar y qué necesita el usuario (por ejemplo `pnpm run build`).
