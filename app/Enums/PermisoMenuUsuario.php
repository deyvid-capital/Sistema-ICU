<?php

namespace App\Enums;

use App\Models\User;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Permisos de las opciones personales del menú de usuario. Nadie las ve por defecto:
 * cada rol las recibe desde Roles y permisos (grupo «Menú de usuario» en
 * config/filament-shield.php). Configuraciones, Roles y Registro de actividad
 * usan los permisos de sus propias pantallas.
 */
enum PermisoMenuUsuario: string implements HasLabel
{
    case MiPerfil = 'View:MiPerfil';
    case MiApariencia = 'View:MiApariencia';
    case MiFirmaDigital = 'View:MiFirmaDigital';
    case GuiaUsuario = 'View:GuiaUsuario';
    case AparienciaPanel = 'Manage:AparienciaPanel';

    public function getLabel(): string
    {
        return match ($this) {
            self::MiPerfil => 'Mi perfil: datos personales, contraseña, 2FA y sesiones',
            self::MiApariencia => 'Mi apariencia: elegir su propio tema',
            self::MiFirmaDigital => 'Mi firma digital: vincular su certificado',
            self::GuiaUsuario => 'Guía de usuario: abrir la guía',
            self::AparienciaPanel => 'Apariencia del panel: cambiar el tema de todos',
        };
    }

    public function permite(?Authenticatable $user): bool
    {
        return $user instanceof User && $user->can($this->value);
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
