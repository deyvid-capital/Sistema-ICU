# Skill: agregar, quitar o cambiar una opción del plugin

El objetivo del plugin es que **cada proyecto pueda quitar o agregar piezas sin
escribir clases**. Esta skill dice cómo se hace una opción para que quede igual que
las demás.

## Reglas

1. **Una opción vive en el `Concerns/Plugin/Has*.php` de su área** (perfil, 2FA,
   sesiones, passkeys, Sanctum, obligatorio). No en `BreezyPlugin.php` directamente.
2. **Nombre en inglés**, parámetro con nombre y valor por defecto **igual al del
   original** (para no cambiar el comportamiento de quien no use el preset). El valor de
   la organización se pone en `BreezyPlugin::capitalSafi()`.
3. Acepta `bool|Closure` (o `string|Closure`) cuando el valor puede depender del
   usuario; se lee con `$this->evaluate($valor, ['user' => $user])`.
4. **Getter público** (`shouldX()`, `getX()`, `canX($user)`) que es lo único que usan
   las vistas y los componentes.
5. Si la opción **oculta** algo (botón, sección, ruta), también lo **bloquea en el
   servidor**: la acción o la ruta responden 403/404 aunque se llamen directo.
6. Texto visible → clave en `resources/lang/es/default.php` (y `en`, para no dejar
   la clave cruda en otros idiomas).
7. Test con la opción encendida, apagada y, si aplica, con closure.
8. Documentarla en el README (T8 junta todo) con un ejemplo de una línea.

## Plantilla

```php
// src/Concerns/Plugin/HasTwoFactorAuthentication.php

protected bool|Closure $twoFactorRecoveryCodes = true;

public function twoFactor(
    bool $enabled = true,
    bool|Closure $recoveryCodes = true,
    ?Closure $canDisable = null,
    // ...
): static {
    $this->twoFactorAuthentication = $enabled;
    $this->twoFactorRecoveryCodes = $recoveryCodes;
    $this->canDisableTwoFactor = $canDisable;

    return $this;
}

public function hasRecoveryCodes(?Authenticatable $user = null): bool
{
    return (bool) $this->evaluate($this->twoFactorRecoveryCodes, ['user' => $user]);
}
```

```php
// src/BreezyPlugin.php
public static function capitalSafi(): static
{
    return static::make()
        ->myProfile(slug: 'mi-perfil', userMenuLabel: __('filament-breezy::default.profile.my_profile'))
        ->twoFactor(recoveryCodes: false, setupWizard: true, authenticatorApps: [AuthenticatorApp::microsoft()])
        ->browserSessions();
}
```

## Quitar una opción

No se borra de golpe: se marca `@deprecated` en el PHPDoc, se anota en el CHANGELOG
y se retira en la siguiente versión mayor. Las opciones que el ICU usa no se quitan sin
avisar a Vladimir.
