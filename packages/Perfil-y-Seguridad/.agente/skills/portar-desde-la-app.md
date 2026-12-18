# Skill: portar una personalización del Sistema ICU al plugin

Usar cuando una tarea dice «portar X de la app». La lista completa está en
`../INVENTARIO-ICU.md`.

## Pasos

1. **Leer el original de la app** y su test en `tests/Feature/` de la app. Anotar qué
   comportamiento protege el test: eso es lo que no se puede perder.
2. **Separar lo genérico de lo del ICU.** Para cada línea, preguntarse: ¿otro sistema
   de Capital SAFI querría esto igual?
   - Sí → va en el plugin tal cual.
   - Sí, pero con otro valor → opción con el valor del ICU en el preset `capitalSafi()`
     (ver `agregar-opcion.md`).
   - No (modelos, servicios o roles del ICU) → closure, nombre de clase o evento. La
     app pone el valor en T7.
3. **Buscar lo que no se ve:**
   - nombres fijos de panel (`'admin'`, `filament.admin.*`) → panel actual;
   - rutas de imágenes en `public/` → `resources/images/` del paquete + `FilamentAsset`;
   - clases CSS con `icu` → prefijo `fi-breezy-`;
   - textos sin `__()` → clave en `resources/lang/es/default.php`;
   - llamadas a `AuditorSeguridad`, `Notification` de la app, `ProteccionSuperAdmin` → evento o closure;
   - `$user->requiere_2fa`, `hasAnyRole([...])` → closure.
4. **Escribir el test en el paquete primero**, copiando las aserciones del test de la app
   pero con el usuario de prueba del paquete (UUID y entero).
5. **Implementar** en archivos propios cuando sea posible (trait o clase nueva) para que
   el diff contra el original quede pequeño.
6. **No borrar nada de la app** en esta tarea: eso es T7. En `AVANCE.md`, anota qué
   archivo de la app queda listo para retirar.

## Ejemplo: `canDisable`

App, hoy (`app/Livewire/Profile/TwoFactorAuthentication.php`):

```php
public function puedeDesactivarDosFactores(): bool
{
    return (bool) $this->user?->hasAnyRole(['super_admin', 'admin_ti', 'admin']);
}
```

Plugin:

```php
// HasTwoFactorAuthentication
protected ?Closure $canDisableTwoFactor = null;

public function canDisableTwoFactor(Authenticatable $user): bool
{
    return $this->canDisableTwoFactor === null
        || (bool) $this->evaluate($this->canDisableTwoFactor, ['user' => $user]);
}
```

App, en T7:

```php
BreezyPlugin::capitalSafi()->twoFactor(
    canDisable: fn (User $user): bool => $user->hasAnyRole(['super_admin', 'admin_ti', 'admin']),
);
```
