# 1. Estructura y permisos

## Cluster

`app/Filament/Clusters/Informes/InformesCluster.php`, siguiendo el patrón de los demás clusters (`EquiposCluster`):

| Propiedad | Valor |
|---|---|
| `$slug` | `informes` |
| `$navigationLabel` / `$clusterBreadcrumb` | `Centro de Informes` |
| `$navigationIcon` | `Heroicon::OutlinedPresentationChartBar` |
| `$subNavigationPosition` | `SubNavigationPosition::Top` |
| `$navigationSort` | Al final del menú (después de Celulares) |

El cluster se agrega en `AdminPanelProvider::panel()->pages([...])` junto a los demás. Solo aparece en el menú si el usuario tiene permiso para **al menos una** de sus páginas (`canAccess()` de cada página).

## Carpetas

```
app/Filament/Clusters/Informes/
├── InformesCluster.php
├── Pages/
│   ├── PanelDeControl.php          ← panel propio (primera página del cluster)
│   ├── InformePersonal.php
│   ├── InformeAltasBajas.php
│   ├── InformeMatrizPerfiles.php
│   ├── InformeAccesos.php
│   ├── InformeSoftwareLicencias.php
│   ├── InformeEquipos.php
│   └── InformeCelulares.php
├── Concerns/
│   └── EsPaginaDeInforme.php       ← cabecera explicativa + pestañas + atajo ?casos=
├── Tablas/                         ← una tabla de solo lectura por informe o por pestaña
│   ├── TablaDeInforme.php          ← base: columnas, filtros, Descargar CSV, auditoría, permisos
│   ├── Concerns/ConDatosDePersona.php ← columnas y filtros de la persona (área, cargo, estado)
│   ├── Accesos/                    ← TablaDeAccesos + una tabla por tipo de acceso (8)
│   ├── PersonalTabla.php, AltasBajasTabla.php, MatrizPerfilesTabla.php
│   ├── SoftwarePorPersonaTabla.php, ExcepcionesSoftwareTabla.php, LicenciasTabla.php
│   └── EquiposTabla.php, CelularesTabla.php
└── Widgets/                        ← solo los del panel (no se mezclan con el dashboard)
    ├── AltasBajasPorMesChart.php, EventosSeguridadPorMesChart.php
    ├── AccesosActivosPorAreaChart.php, EquiposPorEstadoInformeChart.php
    └── ResumenInformesStats.php

app/Support/Informes/
├── ExportadorInformeCsv.php        ← generaliza ExportadorActividadCsv
├── IndicadoresDeControl.php        ← cálculo de cada indicador del panel
└── ColumnaDeInforme.php            ← definición única de columna (tabla + CSV + PDF futuro)

app/Support/Auditoria/AuditorInformes.php ← registro «descargó un informe»
app/Enums/EstadoPersona.php               ← Activo / De baja / Sin movimiento (último movimiento)

resources/views/filament/informes/
├── cabecera-informe.blade.php      ← bloque "Para qué sirve / Qué hacer"
├── pagina-informe.blade.php        ← cabecera + pestañas + tabla activa
└── panel-de-control.blade.php
```

> Cada pestaña es su propio componente (`TablaDeInforme`, un `TableWidget`) y solo se monta la activa, como en `UsuariosPanelWidget`. Las tablas no se descubren ni tienen permiso propio: heredan el `View:` y el `Export:` de su página y lo vuelven a comprobar en cada petición.

> Los widgets del panel viven en el cluster, **no** en `app/Filament/Widgets`, y se muestran en `PanelDeControl::getFooterWidgets()`. Para que Shield les cree su permiso `View:<Widget>` se registran en `AdminPanelProvider->widgets([...PanelDeControl::widgets()])`; `Dashboard::getWidgets()` los excluye para que no aparezcan en el dashboard principal.

## Clase base: `EsPaginaDeInforme`

Trait que usan todas las páginas de informe (excepto el panel y la matriz). Aporta:

- `HasTable` con `->recordActions([])` y `->toolbarActions([])`: **ninguna** acción de escritura. Solo se permite *Ver detalle* en modal de lectura cuando aporte.
- Cabecera con `descripcion()` y `queHacer()` (ver [documento 5](05-experiencia-de-usuario.md)).
- Acción de cabecera **Descargar CSV**, visible solo con el permiso `Export:` del informe.
- Método abstracto `columnas(): array<ColumnaDeInforme>` que alimenta **a la vez** la tabla y el CSV, para que nunca se desfasen.
- Paginación `[25, 50, 100]`, `striped()`, filtros persistidos en la sesión.

## Permisos

Todo se asigna desde **Roles y permisos** (no hay rol fijo obligatorio).

### Ver (pestaña *Páginas* de Shield)

Cada página usa `HasPageShield`, así Shield genera `View:<Página>` y aparece sola en la pestaña *Páginas* del rol:

| Permiso | Qué permite |
|---|---|
| `View:PanelDeControl` | Ver el panel de indicadores |
| `View:InformePersonal` | Ver el informe de personal |
| `View:InformeAltasBajas` | Ver altas y bajas |
| `View:InformeMatrizPerfiles` | Ver la matriz de perfiles |
| `View:InformeAccesos` | Ver accesos |
| `View:InformeSoftwareLicencias` | Ver software y licencias |
| `View:InformeEquipos` | Ver equipos |
| `View:InformeCelulares` | Ver celulares |

Los widgets del panel usan `HasWidgetShield` (`View:<Widget>`), así se puede ocultar un indicador concreto a un rol.

### Descargar (pestaña *Permisos personalizados*)

En `config/filament-shield.php` → `custom_permissions`, con etiqueta en español:

```php
// Centro de Informes: descargar cada informe (ver se asigna en la pestaña Páginas).
'Export:InformePersonal' => 'Descargar informe de personal',
'Export:InformeAltasBajas' => 'Descargar informe de altas y bajas',
'Export:InformeMatrizPerfiles' => 'Descargar matriz de perfiles',
'Export:InformeAccesos' => 'Descargar informe de accesos',
'Export:InformeSoftwareLicencias' => 'Descargar informe de software y licencias',
'Export:InformeEquipos' => 'Descargar informe de equipos',
'Export:InformeCelulares' => 'Descargar informe de celulares',
```

### Quién recibe los permisos

- **Solo super_admin**, automáticamente: `RolesPermissionsSeeder` ya le sincroniza **todos** los permisos, así que basta con volver a correrlo.
- **No se crean roles nuevos ni se asignan permisos a otros roles** (tampoco a `auditor`). El administrador crea los roles y les asigna los permisos del Centro de Informes desde *Roles y permisos*.

> ⚠️ super_admin **no** se salta Shield: tras crear páginas y widgets hay que volver a correr `RolesPermissionsSeeder` (en local y en el despliegue).

## Lo que no se toca

- Los informes leen los modelos existentes; **no hay migraciones** nuevas salvo índices si alguna consulta lo pide. Solo se agregó la relación `Celular::asignacionActiva()` (asignación sin fecha de fin), igual a la de `Equipo`.
- El *Registro de actividad* actual sigue igual en el menú de usuario. El informe de Seguridad es una vista **agregada** (conteos), no lo reemplaza.
