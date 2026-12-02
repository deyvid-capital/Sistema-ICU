<?php

namespace App\Filament\Clusters\Informes\Tablas\Accesos;

use App\Models\AccesoVirtual;
use App\Support\Informes\ColumnaDeInforme;

class AccesosVirtualTabla extends TablaDeAccesos
{
    public static function getEtiqueta(): string
    {
        return 'Virtual';
    }

    protected function nombreDeArchivo(): string
    {
        return 'accesos-virtual';
    }

    protected static function modelo(): string
    {
        return AccesoVirtual::class;
    }

    protected function columnasDelRecurso(): array
    {
        return [
            ColumnaDeInforme::make('virtual.maquina_virtual', 'Máquina virtual'),
            ColumnaDeInforme::make('recursoVpn.nombre_vpn', 'VPN'),
        ];
    }

    protected function relacionesDelRecurso(): array
    {
        return ['virtual', 'recursoVpn'];
    }
}
