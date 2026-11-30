<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    | Microsoft Graph (solo lectura de licencias). La conexión se administra en
    | Configuración → Microsoft 365; estos valores solo se usan como respaldo
    | mientras la fila de `graph_settings` está desactivada y MSGRAPH_ACTIVO=true.
    */
    'msgraph' => [
        'activo' => (bool) env('MSGRAPH_ACTIVO', false),
        'tenant_id' => env('MSGRAPH_TENANT_ID'),
        'client_id' => env('MSGRAPH_CLIENT_ID'),
        'dominio' => env('MSGRAPH_DOMINIO', 'capitalsafi.com'),
        'client_secret' => env('MSGRAPH_CLIENT_SECRET'),
        'certificado_ruta' => env('MSGRAPH_CERTIFICADO_RUTA'),
        'certificado_password' => env('MSGRAPH_CERTIFICADO_PASSWORD'),
        'base_url' => env('MSGRAPH_BASE_URL', 'https://graph.microsoft.com/v1.0'),
        'login_url' => env('MSGRAPH_LOGIN_URL', 'https://login.microsoftonline.com'),
        'timeout_solicitud' => (int) env('MSGRAPH_TIMEOUT_SOLICITUD', 30),
        'tiempo_maximo_corrida' => (int) env('MSGRAPH_TIEMPO_MAXIMO_CORRIDA', 900),
        'reintentos' => (int) env('MSGRAPH_REINTENTOS', 4),
        'espera_maxima_reintento' => (int) env('MSGRAPH_ESPERA_MAXIMA_REINTENTO', 60),
    ],

    'browsershot' => [
        'chrome_path' => env('BROWSERSHOT_CHROME_PATH'),
    ],

];
