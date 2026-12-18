---
titulo: Descargar un informe
permiso:
  - Export:InformePersonal
  - Export:InformeAltasBajas
  - Export:InformeMatrizPerfiles
  - Export:InformeAccesos
  - Export:InformeSoftwareLicencias
  - Export:InformeEquipos
  - Export:InformeCelulares
resumen: Bajar en CSV o en PDF exactamente lo que ves en pantalla.
---

Cada informe se puede descargar en dos formatos. Los dos traen **exactamente lo que ves**: los mismos filtros, la misma búsqueda y el mismo orden, sin límite de páginas.

| Formato | Úsalo para |
|---|---|
| **CSV** | Trabajar los datos en Excel: ordenar, filtrar, sumar o cruzar con otras planillas. |
| **PDF** | Imprimir, adjuntar a un correo o archivar el informe tal como estaba ese día. |

## Descargar en CSV

1. Abre el informe y aplica los filtros que necesites.
2. Pulsa **Descargar CSV**.

   ![Botón Descargar CSV de un informe](img/descargar-01.webp)

3. Revisa el aviso: dice cuántas filas se van a descargar y con qué filtros.
4. Pulsa **Descargar**.

   ![Confirmación con el número de filas y los filtros](img/descargar-02.webp)

El archivo se llama `informe-<nombre>-<fecha y hora>.csv` y se abre directamente en Excel, con acentos y columnas separadas.

## Descargar en PDF

1. Abre el informe y aplica los filtros que necesites.
2. Pulsa **Descargar PDF**.

   ![Botón Descargar PDF de un informe](img/descargar-03.webp)

3. Revisa el aviso: dice cuántas filas tendrá el PDF y con qué filtros.
4. Pulsa **Descargar**. El PDF tarda unos segundos en prepararse; espera a que el navegador lo baje.

   ![Confirmación de la descarga en PDF](img/descargar-04.webp)

El archivo se llama `informe-<nombre>-<fecha y hora>.pdf` y lleva:

- **Encabezado** con el logo, el nombre del informe y el de la pestaña.
- **Resumen**: fecha y hora en que se generó, quién lo generó, cuántas filas tiene y qué filtros se aplicaron.
- **La tabla**, con los títulos de las columnas repetidos en cada página.
- **Pie de página** con el nombre del informe y «Página X de Y».

No hace falta elegir el tamaño de hoja: el sistema lo ajusta solo para que **entren todas las columnas**. Un informe con pocas columnas sale en hoja carta vertical; uno con muchas, en carta u oficio horizontal y con la letra un poco más chica. Los márgenes, colores y letra son los mismos en todos los informes.

> [!NOTA]
> El PDF admite hasta **2.000 filas**. Si el informe tiene más, verás el aviso **Demasiadas filas para un PDF**: aplica algún filtro (por ejemplo, un área o un rango de fechas) o descarga el CSV.

> [!NOTA]
> En los informes con pestañas se descarga solo la pestaña que estás viendo.

> [!REGLA]
> Cada descarga, en CSV o en PDF, queda registrada: quién la hizo, qué informe, en qué formato, con qué filtros y cuántas filas.

> [!REGLA]
> Los botones **Descargar CSV** y **Descargar PDF** solo aparecen si tu rol tiene permiso para descargar ese informe. Si no hay datos con los filtros elegidos, no se descarga nada y verás el aviso **No hay datos con estos filtros**.
