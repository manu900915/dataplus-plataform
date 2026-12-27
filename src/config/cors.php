<?php

$rawOrigins = (string) env('API_CORS_ALLOWED_ORIGINS', '');
$allowedOrigins = array_values(array_filter(array_map('trim', explode(',', $rawOrigins))));

if (empty($allowedOrigins) && env('APP_URL')) {
    $allowedOrigins = [rtrim((string) env('APP_URL'), '/')];
}

return [
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Accept',
        'Authorization',
        'Content-Type',
        'Origin',
        'X-Requested-With',
    ],

    'exposed_headers' => ['Content-Disposition'],

    'max_age' => 3600,

    // Autenticación exclusivamente por Authorization: Bearer (sin cookies de sesión).
    'supports_credentials' => false,
];
