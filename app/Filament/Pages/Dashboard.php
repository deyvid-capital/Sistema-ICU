<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/**
 * Dashboard principal: KPIs a lo ancho, charts de dos en dos y tablas debajo.
 * Los widgets se descubren en app/Filament/Widgets y se ordenan con su $sort
 * (los del Centro de Informes quedan fuera, ver getWidgets()).
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dashboard';

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }

    /**
     * Los widgets del Centro de Informes se registran en el panel solo para que
     * Shield les cree permiso: se muestran en su propio panel de control.
     */
    public function getWidgets(): array
    {
        return array_values(array_filter(
            parent::getWidgets(),
            fn (string $widget): bool => ! str_starts_with($widget, 'App\\Filament\\Clusters\\Informes\\'),
        ));
    }
}
