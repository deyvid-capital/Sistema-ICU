<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tipo de morph en las migraciones
    |--------------------------------------------------------------------------
    |
    | Valores permitidos: morphs | uuidMorphs | ulidMorphs
    | - morphs: columnas integer (id típico de Laravel)
    | - uuidMorphs: columnas UUID (como Sistema ICU)
    | - ulidMorphs: columnas ULID
    |
    | Se lee al publicar/ejecutar las migraciones del paquete.
    |
    */
    'morph_type' => env('BREEZY_MORPH_TYPE', 'morphs'),

];
