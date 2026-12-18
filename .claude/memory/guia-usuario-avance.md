---
name: guia-usuario-avance
description: "Guía de usuario (/guia): módulo interno packages/Guia-de-Usuario (paquete aparte de 2026-11-13 a 2026-12-18); decisiones del usuario, dónde está cada cosa y qué falta"
metadata:
  node_type: memory
  type: project
  originSessionId: b92d8563-3571-455e-a7a7-e0c94f8dfc3c
  modified: 2026-11-13T18:14:54.737Z
---

**Desde 2026-12-18 la guía es el módulo interno `packages/Guia-de-Usuario`, versionado en el repo del sistema** (ver [[modulos-internos]]); `.avance/` del módulo sigue ignorada y los commits van al repo del sistema. Lo que sigue sobre paquete aparte, git propio y clonar es historia.

Hasta entonces era un **paquete Composer aparte**: `deyvid-capital/documentacion-sistema-icu`, namespace `SistemaIcu\Documentacion`, en `packages/capitalsafi/documentacion-sistema-icu/` (git propio; antes en `packages/documentacion-sistema-icu/`; `/packages/` está en el .gitignore del sistema). Remoto: `https://github.com/deyvid-capital/documentacion-sistema-icu-.git` (con guion final). El entorno del agente no tiene credenciales de GitHub: el push lo hace el usuario.

Decisiones del usuario (2026-11-13):
- Separar la guía del sistema para "no mezclar las cosas"; contenido organizado como la documentación de Filament; cada versión del sistema lleva su versión del paquete.
- **Pantalla libre:** el plugin puede crear sus propios componentes y menú o cambiar los de Filament; lo único fijo es la **paleta de colores del sistema**.
- **Sin edición desde el navegador en la primera versión.** Quedó solo en la rama de respaldo.
- Solo para este sistema (no un motor reutilizable).
- Las skills van dentro del paquete, en `.agents/skills/` (`.claude/skills` es un enlace a esa carpeta), para repartir trabajo con otros IDE y agentes.
- Reglas anteriores que siguen: lo no permitido responde 404; PDF solo con lo visible; capturas nunca a mano ni con datos reales (base `guia_demo`); sin permisos nuevos.

Estado al 2026-11-13 (fin del día):
- Respaldo del estado anterior (con edición): rama local `guia-usuario-base`, commit `65a333d`, sin tocar `main`.
- En el sistema, la conexión con el paquete ya tiene commit en `main` (`composer.json` con repo `path` a `packages/*` y `dev-main`, `config/documentacion-icu.php`, `app/Support/Guia/AnfitrionIcu.php`, `GuiaDemoSeeder`, import en `theme.css`, suite `Documentacion` en `phpunit.xml`). **Para instalar dependencias en otro equipo hay que clonar antes el repo del paquete en `packages/documentacion-sistema-icu/`.**
- Paquete: hechas T1 (formato numerado con frontmatter), T2 (pantalla nueva + menú lateral propio plegable, componente `documentacion-icu::menu` con `Contenido\Menu`), T4 (PDF/capturas) y los capítulos Primeros pasos, Equipos (+Recibos), Inventario, Asignación de equipos, Celulares y Usuarios. Faltan C5 Accesos, C6 Software, C7 Recursos, C8 Firma digital, C9 Documentos PDF, C10 Panel de inicio, C11 Administración, y T5 (versiones/producción).
- Reparto de trabajo: **otro IDE (Cursor) hace las tareas del paquete; yo reviso.** Él anota el avance en `packages/documentacion-sistema-icu/.avance/<tarea>.md` y yo dejo observaciones en `.avance/revision/` (códigos R/V/C, prioridad, "listo cuando"; decisiones del usuario en `2026-11-13-decisiones-del-usuario.md`). `.avance/` está ignorada y no se sube. Un commit por tarea en el paquete (regla en `.avance/revision/COMMITS.md` y `AGENTS.md`); el push lo hace el usuario.
- Decisiones del usuario sobre contenido: se documentan **todos** los módulos (dashboard incluido); eliminar y restaurar se explica como texto, sin capturas.
- Al 2026-11-24: C4 (Usuarios) y D4 cerrados y con commit (`cce4c2b`, `8a38117`, `5e4072c` en el paquete; seeder `GuiaDemoSeeder` en el sistema). Abierta **G1**: las capturas de Primeros pasos, Equipos, Inventario y Asignación tienen el tema viejo (menú azul) y las de Celulares y Usuarios el nuevo del plugin de apariencia; regenerar todas antes de C5. Siguiente: C5 Accesos.
- Pendiente por cambios del sistema (2026-11-25/26, ver [[cambios-sistema-2026-11-25-26]]): la sección «usuarios externos» de C4 describe hoy al **Soporte externo**, que pasó al cluster Equipos (permisos y URL ya actualizados, faltan textos y capturas); falta documentar el módulo nuevo **Usuarios externos** (cluster Usuarios, con formulario PDF y firma); C6 debe incluir categorías de software y software por cargo.
- `.avance/` debe seguir en el `.gitignore` del paquete: el otro IDE la quitó una vez y la repuse.
- Lecciones de revisión que se repiten: mirar cada captura (los tests no ven imágenes); una página por tarea con el permiso de su botón; fechas fijas (el servidor de capturas detiene el reloj en 2026-06-15 con `GUIA_FECHA_FIJA`); citar el mensaje exacto del sistema.

