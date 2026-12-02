<?php

namespace App\Filament\Clusters\Informes\Tablas\Accesos;

use App\Models\AzureAd;
use App\Support\Informes\ColumnaDeInforme;

class AccesosAzureAdTabla extends TablaDeAccesos
{
    public static function getEtiqueta(): string
    {
        return 'Azure AD';
    }

    protected function nombreDeArchivo(): string
    {
        return 'accesos-azure-ad';
    }

    protected static function modelo(): string
    {
        return AzureAd::class;
    }

    protected function columnasDelRecurso(): array
    {
        return [
            ColumnaDeInforme::make('iniciales', 'Iniciales'),
            ColumnaDeInforme::make('sincronizacion', 'Sincronización'),
            ColumnaDeInforme::make('mfa', 'MFA')->booleano(),
        ];
    }
}
