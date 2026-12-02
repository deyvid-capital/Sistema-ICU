---
titulo: Descargar un informe
permiso:
  - Export:InformePersonal
  - Export:InformeAltasBajas
  - Export:InformeAccesos
  - Export:InformeSoftwareLicencias
  - Export:InformeEquipos
  - Export:InformeCelulares
resumen: Bajar en CSV exactamente lo que ves en pantalla.
---

La descarga trae **exactamente lo que ves**: los mismos filtros, la misma búsqueda y el mismo orden, sin límite de páginas.

1. Abre el informe y aplica los filtros que necesites.
2. Pulsa **Descargar CSV**.

   ![Botón Descargar CSV de un informe](img/descargar-01.webp)

3. Revisa el aviso: dice cuántas filas se van a descargar y con qué filtros.
4. Pulsa **Descargar**.

   ![Confirmación con el número de filas y los filtros](img/descargar-02.webp)

El archivo se llama `informe-<nombre>-<fecha y hora>.csv` y se abre directamente en Excel, con acentos y columnas separadas.

> [!NOTA]
> En los informes con pestañas se descarga solo la pestaña que estás viendo.

> [!REGLA]
> Cada descarga queda registrada: quién la hizo, qué informe, con qué filtros y cuántas filas.

> [!REGLA]
> El botón **Descargar CSV** solo aparece si tu rol tiene permiso para descargar ese informe. Si no hay datos con los filtros elegidos, no se descarga nada y verás el aviso **No hay datos con estos filtros**.
