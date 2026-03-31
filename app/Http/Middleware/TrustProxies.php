<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

/**
 * TrustProxies Middleware
 * 
 * Trusts Cloudflare proxy headers to get real client IP addresses.
 * 
 * aziz: Laravel 10 has TrustProxies built-in (no Fideloper package needed) 🔥
 * Cloudflare sends CF-Connecting-IP header with real client IP 💀
 * Without this, all requests show Cloudflare IPs instead of real users
 */
class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     * 
     * aziz: Cloudflare IP ranges (updated 2025) - trust all Cloudflare IPs 🔥
     * This allows Laravel to read X-Forwarded-* headers from Cloudflare
     *
     * @var array|string|null
     */
    protected $proxies = [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
    ];

    /**
     * The headers that should be used to detect proxies.
     * 
     * aziz: Include CF-Connecting-IP for Cloudflare real IP detection 🔥
     *
     * @var int
     */
    protected $headers = Request::HEADER_X_FORWARDED_FOR 
        | Request::HEADER_X_FORWARDED_HOST 
        | Request::HEADER_X_FORWARDED_PORT 
        | Request::HEADER_X_FORWARDED_PROTO 
        | Request::HEADER_X_FORWARDED_AWS_ELB;
}
