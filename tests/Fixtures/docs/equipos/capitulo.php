<?php

return [
    'titulo' => 'Capítulo de equipos',
    'grupo' => 'Equipos',
    'orden' => 10,
    'permiso' => 'ViewAny:Equipo',
    'secciones' => [
        ['slug' => 'ver', 'titulo' => 'Ver equipos'],
        ['slug' => 'registrar', 'titulo' => 'Registrar equipo', 'permiso' => 'Create:Equipo'],
    ],
];
