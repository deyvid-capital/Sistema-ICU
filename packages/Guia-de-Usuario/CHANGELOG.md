# Cambios

## Sin publicar

- **Módulo interno (2026-12-18):** la guía deja de ser un paquete Composer con repositorio
  propio y pasa a `packages/Guia-de-Usuario/` del Sistema ICU, con su historial. Sin
  `composer.json` propio: el sistema carga el namespace y registra los providers.
- Base importada desde el Sistema ICU: panel `/guia`, lector de contenido con permisos,
  capturas automáticas con datos ficticios, PDF según permisos, capítulos *Primeros pasos*
  y *Equipos*.
- La edición desde el navegador no se incluye en esta versión.
- Tras actualizar el paquete en un servidor con colas, reiniciar workers
  (`php artisan queue:restart`): `Guia` memoriza capítulos en el proceso del worker.
- Menú lateral propio (componente `menu`): mismo patrón para todos los capítulos (grupo →
  capítulo con icono → páginas) y plegable en los dos niveles. Tras actualizar, compilar
  los estilos del sistema (`pnpm run build`).
- Capítulos de contenido: Inventario, Asignación de equipos, Celulares, Usuarios (con
  «Reasignar todo») y Accesos; Recibos de equipos; páginas de eliminar y restaurar.
- Reloj fijo en el servidor de capturas (`demo.fecha` en la configuración) y arreglo del
  bloqueo de `guia:capturar` en corridas largas.
- Todas las capturas con el tema actual del sistema.
- Capítulo *Centro de Informes* (informes de solo lectura, panel de control y descarga
  en CSV). La prueba de permisos acepta también los de páginas (`View:<Página>`) y los
  personalizados de Shield.
- Capítulo *Personal* (antes *Usuarios*): el menú pasa a **Personal › …**; el correo es
  opcional; la contraseña sale del formulario y se asigna en **Seguridad** (página nueva
  *Asignar o cambiar la contraseña*); el alta y la baja se registran solo en
  **Movimientos**; columna oculta **Rol** en el listado.
- Centro de Informes: descarga en **PDF** (página *Descargar un informe* con su sección,
  capturas nuevas y la Matriz de perfiles con el botón PDF).
