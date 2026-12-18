# Tareas

Cómo se reparte el trabajo que falta. Cada tarea tiene dueño de archivos para que varias
personas o agentes trabajen a la vez sin pisarse.

**Estado:** `[ ]` pendiente · `[~]` en curso · `[x]` hecha.

## Hecho

- [x] **Base.** La guía que funcionaba dentro del Sistema ICU está mudada al paquete y
  conectada: panel `/guia`, permisos, capturas, PDF, 27 tests. Respaldo del estado
  anterior en la rama `guia-usuario-base` del Sistema ICU.

## Orden

```text
T1 Formato nuevo [x] ──┬──► T3 Contenido por módulo (C1…C12)
                       └──► T4 PDF y capturas [x]
T2 Pantalla nueva [x] (+ ajuste portada)
T5 Versiones            ────► al terminar T3
T6 Poner al día y regenerar todo ──► antes de seguir con C6…C11
```

T1, T2 y T4 hechas. Sigue T3 (contenido por módulo).

---

## T1. Formato de contenido estilo Filament

- [x] **Skill:** `doc-icu-arquitectura`
- **Archivos:** `src/Contenido/`, `docs/` (solo la estructura de los 2 capítulos
  existentes), `tests/Fixtures/docs/`, `tests/GuiaUsuarioTest.php`,
  `.agents/skills/doc-icu-contenido/`
- **Qué hay hoy:** cada capítulo es `docs/<slug>/capitulo.php` (título, grupo, icono,
  orden, permiso y lista de secciones) más un `<seccion>.md` por sección. Un `### Reglas`
  en el texto separa el recuadro de reglas.
- **Qué debe quedar:**

  ```text
  docs/
  ├── 01-primeros-pasos/
  │   ├── index.md          capítulo: titulo, grupo, icono, permiso, resumen
  │   ├── 01-entrar.md      página: titulo, permiso, resumen
  │   ├── capturas.mjs
  │   └── img/
  └── 02-equipos/…
  ```

  1. El número del nombre da el orden y no aparece en la URL ni en el slug.
  2. Los datos van en el encabezado del `.md` (frontmatter), leído con la extensión
     FrontMatter de `league/commonmark`, que Laravel ya trae. Sin dependencias nuevas.
  3. `Seccion` pasa a llamarse `Pagina`. Expone además `resumen` y la lista de subtítulos
     (`##`, `###`) con su ancla, para el índice de la página (lo usa T2).
  4. Bloques destacados `> [!NOTA]`, `> [!CONSEJO]`, `> [!AVISO]`, `> [!REGLA]`
     convertidos a `<aside class="guia-bloque guia-bloque--regla">`. Reemplazan a
     `### Reglas`.
  5. `Guia` ofrece `anteriorYSiguiente($usuario, $pagina)` y `buscar($usuario, $texto)`,
     ambos **solo sobre lo visible para ese usuario**.
  6. Migrar los dos capítulos actuales al formato nuevo, sin cambiar su texto.
- **Listo cuando:** los tests pasan con el formato nuevo; hay tests de orden, frontmatter
  inválido, bloques destacados, anterior/siguiente y buscador con permisos; la skill
  `doc-icu-contenido` describe el formato definitivo.

## T2. Pantalla nueva

- [x] **Skill:** `doc-icu-interfaz`
- **Archivos:** `resources/views/`, `resources/css/documentacion.css`,
  `src/Filament/`, `src/DocumentacionPanelProvider.php` (solo navegación y disposición)
- **Qué hay hoy:** menú lateral de Filament con un ítem por capítulo; dentro del
  capítulo, pestañas por sección; capturas ampliables al clic.
- **Qué debe quedar:** una pantalla de documentación propia, ordenada como la de
  Filament. La disposición y los componentes son libres (se pueden crear componentes
  Blade propios o cambiar el menú); **la paleta de colores es la del sistema**.
  1. Menú lateral: grupo → capítulo → páginas, plegable, con la página activa marcada.
  2. Índice "En esta página" a la derecha, con la sección visible resaltada.
  3. Anterior / siguiente al pie.
  4. Buscador en el menú.
  5. Estilo de los bloques destacados (nota, consejo, aviso, regla).
  6. Portada con los capítulos visibles.
  7. Claro y oscuro; usable en teléfono.
