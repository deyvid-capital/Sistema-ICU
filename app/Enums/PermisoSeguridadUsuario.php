<?php

namespace App\Enums;

use App\Models\User;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Permisos individuales de la página Seguridad del usuario: uno por pestaña.
 * Se declaran como grupo «Seguridad de usuarios» en config/filament-shield.php.
 */
enum PermisoSeguridadUsuario: string implements HasLabel
{
    case Acceso = 'ManageAccess:User';
    case Roles = 'ManageRoles:User';
    case DosFactores = 'ManageTwoFactor:User';
    case Sesiones = 'ManageSessions:User';
    case Fortitoken = 'ManageFortitoken:User';
    case Notificaciones = 'ManageNotifications:User';

    public function getLabel(): string
    {
        return match ($this) {
            self::Acceso => 'Acceso: habilitar, vigencia y desbloqueo',
            self::Roles => 'Roles: asignar roles a usuarios',
            self::DosFactores => '2FA: exigir y restablecer',
            self::Sesiones => 'Sesiones: ver y cerrar sesiones',
            self::Fortitoken => 'FortiToken: registrar y editar tokens',
            self::Notificaciones => 'Notificaciones: preferencias del usuario',
        };
    }

    public function permite(?Authenticatable $user): bool
    {
        return $user instanceof User && $user->can($this->value);
    }

    public static function permiteAlguno(?Authenticatable $user): bool
    {
        foreach (self::cases() as $permiso) {
            if ($permiso->permite($user)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, string>
     */
    public static function etiquetas(): array
    {
        $etiquetas = [];

        foreach (self::cases() as $permiso) {
            $etiquetas[$permiso->value] = $permiso->getLabel();
        }

        return $etiquetas;
    }
}
