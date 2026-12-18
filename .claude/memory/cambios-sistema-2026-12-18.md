---
name: cambios-sistema-2026-12-18
description: "Bitácora 2026-12-18: descarga en PDF en el Centro de Informes (síncrona, hoja y letra automáticas, hasta 2.000 filas); guía C12 y docs al día"
metadata:
  node_type: memory
  type: project
  originSessionId: 21ef8cd6-3646-460d-93a4-3d4d3172f902
  modified: 2026-12-18T19:41:47.686Z
---

Continúa [[cambios-sistema-2026-12-13]]. Trabajo en el equipo de casa (usuario `alber`).

- **Descargar PDF en el Centro de Informes** ([[centro-de-informes]]):
  - El botón está en todas las tablas (`TablaDeInforme::descargarPdfAction()`), junto a «Descargar CSV». En la Matriz de perfiles va junto a «Descargar Excel» y respeta la búsqueda; el Excel trae siempre todos los cargos.
  - Usa el mismo permiso `Export:<Página>` que el CSV, la misma confirmación con filas y filtros y la misma auditoría (formato `PDF`). No se creó un permiso nuevo.
  - `App\Support\Informes\ExportadorInformePdf` reutiliza las mismas `ColumnaDeInforme` y filas que el CSV. La vista es única: `PlantillasPdf/InformeTabla.blade.php`.
  - `DisenoInformePdf` mide el ancho del texto en em por tipo de carácter (las mayúsculas cuentan más). Elige carta vertical, luego carta horizontal y luego oficio horizontal, con letra de 9 a 7 pt (6,5 pt si nada entra). Ninguna palabra de hasta 14 em se parte. Los números van a la derecha y las fechas al centro.
  - Márgenes de 15 mm (18 mm abajo). Azul `#003366` en la cabecera de la tabla, que se repite en cada página. Pie con «Página X de Y» (`footerHtml` de Browsershot).
  - `BrowsershotPdfFactory::fromView()` acepta un tercer parámetro opcional `Closure(Browsershot)` para cambiar papel, orientación, márgenes y pie. Los formularios no cambian.
  - **Sin cola, por decisión del usuario:** es síncrono y solo espera quien descarga. Límite `ExportadorInformePdf::MAXIMO_DE_FILAS = 2000`; con más filas aparece el aviso «Demasiadas filas para un PDF». Si algún informe tarda más de unos 10 s, pasarlo a un Job como los formularios PDF.
- **Pruebas:** `tests/Feature/Informes/DescargaPdfInformesTest.php` y `tests/Unit/Pdf/DisenoInformePdfTest.php`. Los informes (64), los PDF (36) y la suite Documentacion (44) están en verde. La suite completa no se corrió.
- **Guía:** commit `de5e827` del paquete (ya subido; desde ese mismo día el historial está en el repo del sistema). Incluye la página «Descargar un informe» con su sección PDF, la Matriz con el botón PDF, las capturas nuevas `descargar-03`/`04` y el capítulo 12 regenerado.
- **Docs:** `Docs/Centro-de-Informes` dejó de tratar el PDF como «fase futura». La fase 6 está marcada como hecha.
- Revisar un PDF sin `pdftoppm`: hacer una captura del HTML con Browsershot, `windowSize` al ancho útil, y leer el PNG.

**Why:** constancia para el otro equipo del usuario.

**How to apply:** tras el `git pull`, correr `vendor/bin/sail artisan view:clear`. No hace falta migrar ni crear permisos.
