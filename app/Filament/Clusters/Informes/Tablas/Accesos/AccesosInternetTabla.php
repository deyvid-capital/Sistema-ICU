<?php

namespace App\Filament\Clusters\Informes\Tablas\Accesos;

use App\Models\AccesoInternet;
use App\Support\Informes\ColumnaDeInforme;

class AccesosInternetTabla extends TablaDeAccesos
{
    public static function getEtiqueta(): string
    {
        return 'Internet';
    }

    protected function nombreDeArchivo(): string
    {
        return 'accesos-internet';
    }

    protected static function modelo(): string
    {
        return AccesoInternet::class;
    }

    protected function columnasDelRecurso(): array
    {
        return [
            ColumnaDeInforme::make('usuario_red', 'Usuario de red'),
            ColumnaDeInforme::make('nivel_acceso', 'Nivel de acceso'),
        ];
    }

    protected function columnaFecha(): ColumnaDeInforme
    {
        return ColumnaDeInforme::make('fecha', 'Fecha')->fecha()->ordenable();
    }
}
