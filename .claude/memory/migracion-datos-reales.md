---
name: migracion-datos-reales
description: "Migración de datos reales por pasos desde database/data-originales (desde 2026-12-15): decisiones del usuario, estado de cada paso y trampas"
metadata:
  type: project
---

El usuario migra los datos reales **paso a paso con seeders**, solo desde `database/data-originales/`. `database/data` ya no se usa, salvo `microsoft-sku-nombres.php`, que lo usa `MapaNombresLicencia`. Los seeders viejos (`CatalogoPersonalSeeder`, `EquiposSeeder`, `InventarioAccesosSeeder`) salieron de `DatabaseSeeder`. El usuario acepta `migrate:fresh --seed`: los datos de dev son de prueba.

**Paso 1, personal** (`MigracionPersonalSeeder`, 2026-12-15): áreas, cargos, usuarios y movimientos.
- Cargo único **por área**: `unique(['area_id', 'cargo'])` en la migración raíz `2026_07_06_100000`. El CSV repite «Consultor» y «Consultor Externo» en áreas distintas. La regla `NombreUnicoSinMayusculas` acepta `$dentroDe`; la usan `UserForm` (área tomada de `$livewire->data`) y `CargosRelationManager`.
- El área 12 «Comite de Auditoria» se une a la 11 (`AREAS_UNIFICADAS`). El cargo 36 «Consultor» queda sin área.
- `Usuarios.csv` ya no trae `name` (el usuario la quitó): se arma con nombres + apellidos.
- Ids de áreas y cargos conservados; después se ajusta la secuencia de PostgreSQL.
- Movimientos: fecha yyyy-mm-dd (el usuario convirtió los CSV el 2026-12-16). El mismo día va primero la Baja y después el Alta, porque así viene un cambio de cargo. Lo que no cumple las reglas B2–B5 se omite y se reporta.
- El Alta ficticia de fecha desconocida se descartó: el usuario quitó del CSV las Bajas sueltas de danielvmoncada y mridolfi.
- Corre sin eventos (`WithoutModelEvents`): una Baja no da de baja accesos ni avisa a los admins.
- Resultado al 2026-12-16: 13 áreas, 59 cargos, 78 usuarios y 135 movimientos; 39 personas de alta, 26 de baja y 13 sin movimientos.
- El usuario corrigió en el CSV los movimientos de deyvid y jsardan.
- Quedan en `nombres`/`apellidos` posibles errores de tipeo: Fernandon (L41), Ampuero Ledezma contra Amusquivar Monrroy en `name` (L48), Bustamente y Meneces.

**Trampas:**
- `ReadsCsvData` no quitaba el BOM: `/^\xEF\xBB\xBF/u` con `/u` no coincide con esos bytes. Ahora usa `"\u{FEFF}"`. `carpetaCsv()` se sobrescribe para leer `data-originales`.
- Los accesos de las personas de baja deben importarse inactivos: la migración no procesa las Bajas.

**Siguientes pasos:** equipos (ya está `Equipos.csv` y sus catálogos en data-originales), accesos, software, asignaciones, entregas y recepciones.

**How to apply:** cada paso es un seeder `Migracion*Seeder` que lee data-originales, es idempotente, valida con las reglas del sistema y reporta lo que omite. Va encadenado en `DatabaseSeeder`, con un test que corre sobre el CSV real.
