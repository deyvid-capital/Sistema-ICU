# 4. Exportación

## CSV

`App\Support\Informes\ExportadorInformeCsv` generaliza el exportador que ya funciona y está probado (`App\Support\Auditoria\ExportadorActividadCsv`):

| Regla | Detalle |
|---|---|
| Qué exporta | **Exactamente lo filtrado en pantalla** (misma consulta de la tabla, sin paginar) |
| Columnas | Las mismas `ColumnaDeInforme` de la tabla, con las mismas etiquetas |
| Formato | UTF-8 con **BOM** (Excel respeta acentos), separador `;`, fechas `dd/mm/aaaa`, hora de Bolivia (`app.display_timezone`) |
| Seguridad | `preventFormulaInjection` en todo texto libre; nunca contraseñas, secretos, IPs ni archivos |
| Envío | **Síncrono** (`streamDownload`), recorriendo con `lazy()` / `cursor()` para no cargar todo en memoria |
| Nombre del archivo | `informe-<nombre>-<aaaa-mm-dd-HHmm>.csv` |
| Sin datos | No descarga: aviso "No hay datos con estos filtros" (igual que el CSV de actividad) |
| Permiso | Solo con `Export:<Informe>` |

### Antes de descargar

El botón abre un modal corto:

> **Descargar CSV**
> Se descargarán **128 filas** con estos filtros: *Área = Finanzas · Estado = Activo*.
> [Descargar] [Cancelar]

## Excel (Matriz de perfiles)

Se reutiliza `ExportadorMatrizPerfilesXlsx::descargar()` sin cambios, ahora detrás de `Export:InformeMatrizPerfiles`.

## Auditoría de las descargas

Cada descarga queda en el *Registro de actividad* (dominio nuevo `DominioActividad::Informes`):

- Quién descargó, qué informe, qué filtros y cuántas filas.
- Evento `informe_descargado`.

Así también se audita a quien audita.

## PDF (hecho 2026-12-18)

- Botón **Descargar PDF** junto a «Descargar CSV» en todas las tablas (`TablaDeInforme::descargarPdfAction()`) y junto a «Descargar Excel» en la Matriz de perfiles.
- Mismo permiso `Export:<Página>` que el CSV, misma confirmación con filas y filtros, y misma auditoría (`formato` = `PDF`).
- `ExportadorInformePdf` toma las mismas `ColumnaDeInforme` y filas que el CSV y genera con `BrowsershotPdfFactory` (Chrome headless). Vista única `resources/views/PlantillasPdf/InformeTabla.blade.php`.
- `DisenoInformePdf` calcula el papel, la orientación, la letra y el ancho de cada columna según el contenido: carta vertical → carta horizontal → oficio horizontal, letra de 9 a 7 pt (6,5 pt si nada entra). Ninguna palabra corta se parte; números a la derecha, fechas centradas.
- Márgenes iguales en todos los informes (15 mm, 18 mm abajo), encabezado con logo, resumen (fecha, quién, filas, filtros), cabecera de tabla repetida en cada página y pie «Página X de Y».
- **Síncrono, sin cola** (decisión del usuario): solo espera quien descarga. Límite de **2.000 filas**; con más, aviso para filtrar o usar el CSV. Si algún informe tardara demasiado, pasar a cola como los formularios PDF.
