<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TipoSincronizacionGraph: string implements HasLabel
{
    case Catalogo = 'catalogo';
    case Asignaciones = 'asignaciones';
    case Completa = 'completa';

    public function getLabel(): string
    {
        return match ($this) {
            self::Catalogo => 'Catálogo',
            self::Asignaciones => 'Asignaciones',
            self::Completa => 'Completa',
        };
    }

    public function incluyeCatalogo(): bool
    {
        return $this !== self::Asignaciones;
    }

    public function incluyeAsignaciones(): bool
    {
        return $this !== self::Catalogo;
    }
}
