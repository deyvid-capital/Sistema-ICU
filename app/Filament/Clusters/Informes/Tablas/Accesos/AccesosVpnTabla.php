<?php

namespace App\Filament\Clusters\Informes\Tablas\Accesos;

use App\Models\UsuarioFortitoken;
use App\Support\Informes\ColumnaDeInforme;

class AccesosVpnTabla extends TablaDeAccesos
{
    public static function getEtiqueta(): string
    {
        return 'VPN (FortiToken)';
    }

    protected function nombreDeArchivo(): string
    {
        return 'accesos-vpn';
    }

    protected static function modelo(): string
    {
        return UsuarioFortitoken::class;
    }

    protected function columnasDelRecurso(): array
    {
        return [
            ColumnaDeInforme::make('nombre_token', 'Token'),
        ];
    }
}
