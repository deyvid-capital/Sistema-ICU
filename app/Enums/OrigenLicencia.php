<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Quién manda en una licencia o en una asignación: Microsoft Graph o ICU.
 * La sincronización solo actualiza y apaga lo que es de Graph.
 */
enum OrigenLicencia: string implements HasColor, HasLabel
{
    case Graph = 'graph';
    case Manual = 'manual';

    public function getLabel(): string
    {
        return match ($this) {
            self::Graph => 'Microsoft',
            self::Manual => 'Manual',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Graph => 'info',
            self::Manual => 'gray',
        };
    }
}
