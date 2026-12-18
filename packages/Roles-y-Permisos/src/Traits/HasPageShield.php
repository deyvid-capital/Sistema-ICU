<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Traits;

use CapitalSafi\Shield\Facades\FilamentShield;
use Filament\Facades\Filament;

trait HasPageShield
{
    /**
     * Clave del permiso por clase. El original usaba una sola propiedad
     * estática, que una subclase comparte con su padre: si el padre se
     * consultaba primero, el hijo comprobaba el permiso del padre (Capital SAFI).
     *
     * @var array<class-string, string|null>
     */
    protected static array $pagePermissionKeys = [];

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess() && parent::shouldRegisterNavigation();
    }

    public static function canAccess(): bool
    {
        $permission = static::getPagePermission();
        $user = Filament::auth()?->user();

        return $permission && $user
            ? $user->can($permission)
            : parent::canAccess();
    }

    protected static function getPagePermission(): ?string
    {
        if (! array_key_exists(static::class, static::$pagePermissionKeys)) {
            $page = FilamentShield::getPages()[static::class] ?? null;
            static::$pagePermissionKeys[static::class] = $page ? array_key_first($page['permissions']) : null;
        }

        return static::$pagePermissionKeys[static::class];
    }
}
