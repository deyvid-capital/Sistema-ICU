---
name: centro-de-informes
description: "2026-12-01 módulo de informes de solo lectura (riesgos/auditoría) llamado \"Centro de Informes\"; plan en Docs/Centro-de-Informes con lista de avance"
metadata:
  node_type: memory
  type: project
  originSessionId: 8f38e7e7-a589-4d3c-b4d8-9ef9909a6926
  modified: 2026-12-02T15:37:05.787Z
---

Módulo de informes de solo lectura para riesgos/auditoría. Plan y checklist de avance en `Docs/Centro-de-Informes/` (06-plan-de-implementacion.md se marca con [x]).

Decisiones del usuario (2026-12-01):
- Es un cluster en el panel admin. El usuario NO quería "Auditoría" ni "Riesgos" como nombre; se eligió **Centro de Informes** (`InformesCluster`, /admin/informes).
- El acceso es solo por permisos asignables en Roles y permisos: View: por página (Shield) y Export: por informe (custom_permissions).
- En seguridad, el auditor solo ve conteos: nunca IPs, navegadores ni correos.
- Los indicadores son los del doc 03 por ahora; se revisarán después.
- La acción "Matriz de perfiles" (dashboard, PestanaUsuarios) y "Lista usuarios" (UsersTable/UserExporter) salen de su lugar actual y se mudan al módulo.
- Las vistas deben ser muy entendibles para gente que no es de TI: "para qué sirve / qué hacer", sin vueltas.
- CSV ahora; PDF a futuro. → PDF hecho el 2026-12-18 (síncrono, sin cola, mismo permiso Export:); ver [[cambios-sistema-2026-12-18]].
- UserExporter se elimina y su consulta y columnas pasan a InformePersonal. El indicador "sin dos pasos" cuenta solo usuarios con Alta vigente.
- 2026-12-02: el usuario quitó a propósito los informes de Firma digital y Seguridad (y algunos indicadores). NO volver a agregarlos ni proponerlos al revisar; los docs ya reflejan el alcance reducido.
- NO crear roles ni asignar permisos a roles (ni a auditor): solo crear los permisos y que super_admin los reciba. El usuario arma los roles él mismo.

- 2026-12-02: implementado y revisado; borrados los indicadores sin uso; guía C12 hecha. Ver [[cambios-sistema-2026-12-02]].

**Why:** el área de riesgos/auditoría necesita revisar datos sin tocar nada.
**How to apply:** seguir los docs y actualizar el checklist al avanzar. Ver [[dashboard-widgets]] (volver a correr el seeder tras crear páginas o widgets) y [[matriz-perfiles-excel]].
