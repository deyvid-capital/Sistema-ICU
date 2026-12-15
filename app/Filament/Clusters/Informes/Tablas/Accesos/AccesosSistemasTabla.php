<?php

namespace App\Filament\Clusters\Informes\Tablas\Accesos;

use App\Models\AccesoSistema;
use App\Support\Informes\ColumnaDeInforme;

class AccesosSistemasTabla extends TablaDeAccesos
{
    public static function getEtiqueta(): string
    {
        return 'Sistemas';
    }

    protected function nombreDeArchivo(): string
    {
        return 'accesos-sistemas';
    }

    protected static function modelo(): string
    {
        return AccesoSistema::class;
    }

    protected function columnasDelRecurso(): array
    {
        return [
            ColumnaDeInforme::make('sistema.nombre_sistema', 'Sistema'),
            ColumnaDeInforme::make('usuario_sistema', 'Usuario del sistema'),
            ColumnaDeInforme::make('niveles_texto', 'Nivel de acceso')
                ->valor(fn (AccesoSistema $acceso): ?string => $acceso->niveles_texto),
            ColumnaDeInforme::make('fecha_fin', 'Hasta')->fecha(),
        ];
    }

    protected function relacionesDelRecurso(): array
    {
        return ['sistema', 'nivelesAcceso'];
    }

    protected function columnaFecha(): ColumnaDeInforme
    {
        return ColumnaDeInforme::make('fecha_inicio', 'Desde')->fecha()->ordenable();
    }
}
