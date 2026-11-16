# OBS-009: Imágenes guardadas tal cual y favicon SVG sin sanear

- **Fecha:** 2026-11-15 · **Autor:** Claude Code · **Prioridad:** alta · **Estado:** resuelta (2026-11-15). Ver la corrección en REV-P2-T1…T4.

## Qué pasa

- `config/apariencia.php` acepta `image/svg+xml` para el favicon.
- El editor guarda el archivo **tal como se subió**: `FileUpload->image()` solo comprueba el MIME.
- Lo mismo ocurre con las imágenes de fondo.

## Riesgo

- **SVG:** puede contener `<script>`. Si alguien abre `/storage/apariencia/marca/favicon-xxx.svg` directamente, el script se ejecuta en el dominio del sistema (XSS almacenado).
- **Raster:** un PNG o JPEG puede llevar contenido añadido (PHP, HTML) o metadatos (EXIF con GPS y autor). Además, sin límite de dimensiones, una imagen pequeña en bytes pero enorme en píxeles puede agotar la memoria al procesarla.

## Lo que lo atenúa hoy

Solo un `super_admin` puede subir archivos (`canCustomize`). Eso reduce el riesgo, pero no lo elimina: una cuenta comprometida basta.

## Arreglo

PLAN-002 T1 (`StudioImageProcessor`):
- se verifica el contenido real del archivo;
- se limitan las dimensiones antes de cargar la imagen;
- se recodifica a WebP o PNG;
- el nombre lo genera el servidor;
- no se acepta SVG (D6).

Hasta entonces, no subir favicons SVG.

## Seguimiento (2026-11-15, revisión de PLAN-002)

- Se fusiona aquí `OBS-009-seguridad-imagenes.md` (Auto), que estaba duplicada.
- **Verificado en vivo:**
  - un PNG con código PHP añadido se recodifica y la salida no contiene `<?php`;
  - un SVG renombrado a `.png` no llega al disco;
  - ya no se aceptan SVG ni ICO.
- **Pendiente:**
  - subida inválida que borra la imagen válida sin avisar (obs. 3);
  - archivo dañado que da error 500 (obs. 6);
  - icono táctil sin guardar (obs. 2).
