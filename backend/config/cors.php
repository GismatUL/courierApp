<?php

/*
 * The website (frontend/) calls /api/v1 from another origin (localhost:3000 → :8010, kuryer.net →
 * api.kuryer.net) with the Sanctum session cookie, so only its own origins are allowed, with credentials.
 */
return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('FRONTEND_URL', 'http://localhost:3000'))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => ['Retry-After', 'X-RateLimit-Limit', 'X-RateLimit-Remaining'],

    'max_age' => 600,

    'supports_credentials' => true,

];
