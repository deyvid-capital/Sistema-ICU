<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Accesorios que acompañan a un equipo. Se marcan en la entrega y se verifican
 * en la recepción; para sumar uno nuevo basta con agregar un caso.
 */
enum AccesorioEquipo: string implements HasLabel
{
    case Mouse = 'mouse';
    case Cooler = 'cooler';
    case Audifonos = 'audifonos';

    public function getLabel(): string
    {
        return match ($this) {
            self::Mouse => 'Mouse',
            self::Cooler => 'Cooler',
            self::Audifonos => 'Audífonos',
        };
    }
}