- 2026-12-02: capítulo **C12 Centro de Informes** hecho por mí (commit `895227f` del paquete), con capturas. La Matriz de perfiles ya no va en C10. `GuiaUsuarioTest::assertPermisoValido` acepta ahora los permisos de páginas y los personalizados. Falta sembrar software y licencias en `GuiaDemoSeeder`. Ver [[cambios-sistema-2026-12-02]].

- 2026-12-10: tarea **T6** (poner al día y regenerar toda la guía) **cerrada**. La hizo otro equipo y la revisé (`.avance/revision/2026-12-10-T6.md`). El capítulo 03 Inventario se eliminó y el 04 y el 05 tienen el flujo Entrega → Recepción. Queda pendiente baja la T6-9. El menú lateral plegado ya tiene desplegables por capítulo (`1d6603f`). Lo que sigue: C6…C11. El paquete está en `packages/capitalsafi/documentacion-sistema-icu/`. `GuiaUsuarioTest` ya acepta el fork de Shield. Ver [[cambios-sistema-2026-12-09]].

Cómo trabajar:
- Único contacto con el sistema: `Contracts\Anfitrion` (implementado por `AnfitrionIcu`) y `config/documentacion-icu.php`. Ningún `use App\` en `src/` ni `resources/` del paquete.
- Tests del paquete corren con la app del sistema: `vendor/bin/sail artisan test --compact --testsuite=Documentacion`. No correrlos mientras la suite completa está en marcha: comparten la base de pruebas.
- Pint: `--dirty` ya ve `packages/Guia-de-Usuario/`.
- Capturas: `vendor/bin/sail artisan guia:capturar [capitulo] [--sin-preparar]`. Tras tocar estilos: `sail pnpm run build`. Tras tocar el job: `sail artisan queue:restart`.
- Revisar un PDF sin navegador: generarlo con tinker y rasterizarlo con `gs` dentro del contenedor.

**Why:** el usuario pidió separar la guía en un plugin propio y repartir el trabajo entre agentes.

**How to apply:** el trabajo de la guía se hace en el paquete, siguiendo su `AGENTS.md` y `TAREAS.md`. T5 (versiones/producción) quedó cerrada al volverse módulo interno. Plan y decisiones: `Docs/Plugin-Documentacion-SistemaICU/README.md`.
- 2026-12-13: capítulo Usuarios → «Personal», página de contraseña y buscador oculto con el menú plegado (`af12736`, `4352e8f`, `c4454f6`). Ver [[cambios-sistema-2026-12-13]].

Relacionado: [[suite-completa-verde]], [[dashboard-widgets]]
