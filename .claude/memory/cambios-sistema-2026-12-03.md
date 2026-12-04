---
name: cambios-sistema-2026-12-03
description: "Bitácora 2026-12-03: menú lateral con grupos nativos de Filament (enum GrupoNavegacion), fuera los 7 clusters y el componente propio del sidebar; URLs sin prefijo de cluster"
metadata:
  node_type: memory
  type: project
  originSessionId: d69ba94a-fbe0-4318-b65d-cd608c211e15
  modified: 2026-12-04T02:31:24.907Z
---

Continúa [[cambios-sistema-2026-12-02]]. El push lo hace el usuario.

- **Menú lateral con grupos nativos** (`c23800c`): detalle y decisiones en [[navegacion-grupos-enum]].
  - Se probó primero un componente propio de sub-navegación (acordeón + flyout, pintado en ámbar). Al usuario no le gustó. Se rehízo con el marcado nativo y al final se descartó: nunca llegó a un commit.
  - El usuario eligió la opción B: los grupos se definen en `app/Enums/GrupoNavegacion.php`, cada resource usa `$navigationGroup` y se borraron los clusters Usuarios, Software, Accesos, Recursos, Equipos, Asignacion y Celulares. Siguen Configuracion e Informes.
  - Las URLs pierden el prefijo del cluster: `/admin/equipos/cargadors` pasa a `/admin/cargadors`; `asignacion-formularios` desaparece.
  - Breadcrumbs con `hasNavigationHierarchy`.
  - En Shield, Asignación queda en «Menú lateral › Asignación».
- Suite completa: 1079 pruebas en verde.
- Se dejó fuera del commit un cambio previo en `public/css/capitalsafi/filament-apariencia/apariencia.css` (barra de guardar del plugin de apariencia), que no es de este trabajo.
- El stash «respaldo: sidebar con componente propio + clusters» guarda la versión descartada por si se quiere volver.
- Pendientes:
  - Las skills de `documentacion-sistema-icu` (doc-icu-capturas) y de `filament-apariencia` (verificar.md) usan la URL vieja `/admin/equipos/equipos`.
  - El usuario puede pedir slugs más legibles (por ejemplo `cargadores` en lugar de `cargadors`).

**Why:** constancia para el otro equipo del usuario.

**How to apply:** tras `git pull`, correr `vendor/bin/sail composer dump-autoload`, `vendor/bin/sail artisan optimize:clear` y `vendor/bin/sail pnpm run build`. Los marcadores con URLs viejas dan 404.
