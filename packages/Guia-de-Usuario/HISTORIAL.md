# Historial del trabajo

Constancia de cómo se construyó la guía de usuario del Sistema ICU, dónde se trabajó y
qué se decidió. Para el estado de cada tarea, ver [TAREAS.md](TAREAS.md); para los
cambios por versión, [CHANGELOG.md](CHANGELOG.md).

## Dónde se trabaja

| Lugar | Qué hay |
|---|---|
| `packages/Guia-de-Usuario/` del Sistema ICU (desde 2026-12-18) | Este módulo: pantallas, contenido, capturas, PDF y tests. Su historial se trajo al repo del sistema |
| Repositorio `deyvid-capital/documentacion-sistema-icu-` (hasta 2026-12-18, archivado) | El paquete cuando tenía repositorio propio; Composer lo enlazaba en `vendor/deyvid-capital/` |
| Repositorio del Sistema ICU (`deyvid-capital/Sistema-ICU`) | La conexión: `config/documentacion-icu.php`, `App\Support\Guia\AnfitrionIcu`, `GuiaDemoSeeder`, estilos, suite `Documentacion`; plan en `Docs/Plugin-Documentacion-SistemaICU/` |
| `.avance/` de este paquete (solo local, no se sube) | Avance de cada tarea y la carpeta `revision/` con observaciones, decisiones y capturas de evidencia |
| `.agents/skills/` | Las cuatro skills para agentes (`doc-icu-arquitectura`, `-interfaz`, `-contenido`, `-capturas`) |
| Rama `guia-usuario-base` del Sistema ICU (local) | Respaldo de la guía tal como era dentro del sistema, con la edición desde el navegador |

El trabajo se hizo en dos equipos (oficina y casa) y con dos agentes: uno implementa las
tareas (Cursor) y otro revisa (Claude Code). El implementador anota en `.avance/<tarea>.md`;
el revisor deja observaciones en `.avance/revision/` con código, prioridad y "listo
cuando". Un commit por tarea; el push lo hace el usuario.

## Cronología

### 2026-11-10 al 11-11 — La guía dentro del sistema

Panel `/guia` con permisos de Shield (lo no permitido responde 404), contenido en
Markdown, capturas automáticas con Puppeteer contra la base ficticia `guia_demo`, edición
desde el navegador para el super administrador y PDF según permisos. Capítulos piloto:
Primeros pasos y Equipos.

### 2026-11-13 — Mudanza a paquete aparte

- Decisión del usuario: separar la guía del sistema y organizarla como la documentación
  de Filament. Solo para el Sistema ICU; sin edición desde el navegador en la primera
  versión; pantalla libre con la paleta del sistema.
- Base mudada al paquete (`248a486`), contrato único `Contracts\Anfitrion`.
- **T1** formato numerado con frontmatter y bloques destacados; **T2** pantalla nueva
  (índice de la página, anterior/siguiente, buscador en el servidor); **T4** PDF por
  páginas (`2c32d55`).
- Capítulos **Inventario** (`c757ef5`), **Asignación de equipos** (`e42b1b7`, `24468e2`,
  `5ae9c0b`) y **Celulares** (`783fdfe`).
- Menú lateral propio y plegable, igual para todos los capítulos (`6d468e2`).
- Decisiones: documentar **todos** los módulos; eliminar y restaurar como texto, sin
  capturas.
- Cambios en el sistema que salieron de la revisión: permisos en las acciones de
  cargadores, celulares sin doble asignación y «Reasignar todo» al reingresar.

### 2026-11-24 — Usuarios y capturas

- Reloj fijo en el servidor de capturas (`GUIA_FECHA_FIJA`), para que las fechas no
  cambien en cada corrida (`cce4c2b`).
- Recibos de equipos, páginas de eliminar y restaurar, y Celulares al día con el sistema
  (`8a38117`).
- Capítulo **Usuarios**, con la cascada de la baja y «Reasignar todo» (`5e4072c`).
- Arreglo de `guia:capturar`: guardaba la salida del servidor sin leerla y lo bloqueaba
  hacia la captura 12 (`e6460af`).
- Las 59 capturas regeneradas con el tema nuevo del plugin de apariencia (`743e876`).

### 2026-11-25 — Accesos

- Capítulo **Accesos**: Azure AD, DAZA, SharePoint, sistemas, Wifi, accesos virtuales y
  unidades compartidas.
- En el sistema: una unidad compartida ya no se puede asignar dos veces al mismo usuario.
- Quedan abiertas las observaciones C5-1 a C5-4 (ver [TAREAS.md](TAREAS.md)).

### 2026-12-02 — Centro de Informes

- En el sistema nace el **Centro de Informes**: informes de solo lectura, panel de control
  y descarga en CSV. La *Matriz de perfiles* sale del dashboard y la *Lista usuarios* de
  la tabla de usuarios; las dos viven ahora ahí.
- Capítulo **Centro de Informes** (C12), con 11 capturas; Primeros pasos nombra el módulo
  en el menú.
- La prueba de permisos del contenido acepta los permisos de páginas (`View:<Página>`) y
  los personalizados de Shield, que no tienen policy.

## Lecciones

- **Mirar cada captura.** Los tests no ven imágenes; dos veces una tarea se dio por hecha
  con capturas rotas.
- **Una página por tarea, con el permiso del botón que explica.** Si la página es de
  consulta y menciona un botón de crear, "Si tu perfil lo permite,".
- **Citar el mensaje exacto del sistema** y decir qué hacer después.
- **Fechas fijas en las capturas** y regenerar todas cuando cambia el aspecto del sistema.
- **Nunca correr tests con la configuración cacheada.** Si existe
  `bootstrap/cache/config.php`, los tests ignoran `phpunit.xml` y reconstruyen la base de
  desarrollo. El 2026-11-25 así se vació la base de desarrollo. Antes de cualquier
  `artisan test`: `vendor/bin/sail artisan config:clear`.
