---
name: crudselect-componente
description: "Campo CrudSelect (select propio con crear/editar/eliminar opciones): dónde vive, dónde se usa, selectores de solo lectura (Selectores), patrón de integración y trampas"
metadata:
  type: project
---

`App\Filament\Forms\Components\CrudSelect` (commit `c7c9793`, 2026-11-26) es un `Field` propio de Filament 5. No extiende el `Select`: replica su aspecto con las clases del tema (`fi-select-input-*`, `fi-dropdown-*`, `fi-badge`) dentro de `x-filament::input.wrapper`. Doc completa: `.Doc_Laravel_13/Documentacion Sistema/Componente-CrudSelect/README.md`.

Archivos:
- Vista: `resources/views/filament/forms/components/crud-select.blade.php`.
- JS de Alpine: `resources/js/filament/forms/crud-select.js`, entrada de Vite cargada con `x-load` (mismo patrón que `canvas-firmas.js`).
- CSS: `resources/css/filament/admin/components/crud-select.css`, importado en `theme.css`. Tras cambiar el JS o el CSS: `sail pnpm run build`.

Cómo funciona:
- «+ Crear», «Editar» y «Eliminar» son acciones de Filament del campo (`createOption`, `editOption`, `deleteOption`) que el JS abre con `$wire.mountAction(..., { schemaComponent })`.
- Se autorizan en el servidor: un valor inventado devuelve 404 y sin permiso, 403.
- Con `optionsFromModel()` los permisos salen de la policy del modelo.

Dónde se usa (al 2026-12-01):
- **EquipoForm:** catálogos de hardware.
- **SoftwareForm:** categoría.
- **AccesoVirtualForm:** máquina virtual y VPN.
- **Celulares → Cargadores.**
- **AccesoDazaForm:** fondo (`d985ae7`, hecho por el usuario).
- **UserForm:** área y cargo (`0b23097`).

**Selects legibles de solo lectura (2026-12-02, commits `79d83fb`, `0cc13d5`, `49f95a1`).** El usuario quiere que los selects «antiestéticos» se vean ordenados, sin CRUD.
- `optionDescription()` muestra el dato secundario **debajo** de la etiqueta, en gris y más pequeño, con el ícono centrado entre las dos líneas. El usuario lo pidió así: debajo, nunca al costado. También se busca por él.
- `optionBadge()` existe, pero el usuario **no** quiere el estado en el selector de equipo.
- `readOnlyOptions()` apaga crear, editar y eliminar, también en el servidor.
- `App\Filament\Forms\Selectores` reúne los selectores reutilizables:
  - `equipo()`: «S.T.: X» arriba y «Nombre de equipo: Y» debajo (formato pedido por el usuario).
  - `usuario()`: nombre / «cargo · área».
  - `cargador()`: «S/N: X» / marca y modelo.
  - `asignacionEquipo()`: S.T. / «usuario · Alta: fecha».
  - `celular()`: «marca modelo» / «IMEI: X».
  - `asignacionCelular()`: celular / «usuario · Inicio: fecha».
  - Todos reciben `modifyQueryUsing: fn (Builder $query, ?Model $record)` para filtrar (por ejemplo, solo libres al crear y `withTrashed()` al editar).
- Ya usan estos selectores el cluster de Asignación (asignación de equipo y de cargador, entrega, recepción, mantenimiento y las dos acciones de cargadores) y el de Celulares (asignación, entrega y recepción).

Patrón para integrarlo, que el usuario espera en cada uso nuevo:
- un método propio `campoX()` / `selectorDeX()`;
- `optionsFromModel(Model, 'atributo', fn ($query) => $query->withCount([...dependientes, con withTrashed si son soft deletes]))`;
- `optionIcon`, `placeholder` y `noOptionsMessage` («Usa «+ Crear»…»);
- formulario de crear/editar con `NombreUnicoSinMayusculas` y trim;
- `canDeleteOption` solo si los conteos son 0 y `Gate::allows('delete', $record)`.

Campos dependientes, como área → cargo:
- la consulta recibe `Get $get` (`fn (Builder $query, Get $get)`);
- el padre es `->live()` con `afterStateUpdated` que limpia al hijo;
- el hijo usa `createOptionUsing(fn (array $data, Get $get) => ...)` para fijar la FK y `->disabled()` mientras no haya padre.

Cambios posteriores de otra sesión:
- `05d2c9e`: el panel y el menú ⋮ usan `x-anchor` **sin** `.fixed` (posición absoluta), porque con `.fixed` temblaba al hacer scroll.
- Se agregó `getOptionLabelFromRecordUsing()`.

Trampas:
- **`optionsFromModel()` deja activo el borrado contra el modelo aunque no haya formularios.** Un select de solo lectura sin `readOnlyOptions()` mostraría «Eliminar» en el menú ⋮ (pasó con equipos y usuarios).
- Para ver el aspecto sin navegador: Browsershot con el CSS de `public/build/assets/theme-*.css` incrustado **más** `FilamentAsset::renderStyles()`, que define los colores (`--gray-500`…). Browsershot no acepta `file://`.
- En tests, `TestAction::make('createOption')->schemaComponent('campo')` lleva la clave **sin** el statePath (`'id_area'`, no `'data.id_area'`).
- Los datos del modal abierto se ponen con `setActionData()` y se comprueban con `assertActionDataSet()`.
- Errores del modal: `assertHasActionErrors()`.
- `User::factory()` crea su propia área y su propio cargo: no contar registros totales en los tests.

**Why:** el usuario quiere gestionar los catálogos sin salir del formulario y fue eliminando resources de catálogo ([[inventario-eliminado-crudselect]]).

**How to apply:** para un select de catálogo nuevo o reemplazado, usar CrudSelect con el patrón de arriba; no crear un resource para el catálogo.
