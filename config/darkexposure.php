<?php

/**
 * DarkExposure Configuration
 * 
 * Configuration for the DarkExposure dark web monitoring platform
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Tor Configuration
    |--------------------------------------------------------------------------
    */
    'tor' => [
        'proxy' => env('TOR_PROXY', 'socks5://127.0.0.1:9050'),
        'control_port' => env('TOR_CONTROL_PORT', '9051'),
        'control_password' => env('TOR_CONTROL_PASSWORD', ''),
        'circuit_renewal_interval' => env('TOR_RENEWAL_INTERVAL', 600), // seconds
        'max_requests_per_circuit' => env('TOR_MAX_REQUESTS', 1000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Scraping Configuration
    |--------------------------------------------------------------------------
    */
    'scraping' => [
        'enabled_sources' => [
            'BreachForums',
            'XSS',
            'Dread',
            'Telegram',
            'PasteBin',
        ],
        'request_delay' => env('SCRAPE_DELAY', 3), // seconds between requests
        'user_agents' => [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:121.0) Gecko/20100101 Firefox/121.0',
        ],
        'max_retries' => 3,
        'timeout' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Configuration
    |--------------------------------------------------------------------------
    */
    'ai' => [
        'provider' => env('AI_PROVIDER', 'grok'), // grok, claude, openai
        'fallback_provider' => env('AI_FALLBACK_PROVIDER', 'openai'),
        'model' => env('AI_MODEL', 'grok-beta'),
        'max_tokens' => 1500,
        'temperature' => 0.3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Risk Score Weights
    |--------------------------------------------------------------------------
    */
    'risk_weights' => [
        'credentials' => 30,
        'database' => 25,
        'credit_cards' => 35,
        'source_code' => 20,
        'api_keys' => 25,
        'ssn' => 30,
        'crypto' => 20,
        'executive' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Tier Configuration
    |--------------------------------------------------------------------------
    */
    'tiers' => [
        'free' => [
            'name' => 'Free',
            'price' => 0,
            'daily_searches' => 3,
            'domain_limit' => 1,
            'real_time_alerts' => false,
            'screenshots' => false,
            'api_access' => false,
            'evidence_downloads' => false,
            'whitelabel' => false,
            'takedown_service' => false,
            'support' => 'community',
        ],
        'basic' => [
            'name' => 'Basic',
            'price' => 49,
            'daily_searches' => 50,
            'domain_limit' => 5,
            'real_time_alerts' => 'daily',
            'screenshots' => 'view_only',
            'api_access' => false,
            'evidence_downloads' => false,
            'whitelabel' => false,
            'takedown_service' => false,
            'support' => 'email',
        ],
        'pro' => [
            'name' => 'Professional',
            'price' => 199,
            'daily_searches' => -1, // unlimited
            'domain_limit' => 50,
            'real_time_alerts' => true,
            'screenshots' => true,
            'api_access' => true,
            'api_limit' => 10000,
            'evidence_downloads' => true,
            'whitelabel' => false,
            'takedown_service' => false,
            'support' => 'priority',
        ],
        'enterprise' => [
            'name' => 'Enterprise',
            'price' => 499,
            'daily_searches' => -1,
            'domain_limit' => -1,
            'real_time_alerts' => true,
            'screenshots' => true,
            'api_access' => true,
            'api_limit' => -1,
            'evidence_downloads' => true,
            'whitelabel' => true,
            'takedown_service' => true,
            'support' => 'dedicated',
            'dedicated_node' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Evidence Package Configuration
    |--------------------------------------------------------------------------
    */
    'evidence' => [
        'password' => 'infected',
        'max_attachment_size' => 100 * 1024 * 1024, // 100MB
        'expiry_days' => 7,
        'include_malware' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Alert Configuration
    |--------------------------------------------------------------------------
    */
    'alerts' => [
        'cooldown_minutes' => 30,
        'max_alerts_per_day' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | API Rate Limits (requests per minute)
    |--------------------------------------------------------------------------
    */
    'rate_limits' => [
        'free' => 10,
        'basic' => 60,
        'pro' => 300,
        'enterprise' => 1000,
    ],
];
