<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Redis Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains additional Redis configuration options
    | for performance optimization and monitoring.
    |
    */

    'default' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'port' => env('REDIS_PORT', 6379),
        'password' => env('REDIS_PASSWORD', null),
        'database' => env('REDIS_DB', 0),
        'timeout' => env('REDIS_TIMEOUT', 5),
        'read_write_timeout' => env('REDIS_READ_TIMEOUT', 60),
        'persistent' => env('REDIS_PERSISTENT', true),
        'prefix' => env('REDIS_PREFIX', 'shellafood'),
        'serializer' => env('REDIS_SERIALIZER', 'igbinary'),
        'compression' => env('REDIS_COMPRESSION', true),
    ],

    'cache' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'port' => env('REDIS_PORT', 6379),
        'password' => env('REDIS_PASSWORD', null),
        'database' => env('REDIS_CACHE_DB', 1),
        'timeout' => env('REDIS_TIMEOUT', 5),
        'read_write_timeout' => env('REDIS_READ_TIMEOUT', 60),
        'persistent' => env('REDIS_PERSISTENT', true),
        'prefix' => env('CACHE_PREFIX', 'shellafood_cache'),
        'serializer' => env('REDIS_SERIALIZER', 'igbinary'),
        'compression' => env('REDIS_COMPRESSION', true),
        'ttl' => env('CACHE_TTL', 3600),
    ],

    'session' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'port' => env('REDIS_PORT', 6379),
        'password' => env('REDIS_PASSWORD', null),
        'database' => env('REDIS_SESSION_DB', 2),
        'timeout' => env('REDIS_TIMEOUT', 5),
        'read_write_timeout' => env('REDIS_READ_TIMEOUT', 60),
        'persistent' => env('REDIS_PERSISTENT', true),
        'prefix' => env('REDIS_PREFIX', 'shellafood'),
        'serializer' => env('REDIS_SERIALIZER', 'igbinary'),
        'compression' => env('REDIS_COMPRESSION', true),
    ],

    'queue' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'port' => env('REDIS_PORT', 6379),
        'password' => env('REDIS_PASSWORD', null),
        'database' => env('REDIS_QUEUE_DB', 3),
        'timeout' => env('REDIS_TIMEOUT', 5),
        'read_write_timeout' => env('REDIS_READ_TIMEOUT', 60),
        'persistent' => env('REDIS_PERSISTENT', true),
        'prefix' => env('REDIS_PREFIX', 'shellafood'),
        'serializer' => env('REDIS_SERIALIZER', 'igbinary'),
        'compression' => env('REDIS_COMPRESSION', true),
    ],

    'broadcast' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'port' => env('REDIS_PORT', 6379),
        'password' => env('REDIS_PASSWORD', null),
        'database' => env('REDIS_BROADCAST_DB', 4),
        'timeout' => env('REDIS_TIMEOUT', 5),
        'read_write_timeout' => env('REDIS_READ_TIMEOUT', 60),
        'persistent' => env('REDIS_PERSISTENT', true),
        'prefix' => env('REDIS_PREFIX', 'shellafood'),
        'serializer' => env('REDIS_SERIALIZER', 'igbinary'),
        'compression' => env('REDIS_COMPRESSION', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Performance Settings
    |--------------------------------------------------------------------------
    |
    | These settings control Redis performance optimization
    |
    */

    'performance' => [
        'memory_limit' => env('REDIS_MEMORY_LIMIT', '256mb'),
        'maxmemory_policy' => env('REDIS_MAXMEMORY_POLICY', 'allkeys-lru'),
        'save_interval' => env('REDIS_SAVE_INTERVAL', 900),
        'compression' => env('REDIS_COMPRESSION', true),
        'serializer' => env('REDIS_SERIALIZER', 'igbinary'),
        'pool_size' => env('REDIS_POOL_SIZE', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Monitoring Settings
    |--------------------------------------------------------------------------
    |
    | These settings control Redis monitoring and health checks
    |
    */

    'monitoring' => [
        'health_check_interval' => env('REDIS_HEALTH_CHECK_INTERVAL', 300), // 5 minutes
        'performance_check_interval' => env('REDIS_PERFORMANCE_CHECK_INTERVAL', 1800), // 30 minutes
        'cleanup_interval' => env('REDIS_CLEANUP_INTERVAL', 21600), // 6 hours
        'optimization_interval' => env('REDIS_OPTIMIZATION_INTERVAL', 7200), // 2 hours
        'alert_thresholds' => [
            'memory_usage' => env('REDIS_MEMORY_ALERT_THRESHOLD', 80), // 80%
            'response_time' => env('REDIS_RESPONSE_TIME_ALERT_THRESHOLD', 100), // 100ms
            'connection_count' => env('REDIS_CONNECTION_ALERT_THRESHOLD', 100),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Security Settings
    |--------------------------------------------------------------------------
    |
    | These settings control Redis security features
    |
    */

    'security' => [
        'password' => env('REDIS_PASSWORD', null),
        'timeout' => env('REDIS_TIMEOUT', 5),
        'tcp_keepalive' => env('REDIS_TCP_KEEPALIVE', 300),
        'max_clients' => env('REDIS_MAX_CLIENTS', 10000),
        'protected_mode' => env('REDIS_PROTECTED_MODE', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Persistence Settings
    |--------------------------------------------------------------------------
    |
    | These settings control Redis data persistence
    |
    */

    'persistence' => [
        'rdb_compression' => env('REDIS_RDB_COMPRESSION', true),
        'rdb_checksum' => env('REDIS_RDB_CHECKSUM', true),
        'aof_enabled' => env('REDIS_AOF_ENABLED', true),
        'aof_fsync' => env('REDIS_AOF_FSYNC', 'everysec'),
        'save_points' => env('REDIS_SAVE_POINTS', '900 1 300 10 60 10000'),
    ],
];
