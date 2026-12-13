---
name: navegacion-grupos-enum
description: "2026-12-03: menú lateral con grupos nativos (enum GrupoNavegacion), sin los 7 clusters ni componente propio; en prueba, respaldo en stash"
metadata:
  node_type: memory
  type: project
  originSessionId: d69ba94a-fbe0-4318-b65d-cd608c211e15
  modified: 2026-12-04T02:11:09.623Z
---

El 2026-12-03 el usuario eligió la opción B: los 7 clusters (Usuarios, Software, Accesos, Recursos, Equipos, Asignacion, Celulares) se eliminaron y el menú usa grupos nativos de Filament definidos en `app/Enums/GrupoNavegacion.php` (`->navigationGroups(GrupoNavegacion::paraPanel())` + `->breadcrumbs(hasNavigationHierarchy: true)`). También se borró el componente propio del sidebar (AdminSubNavegacion, x-sidebar.*, sidebar-subnav.css). Solo quedan los clusters Configuracion e Informes.

**Why:** quería código más limpio y un aspecto 100 % Filament; aceptó que cambien las URLs (pierden el prefijo del cluster).

**How to apply:**
- El usuario lo aprobó y pidió el commit (`c23800c`). La versión anterior, descartada, sigue en el stash «respaldo: sidebar con componente propio + clusters (antes de grupos nativos)».
- El icono del grupo es un closure: solo aparece con sidebar plegable; en modo clásico Filament lanza excepción si grupo e ítems tienen icono. Los resources conservan su icono (Shield lo usa en el formulario de roles, [[plugin-shield]]).
- Shield ubica permisos por grupo: «Menú lateral › Asignación» (antes «Equipos › Asignación»).
- Pendiente: skills de documentacion-sistema-icu y filament-apariencia usan URLs viejas `/admin/equipos/equipos`.
- 2026-12-13: el grupo «Usuarios» pasó a «Personal» (caso `GrupoNavegacion::Personal`), ver [[cambios-sistema-2026-12-13]].
