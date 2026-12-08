<?php
return [
    'name'  => env('APP_NAME', 'FLICKS'),
    'env'   => env('APP_ENV', 'production'),
    'debug' => filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN),
    'url'   => rtrim((string) env('APP_URL', 'http://localhost/cinemora/public'), '/'),
    'key'   => env('APP_KEY', ''),
    'db' => [
        'host' => env('DB_HOST', 'sql213.infinityfree.com'),
        'port' => env('DB_PORT', '3306'),
        'name' => env('DB_NAME', 'if0_43636228_cinemora'),
        'user' => env('DB_USER', 'if0_43636228'),
        'pass' => env('DB_PASS', 'basheeR2685'),
    ],
    'mail' => [
        'host' => env('SMTP_HOST', ''),
        'port' => (int) env('SMTP_PORT', 587),
        'user' => env('SMTP_USER', ''),
        'pass' => env('SMTP_PASS', ''),
        'from' => env('SMTP_FROM', ''),
        'encryption' => env('SMTP_ENCRYPTION', 'tls'),
        'enabled' => env('SMTP_HOST', '') !== '',
    ],
    'oauth' => [
        'google' => [
            'client_id' => env('GOOGLE_CLIENT_ID', ''),
            'client_secret' => env('GOOGLE_CLIENT_SECRET', ''),
        ],
        'apple' => [
            'service_id' => env('APPLE_SERVICE_ID', ''),
            'team_id' => env('APPLE_TEAM_ID', ''),
            'key_id' => env('APPLE_KEY_ID', ''),
            'private_key_path' => env('APPLE_PRIVATE_KEY_PATH', ''),
        ],
    ],
    'tmdb' => [
        'key'     => env('TMDB_API_KEY', ''),
        'token'   => env('TMDB_READ_TOKEN', ''),
        'base'    => rtrim((string) env('TMDB_BASE_URL', 'https://api.themoviedb.org/3'), '/'),
        'enabled' => env('TMDB_API_KEY', '') !== '' || env('TMDB_READ_TOKEN', '') !== '',
    ],
    'cache' => [
        'driver' => env('CACHE_DRIVER', 'file'),
        'redis'  => ['host' => env('REDIS_HOST', '127.0.0.1'), 'port' => (int) env('REDIS_PORT', 6379), 'password' => env('REDIS_PASSWORD', ''), 'db' => (int) env('REDIS_DB', 0)],
        'session_driver' => env('SESSION_DRIVER', 'file'),
    ],
    'session_secure' => filter_var(env('SESSION_SECURE', false), FILTER_VALIDATE_BOOLEAN),
];
