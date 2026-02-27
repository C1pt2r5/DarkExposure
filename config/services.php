<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Tor Proxy Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Tor SOCKS5 proxy integration. All external HTTP
    | requests should be routed through Tor for anonymity.
    |
    */

    'tor' => [
        'enabled' => env('TOR_ENABLED', true),
        'host' => env('TOR_PROXY_HOST', '127.0.0.1'),
        'port' => env('TOR_PROXY_PORT', '9050'),
        'timeout' => env('TOR_TIMEOUT', 60),
        'verify_ssl' => env('TOR_VERIFY_SSL', false),
        'control_host' => env('TOR_CONTROL_HOST', '127.0.0.1'), // Added
        'control_port' => env('TOR_CONTROL_PORT', '9051'),
        'control_password' => env('TOR_CONTROL_PASSWORD'),
    ],

    'screenshot' => [
        'url' => env('SCREENSHOT_SERVICE_URL', 'http://127.0.0.1:5000/capture'),
    ],

];
