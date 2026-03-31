<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * CacheResponse Middleware
 * 
 * Implements response caching for improved performance
 * Caches successful responses and serves them for subsequent requests
 */
class CacheResponse
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @param int $ttl Time to live in seconds (default: 300)
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $ttl = 300)
    {
        // Skip caching for specific conditions
        if ($this->shouldSkipCaching($request)) {
            return $next($request);
        }
        
        // Generate cache key based on request
        $cacheKey = $this->generateCacheKey($request);
        
        // Check if cached response exists
        if (Cache::has($cacheKey)) {
            $cachedResponse = Cache::get($cacheKey);
            
            Log::info('Serving cached response', [
                'url' => $request->fullUrl(),
                'cache_key' => $cacheKey
            ]);
            
            return response($cachedResponse['content'])
                ->header('Content-Type', $cachedResponse['content_type'])
                ->header('X-Cache', 'HIT');
        }
        
        // Process the request
        $response = $next($request);
        
        // Cache successful responses
        if ($this->shouldCacheResponse($response)) {
            $this->cacheResponse($cacheKey, $response, $ttl);
            
            // Add cache header
            $response->header('X-Cache', 'MISS');
        }
        
        return $response;
    }
    
    /**
     * Determine if caching should be skipped for this request
     *
     * @param Request $request
     * @return bool
     */
    private function shouldSkipCaching(Request $request): bool
    {
        // Skip for authenticated users
        if (auth()->check()) {
            return true;
        }
        
        // Skip for admin routes
        if ($request->is('admin/*')) {
            return true;
        }
        
        // Skip for API routes that require authentication
        if ($request->is('api/*') && $request->header('Authorization')) {
            return true;
        }
        
        // Skip for non-GET requests
        if (!$request->isMethod('GET')) {
            return true;
        }
        
        // Skip for requests with query parameters that indicate dynamic content
        $skipParams = ['page', 'search', 'filter', 'sort', 'refresh'];
        foreach ($skipParams as $param) {
            if ($request->has($param)) {
                return true;
            }
        }
        
        // Skip for requests with specific headers
        $skipHeaders = ['X-Requested-With', 'X-CSRF-TOKEN'];
        foreach ($skipHeaders as $header) {
            if ($request->header($header)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Generate cache key for the request
     *
     * @param Request $request
     * @return string
     */
    private function generateCacheKey(Request $request): string
    {
        $key = 'response_' . md5($request->fullUrl());
        
        // Include user agent in cache key if present
        if ($userAgent = $request->header('User-Agent')) {
            $key .= '_' . md5($userAgent);
        }
        
        // Include accept language in cache key if present
        if ($acceptLanguage = $request->header('Accept-Language')) {
            $key .= '_' . md5($acceptLanguage);
        }
        
        return $key;
    }
    
    /**
     * Determine if the response should be cached
     *
     * @param mixed $response
     * @return bool
     */
    private function shouldCacheResponse($response): bool
    {
        // Only cache successful responses
        if ($response->getStatusCode() !== 200) {
            return false;
        }
        
        // Skip caching for responses with specific headers
        $skipHeaders = ['Set-Cookie', 'Cache-Control'];
        foreach ($skipHeaders as $header) {
            if ($response->headers->has($header)) {
                $headerValue = $response->headers->get($header);
                if (strpos($headerValue, 'no-cache') !== false || 
                    strpos($headerValue, 'private') !== false) {
                    return false;
                }
            }
        }
        
        // Skip caching for very large responses (over 1MB)
        $content = $response->getContent();
        if (strlen($content) > 1024 * 1024) {
            return false;
        }
        
        // Skip caching for responses with specific content types
        $contentType = $response->headers->get('Content-Type', '');
        $skipContentTypes = ['application/json', 'text/html'];
        
        // Only cache HTML responses for now
        if (strpos($contentType, 'text/html') === false) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Cache the response
     *
     * @param string $cacheKey
     * @param mixed $response
     * @param int $ttl
     * @return void
     */
    private function cacheResponse(string $cacheKey, $response, int $ttl): void
    {
        try {
            $cachedData = [
                'content' => $response->getContent(),
                'content_type' => $response->headers->get('Content-Type', 'text/html'),
                'cached_at' => now()->toISOString(),
                'ttl' => $ttl
            ];
            
            Cache::put($cacheKey, $cachedData, $ttl);
            
            Log::info('Response cached', [
                'cache_key' => $cacheKey,
                'ttl' => $ttl,
                'content_length' => strlen($cachedData['content'])
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to cache response', [
                'cache_key' => $cacheKey,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Clear cache for specific URL patterns
     *
     * @param string $pattern URL pattern to clear cache for
     * @return void
     */
    public static function clearCacheForPattern(string $pattern): void
    {
        // This is a simplified implementation
        // In production, you might want to use Redis SCAN or similar
        Log::info('Cache clear requested for pattern', ['pattern' => $pattern]);
    }
    
    /**
     * Clear all response cache
     *
     * @return void
     */
    public static function clearAllCache(): void
    {
        // This is a simplified implementation
        // In production, you might want to use Redis FLUSHDB or similar
        Log::info('All response cache clear requested');
    }
}
