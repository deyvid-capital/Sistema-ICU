<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Traits;

use CapitalSafi\Shield\Facades\FilamentShield;
use Filament\Facades\Filament;

trait HasWidgetShield
{
    /**
     * Clave del permiso por clase. El original usaba una sola propiedad
     * estática, que una subclase comparte con su padre: si el padre se
     * consultaba primero, el hijo comprobaba el permiso del padre (Capital SAFI).
     *
     * @var array<class-string, string|null>
     */
    protected static array $widgetPermissionKeys = [];

    public static function canView(): bool
    {
        $permission = static::getWidgetPermission();
        $user = Filament::auth()?->user();

        return $permission && $user
            ? $user->can($permission)
            : parent::canView();
    }

    protected static function getWidgetPermission(): ?string
    {
        if (! array_key_exists(static::class, static::$widgetPermissionKeys)) {
            $widget = FilamentShield::getWidgets()[static::class] ?? null;
            static::$widgetPermissionKeys[static::class] = $widget ? array_key_first($widget['permissions']) : null;
        }

        return static::$widgetPermissionKeys[static::class];
    }
}
