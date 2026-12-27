<?php

$rawOrigins = (string) env('API_CORS_ALLOWED_ORIGINS', '');
$allowedOrigins = array_values(array_filter(array_map(
    fn (string $o) => rtrim(trim($o), '/'),
    explode(',', $rawOrigins)
)));

if (env('APP_URL')) {
    $appUrl = rtrim((string) env('APP_URL'), '/');
    if ($appUrl !== '' && !in_array($appUrl, $allowedOrigins, true)) {
        $allowedOrigins[] = $appUrl;
    }
}

$allowedPatterns = [
    // Subdominios propios de Dataplus
    '#^https://([a-z0-9-]+\.)?dataplus\.cu$#i',
    // Previews y apps desplegadas de Google AI Studio (Cloud Run)
    '#^https://ais-(dev|pre)-[a-z0-9-]+\.[a-z0-9-]+\.run\.app$#i',
    // WebView / Capacitor / Ionic / pruebas locales de la APK
    '#^(capacitor|ionic|https?)://localhost(:\d+)?$#i',
    '#^https?://127\.0\.0\.1(:\d+)?$#i',
];

$rawPatterns = (string) env('API_CORS_ALLOWED_ORIGINS_PATTERNS', '');
foreach (array_filter(array_map('trim', explode(',', $rawPatterns))) as $pattern) {
    $allowedPatterns[] = $pattern;
}

return [
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => $allowedPatterns,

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
