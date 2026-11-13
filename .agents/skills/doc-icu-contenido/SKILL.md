---
name: doc-icu-contenido
description: "Usar al escribir, revisar o corregir el contenido de la guía de usuario del Sistema ICU en el plugin documentacion-sistema-icu: crear un capítulo o una página en docs/, redactar pasos, declarar permisos, usar bloques destacados y citar capturas. Usar también al documentar un módulo nuevo del sistema."
---

# Plugin de documentación: escribir contenido

La guía es para **personas que usan el Sistema ICU**, no para programadores. Quien la lee
quiere hacer una tarea: registrar un equipo, firmar un documento, dar de baja un usuario.

## Antes de escribir: mira la pantalla real

No describas una pantalla de memoria ni desde el código solamente.

1. Lee el recurso de Filament del módulo en el Sistema ICU
   (`app/Filament/Resources/<Modulo>/` o `app/Filament/Clusters/`): formulario, tabla,
   filtros y acciones.
2. Lee su policy y los permisos que exige cada acción.
3. Abre la pantalla o genera sus capturas (skill `doc-icu-capturas`) y copia los textos
   **exactos**: botones, etiquetas, nombres del menú. Un botón que dice "Entrar" no se
   documenta como "Iniciar sesión".
4. Anota las reglas de negocio que el usuario puede tropezar: qué no se puede borrar, qué
   se bloquea, qué necesita aprobación.

## Dónde va cada cosa

> **Formato en transición.** Lo que sigue es el formato definitivo, que llega con la
> tarea T1 de `TAREAS.md`. Mientras T1 no esté marcada como hecha, el contenido usa el
> formato anterior (`docs/<capitulo>/capitulo.php` más un `.md` por sección, con
> `### Reglas` para el recuadro). No escribas capítulos nuevos hasta que T1 termine.

```text
docs/
└── 02-equipos/                 un capítulo = un módulo
    ├── index.md                datos del capítulo y su presentación
    ├── 01-ver-y-buscar.md      una página = una tarea
    ├── 02-registrar.md
    ├── capturas.mjs
    └── img/
```

- El número da el orden. Usa dos dígitos y deja el orden natural de trabajo: ver, crear,
  editar, eliminar.
- Nombres en minúsculas, sin acentos ni espacios, con guiones: `editar-y-estado`.
- Una página por tarea. Si pasa de unas dos pantallas de lectura, divídela.

## Encabezado de cada archivo

Capítulo (`index.md`):

```markdown
---
titulo: Equipos
grupo: Equipos
icono: heroicon-o-computer-desktop
permiso: ViewAny:Equipo
resumen: Inventario de equipos, su estado y a quién están asignados.
---
```

Página:

```markdown
---
titulo: Registrar un equipo
permiso: Create:Equipo
resumen: Cómo dar de alta un equipo nuevo en el inventario.
---
```

## Permisos

- `permiso` es un permiso de Shield que **ya existe**: `ViewAny:Equipo`, `Create:Equipo`,
  `Update:Equipo`, `Delete:Equipo`. No inventes nombres; cópialos de la policy.
- Puede ser una lista: basta con tener uno.
- Sin `permiso`, lo ve cualquier usuario del panel. Úsalo solo para lo general (entrar,
  navegar, mi perfil).
- Una página exige además el permiso de su capítulo.
- Regla práctica: la página que explica una acción pide el mismo permiso que el botón de
  esa acción. Quien no puede registrar equipos no ve "Registrar un equipo".
- Nunca escribas en una página visible para muchos algo que solo debe saber quien tiene un
  permiso más alto. Ponlo en su propia página con su permiso.

## Estructura de una página

```markdown
---
titulo: Registrar un equipo
permiso: Create:Equipo
resumen: Cómo dar de alta un equipo nuevo en el inventario.
---

Una o dos frases: qué vas a lograr y cuándo se usa.

## Antes de empezar

Lo que hay que tener a mano. Omite la sección si no hay nada.

## Paso a paso

1. En el menú, entra a **Equipos › Equipos**.
2. Pulsa **Nuevo equipo**.

   ![Botón Nuevo equipo en el listado](img/registrar-01.webp)

3. Completa **Service tag** y **Modelo**.
4. Pulsa **Crear**.

## Qué pasa después

El resultado y a quién le llega un aviso, si aplica.

> [!REGLA]
> El service tag no se puede repetir.
```

No repitas el título como `#` dentro del archivo: sale del encabezado.

## Bloques destacados

| Bloque | Para qué |
|---|---|
| `> [!NOTA]` | Dato útil que no es un paso |
| `> [!CONSEJO]` | Una forma más rápida o cómoda |
| `> [!AVISO]` | Algo que no se puede deshacer o que afecta a otras personas |
| `> [!REGLA]` | Una regla del sistema: qué se bloquea, qué se exige |

Pocos y cortos. Si todo está destacado, nada lo está.

## Redacción

- Español neutro, de **tú**: "Pulsa", "Elige", "Escribe".
- Un paso, una acción. Empieza por el verbo.
- En **negrita**, lo que la persona ve en pantalla y debe pulsar o completar, con el texto
  exacto. Nada más va en negrita.
- La ruta del menú con `›`: **Equipos › Equipos**.
- Di qué pasa, no cómo está programado. Sin nombres de tablas, clases, colas ni permisos
  técnicos en el texto.
- Frases cortas. Sin "simplemente", "fácilmente", "como se mencionó".
- Los mensajes del sistema se citan tal cual, entre comillas.
- Datos de ejemplo siempre ficticios, los mismos de las capturas. Nunca nombres, correos
  ni equipos reales.
- Si una regla tiene una excepción, dila en la misma frase.

## Capturas

- Una captura donde ayuda a encontrar algo; no una por paso.
- Se citan así: `![Descripción de lo que se ve](img/registrar-01.webp)`. La descripción es
  obligatoria y describe la pantalla, no dice "captura".
- Nombre: `<pagina>-<nn>.webp`.
- **Nunca se sacan a mano.** Se generan con la receta del capítulo (skill
  `doc-icu-capturas`). Si citas una imagen, agrega su receta en la misma tarea.

## Antes de entregar

1. Corre los tests del paquete (`vendor/bin/sail artisan test --compact --testsuite=Documentacion`): detectan permisos mal escritos, páginas sin
   título, capturas citadas que no existen y capturas que sobran.
2. Abre la página en `/guia` con un usuario que tenga el permiso y con otro que no.
3. Repasa los textos de botones contra la pantalla.
4. Si descubriste una regla de negocio dudosa o un texto del sistema con errores, no lo
   corrijas en la guía ni en el sistema: anótalo en el informe.
