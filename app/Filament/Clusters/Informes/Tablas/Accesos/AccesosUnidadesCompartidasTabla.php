<?php

namespace App\Filament\Clusters\Informes\Tablas\Accesos;

use App\Models\AccUdCompartida;
use App\Support\Informes\ColumnaDeInforme;

class AccesosUnidadesCompartidasTabla extends TablaDeAccesos
{
    public static function getEtiqueta(): string
    {
        return 'Unidades compartidas';
    }

    protected function nombreDeArchivo(): string
    {
        return 'accesos-unidades-compartidas';
    }

    protected static function modelo(): string
    {
        return AccUdCompartida::class;
    }

    protected function columnasDelRecurso(): array
    {
        return [
            ColumnaDeInforme::make('unidad_compartida', 'Unidad compartida'),
        ];
    }
}
