<?php

namespace App\Enums;

use BackedEnum;
use Filament\Navigation\NavigationGroup;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Grupos del menú lateral del panel admin. El orden de los casos es el orden del menú.
 *
 * Cada resource se asigna con `protected static string|UnitEnum|null $navigationGroup = GrupoNavegacion::Equipos;`
 * y el orden dentro del grupo lo da su `$navigationSort`.
 */
enum GrupoNavegacion implements HasIcon, HasLabel
{
    case Usuarios;
    case Software;
    case Accesos;
    case Recursos;
    case Equipos;
    case Asignacion;
    case Celulares;

    public function getLabel(): string
    {
        return match ($this) {
            self::Usuarios => 'Usuarios',
            self::Software => 'Software y licencias',
            self::Accesos => 'Accesos',
            self::Recursos => 'Recursos compartidos',
            self::Equipos => 'Equipos',
            self::Asignacion => 'Asignación',
            self::Celulares => 'Celulares',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Usuarios => Heroicon::OutlinedUserGroup,
            self::Software => Heroicon::OutlinedFolder,
            self::Accesos => Heroicon::OutlinedShieldCheck,
            self::Recursos => Heroicon::OutlinedRectangleGroup,
            self::Equipos => Heroicon::OutlinedComputerDesktop,
            self::Asignacion => Heroicon::OutlinedClipboardDocumentList,
            self::Celulares => Heroicon::OutlinedDevicePhoneMobile,
        };
    }

    /**
     * Grupos listos para `->navigationGroups()` del panel.
     *
     * El icono del grupo solo se muestra con el sidebar plegable: Filament no permite que un
     * grupo y sus ítems tengan icono a la vez si no hay menú flotante, y los resources
     * conservan su icono (lo usan el menú flotante y el formulario de roles de Shield).
     *
     * @return array<string, NavigationGroup>
     */
    public static function paraPanel(): array
    {
        $grupos = [];

        foreach (self::cases() as $grupo) {
            $grupos[$grupo->name] = NavigationGroup::make()
                ->label($grupo->getLabel())
                ->icon(fn (): ?BackedEnum => filament()->isSidebarCollapsibleOnDesktop() ? $grupo->getIcon() : null);
        }

        return $grupos;
    }
}
