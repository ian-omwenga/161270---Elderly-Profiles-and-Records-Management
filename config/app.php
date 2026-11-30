<?php

return [

    /* Application name */
    'name' => env('APP_NAME', 'Laravel'),

    /* Current runtime environment */
    'env' => env('APP_ENV', 'production'),

    /* Enable detailed error output in debug mode */
    'debug' => (bool) env('APP_DEBUG', false),

    /* Base application URL */
    'url' => env('APP_URL', 'http://localhost'),

    /* Default application timezone */
    'timezone' => 'UTC',

    /* Localization settings */
    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /* Encryption key and cipher */
    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /* Maintenance mode driver configuration */
    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