- **Mientras T1 no esté:** trabaja contra una interfaz acordada. Supón que cada página
  entrega `titulo`, `resumen`, `html`, `subtitulos` (lista de `{nivel, texto, ancla}`),
  `anterior` y `siguiente` (`{titulo, url}` o nulo). Usa datos de ejemplo y deja la
  conexión real para la integración.
- **Listo cuando:** se ve bien en claro, oscuro y teléfono, con capturas de pantalla
  propias como prueba; los tests de permisos siguen pasando.

## T3. Contenido por módulo

- **Skills:** `doc-icu-contenido` y `doc-icu-capturas`
- **Espera a:** T1.
- **Archivos de cada tarea:** solo su carpeta `docs/<nn>-<capitulo>/` y **un método
  propio** en `database/seeders/GuiaDemoSeeder.php` del Sistema ICU
  (`sembrar<Capitulo>()`), llamado desde `run()`. No se tocan los datos de otros
  capítulos.
- **Por cada capítulo:** leer el recurso de Filament y su policy; escribir `index.md` y
  una página por tarea; escribir la receta `capturas.mjs`; agregar los datos ficticios;
  correr `guia:capturar <capitulo>`; mirar cada imagen; correr los tests.

| # | Capítulo | Módulo del sistema | Estado |
|---|---|---|---|
| — | Primeros pasos | Entrar, navegar, mi perfil | [x] |
| — | Equipos | Equipos, **Recibos de equipos** | [x] |
| C1 | Inventario | Modelos de laptop, microprocesadores, memorias RAM, tarjetas de video | [x] |
| C2 | Asignación de equipos | Asig. Equipos, Cargadores, Asig. cargadores, entregas, recepciones, notas de salida, notas de recepción, mantenimiento (+ eliminar/restaurar) | [x] |
| C3 | Celulares | Celulares, Carg. de celular, Asig. celular, Asig. carg. de celular, entregas, recepciones (+ eliminar/restaurar). Firmantes: mención; detalle en C8 | [x] |
| C4 | Usuarios | Usuarios, usuarios externos, áreas, cargos, movimientos de alta y baja | [x] |
| C5 | Accesos | Sistemas, SharePoint, internet, escritorio remoto, VPN, unidades compartidas, Azure AD | [~] hecho; faltan C5-1 (cómo quitar un acceso y la baja), C5-2 («Si tu perfil lo permite»), C5-3 (aviso de recurso inactivo), C5-4 (mensaje de duplicado en accesos virtuales) |
| C6 | Software y licencias | Software, licencias, excepciones, categorías de software, software por cargo, software por usuario, licencias por usuario | [ ] |
| C7 | Recursos compartidos | Recursos compartidos, fondos, VPN, sistemas, sitios SharePoint, escritorios virtuales | [ ] |
| C8 | Firma digital | Certificados, firmantes, solicitudes de firma, mi firma, firmar un documento | [ ] |
| C9 | Documentos PDF | PDF de equipos, de celulares y de movimientos | [ ] |
| C10 | Panel de inicio | Dashboard y panel de usuarios (la Matriz de perfiles se mudó al Centro de Informes, C12) | [ ] |
| C11 | Administración | Roles y permisos, registro de actividad, seguridad (usuarios, sesiones, 2FA); configuración: Archivos, Correo, Firma digital; apariencia (plugin) | [x] menú de usuario (cada opción con permiso del grupo «Menú de usuario»), mi apariencia, roles (ver, crear/editar, borrar, asignar), apariencia del panel, registro de actividad y Configuraciones (Archivos, Correo, Firmas digitales, Ajustes de firma, Microsoft 365, Sincronización de licencias) |
| C12 | Centro de Informes | Panel de control, cómo leer un informe, Personal, Altas y bajas, Matriz de perfiles, Accesos, Software y licencias, Equipos, Celulares y descargar en CSV o PDF | [x] (falta: datos de software y licencias en `GuiaDemoSeeder` para que su captura no salga vacía) |

