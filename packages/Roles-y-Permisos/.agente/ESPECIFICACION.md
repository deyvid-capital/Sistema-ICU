# Especificación — capitalsafi/filament-shield

## Qué es

Plugin de roles y permisos (spatie/laravel-permission) para paneles Filament de
**Capital SAFI** / Sistema ICU. Gestiona permisos de recursos, páginas y widgets,
policies y el recurso «Roles».

Derivado de `bezhansalleh/filament-shield` 4.3.1 (MIT). **Ya no se mantiene como
fork sincronizado**: este repo evoluciona solo para el Sistema ICU.

**Por qué existe** (pedido de Vladimir, 2026-12-02):

1. **Vista de roles ordenada y entendible.** El Shield genérico muestra pestañas
   (Recursos / Páginas / Widgets / Personalizados) con ~50 secciones sin orden. Aquí
   los permisos se agrupan **según dónde los ve el usuario**: menú lateral, grupo,
   cluster, menú de usuario y otras pantallas, en el mismo orden que el menú.
2. **Permisos personalizados agrupados.** En el config se declaran grupos con
   descripción y la entidad (recurso, página o cluster) a la que pertenecen.
3. **Rapidez al consultar permisos** en cada request (sobre todo al entrar al sistema).
4. (Después, no es prioridad) Poder cambiar los nombres de permiso que se guardan.

## Dónde vive

- Módulo interno: `packages/Roles-y-Permisos/` dentro del repo del Sistema ICU (desde
  2026-12-18; antes paquete con git propio en `packages/capitalsafi/filament-shield/`).
  - Remoto `origin` = `https://github.com/deyvid-capital/filament-shield.git`.
  - Rama de trabajo: `main`.
  - `/packages/` está en el `.gitignore` del Sistema ICU.
- App de referencia: `/proyectos/Sistema-ICU` (Laravel 13, Filament 5, PHP 8.5,
  PostgreSQL, usuarios con UUID, Spatie Permission 8, Sail). ~504 permisos, 4 roles.

## Identidad (decisiones D1–D8, ver PLAN-001)

| | Valor |
|---|---|
| Paquete | `capitalsafi/filament-shield` (`@dev` por repositorio `path`) |
| Namespace | `CapitalSafi\Shield\` |
| Clases | Nombres estables del API (`FilamentShieldPlugin`, `FilamentShield`, `HasPageShield`…) |
| ID del plugin, config, traducciones | `filament-shield` (la app conserva `config/filament-shield.php`) |
| Idiomas | Solo `es` y `en` |
| PHP | `^8.4` (como Breezy) |

## Lo propio de Capital SAFI (mapa)

| Archivo | Qué hace |
|---|---|
| `src/Support/CustomPermissionGroups.php` | Lee `custom_permissions` con grupos (corto o completo) y plano. |
| `src/Support/EntityLocator.php` | Dónde ve el usuario cada recurso/página/widget/cluster: grupo del menú, cluster (y subgrupo), menú de usuario (por URL), oculto, escritorio. Solo metadatos estáticos: no depende del usuario que edita. |
| `src/Support/PermissionCatalog.php` | Secciones y filas del formulario, lista blanca de campos, filtros, guardado masivo. Uno por request (`scoped`). |
| `src/Traits/HasGroupedPermissionForm.php` | Formulario agrupado: barra (buscar, ubicación, estado, contador, marcar/quitar todo) y secciones con marcar/quitar y contador en Alpine. |
| `src/Resources/Roles/Concerns/SyncsRolePermissions.php` | Guardado con lista blanca y 1–2 consultas (crear y editar). |
| `src/Concerns/Plugin/HasPermissionGroups.php` | Opciones `groupedPermissions()`, `entityParents()`, `panelLabels()`. |
| `src/Concerns/HasFastPermissionChecks.php` + `src/Support/PermissionSnapshot.php` | Consultas de permisos rápidas para el modelo `User`. |
| `FilamentShieldPlugin::capitalSafi()` | Preset: vista agrupada, etiquetas traducidas, columnas. |
| `resources/lang/{es,en}` clave `capitalsafi` | Textos nuevos. |

Cambios mínimos en archivos del original: `RoleResource::form()` elige vista,
`CreateRole`/`EditRole` usan `SyncsRolePermissions`, `HasEntityTransformers` pasa por
`CustomPermissionGroups`, `FilamentShield::getCustomPermissionGroups()`, facade,
service provider (catálogo `scoped` + listener `KeyForgotten`), `HasLabelResolver`
(`getCustomPermissionLabelAsWritten`).

## API

```php
use CapitalSafi\Shield\FilamentShieldPlugin;

FilamentShieldPlugin::capitalSafi()
    ->registerNavigation(false)
    // Pantallas sin menú: se muestran junto a la pantalla desde donde se usan.
    ->entityParents([PdfEquipoResource::class => EntregaEquipoResource::class])
    // Solo si se descubren permisos de varios paneles (discover_all_*).
    ->panelLabels(['admin' => 'Administración']);
```

`config/filament-shield.php`:

```php
'custom_permissions' => [
    'Export:Report' => 'Exportar informes',          // plano → «Otros permisos»
    'Firmantes' => ['ViewAny:Firmante' => 'Ver'],    // grupo corto → «Permisos adicionales»
    'Cargos' => [                                    // grupo completo
        'description' => 'Se gestionan desde Áreas → Cargos.',
        'entity' => AreaResource::class,              // recurso, página o cluster
        'permissions' => ['Create:Cargo' => 'Crear cargos'],
    ],
],
```

El nombre guardado del permiso **no cambia** por estar en un grupo.

Modelo de usuario:

```php
use HasRoles, HasFastPermissionChecks {
    HasFastPermissionChecks::hasPermissionTo insteadof HasRoles;
    HasRoles::hasPermissionTo as protected spatieHasPermissionTo;
}
```

## Reglas que no se rompen

**Seguridad**
- El guardado de un rol solo acepta permisos del catálogo (lista blanca por campo y
  por permiso). El state de Livewire lo controla el navegador. El original aceptaba
  cualquier clave y la creaba (`firstOrCreate`).
- Los filtros son campos de UI (`dehydrated(false)`); filas y secciones ocultas por un
  filtro usan `dehydratedWhenHidden()` y el guardado lee `$this->data`, para no borrar
  permisos que solo están ocultos.
- `HasFastPermissionChecks`: los permisos viven en la **instancia**, nunca en estado
  estático por usuario; se releen al cambiar roles/permisos de la instancia y cuando
  Spatie olvida su caché (`KeyForgotten` → `PermissionSnapshot::invalidateAll()`, que
  es solo un contador). Mismo resultado que Spatie, incluida la excepción
  `PermissionDoesNotExist`. Equipos, comodines, IDs/UUID y objetos `Permission` → Spatie.
- No activar `define_via_gate` como atajo de rendimiento: salta las policies.
- La ubicación de un permiso no depende de quién edita el rol (no se usa
  `shouldRegisterNavigation()` de clusters ni la visibilidad del menú de usuario).

**Rendimiento**
- Catálogo: una vez por request. Hidratar: una consulta por rol. Guardar: 1–2 consultas
  más el `sync`. Casillas sin `live()`; contadores en Alpine.
- Consultas de permisos: 2 consultas al primer `can()` del request y luego búsqueda en
  arreglo. Medido en el ICU (504 permisos): antes ≈12 ms de arranque + ≈0,35 ms por
  permiso distinto (≈175 ms para los 504); después ≈4 ms en total.
