<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Quién cerró la asignación: una persona desde el formulario o el sistema
 * al aplicar una regla automática.
 */
enum OrigenRecepcion: string implements HasColor, HasLabel
{
    case Manual = 'manual';
    case BajaColaborador = 'baja_colaborador';
    case CambioEstado = 'cambio_estado';
    case UsuarioEliminado = 'usuario_eliminado';

    public function getLabel(): string
    {
        return match ($this) {
            self::Manual => 'Registrada a mano',
            self::BajaColaborador => 'Automática: baja del colaborador',
            self::CambioEstado => 'Automática: cambio de estado del equipo',
            self::UsuarioEliminado => 'Automática: usuario eliminado',
        };
    }

    public function getColor(): string
    {
        return $this === self::Manual ? 'gray' : 'warning';
    }

    public function esAutomatica(): bool
    {
        return $this !== self::Manual;
    }
}
