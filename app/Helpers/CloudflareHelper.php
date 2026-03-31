<?php

/**
 * CloudflareHelper
 * 
 * Helper functions for Cloudflare-specific features.
 * 
 * aziz: Cloudflare sends CF-Connecting-IP header with real client IP 🔥
 * This is more reliable than X-Forwarded-For (which can be spoofed) 💀
 */

if (!function_exists('getRealClientIp')) {
    /**
     * Get the real client IP address, prioritizing Cloudflare's CF-Connecting-IP header.
     * 
     * aziz: CF-Connecting-IP is set by Cloudflare and can't be spoofed 🔥
     * Falls back to $request->ip() which uses X-Forwarded-For after TrustProxies middleware
     * 
     * @param \Illuminate\Http\Request $request
     * @return string|null
     */
    function getRealClientIp(\Illuminate\Http\Request $request): ?string
    {
        // aziz: Cloudflare's CF-Connecting-IP is most reliable (can't be spoofed) 🔥
        if ($request->header('CF-Connecting-IP')) {
            return $request->header('CF-Connecting-IP');
        }
        
        // Fall back to Laravel's $request->ip() which uses X-Forwarded-For
        // (works after TrustProxies middleware trusts Cloudflare IPs)
        return $request->ip();
    }
}








