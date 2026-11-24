<?php

use SistemaIcu\Documentacion\AnfitrionPorDefecto;

return [

    /*
    | La clase del sistema anfitrión que conecta la guía con él: tema del panel,
    | disco de archivos, avisos al usuario y logo del PDF. Debe implementar
    | SistemaIcu\Documentacion\Contracts\Anfitrion.
    */
    'anfitrion' => AnfitrionPorDefecto::class,

    /*
    | Modelo de usuario del sistema anfitrión.
    */
    'modelo_usuario' => 'App\\Models\\User',

    /*
    | Datos de demostración para las capturas (guia:capturar). El seeder vive en
    | el sistema anfitrión porque usa sus modelos. La base indicada se borra y
    | se reconstruye en cada corrida: nunca debe ser una base con datos reales.
    */
    'demo' => [
        'seeder' => null,
        'base_de_datos' => 'guia_demo',
        'email' => null,
        'password' => null,
        // Reloj detenido en el servidor de capturas (misma fecha que el seeder anfitrión).
        'fecha' => '2026-06-15 10:00:00',
    ],

    /*
    | Los PDF generados se borran pasado este número de días; se regeneran al pedirlos.
    */
    'pdf' => [
        'dias_de_vigencia' => 30,
        'chrome' => env('BROWSERSHOT_CHROME_PATH'),
    ],

];
