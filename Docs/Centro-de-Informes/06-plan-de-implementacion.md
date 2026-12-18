# 6. Plan de implementación

Cada fase se puede entregar y probar por separado. Las pruebas siguen la convención actual: PHPUnit, `tests/Feature/Informes/...`, métodos `test_snake_case`, factories. Marcar `[x]` al terminar cada tarea.

## Fase 0: Preparación

- [x] Decisiones tomadas ([ver documento 7](07-decisiones-pendientes.md)).
- [x] Plan redactado en `Docs/Centro-de-Informes/`.
- [ ] Revisar textos de pantalla ([documento 5](05-experiencia-de-usuario.md)) con el área.

## Fase 1: Base del módulo

- [x] `InformesCluster` registrado en `AdminPanelProvider`.
- [x] Trait `EsPaginaDeInforme` (tabla sin acciones de escritura, cabecera explicativa, botón Descargar).
- [x] `ColumnaDeInforme` (una definición → columna de tabla + columna CSV).
- [x] `ExportadorInformeCsv` (a partir de `ExportadorActividadCsv`).
- [x] Vista `cabecera-informe.blade.php`.
- [x] Permisos `Export:*` en `custom_permissions` con etiquetas en español.
- [x] `DominioActividad::Informes` + evento `informe_descargado` (auditoría de descargas).
- [x] Re-correr `RolesPermissionsSeeder` para que super_admin reciba los permisos nuevos. **No** tocar `$roles` ni `$permisosPorRol` (los roles los arma el administrador).
- [x] **Pruebas:** acceso con y sin permiso (403), botón Descargar solo con `Export:`, CSV con BOM y `;`, CSV respeta filtros, sin datos no descarga, descarga queda auditada.

## Fase 2: Mudanza de acciones existentes

- [x] `InformePersonal` (reemplaza **Lista usuarios**): reutiliza la consulta y las columnas de `UserExporter` (Alta vigente, `with(area, cargo)`, orden por apellidos/nombres, `preventFormulaInjection` en celular). Con el filtro ★ Activo da la misma lista.
- [x] `InformeMatrizPerfiles` (reemplaza **Matriz de perfiles**): vista previa + Descargar Excel.
- [x] Retirar `matrizDePerfilesAction()` de `app/Filament/Widgets/UsuariosPanel/PestanaUsuarios.php`.
- [x] Retirar `ExportAction` *Lista usuarios* de `app/Filament/Resources/Users/Tables/UsersTable.php`.
- [x] Eliminar `app/Filament/Exports/UserExporter.php` una vez que `InformePersonal` lo reemplace (decidido 2026-12-01).
- [x] **Pruebas:** adaptar `tests/Feature/Filament/UserExporterTest.php` y `tests/Feature/Filament/MatrizPerfilesTest.php` a las nuevas páginas (no borrar sin aprobación); verificar que las acciones ya no aparecen en el dashboard ni en la tabla de usuarios.

## Fase 3: Resto de informes

- [x] `InformeAltasBajas`.
- [x] `InformeAccesos` (pestañas por tipo + atajo "personas de baja con acceso activo").
- [x] `InformeSoftwareLicencias` (pestañas).
- [x] `InformeEquipos`.
- [x] `InformeCelulares`.
- [x] **Pruebas por informe:** muestra los registros correctos según filtros, sin acciones de escritura, CSV con las columnas esperadas. 

## Fase 4: Panel de control

- [x] `IndicadoresDeControl` (un método por indicador).
- [x] `PanelDeControl` con tarjetas de semáforo y botón *Ver casos* que abre el informe filtrado.
- [x] Gráficos: altas y bajas, eventos de seguridad, accesos por área, equipos por estado.
- [x] Resumen general.
- [x] Re-correr `RolesPermissionsSeeder` por los widgets nuevos.
- [x] **Pruebas por indicador:** caso positivo, negativo y borde (reingreso = activo; acceso inactivo no cuenta; registro eliminado no cuenta). *Ver casos* lleva al filtro correcto.

## Fase 5: Cierre

- [x] `vendor/bin/sail bin pint --dirty --format agent`.
- [ ] Suite completa en verde.
- [ ] Prueba con una persona del área (ver [documento 5](05-experiencia-de-usuario.md#revisión)).
- [x] Sección en la Guía de usuario (hoy módulo `packages/Guia-de-Usuario`, capítulo C12, commit `895227f` del paquete).

## Fase 6: PDF (2026-12-18)

- [x] Vista PDF única para todos los informes con `BrowsershotPdfFactory` y diseño automático (`DisenoInformePdf`).
- [x] Sin cola: descarga síncrona con límite de 2.000 filas (decisión del usuario).
- [x] Permiso: el mismo `Export:<Página>` del CSV.
- [x] Pruebas: `DescargaPdfInformesTest` y `DisenoInformePdfTest`; guía C12 actualizada (commit `de5e827` del paquete).
