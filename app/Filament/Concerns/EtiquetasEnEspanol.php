<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Str;

/**
 * Filament pone mayúscula a cada palabra del nombre del recurso («Entregas De Equipo»,
 * «Crear Recibo De Equipo»). En español:
 * - el plural es el título de la lista y de las migas: mayúscula solo al inicio («Entregas de equipo»);
 * - el singular va dentro de frases («Crear …», «Editar …»): todo en minúscula («Crear recibo de equipo»).
 */
trait EtiquetasEnEspanol
{
    public static function getTitleCaseModelLabel(): string
    {
        return static::getModelLabel();
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return Str::ucfirst(static::getPluralModelLabel());
    }
}
