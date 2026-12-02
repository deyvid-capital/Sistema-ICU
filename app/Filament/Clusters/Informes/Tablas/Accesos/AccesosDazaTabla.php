<?php

namespace App\Filament\Clusters\Informes\Tablas\Accesos;

use App\Models\AccesoDaza;
use App\Support\Informes\ColumnaDeInforme;

class AccesosDazaTabla extends TablaDeAccesos
{
    public static function getEtiqueta(): string
    {
        return 'DAZA';
    }

    protected function nombreDeArchivo(): string
    {
        return 'accesos-daza';
    }

    protected static function modelo(): string
    {
        return AccesoDaza::class;
    }

    protected function columnasDelRecurso(): array
    {
        return [
            ColumnaDeInforme::make('fondo.codigo', 'Fondo'),
            ColumnaDeInforme::make('ambiente', 'Ambiente'),
            ColumnaDeInforme::make('usuario_daza', 'Usuario DAZA'),
            ColumnaDeInforme::make('nivel_acceso', 'Nivel de acceso'),
        ];
    }

    protected function relacionesDelRecurso(): array
    {
        return ['fondo:id_fondo,codigo'];
    }

    protected function columnaFecha(): ColumnaDeInforme
    {
        return ColumnaDeInforme::make('fecha', 'Fecha')->fecha()->ordenable();
    }
}
