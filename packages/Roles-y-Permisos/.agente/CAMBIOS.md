# Bitácora de cambios

Lo más nuevo arriba. Una línea por cambio: fecha · quién · qué · tarea.

## 2026-12-03
- Cursor · Repo propio en `deyvid-capital/filament-shield`: limpia docs/CI/idiomas del proyecto original, sin remoto `upstream`, historial inicial Capital SAFI. D6 actualizada (no sync).

## 2026-12-02
- Claude Code · Corrección (seguridad): `HasWidgetShield` y `HasPageShield` guardaban la clave del permiso en una sola propiedad estática que la subclase comparte con el padre; un widget/página hijo comprobaba el permiso del padre si este se consultaba antes. Ahora la clave va por clase. Lo destapó `PanelDeControlTest` de la app. Test `un_widget_hijo_comprueba_su_propio_permiso_y_no_el_del_padre`.
- Claude Code · T4: app conectada. `composer.json` con repositorio `path` y `capitalsafi/filament-shield`. Namespace en 30 archivos; fuera `app/Filament/Resources/Roles/*`, `MemoizesPermissionChecks` e `InvalidarPermisosMemorizados`; `User` con `HasFastPermissionChecks`; `custom_permissions` en 10 grupos con `entity`; preset `capitalSafi()` + `entityParents()`.
- Claude Code · T3: `HasFastPermissionChecks` + `PermissionSnapshot`. 9 tests.
- Claude Code · T2: vista agrupada, grupos en `custom_permissions`, guardado con lista blanca, preset `capitalSafi()`. Fixture `SafiPanel`. 12 tests.
- Claude Code · T1: identidad `capitalsafi/filament-shield` / `CapitalSafi\Shield`, PHP `^8.4`, sin `.github/`.
- Claude Code · T0: base desde filament-shield `4.3.1`; `.agente/` y `.avance/`.
