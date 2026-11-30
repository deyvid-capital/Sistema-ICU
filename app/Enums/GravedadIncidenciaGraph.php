<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum GravedadIncidenciaGraph: string implements HasColor, HasLabel
{
    case Error = 'error';
    case Aviso = 'aviso';

    public function getLabel(): string
    {
        return match ($this) {
            self::Error => 'Error',
            self::Aviso => 'Aviso',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Error => 'danger',
            self::Aviso => 'warning',
        };
    }
}
