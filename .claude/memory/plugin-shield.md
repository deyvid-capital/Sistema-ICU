---
name: plugin-shield
description: Fork capitalsafi/filament-shield (2026-12-02): permisos agrupados por ubicación, grupos en custom_permissions, HasFastPermissionChecks; estado y reglas
metadata:
  type: project
---

Fork de bezhansalleh/filament-shield 4.3.1 hoy módulo interno `packages/Roles-y-Permisos` (desde 2026-12-18, ver [[modulos-internos]]; antes `packages/capitalsafi/filament-shield`). El 2026-12-03 el usuario lo subió a `origin` = github.com/deyvid-capital/filament-shield como un solo «Initial commit» (`e342fb7`), sin el historial ni el remoto `upstream` del original: para traer correcciones, agregar el remoto otra vez (`skills/sincronizar-upstream.md`, base `4.3.1`). App conectada en `ad7c2ab`. Namespace `CapitalSafi\Shield`, mismas clases que el original, PHP ^8.4. (El repositorio `path` + `@dev` quedó atrás.) Documentación y tablero en `.agente/` y `.avance/` del paquete (PLAN-001, T0–T4 por revisar, T5 capturas, T6 tests Pest→PHPUnit hecha en la migración, T7 renombrar permisos = fase 2).

Pedido del usuario (2026-12-02): 1) vista de roles ordenada según dónde ve el usuario cada cosa (menú lateral › grupo › cluster, menú de usuario, otras pantallas); 2a) agrupar permisos personalizados (lo más importante); 2b) renombrar permisos guardados, después; y rapidez al cargar permisos al entrar.

Decisiones: la ubicación sale de metadatos estáticos (no de lo que ve quien edita); el menú de usuario se detecta comparando URLs; `entityParents()` para pantallas ocultas (PDF de equipo/celular → entregas); `custom_permissions` admite grupos `['description','entity','permissions']` (entity puede ser recurso, página o cluster) sin cambiar los nombres guardados. `HasFastPermissionChecks` reemplazó a `MemoizesPermissionChecks` de la app (ver [[permisos-memorizados-en-user]]). Guardado de roles con lista blanca (el original aceptaba claves inyectadas).

**Why:** la app tenía su propio RoleResource/PermissionMatrix heredando internals de Shield; el usuario quiso un fork reutilizable con las mismas reglas que [[plugin-breezy]].

**How to apply:** cambios del plugin en el paquete, no en la app; tests PHPUnit en `tests/CapitalSafi/`, `tests/Feature` y `tests/Plugin` (`--testsuite=RolesPermisos`) con el fixture `SafiPanel`; correr la skill `.agente/skills/verificar.md`. En tests del paquete, un panel nuevo hay que registrarlo en `getPackageProviders` (registrarlo tarde no lo agrega) y vaciar `translator->setLoaded([])`. Acciones en `afterHeader`: la clave del `Actions` es absoluta (`shield-grouped-permissions.shield-section-x.…`).
