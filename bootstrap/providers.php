<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use CapitalSafi\Apariencia\AparienciaServiceProvider;
use CapitalSafi\Breezy\BreezyServiceProvider;
use CapitalSafi\Shield\FilamentShieldServiceProvider;
use SistemaIcu\Documentacion\DocumentacionPanelProvider;
use SistemaIcu\Documentacion\DocumentacionServiceProvider;

/*
 * Los módulos internos (packages/) van primero: antes eran paquetes Composer y
 * Laravel los cargaba antes que los providers de la aplicación.
 */
return [
    AparienciaServiceProvider::class,
    BreezyServiceProvider::class,
    FilamentShieldServiceProvider::class,
    DocumentacionServiceProvider::class,
    DocumentacionPanelProvider::class,
    AppServiceProvider::class,
    AdminPanelProvider::class,
];
