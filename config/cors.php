<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    //CORS POR DEFECTO
    //'paths' => ['api/*', 'sanctum/csrf-cookie'],

    //CORS PATHS PARA LOCAL
    'paths' => ['*'],
    
    //CORS PATHS PARA ENTORNOS DE PRODUCCION
    //'paths' => ['api/*', 'storage/*', 'sanctum/csrf-cookie', '/'],

    'allowed_methods' => ['*'],

    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