C8 es el más difícil de capturar (certificado y lienzo de firma): conviene dejarlo para
cuando ya haya práctica con las recetas.

## T4. PDF y capturas al formato nuevo

- [x] **Skill:** `doc-icu-arquitectura` (y `doc-icu-interfaz` para la plantilla)
- **Espera a:** T1.
- **Archivos:** `src/Pdf/`, `resources/views/pdf/`, `src/Console/`, `scripts/`,
  `tests/GuiaPdfTest.php`
- **Qué:** que el PDF use páginas y bloques destacados; índice con capítulos y páginas;
  `guia:capturar` con las carpetas numeradas. Medir tamaño y tiempo con todos los
  capítulos; si pasa de 60 s o 30 MB, bajar la resolución de las capturas en el PDF.
- **Hecho con T1:** PDF con `paginas` + bloques; `guia:capturar` usa `carpetaRelativa`
  (`01-primeros-pasos`). Ver `.avance/T4.md`.
- [ ] **Pendiente tras T3:** medir tamaño y tiempo del PDF con todos los capítulos
  (límite: 60 s / 30 MB).

## T5. Versiones y producción

- [x] **Ya no hace falta (2026-12-18):** la guía pasó a ser un módulo interno del Sistema ICU
  (`packages/Guia-de-Usuario`) y viaja con su repositorio. Ver `Docs/Modulos-Internos/`.
- **Quién:** el usuario, con ayuda de un agente.
- **Qué:** subir el repositorio; etiquetar `v1.0.0`; cambiar el `composer.json` del
  Sistema ICU de `path` a repositorio privado con versión fija; token de solo lectura en
  el servidor; anotar en el `CHANGELOG.md` qué versión del sistema documenta cada versión
  del paquete.

## T6. Poner al día y regenerar la guía completa

- [x] **Skills:** `doc-icu-contenido` y `doc-icu-capturas`
- **Cerrada 2026-12-10.** Pendiente baja (T6-9): captura de la pestaña «Entregas y
  recepciones» de la ficha del equipo para la página 04/01.
- **Por qué:** desde la última regeneración (2026-11-24) el sistema cambió el menú (grupos
  nativos, URL sin prefijo de cluster), quitó Inventario, Cargos, Azure AD y unidades
  compartidas de su menú, y reemplazó «Asignar» por **Entrega → Recepción** en equipos y
  celulares.
- **Archivos:** todos los `docs/<nn>-<capitulo>/` existentes, la skill `doc-icu-capturas`
  (URL de ejemplo) y el método de cada capítulo en `GuiaDemoSeeder` del Sistema ICU.
- **Qué:** fase 0 entorno, fase 1 URL de las recetas, fase 2 texto por capítulo (el 03
  Inventario se elimina y el 04 y el 05 se reescriben), fase 3 datos ficticios, fase 4
  todas las capturas y fase 5 verificación. Las instrucciones detalladas, con una lista
  por capítulo, están en `.avance/T6-regenerar-guia.md` (carpeta local; en otra
  computadora, pedir el archivo al usuario).
- **Listo cuando:** ninguna receta usa URL viejas; cada capítulo describe la pantalla de
  hoy; todas las capturas son nuevas y fueron vistas una por una; los tests del paquete
  están en verde; hay un commit por capítulo y el revisor cerró sus observaciones.

---

## Lo que solo puede hacer el usuario

- Subir este repositorio a GitHub (las credenciales no están en el entorno de los agentes).
- Decidir el orden de los capítulos de T3 y cuáles entran en la primera versión.
- Revisar cada capítulo: los agentes describen lo que ven en pantalla, pero las reglas del
  negocio (qué se permite, a quién se avisa, qué hacer ante un caso raro) las conoce él.
- Aprobar dependencias nuevas, si alguna tarea las pide.
