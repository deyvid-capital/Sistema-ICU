<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Casos que una sincronización con Microsoft Graph deja para el administrador.
 */
enum TipoIncidenciaGraph: string implements HasLabel
{
    case UsuarioOmitido = 'usuario_omitido';
    case UsuarioSinFicha = 'usuario_sin_ficha';
    case SkuDesconocido = 'sku_desconocido';
    case AsignacionOmitida = 'asignacion_omitida';
    case ConflictoGraphId = 'conflicto_graph_id';
    case Throttling = 'throttling';
    case Http = 'http';
    case Cupo = 'cupo';

    public function getLabel(): string
    {
        return match ($this) {
            self::UsuarioOmitido => 'Usuario omitido',
            self::UsuarioSinFicha => 'Sin ficha en ICU',
            self::SkuDesconocido => 'Licencia con error',
            self::AsignacionOmitida => 'Asignación omitida',
            self::ConflictoGraphId => 'Conflicto de cuenta',
            self::Throttling => 'Límite de Microsoft',
            self::Http => 'Error de Microsoft',
            self::Cupo => 'Cupo superado',
        };
    }
}
