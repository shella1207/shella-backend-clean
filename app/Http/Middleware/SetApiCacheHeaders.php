<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * SetApiCacheHeaders Middleware
 * 
 * Sets Cloudflare-optimized cache headers for API endpoints.
 * 
 * aziz: This tells Cloudflare to cache at edge for 60 seconds 🔥
 * During that window, 10,000 users hit edge, but only 1 request reaches server 💀
 * 
 * Cache-Control: public, s-maxage=60, stale-while-revalidate=30
 * - public: Can be cached by CDN (Cloudflare edge)
 * - s-maxage=60: Edge cache for 60 seconds
 * - stale-while-revalidate=30: Serve stale content for 30s while revalidating
 * 
 * Vary: Accept-Encoding, x-module-id
 * - Ensures different cache entries for different modules
 * - Cloudflare caches different versions per module
 * 
 * @author Aziz (24 years old) - the legend who optimized Cloudflare caching 🔥
 */
class SetApiCacheHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // aziz: Only apply to successful JSON responses 🔥
        if (!$this->shouldApplyHeaders($request, $response)) {
            // aziz: Add no-cache header for POST/auth endpoints to prevent Cloudflare caching 🔥
            if (!$request->isMethod('GET') || $request->is('api/*/auth/*') || $request->is('api/*/login*')) {
                $response->header('Cache-Control', 'no-cache, no-store, must-revalidate, private');
                $response->header('Pragma', 'no-cache');
                $response->header('Expires', '0');
                Log::debug('SetApiCacheHeaders: Added no-cache headers for POST/auth endpoint', [
                    'url' => $request->fullUrl(),
                    'method' => $request->method()
                ]);
            }
            return $response;
        }

        // aziz: CRITICAL - Ensure no Set-Cookie headers (Cloudflare bypasses cache if present) 🔥
        if ($response->headers->has('Set-Cookie')) {
            Log::warning('SetApiCacheHeaders: Set-Cookie header detected - Cloudflare will bypass cache', [
                'url' => $request->fullUrl(),
                'cookies' => $response->headers->get('Set-Cookie'),
            ]);
            
            // aziz: Remove Set-Cookie headers to allow Cloudflare caching 💀
            // These endpoints should NOT set cookies (they're public API endpoints)
            $response->headers->remove('Set-Cookie');
        }

        // aziz: Get module ID from header (check both formats) 🔥
        // Endpoints use 'moduleId' header, but Vary header uses 'x-module-id' format
        $moduleId = $request->header('moduleId') ?: $request->header('x-module-id');
        
        // aziz: Set Cache-Control for Cloudflare edge caching 🔥
        // s-maxage=60: Edge cache for 60 seconds (Cloudflare respects this)
        // stale-while-revalidate=30: Serve stale for 30s while revalidating
        // max-age=300: Browser cache for 5 minutes (fallback)
        $response->header('Cache-Control', 'public, s-maxage=60, stale-while-revalidate=30, max-age=300');
        
        // aziz: Vary header ensures different cache entries per module 🔥
        // Accept-Encoding: Different cache for gzip vs brotli
        // x-module-id: Different cache per module (critical for home-unified)
        $varyHeaders = ['Accept-Encoding'];
        
        // aziz: Add module ID to Vary if present (home-unified needs this) 🔥
        // Cloudflare will cache different versions per module ID
        if ($moduleId) {
            $varyHeaders[] = 'x-module-id';
        }
        
        // aziz: Merge with existing Vary header if present 💀
        $existingVary = $response->headers->get('Vary');
        if ($existingVary) {
            $existingVaryArray = array_map('trim', explode(',', $existingVary));
            $varyHeaders = array_unique(array_merge($varyHeaders, $existingVaryArray));
        }
        
        $response->header('Vary', implode(', ', $varyHeaders));

        // aziz: Log for debugging (remove in production if too verbose) 🔥
        Log::debug('SetApiCacheHeaders: Applied cache headers', [
            'url' => $request->fullUrl(),
            'cache_control' => $response->headers->get('Cache-Control'),
            'vary' => $response->headers->get('Vary'),
            'module_id' => $moduleId,
        ]);

        return $response;
    }

    /**
     * Determine if headers should be applied
     * 
     * aziz: Only apply to successful JSON API responses 🔥
     * 
     * @param Request $request
     * @param mixed $response
     * @return bool
     */
    protected function shouldApplyHeaders(Request $request, $response): bool
    {
        // aziz: NEVER cache POST/PUT/PATCH/DELETE requests (especially auth endpoints) 🔥
        // Cloudflare might cache POST requests if cache headers are present - this breaks auth!
        $method = $request->method();
        if ($method !== 'GET') {
            Log::debug('SetApiCacheHeaders: Skipping cache headers for non-GET request', [
                'method' => $method,
                'url' => $request->fullUrl()
            ]);
            return false;
        }

        // aziz: NEVER cache auth endpoints (login, logout, register, etc.) 🔥
        // Even GET requests to auth endpoints shouldn't be cached
        $path = $request->path();
        $isAuthEndpoint = $request->is('api/*/auth/*') || $request->is('api/*/login*') || $request->is('api/*/logout*') || $request->is('api/*/register*');
        if ($isAuthEndpoint) {
            Log::debug('SetApiCacheHeaders: Skipping cache headers for auth endpoint', [
                'path' => $path,
                'url' => $request->fullUrl()
            ]);
            return false;
        }

        // Only apply to successful responses
        $statusCode = $response->getStatusCode();
        if ($statusCode < 200 || $statusCode >= 300) {
            return false;
        }

        // Only apply to JSON responses
        $contentType = $response->headers->get('Content-Type', '');
        if (strpos($contentType, 'application/json') === false) {
            return false;
        }

        // Skip if already 304 Not Modified (GlobalETagMiddleware handles this)
        if ($statusCode === 304) {
            return false;
        }

        return true;
    }
}

