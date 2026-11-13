<?php

use Filament\Support\Icons\Heroicon;

return [
    'titulo' => 'Primeros pasos',
    'grupo' => null,
    'icono' => Heroicon::OutlinedRocketLaunch,
    'orden' => 1,
    'resumen' => 'Entrar al sistema, moverse por los módulos y cuidar tu cuenta.',
    'permiso' => null,
    'secciones' => [
        ['slug' => 'entrar', 'titulo' => 'Entrar al sistema'],
        ['slug' => 'navegar', 'titulo' => 'Moverse por el sistema'],
        ['slug' => 'mi-perfil', 'titulo' => 'Mi perfil y seguridad'],
    ],
];
