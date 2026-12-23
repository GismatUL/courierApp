<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Card payments (Clients\Payments\PaymentProvider). "test" = the placeholder provider: its checkout is a
    // page on the website where a person chooses success or failure. It refuses to run in production.
    'payments' => [
        'provider' => env('PAYMENT_PROVIDER', 'test'),
        'return_url' => rtrim(explode(',', (string) env('FRONTEND_URL', 'http://localhost:3000'))[0], '/'),
        'min_top_up' => 1,
        'max_top_up' => 5000,
    ],

    // Address suggestions and coordinates (App\Shared\Maps\AddressSearch): "photon" (free, OpenStreetMap) or "none".
    // The public Photon server is fair-use; point PHOTON_URL at a self-hosted one when traffic grows.
    'maps' => [
        'provider' => env('MAPS_PROVIDER', 'photon'),
        'photon_url' => env('PHOTON_URL', 'https://photon.komoot.io'),
        // OSRM server that gives the road path drawn on the order map; empty = a straight dashed line.
        'osrm_url' => rtrim((string) env('OSRM_URL', ''), '/'),
    ],

];
