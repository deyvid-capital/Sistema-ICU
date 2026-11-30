<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum EstadoSincronizacionGraph: string implements HasColor, HasIcon, HasLabel
{
    case EnCurso = 'en_curso';
    case Correcta = 'correcta';

    /** Se guardó una parte y algo quedó sin leer o con error. */
    case Parcial = 'parcial';

    /** No hubo token, Microsoft respondió 403 o falló el primer paso. */
    case Fallida = 'fallida';

    public function getLabel(): string
    {
        return match ($this) {
            self::EnCurso => 'En curso',
            self::Correcta => 'Correcta',
            self::Parcial => 'Parcial',
            self::Fallida => 'Fallida',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EnCurso => 'info',
            self::Correcta => 'success',
            self::Parcial => 'warning',
            self::Fallida => 'danger',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::EnCurso => Heroicon::OutlinedArrowPath,
            self::Correcta => Heroicon::OutlinedCheckCircle,
            self::Parcial => Heroicon::OutlinedExclamationTriangle,
            self::Fallida => Heroicon::OutlinedXCircle,
        };
    }
}
