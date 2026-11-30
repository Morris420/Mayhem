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

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],
    #allowed-origins tells the laravel API what frontend origin it listens to (my frontend)
    // + the Android app's web view (capacitor.config.json: hostname app.mayhem, https scheme).
    // The app is deliberately NOT a Sanctum "stateful" domain: it signs in with bearer tokens.
    'allowed_origins' => ['http://localhost:5173', 'https://app.mayhem'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
