---
name: permisos-memorizados-en-user
description: User usa HasFastPermissionChecks del fork Shield (2 consultas por request); reglas anti-escalada al modificarlo
metadata:
  type: project
---

Desde 2026-12-02, `App\Models\User` usa `CapitalSafi\Shield\Concerns\HasFastPermissionChecks` (sobrescribe `hasPermissionTo` con `insteadof HasRoles`; el original queda como `spatieHasPermissionTo`). Lee todos los permisos del usuario en 2 consultas (`PermissionSnapshot`) y luego responde con búsqueda en arreglo. Reemplazó a `MemoizesPermissionChecks` de la app (2026-10-19), que memorizaba por permiso pero seguía cargando el catálogo de Spatie. Medido con 504 permisos: antes ≈12 ms + ≈0,35 ms por permiso distinto; después ≈4 ms en total.

**Why:** el usuario preguntó explícitamente por riesgo de escalada de privilegios; se diseñó para no tenerlo. En 2026-12-02 pidió además rapidez al cargar permisos al entrar.

**How to apply:** nunca mover los permisos leídos a estado estático/global por usuario (fuga entre usuarios en workers/Octane); `PermissionSnapshot::$generation` es solo un contador. La invalidación depende de `unsetRelation/setRelation('roles'|'permissions')` y del listener `KeyForgotten` del service provider del fork. Debe responder igual que Spatie (incluida `PermissionDoesNotExist`); equipos, comodines, IDs/UUID y objetos Permission van a Spatie. No activar `define_via_gate` de Shield como atajo: salta las policies. Tests: `tests/Feature/Models/UserPermissionMemoizationTest.php` (app) y `tests/CapitalSafi/FastPermissionChecksTest.php` (paquete).

Relacionado: [[plugin-shield]], [[control-acceso-seguridad-usuarios]], [[trampas-tests-y-listeners]]
