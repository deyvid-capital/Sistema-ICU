<?php

namespace App\Filament\Clusters\Informes\Tablas\Accesos;

use App\Models\AccesoSharepoint;
use App\Support\Informes\ColumnaDeInforme;

class AccesosSharepointTabla extends TablaDeAccesos
{
    public static function getEtiqueta(): string
    {
        return 'SharePoint';
    }

    protected function nombreDeArchivo(): string
    {
        return 'accesos-sharepoint';
    }

    protected static function modelo(): string
    {
        return AccesoSharepoint::class;
    }

    protected function columnasDelRecurso(): array
    {
        return [
            ColumnaDeInforme::make('sitio.nombre_sitio', 'Sitio'),
        ];
    }

    protected function relacionesDelRecurso(): array
    {
        return ['sitio'];
    }
}
