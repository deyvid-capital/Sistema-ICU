<?php

use Filament\Support\Icons\Heroicon;

return [
    'titulo' => 'Equipos',
    'grupo' => 'Equipos',
    'icono' => Heroicon::OutlinedComputerDesktop,
    'orden' => 10,
    'resumen' => 'Registrar las laptops y computadoras, consultar su ficha y controlar su estado.',
    'permiso' => 'ViewAny:Equipo',
    'secciones' => [
        ['slug' => 'ver-y-buscar', 'titulo' => 'Ver y buscar'],
        ['slug' => 'registrar', 'titulo' => 'Registrar un equipo', 'permiso' => 'Create:Equipo'],
        ['slug' => 'editar-y-estado', 'titulo' => 'Editar y cambiar estado', 'permiso' => 'Update:Equipo'],
        ['slug' => 'eliminar', 'titulo' => 'Eliminar y restaurar', 'permiso' => 'Delete:Equipo'],
    ],
];
