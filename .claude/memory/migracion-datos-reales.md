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

**Paso 2, software** (`MigracionSoftwareSeeder`, 2026-12-16): categorías, software y software de usuarios.
- `categorias_software.csv` ya usa los códigos de `CategoriasSoftware`, corregidos por el usuario con mis instrucciones. Mensajería se quitó y Teams va en `microsoft`. Las categorías se buscan por `codigo` y el id del CSV se traduce al de la base. `CategoriaSoftwareSeeder` corre después y completa vpn, scanner y otro.
- El usuario juntó los 9 FortiClient por área en uno solo, el antivirus (id 16). Los dos FortiClient se renombraron «FortiClient VPN» (1) y «FortiClient EMS» (16), porque `SoftwareForm` exige nombre único.
- Se conservan los ids del software. Resultado: 10 categorías, 29 programas y 606 asignaciones a 39 personas.
- `software_cargos` y `software_excepciones` quedan vacías por ahora (decisión del usuario).
- nquiroga: el usuario agregó un Alta el 12/10/2026, así que quedan 40 personas de alta y 25 de baja (136 movimientos).

**Paso 3, accesos** (`MigracionAccesosSeeder`, 2026-12-16): sistemas con niveles, SharePoint, Wi-Fi, virtuales/VPN, unidades compartidas, Azure AD y DAZA (`acceso_daza.csv`, agregado por el usuario).
- `accesos_sistemas.csv` trae una fila por nivel. Las filas de la misma persona y el mismo sistema se juntan en un acceso, y `acceso_sistema_nivel.csv` asigna los niveles. Resultado: 184 accesos y 192 niveles; vladimir tiene 10 roles en el Tenant.
- Los niveles salen de `niveles_acceso.csv`, buscados por nombre. `NivelAccesoSeeder` salió de `DatabaseSeeder` (la clase sigue).
- **VPN sin máquina virtual** (decisión del usuario): `virtual_id` es nullable en la migración raíz y el formulario exige al menos una de las dos (`requiredWithout`). Una regla propia (`reglaSinRepetir`) impide repetir la combinación persona + VM + VPN. Hay 29 accesos solo VPN.
- Corregí en los CSV, a pedido del usuario: Wi-Fi «Usuarios estandar» → «Usuario Estándar», Azure «Local/Nube» → «Local / Nube» y el nivel «Usuario Estandar» → «Usuario Estándar».
- Agregué a `Usuarios.csv` «Pagina Web» (web@capitalsafi.com, Marketing, sin cargo con «-», sin carnet ni teléfono), pedido del usuario. Ahora son 79 usuarios.
- 12 cuentas de Azure sin iniciales: se importan vacías y el usuario las completa después. Los FortiTokens los carga el usuario a mano.
- **Pendiente:** el nivel de DAZA en el CSV es «Usuario», que no está entre las opciones del formulario (Usuario Estándar, Administrador…). Al editar, el campo aparece vacío.
- Trait común `Concerns\MigraDatosReales`: carpeta data-originales, `booleano`, `catalogoConIds` (upsert con ids del CSV y secuencia), `usuarioDe` y `reportarAvisos`.

**Trampas:**
- `ReadsCsvData` no quitaba el BOM: `/^\xEF\xBB\xBF/u` con `/u` no coincide con esos bytes. Ahora usa `"\u{FEFF}"`. `carpetaCsv()` se sobrescribe para leer `data-originales`.
- Los accesos de las personas de baja deben importarse inactivos: la migración no procesa las Bajas.

**Siguientes pasos:** equipos y sus catálogos, cargadores, asignaciones, entregas y recepciones.

**How to apply:** cada paso es un seeder `Migracion*Seeder` que lee data-originales, es idempotente, valida con las reglas del sistema y reporta lo que omite. Va encadenado en `DatabaseSeeder`, con un test que corre sobre el CSV real.
