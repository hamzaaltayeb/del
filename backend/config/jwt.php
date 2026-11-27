<?php

return [
    'secret' => env('JWT_SECRET', ''),
    'algorithm' => 'HS256',
    'issuer' => env('JWT_ISSUER', 'nile-health-api'),
    'audience' => env('JWT_AUDIENCE', 'nile-health-web'),
    'access_ttl_seconds' => (int) env('JWT_TTL_SECONDS', 900),
    'refresh_ttl_seconds' => (int) env('REFRESH_TTL_SECONDS', 604800),
    'refresh_cookie_name' => env('REFRESH_COOKIE_NAME', 'nh_refresh_token'),
    'cookie_secure' => filter_var(env('COOKIE_SECURE', false), FILTER_VALIDATE_BOOLEAN),
    'cookie_same_site' => env('COOKIE_SAME_SITE', 'Lax'),
    'allowed_origins' => array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', 'http://localhost:8080,http://127.0.0.1:8080,http://localhost:5173,http://127.0.0.1:5173'))
    )),
];
