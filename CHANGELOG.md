# Cambios

## Sin publicar

- Base importada desde el Sistema ICU: panel `/guia`, lector de contenido con permisos,
  capturas automáticas con datos ficticios, PDF según permisos, capítulos *Primeros pasos*
  y *Equipos*.
- La edición desde el navegador no se incluye en esta versión.
- Tras actualizar el paquete en un servidor con colas, reiniciar workers
  (`php artisan queue:restart`): `Guia` memoriza capítulos en el proceso del worker.
