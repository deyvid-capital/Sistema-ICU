# 7. Decisiones y pendientes

## Decisiones tomadas (2026-12-01)

| # | Tema | Decisión |
|---|---|---|
| 1 | Ubicación | Cluster en el panel admin, no panel aparte |
| 2 | Nombre | **Centro de Informes**, nombre general que no se limita a riesgos o auditoría |
| 3 | Indicadores | Los del [documento 3](03-panel-e-indicadores.md) por ahora; se revisan después |
| 4 | Acceso | Solo por permisos asignables en *Roles y permisos* (ver y descargar por separado) |
| 5 | Seguridad | Solo conteos; nunca IPs, navegadores ni correos |
| 6 | Mudanzas | *Matriz de perfiles* (dashboard) y *Lista usuarios* (tabla de usuarios) pasan al Centro de Informes |
| 7 | Experiencia | Pantallas con "para qué sirve / qué hacer", lenguaje simple, sin vueltas |
| 8 | Formato | CSV y PDF (PDF desde 2026-12-18: síncrono, mismo permiso `Export:`, hasta 2.000 filas) |
| 9 | `UserExporter` | Se elimina; su consulta y columnas se reutilizan en `InformePersonal` |
| 10 | Indicador 5 (sin dos pasos) | Cuenta **solo usuarios con Alta vigente** |
| 11 | Roles | **No se crean ni se asignan roles.** Solo se crean los permisos y super_admin los recibe; el administrador arma los roles desde el panel |

## Pendientes por decidir

- [x] PDF: el mismo `Export:` (2026-12-18).
- [ ] ¿Se agregan o quitan indicadores después de la primera prueba con el área?

## Riesgos

| Riesgo | Mitigación |
|---|---|
| Un informe muestra datos que un rol no debería ver | Permiso por informe + revisión de columnas sensibles en las pruebas |
| Consultas lentas con muchos datos | Conteos en la base, `cursor()` al exportar, índices si hace falta |
| La tabla y el CSV se desfasan | Una sola definición de columnas (`ColumnaDeInforme`) |
| Se pierde la *Lista usuarios* o la *Matriz* al mudarlas | La Fase 2 primero crea el informe y prueba que da lo mismo; recién después retira la acción vieja |
| Widgets del panel aparecen en el dashboard principal | Viven en el cluster, fuera de `app/Filament/Widgets` |
| super_admin no ve las páginas nuevas | Re-correr `RolesPermissionsSeeder` tras cada fase con páginas o widgets |
