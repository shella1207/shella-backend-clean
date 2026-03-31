<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Security Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains security-related configuration settings for the
    | application including network security, headers, and monitoring.
    |
    */

    'network' => [
        'allowed_ips' => env('ALLOWED_IPS', '127.0.0.1,::1'),
        'blocked_ips' => env('BLOCKED_IPS', ''),
        'rate_limiting' => [
            'enabled' => env('RATE_LIMIT_ENABLED', true),
            'max_requests' => env('RATE_LIMIT_MAX_REQUESTS', 100),
            'window' => env('RATE_LIMIT_WINDOW', 60), // seconds
        ],
        'intrusion_detection' => [
            'enabled' => env('INTRUSION_DETECTION_ENABLED', true),
            'threat_threshold' => env('THREAT_THRESHOLD', 5),
            'block_duration' => env('BLOCK_DURATION', 3600), // 1 hour
            'auto_block' => env('AUTO_BLOCK_ENABLED', true),
        ],
    ],

    'headers' => [
        'x_frame_options' => env('X_FRAME_OPTIONS', 'DENY'),
        'x_content_type_options' => env('X_CONTENT_TYPE_OPTIONS', 'nosniff'),
        'x_xss_protection' => env('X_XSS_PROTECTION', '1; mode=block'),
        'referrer_policy' => env('REFERRER_POLICY', 'strict-origin-when-cross-origin'),
        'content_security_policy' => env('CONTENT_SECURITY_POLICY', "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline';"),
        'strict_transport_security' => env('STRICT_TRANSPORT_SECURITY', 'max-age=31536000; includeSubDomains'),
    ],

    'session' => [
        'secure' => env('SESSION_SECURE_COOKIE', false),
        'http_only' => env('SESSION_HTTP_ONLY', true),
        'same_site' => env('SESSION_SAME_SITE', 'strict'),
        'lifetime' => env('SESSION_LIFETIME', 120),
        'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', true),
        'regeneration_interval' => env('SESSION_REGENERATION_INTERVAL', 300), // 5 minutes
        'max_lifetime' => env('SESSION_MAX_LIFETIME', 3600), // 1 hour
        'secure_cookies' => env('SESSION_SECURE_COOKIES', true),
        'fingerprint_validation' => env('SESSION_FINGERPRINT_VALIDATION', true),
    ],

    'authentication' => [
        'mfa_enabled' => env('MFA_ENABLED', false),
        'password_min_length' => env('PASSWORD_MIN_LENGTH', 12),
        'password_require_special' => env('PASSWORD_REQUIRE_SPECIAL', true),
        'max_login_attempts' => env('MAX_LOGIN_ATTEMPTS', 5),
        'lockout_duration' => env('LOCKOUT_DURATION', 15), // minutes
    ],

    'monitoring' => [
        'security_logging' => env('SECURITY_LOGGING', true),
        'alert_email' => env('SECURITY_ALERT_EMAIL', 'admin@example.com'),
        'anomaly_detection' => env('ANOMALY_DETECTION', true),
        'intrusion_detection' => env('INTRUSION_DETECTION', true),
    ],

    'encryption' => [
        'field_encryption' => env('FIELD_ENCRYPTION', true),
        'key_rotation' => env('KEY_ROTATION', false),
        'key_rotation_interval' => env('KEY_ROTATION_INTERVAL', 90), // days
    ],

    'file_upload' => [
        'max_size' => env('FILE_UPLOAD_MAX_SIZE', 10485760), // 10MB
        'allowed_mime_types' => [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'application/pdf',
            'text/plain'
        ],
        'allowed_extensions' => [
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt'
        ],
        'malware_scanning' => env('MALWARE_SCANNING', false),
        'encrypt_files' => env('ENCRYPT_UPLOADED_FILES', false),
        'secure_storage' => env('SECURE_FILE_STORAGE', true),
        'cleanup_old_files' => env('CLEANUP_OLD_FILES', true),
        'cleanup_days' => env('CLEANUP_DAYS', 30),
    ],

    'audit' => [
        'enabled' => env('AUDIT_LOGGING', true),
        'retention_days' => env('AUDIT_RETENTION_DAYS', 365),
        'log_sensitive_actions' => env('LOG_SENSITIVE_ACTIONS', true),
    ],

    'gdpr' => [
        'enabled' => env('GDPR_COMPLIANCE', true),
        'data_retention_days' => env('DATA_RETENTION_DAYS', 2555), // 7 years
        'right_to_be_forgotten' => env('RIGHT_TO_BE_FORGOTTEN', true),
        'data_portability' => env('DATA_PORTABILITY', true),
    ],

    'infrastructure' => [
        'container_security' => [
            'enabled' => env('CONTAINER_SECURITY_ENABLED', true),
            'non_root_user' => env('CONTAINER_NON_ROOT_USER', true),
            'security_updates' => env('SECURITY_UPDATES_ENABLED', true),
            'update_check_interval' => env('UPDATE_CHECK_INTERVAL', 86400), // 24 hours
        ],
        'resource_monitoring' => [
            'enabled' => env('RESOURCE_MONITORING_ENABLED', true),
            'memory_threshold' => env('MEMORY_THRESHOLD', 90), // percentage
            'disk_threshold' => env('DISK_THRESHOLD', 90), // percentage
            'cpu_threshold' => env('CPU_THRESHOLD', 90), // percentage
        ],
        'health_checks' => [
            'enabled' => env('HEALTH_CHECKS_ENABLED', true),
            'check_interval' => env('HEALTH_CHECK_INTERVAL', 300), // 5 minutes
        ],
    ],
];
