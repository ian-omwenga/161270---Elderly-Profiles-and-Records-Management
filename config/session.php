<?php

use Illuminate\Support\Str;

return [

    /* Session storage driver */
    'driver' => env('SESSION_DRIVER', 'database'),

    /* Session idle timeout in minutes */
    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    /* Encrypt stored session payload */
    'encrypt' => env('SESSION_ENCRYPT', false),

    /* Directory for file-based sessions */
    'files' => storage_path('framework/sessions'),

    /* Database connection for session storage */
    'connection' => env('SESSION_CONNECTION'),

    /* Database table used for sessions */
    'table' => env('SESSION_TABLE', 'sessions'),

    /* Cache store for cache-driven sessions */
    'store' => env('SESSION_STORE'),

    /* Session garbage collection probability */
    'lottery' => [2, 100],

    /* Session cookie name */
    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug((string) env('APP_NAME', 'laravel')).'-session'
    ),

    /* Session cookie URL path */
    'path' => env('SESSION_PATH', '/'),

    /* Session cookie domain scope */
    'domain' => env('SESSION_DOMAIN'),

    /* Send cookies over HTTPS only when enabled */
    'secure' => env('SESSION_SECURE_COOKIE'),

    /* Restrict cookie access to HTTP requests only */
    'http_only' => env('SESSION_HTTP_ONLY', true),

    /* Cross-site request cookie policy */
    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    /* Partitioned third-party cookie setting */
    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

];
