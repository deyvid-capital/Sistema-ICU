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

## PDF (fase futura)

Preparado desde el diseño, se implementa después:

- Vista blade por informe en `resources/views/pdf/informes/`, con las mismas `ColumnaDeInforme`.
- Generación con `BrowsershotPdfFactory` (ya existe), formato horizontal para tablas anchas.
- Encabezado con logo, nombre del informe, filtros aplicados, fecha y hora, y quién lo generó.
- Informes grandes por **cola** (como los PDF de equipos) con aviso en la campana al terminar.
- Permiso propio o el mismo `Export:` (decidir en su momento).
