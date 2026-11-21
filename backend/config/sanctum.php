<?php

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;

return [

    /*
     * Origins whose requests to /api/v1 are authenticated with the session cookie (the website,
     * frontend/). Everything else must send a Bearer token (business API keys).
     */
    'stateful' => array_values(array_filter(array_map('trim', explode(',', (string) env('SANCTUM_STATEFUL_DOMAINS', 'localhost:3000'))))),

    /*
     * Session guards Sanctum checks for those requests. Deliberately empty until the website's own
     * "client" guard exists: the admin panel's "web" session must never authenticate API routes
     * (cookies are not port-scoped, so localhost:3000 also sends the admin's cookie for :8010).
     */
    'guard' => [],

    'expiration' => null,

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', 'kn_'),

    'middleware' => [
        'authenticate_session' => AuthenticateSession::class,
        'encrypt_cookies' => EncryptCookies::class,
        'validate_csrf_token' => ValidateCsrfToken::class,
    ],

];
