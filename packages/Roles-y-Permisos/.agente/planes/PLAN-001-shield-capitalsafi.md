# PLAN-001: Shield de Capital SAFI (permisos agrupados y rápidos)

- **Estado:** en curso. T0–T4 hechas por Claude Code el 2026-12-02 (por revisar).
- **Pedido por:** Vladimir · **Revisor:** Vladimir (o Cursor con esta especificación).
- **Tablero:** `../../.avance/AVANCE.md`.
- **Lectura previa:** `../ESPECIFICACION.md` y `../INVENTARIO-ICU.md`.

## Objetivo

1. Formulario de roles **ordenado y entendible**: cada permiso se ve en el lugar donde
   el usuario encuentra la pantalla (menú lateral › grupo › cluster, menú de usuario,
   otras pantallas), en el orden del menú.
2. **Grupos** de permisos personalizados, con descripción y entidad.
3. **Rapidez**: consultar permisos en cada request sin cargar el catálogo de Spatie.
4. Llevar al plugin lo que el ICU tenía propio (inventario) y dejar la app sin copias.
5. (Fase 2) Renombrar los permisos guardados.

## Decisiones (Claude Code, 2026-12-02, con el «hazlo» de Vladimir; revisables)

| # | Decisión | Por qué |
|---|---|---|
| D1 | Paquete `capitalsafi/filament-shield`, namespace `CapitalSafi\Shield\`, nombres de clase estables | Igual que Breezy; API familiar. |
| D2 | ID `filament-shield`, mismo config y traducciones | La app no migra nada de configuración. |
| D3 | Los nombres de permiso guardados no cambian | Agrupar es solo presentación; sin migración de datos. El renombrado es la fase 2. |
| D4 | API en inglés, textos y docs en español | Como Breezy y Apariencia. |
| D5 | Tests nuevos en **PHPUnit** (`tests/CapitalSafi/`). Los del núcleo siguen en Pest por ahora | Convertirlos es mecánico y grande: tarea T6 aparte. |
| D6 | **No** sincronizar con el Shield original | Producto propio del ICU; se mejora aquí. |
| D7 | Repo privado `deyvid-capital/filament-shield` | Como Breezy y Apariencia. |
| D8 | PHP `^8.4` | Constantes tipadas; los sistemas de la organización usan 8.5. |

## Tareas

| T | Qué | Archivos | Aceptación |
|---|---|---|---|
| T0 | Clon, remotos, `.agente/`, `.avance/` | — | Pest del original verde. |
| T1 | Identidad | `composer.json`, namespace en todo, `README.md`, sin `.github/` | 196/13 igual que antes. |
| T2 | Vista agrupada y grupos de permisos | ver ESPECIFICACION «Lo propio» | `tests/CapitalSafi/PermissionGroupsTest.php`. |
| T3 | Consultas rápidas | `HasFastPermissionChecks`, `PermissionSnapshot`, service provider | `tests/CapitalSafi/FastPermissionChecksTest.php`; mismas respuestas que Spatie. |
| T4 | Conectar el ICU | ver INVENTARIO | Tests de roles/permisos de la app verdes; suite completa sin regresiones. |
| T5 | Capturas claro/oscuro del formulario y revisión visual | — | Capturas en `.avance/`. Comprobar el contador Alpine al marcar. |
| T6 | Convertir los tests Pest del original a PHPUnit | `tests/Feature`, `tests/Plugin` | **Hecha 2026-12-18** al pasar a módulo interno: 149 casos convertidos; tenancy, setup, seeder y enforcePolicies quitados (el ICU no los usa). |
| T7 | (Fase 2) Renombrar permisos guardados | comando `shield:rename-permission` | Renombra en BD sin perder asignaciones y lista los archivos que usan el nombre viejo. |
| T8 | Revisión final, README, tag `v1.0.0`, `origin` | — | Vladimir. |
