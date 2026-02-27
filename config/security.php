<?php

/**
 * DarkExposure Security Configuration
 * 
 * Comprehensive security settings for SOC2, GDPR, ISO 27001, PCI-DSS compliance
 * Implements NIST 800-63B, OWASP ASVS Level 2, CIS Controls v8
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Password Policy (NIST 800-63B Compliant)
    |--------------------------------------------------------------------------
    */
    'password' => [
        'min_length' => 12,
        'max_length' => 128,
        'require_uppercase' => true,
        'require_lowercase' => true,
        'require_numbers' => true,
        'require_symbols' => true,
        'prevent_common' => true, // Check against leaked password database
        'prevent_reuse' => 5, // Cannot reuse last 5 passwords
        'expiry_days' => null, // No forced expiry (NIST recommendation)
        'lockout_attempts' => 5,
        'lockout_duration_minutes' => 15,
        'hash_algorithm' => PASSWORD_ARGON2ID,
        'hash_options' => [
            'memory_cost' => 65536, // 64MB
            'time_cost' => 4,
            'threads' => 4,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Session Security
    |--------------------------------------------------------------------------
    */
    'session' => [
        'lifetime' => 120, // 2 hours
        'absolute_lifetime' => 43200, // 12 hours max (requires re-auth)
        'expire_on_close' => true,
        'encrypt' => true,
        'http_only' => true,
        'secure' => true, // HTTPS only
        'same_site' => 'strict',
        'domain' => null,
        'fingerprint' => true, // Device fingerprinting
        'rotate_on_login' => true, // Prevent session fixation
        'single_device' => false, // Allow multiple device sessions
        'concurrent_limit' => 5, // Max concurrent sessions per user
    ],

    /*
    |--------------------------------------------------------------------------
    | Two-Factor Authentication
    |--------------------------------------------------------------------------
    */
    'two_factor' => [
        'enabled' => true,
        'enforce_for_roles' => ['owner', 'admin', 'analyst'],
        'enforce_for_actions' => [
            'evidence.download',
            'team.delete',
            'user.suspend',
            'api_key.create',
            'webhook.create',
            'settings.security',
            'data.export',
        ],
        'remember_device_days' => 30,
        'backup_codes_count' => 8,
        'backup_codes_length' => 8,
        'totp' => [
            'digits' => 6,
            'interval' => 30, // seconds
            'window' => 1, // allow 1 step before/after
            'issuer' => 'DarkExposure',
            'algorithm' => 'sha1',
        ],
        'webauthn' => [
            'enabled' => true,
            'attestation' => 'direct',
            'user_verification' => 'required',
            'resident_credential' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting Configuration
    |--------------------------------------------------------------------------
    */
    'rate_limiting' => [
        'login' => [
            'max_attempts' => 5,
            'decay_minutes' => 15,
            'lockout_multiplier' => 2, // Double lockout time on repeated violations
        ],
        'api' => [
            'free' => ['limit' => 10, 'window' => 60],
            'basic' => ['limit' => 60, 'window' => 60],
            'pro' => ['limit' => 300, 'window' => 60],
            'enterprise' => ['limit' => 1000, 'window' => 60],
        ],
        'search' => [
            'free' => ['limit' => 3, 'window' => 86400], // 3/day
            'basic' => ['limit' => 50, 'window' => 86400], // 50/day
            'pro' => ['limit' => -1], // unlimited
            'enterprise' => ['limit' => -1],
        ],
        'password_reset' => [
            'max_attempts' => 3,
            'decay_minutes' => 60,
        ],
        'file_upload' => [
            'max_uploads' => 10,
            'window_minutes' => 60,
        ],
        'webhook' => [
            'max_calls' => 1000,
            'window_minutes' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | File Upload Security
    |--------------------------------------------------------------------------
    */
    'file_upload' => [
        'max_size' => 104857600, // 100MB in bytes
        'allowed_mime_types' => [
            'image/png',
            'image/jpeg',
            'image/gif',
            'application/pdf',
            'text/csv',
            'text/plain',
            'application/zip',
            'application/x-zip-compressed',
        ],
        'allowed_extensions' => ['png', 'jpg', 'jpeg', 'gif', 'pdf', 'csv', 'txt', 'zip'],
        'scan_for_malware' => true,
        'clamav_socket' => env('CLAMAV_SOCKET', '/var/run/clamav/clamd.ctl'),
        'clamav_host' => env('CLAMAV_HOST', '127.0.0.1'),
        'clamav_port' => env('CLAMAV_PORT', 3310),
        'quarantine_infected' => true,
        'quarantine_path' => storage_path('app/quarantine'),
        'store_outside_webroot' => true,
        'randomize_filename' => true,
        'preserve_original_name' => true, // Store in database
    ],

    /*
    |--------------------------------------------------------------------------
    | Encryption Configuration
    |--------------------------------------------------------------------------
    */
    'encryption' => [
        'algorithm' => 'aes-256-gcm',
        'key_rotation_days' => 90,
        'key_rotation_warning_days' => 14,
        'encrypted_columns' => [
            'users' => ['two_factor_secret', 'recovery_codes', 'backup_email'],
            'api_tokens' => ['token', 'abilities'],
            'teams' => ['stripe_secret', 'webhook_secret'],
            'leak_attachments' => ['file_path', 'metadata'],
        ],
        'field_level_encryption' => true,
        'hkdf' => [
            'algorithm' => 'sha256',
            'length' => 32,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit Logging Configuration
    |--------------------------------------------------------------------------
    */
    'audit' => [
        'enabled' => true,
        'log_reads' => false, // Don't log every SELECT (performance)
        'log_writes' => true, // Log all INSERT/UPDATE/DELETE
        'log_authentication' => true,
        'log_authorization_failures' => true,
        'log_data_access' => true, // Log access to sensitive data
        'log_admin_actions' => true,
        'anonymize_ip' => true,
        'ip_salt_rotation_hours' => 24,
        'retention_days' => 365,
        'legal_hold_retention_years' => 7,
        'immutable' => true, // Prevent UPDATE/DELETE on audit logs
        'include_user_agent' => true,
        'include_session_id' => true,
        'include_request_id' => true,
        'sensitive_fields' => [
            'password',
            'password_confirmation',
            'two_factor_secret',
            'recovery_codes',
            'api_key',
            'credit_card',
            'ssn',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Compliance Configuration
    |--------------------------------------------------------------------------
    */
    'compliance' => [
        'gdpr' => [
            'enabled' => true,
            'data_controller_name' => env('GDPR_DATA_CONTROLLER', 'DarkExposure'),
            'data_controller_contact' => env('GDPR_CONTACT_EMAIL', 'dpo@darkexposure.onion'),
            'data_retention_days' => 90,
            'breach_notification_hours' => 72,
            'supervisory_authority_email' => env('GDPR_AUTHORITY_EMAIL'),
            'allow_data_export' => true,
            'allow_data_deletion' => true,
            'default_legal_basis' => 'legitimate_interest',
            'dpo_name' => env('DPO_NAME', 'Data Protection Officer'),
        ],
        'ccpa' => [
            'enabled' => true,
            'do_not_sell' => true,
            'opt_out_notice' => 'We do not sell personal information.',
        ],
        'pci_dss' => [
            'enabled' => true,
            'merchant_level' => 1,
            'self_assessment' => false,
            'qsa_auditor' => env('QSA_AUDITOR'),
        ],
        'soc2' => [
            'enabled' => true,
            'type' => 'II',
            'trust_services_criteria' => ['security', 'availability', 'confidentiality'],
            'audit_period_months' => 12,
        ],
        'iso27001' => [
            'enabled' => true,
            'version' => '2022',
            'certification_body' => env('ISO_CERTIFICATION_BODY'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | IP Whitelist Configuration
    |--------------------------------------------------------------------------
    */
    'ip_whitelist' => [
        'admin_panel' => [], // Empty = allow all (use VPN instead)
        'horizon_dashboard' => [], // Restrict Horizon access
        'filament_admin' => [], // Restrict Filament access
        'allowed_countries' => null, // null = all countries, or ['US', 'EU', 'GB']
        'blocked_countries' => [], // Block specific countries
        'blocked_asns' => [], // Block specific ASNs
        'tor_exit_nodes_allowed' => true, // Allow Tor exit nodes
        'vpn_allowed' => true, // Allow VPN connections
    ],

    /*
    |--------------------------------------------------------------------------
    | Honeypot Configuration
    |--------------------------------------------------------------------------
    */
    'honeypot' => [
        'enabled' => true,
        'field_name' => 'website', // Invisible field, bots fill it
        'time_threshold_seconds' => 2, // If form submitted faster than this, it's a bot
        'log_attempts' => true,
        'block_ip' => true,
        'block_duration_hours' => 24,
    ],

    /*
    |--------------------------------------------------------------------------
    | Device Fingerprinting
    |--------------------------------------------------------------------------
    */
    'fingerprinting' => [
        'enabled' => true,
        'canvas' => true,
        'webgl' => true,
        'audio' => true,
        'fonts' => true,
        'screen_resolution' => true,
        'timezone' => true,
        'plugins' => true,
        'hash_algorithm' => 'sha256',
        'trust_duration_days' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Anomaly Detection
    |--------------------------------------------------------------------------
    */
    'anomaly_detection' => [
        'enabled' => true,
        'login_velocity_threshold' => 5, // Alert if > 5 logins from different IPs in 1 hour
        'data_access_threshold' => 100, // Alert if > 100 records accessed in 1 hour
        'failed_auth_threshold' => 10, // Alert if > 10 failed auth attempts in 15 min
        'geographic_impossibility' => true, // Alert on impossible travel
        'new_device_alert' => true,
        'new_location_alert' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Data Residency
    |--------------------------------------------------------------------------
    */
    'data_residency' => [
        'enforced' => true,
        'default_region' => env('DATA_REGION', 'US'),
        'eu_storage_path' => env('EU_STORAGE_PATH'),
        'us_storage_path' => env('US_STORAGE_PATH'),
        'cross_border_restriction' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Headers
    |--------------------------------------------------------------------------
    */
    'headers' => [
        'content_security_policy' => [
            'enabled' => true,
            'report_only' => false,
            'report_uri' => env('CSP_REPORT_URI'),
            'default_src' => ["'none'"],
            'script_src' => ["'self'"],
            'style_src' => ["'self'"],
            'img_src' => ["'self'", 'data:', 'https://*.amazonaws.com'],
            'font_src' => ["'self'"],
            'connect_src' => ["'self'"],
            'frame_src' => ["'none'"],
            'frame_ancestors' => ["'none'"],
            'base_uri' => ["'self'"],
            'form_action' => ["'self'"],
            'upgrade_insecure_requests' => true,
        ],
        'strict_transport_security' => [
            'enabled' => true,
            'max_age' => 31536000, // 1 year
            'include_subdomains' => true,
            'preload' => true,
        ],
        'x_frame_options' => 'DENY',
        'x_content_type_options' => 'nosniff',
        'x_xss_protection' => '1; mode=block',
        'referrer_policy' => 'strict-origin-when-cross-origin',
        'permissions_policy' => [
            'geolocation' => [],
            'microphone' => [],
            'camera' => [],
            'payment' => [],
            'usb' => [],
        ],
        'cross_origin' => [
            'embedder_policy' => 'require-corp',
            'opener_policy' => 'same-origin',
            'resource_policy' => 'same-origin',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | API Security
    |--------------------------------------------------------------------------
    */
    'api' => [
        'token_expiry_days' => 90,
        'refresh_token_expiry_days' => 365,
        'require_scopes' => true,
        'default_scopes' => ['read'],
        'admin_scopes' => ['read', 'write', 'delete', 'admin'],
        'webhook_signature_algorithm' => 'sha256',
        'webhook_timestamp_tolerance_seconds' => 300, // 5 minutes
        'api_key_prefix' => 'dx',
        'api_key_length' => 32,
    ],

    /*
    |--------------------------------------------------------------------------
    | Incident Response
    |--------------------------------------------------------------------------
    */
    'incident_response' => [
        'enabled' => true,
        'severity_levels' => ['low', 'medium', 'high', 'critical'],
        'notification_channels' => ['mail', 'slack', 'pagerduty'],
        'escalation_matrix' => [
            'low' => ['security_team'],
            'medium' => ['security_team', 'engineering_lead'],
            'high' => ['security_team', 'engineering_lead', 'cto', 'legal'],
            'critical' => ['security_team', 'engineering_lead', 'cto', 'legal', 'ceo', 'pr'],
        ],
        'response_time_sla_minutes' => [
            'low' => 240, // 4 hours
            'medium' => 60, // 1 hour
            'high' => 15,
            'critical' => 5,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Secure Development
    |--------------------------------------------------------------------------
    */
    'secure_development' => [
        'require_signed_commits' => true,
        'require_code_review' => true,
        'required_reviewers' => 1,
        'block_secrets_in_commits' => true,
        'sast_enabled' => true,
        'dast_enabled' => true,
        'dependency_scanning_enabled' => true,
        'container_scanning_enabled' => true,
    ],
];