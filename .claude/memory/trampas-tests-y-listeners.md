---
name: trampas-tests-y-listeners
description: Dos trampas del proyecto que rompen tests de autorización y duplican listeners de eventos
metadata:
  type: project
---

Dos comportamientos no obvios descubiertos el 2026-09-10 al implementar la auditoría de accesos.

## 1. No registrar listeners a mano en AppServiceProvider

Laravel 11+ **autodescubre** los listeners de `app/Listeners` por el tipo del argumento de `handle()`. Añadir además un `Event::listen(...)` en `AppServiceProvider::boot()` los registra **dos veces** y el listener se ejecuta por duplicado.

**Por qué importa:** pasó desapercibido años con `ResetearIntentosAlIniciarSesion` (es idempotente), pero cualquier listener que escriba en BD genera filas duplicadas. Se detectó porque cada login escribía dos registros de auditoría.

**Cómo aplicarlo:** basta con crear la clase en `app/Listeners` con `handle(MiEvento $event)`. Verificar con `Event::getRawListeners()`: si aparece la clase dos veces (una a secas y otra con `@handle`), está duplicada.

## 2. `skipAuthorization()` de Filament es global, no por recurso

`$shouldSkipAuthorization` se declara en el trait `HasAuthorization` que usa `Filament\Resources\Resource`. Las subclases no lo redeclaran, así que **comparten el mismo almacenamiento**: `EquipoResource::skipAuthorization()` desactiva la autorización de **todos** los recursos durante el resto del proceso PHP.

**Por qué importa:** ~15 clases de `tests/Feature/Filament` lo llaman en `setUp` y nunca lo reponen. Cualquier test posterior que afirme un `assertForbidden()` recibirá 200 al correr la suite completa, aunque pase en aislamiento.

**Cómo aplicarlo:** en un test que compruebe denegación de permisos, poner `MiResource::skipAuthorization(false);` en el `setUp`, y añadir `app(PermissionRegistrar::class)->forgetCachedPermissions()`, porque `CACHE_STORE=array` sobrevive a `RefreshDatabase`.

## 3. El filtro de eventos del paquete rmsramos/activitylog no descarta nulos

`ActivitylogResource::getEventFilterComponent()` del vendor hace `distinct()->pluck('event','event')` sin `->filter()`, así que una fila con `event` nulo genera una opción de clave vacía etiquetada con la clave cruda `activitylog::action.event.`. Está sobrescrito en `app/Filament/Resources/Activitylogs/ActivitylogResource.php` usando el vocabulario cerrado (eventos de modelo + `EventoSeguridad`) agrupado. Lo mismo vale para cualquier `__()` sobre un estado que pueda venir nulo: hay que comprobar `trans()->has()` antes.

Relacionado: [[suite-completa-verde]], [[control-acceso-seguridad-usuarios]]

**Factories con valores de enum escritos a mano:** `CargadorFactory` usaba `'danado'` y el enum es `'dañado'`; fallaba 1 de cada 6 corridas. Usar `Enum::cases()` en las factories (arreglado el 2026-11-25).

**`User::factory()` crea su propia área y su propio cargo:** en los tests no hay que contar el total de áreas o cargos; filtrar por nombre (pasó el 2026-12-01).

**`pint --dirty` formatea también los archivos que el usuario tiene a medio editar:** revisar `git diff` de los archivos ajenos después de correrlo y avisarle.

**El índice de `codebase-memory` puede estar incompleto:** el 2026-12-02 encontró 41 de 48 archivos con `Select::make(`, aunque estaba al día con HEAD. Para inventarios exactos, confirmar con `git grep`.

**`update()` masivo de Eloquent no deja auditoría:** no dispara eventos, así que `LogsIcuActivity` no registra nada. Para cambios que deben quedar en el registro de actividad, guardar modelo por modelo (caso `syncEquipos` de recibos).

**`DashboardWidgetsTest` falla según el orden (visto el 2026-12-02):** tres tests de charts (`datosDe(): ... null given`) fallan cuando corren en lote junto con tests de permisos, Shield o navegación. Solos pasan 16/16, y pasaba igual sin los cambios del día (comprobado con `git stash`). Algún test anterior deja estado de permisos y el widget no se puede ver. No es regresión; falta aislarlo (probable `forgetCachedPermissions` o `Gate::before` en su setUp).

**Modelo nuevo con `LogsIcuActivity`:** hay que agregarlo a `DominioActividad::mapaDeModelos()`; si no, falla `tests/Unit/Enums/DominioActividadTest` (solo se ve en la suite completa). Pasó con `GuiaEdicion` el 2026-11-11 (quedó en Documentos).

**Assets de Filament en `public/`: no commitear los cambios que aparezcan modificados sin más.** El 2026-12-02 se commitearon (5520781) 25 archivos modificados que eran una copia **vieja**: se perdió `getColumnKey` de `tables.js` y la consola dio «getColumnKey is not defined» en las tablas. Antes de commitear `public/js|css/filament`, correr `sail artisan filament:assets` y comparar **todos** con `vendor/filament/*/dist` (no solo uno o dos); si `git diff` contra el último commit bueno queda vacío, no hay nada que commitear.


**Otro proceso usando la base `testing` (2026-12-10):** el otro IDE corre `--testsuite=Documentacion` y, si coincide, salen deadlocks o «relation permissions does not exist». No es regresión: esperar a que termine (`ps aux | grep "[a]rtisan test"`; ojo, `pgrep -f "artisan test"` se encuentra a sí mismo) y volver a correr.
