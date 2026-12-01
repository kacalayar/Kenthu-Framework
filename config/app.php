<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'Kenthu Framework'),
    'env' => env('APP_ENV', 'local'),
    'debug' => filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOL),
    'key' => env('APP_KEY', 'kenthu-dev-secret-change-in-prod'),
    'url' => env('APP_URL', 'http://127.0.0.1:8000'),

    'database' => [
        'driver' => env('DB_DRIVER', 'sqlite'),
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => env('DB_PORT', '3306'),
        'database' => env('DB_DATABASE', 'storage/database.sqlite'),
        'username' => env('DB_USERNAME', ''),
        'password' => env('DB_PASSWORD', ''),
    ],

    'cors' => [
        'allowed_origins' => env('CORS_ALLOWED_ORIGINS', '*'),
        'allowed_methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
        'allowed_headers' => 'Content-Type, Authorization, X-Requested-With',
    ],

    'log_channel' => env('LOG_CHANNEL', 'stderr'),
    'cache_driver' => env('CACHE_DRIVER', 'file'),

    'redis' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'port' => (int) env('REDIS_PORT', 6379),
        'password' => env('REDIS_PASSWORD', ''),
        'database' => (int) env('REDIS_DB', 0),
        'tls' => filter_var(env('REDIS_TLS', false), FILTER_VALIDATE_BOOL),
        'cluster_nodes' => array_values(array_filter(array_map('trim', explode(',', (string) env('REDIS_CLUSTER_NODES', ''))))),
    ],

    'modules' => [
        \Modules\Welcome\Module::class,
        // Optional ecosystem modules:
        // \Modules\Horizon\Module::class,
        // \Modules\Telescope\Module::class,
        // \Modules\Broadcast\Module::class,
    ],
];
