<?php

namespace App\Filament\Widgets\SincronizacionLicencias;

use App\Filament\Clusters\Configuracion\Pages\SincronizacionLicencias;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\TableWidget;

/**
 * Base de cada pestaña de la página de sincronización de licencias. No se
 * descubre como widget suelto: hereda el permiso de la página.
 */
abstract class PestanaSincronizacion extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * Corrida que se está mirando en la página.
     */
    public ?int $corridaId = null;

    abstract public static function getEtiqueta(): string;

    abstract public static function getIcono(): Heroicon;

    public static function canView(): bool
    {
        return SincronizacionLicencias::canAccess();
    }
}
