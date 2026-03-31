<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * ApiResponseHeadersMiddleware
 * 
 * Adds consistent debugging headers to all API responses for Flutter team
 * 
 * Headers added:
 * - X-Cache-Status: HIT or MISS (indicates if response was cached)
 * - X-Endpoint-Version: v1 or v2 (extracted from route)
 * - X-Response-Size: Size in bytes (helps Flutter optimize payload)
 * - X-Response-Time: Time in ms (helps Flutter identify slow endpoints)
 * - X-Request-ID: Unique ID (helps Flutter trace requests)
 */
class ApiResponseHeadersMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $startTime = microtime(true);
        
        // Get or generate request ID
        $requestId = $request->header('X-Request-ID') ?? uniqid('req_', true);
        
        // Process the request
        $response = $next($request);
        
        // Calculate response time
        $responseTime = round((microtime(true) - $startTime) * 1000, 2);
        
        // Get response content size
        $responseSize = $this->getResponseSize($response);
        
        // Get endpoint version from route
        $endpointVersion = $this->getEndpointVersion($request);
        
        // Determine cache status
        $cacheStatus = $this->getCacheStatus($request, $response);
        
        // Add headers to response
        $response->header('X-Cache-Status', $cacheStatus);
        $response->header('X-Endpoint-Version', $endpointVersion);
        $response->header('X-Response-Size', $responseSize);
        $response->header('X-Response-Time', $responseTime . 'ms');
        
        // Only add X-Request-ID if not already set by SecurityMonitoring middleware
        if (!$response->headers->has('X-Request-ID')) {
            $response->header('X-Request-ID', $requestId);
        }
        
        return $response;
    }
    
    /**
     * Get response size in bytes
     * 
     * @param mixed $response
     * @return int
     */
    private function getResponseSize($response): int
    {
        try {
            $content = $response->getContent();
            if ($content !== false) {
                return strlen($content);
            }
        } catch (\Exception $e) {
            // If content is not available, return 0
            Log::debug('ApiResponseHeadersMiddleware: Could not get response size', [
                'error' => $e->getMessage()
            ]);
        }
        
        return 0;
    }
    
    /**
     * Get endpoint version from route (v1 or v2)
     * 
     * @param Request $request
     * @return string
     */
    private function getEndpointVersion(Request $request): string
    {
        $path = $request->path();
        
        // Check if path contains /api/v1/ or /api/v2/
        if (preg_match('#/api/v(\d+)/#', $path, $matches)) {
            return 'v' . $matches[1];
        }
        
        // Check route name for version
        $route = $request->route();
        if ($route && $route->getName()) {
            $routeName = $route->getName();
            if (preg_match('#\.v(\d+)\.#', $routeName, $matches)) {
                return 'v' . $matches[1];
            }
        }
        
        // Default to v1 if no version found
        return 'v1';
    }
    
    /**
     * Determine cache status (HIT or MISS)
     * 
     * @param Request $request
     * @param mixed $response
     * @return string
     */
    private function getCacheStatus(Request $request, $response): string
    {
        // Check if response already has X-Cache header (from CacheResponse middleware)
        if ($response->headers->has('X-Cache')) {
            $cacheHeader = $response->headers->get('X-Cache');
            return strtoupper($cacheHeader) === 'HIT' ? 'HIT' : 'MISS';
        }
        
        // Check if response has X-Cache-Status header (from StoreController)
        if ($response->headers->has('X-Cache-Status')) {
            return $response->headers->get('X-Cache-Status');
        }
        
        // Check if response is 304 Not Modified (ETag cache hit)
        if ($response->getStatusCode() === 304) {
            return 'HIT';
        }
        
        // Check if we can determine cache status from route/controller
        // For now, default to MISS (most accurate for debugging)
        return 'MISS';
    }
}
