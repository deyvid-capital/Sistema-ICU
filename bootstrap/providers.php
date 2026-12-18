<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use SistemaIcu\Documentacion\DocumentacionPanelProvider;
use SistemaIcu\Documentacion\DocumentacionServiceProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    DocumentacionServiceProvider::class,
    DocumentacionPanelProvider::class,
];
