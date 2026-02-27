<?php

return [
    'tor' => [
        // Enable rotating identity via Tor control port
        'rotate_identity' => env('DARKWEB_TOR_ROTATE', true),
        'control_host' => env('TOR_CONTROL_HOST', '127.0.0.1'),
        'control_port' => env('TOR_CONTROL_PORT', 9051),
    ],

    'scrapers' => [
        'cloudflare_solver' => [
            'enabled' => env('DARKWEB_CLOUDFLARE_SOLVER', false),
            'python_binary' => env('DARKWEB_PYTHON', 'python3'),
            'script_path' => env('DARKWEB_CLOUDFLARE_SCRIPT', 'scripts/solve_captcha.py'),
            'timeout' => env('DARKWEB_CLOUDFLARE_TIMEOUT', 120),
        ],

        // Generic toggles for scrapers
        'enabled' => env('DARKWEB_SCRAPERS_ENABLED', true),
    ],
];
