<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * GlobalETagMiddleware
 * 
 * Generates ETags for all API responses and handles conditional requests (304 Not Modified).
 * 
 * Important: This middleware must run BEFORE CompressResponse middleware to ensure
 * ETags are generated from the uncompressed entity body (as per HTTP spec).
 * 
 * ETag generation:
 * - Uses MD5 hash of response content (uncompressed)
 * - Caches ETags with same TTL as response cache
 * - Supports If-None-Match header for conditional requests
 * 
 * Security:
 * - ETags are based on response content hash (no information leakage)
 * - Only applies to JSON responses (API endpoints)
 * - Skips for 304 responses (already handled)
 */
class GlobalETagMiddleware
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
        
        // Only process JSON responses (API endpoints)
        if (!$this->shouldProcessResponse($request, $response)) {
            return $response;
        }
        
        // Skip if response is already 304 Not Modified
        if ($response->getStatusCode() === 304) {
            return $response;
        }
        
        // CRITICAL: Calculate ETag AFTER response content is fully generated
        // This ensures ETag is based on the final response body (Source of Truth)
        $content = $response->getContent();
        
        // Generate ETag hash from response content
        // CRITICAL: Exclude performance metrics (response_time_ms, cache_hit, timestamp) 
        // to ensure ETag persistence. These change every request but don't represent content changes.
        // Without exclusion, 304 Not Modified will never work.
        $etag = $this->generateETag($content);
        
        // Check if client sent If-None-Match header
        $ifNoneMatch = $request->header('If-None-Match');
        
        // If ETag matches, return 304 Not Modified (zero bandwidth - 0 bytes)
        if ($ifNoneMatch && $this->etagMatches($ifNoneMatch, $etag)) {
            $emptyResponse = response()->make('', 304);
            $emptyResponse->headers->set('ETag', $etag);
            $emptyResponse->headers->set('Cache-Control', $this->getCacheControl($response));
            $emptyResponse->headers->set('Content-Length', '0');
            $emptyResponse->headers->set('Content-Type', 'application/json');
            $emptyResponse->headers->set('Vary', 'Accept-Encoding, Accept');
            
            Log::debug('GlobalETagMiddleware: 304 Not Modified returned', [
                'etag' => $etag,
                'if_none_match' => $ifNoneMatch,
            ]);
            
            return $emptyResponse;
        }
        
        // Add ETag header to response for next request
        $response->header('ETag', $etag);
        
        // aziz: Merge Vary header with existing (SetApiCacheHeaders may have set it) 🔥
        // Don't override - just ensure Accept-Encoding is included 💀
        if (!$response->headers->has('Vary')) {
            $response->header('Vary', 'Accept-Encoding, Accept');
        } else {
            $existingVary = $response->headers->get('Vary');
            $varyArray = array_map('trim', explode(',', $existingVary));
            
            // aziz: Add Accept-Encoding if not present 🔥
            if (!in_array('Accept-Encoding', $varyArray)) {
                $varyArray[] = 'Accept-Encoding';
            }
            
            // aziz: Preserve all existing Vary headers (including x-module-id from SetApiCacheHeaders) 💀
            $response->header('Vary', implode(', ', array_unique($varyArray)));
        }
        
        return $response;
    }
    
    /**
     * Determine if response should be processed
     * 
     * Only process JSON API responses, skip others
     * 
     * @param Request $request
     * @param mixed $response
     * @return bool
     */
    protected function shouldProcessResponse(Request $request, $response): bool
    {
        // aziz: Skip static file routes - Cloudflare handles its own hashing for assets 🔥
        // aziz: Static files are served directly by web server, but defensive check prevents double-processing 💀
        $uri = $request->getRequestUri();
        $path = $request->getPathInfo();
        
        if (preg_match('#^/(storage|public/assets)/#', $uri)) {
            return false;
        }
        
        // aziz: Skip PDF file downloads - BinaryFileResponse should not be processed 🔥
        // PDF responses use response()->file() which returns BinaryFileResponse
        // Calling getContent() on BinaryFileResponse can cause issues
        if (preg_match('#^/api/v1/portallogistice/download-contract/\d+#', $path)) {
            Log::debug('GlobalETagMiddleware: Skipping ETag for PDF download endpoint', [
                'uri' => $uri,
                'path' => $path,
            ]);
            return false;
        }
        
        // aziz: Skip BinaryFileResponse instances (PDFs, images, etc.) 💀
        if ($response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse) {
            return false;
        }
        
        // aziz: TEMPORARY FIX - Skip ETag/304 for item details endpoint 🔥
        // Flutter app doesn't handle 304 responses correctly for this endpoint
        // TODO: Remove this exclusion once Flutter properly handles 304 responses
        // Match both /api/v1/items/details/{id} with or without query parameters
        if (preg_match('#^/api/v1/items/details/\d+#', $path)) {
            Log::debug('GlobalETagMiddleware: Skipping ETag for item details endpoint', [
                'uri' => $uri,
                'path' => $path,
            ]);
            return false;
        }
        
        // Only process JSON responses
        $contentType = $response->headers->get('Content-Type', '');
        if (strpos($contentType, 'application/json') === false) {
            return false;
        }
        
        // Skip if response is an error (4xx, 5xx)
        $statusCode = $response->getStatusCode();
        if ($statusCode >= 400) {
            return false;
        }
        
        // Skip if response is empty
        $content = $response->getContent();
        if (empty($content)) {
            return false;
        }
        
        return true;
    }
    
    
    /**
     * Generate ETag from content (excluding performance metrics)
     * 
     * CRITICAL: Excludes performance metrics to ensure ETag persistence.
     * Performance metrics (response_time_ms, cache_hit, timestamp) change every request
     * but don't represent actual content changes. Excluding them ensures 304 works.
     * 
     * @param string $content Response content (JSON)
     * @return string ETag value (with quotes as per HTTP spec)
     */
    protected function generateETag(string $content): string
    {
        // Parse JSON to exclude performance metrics
        $data = json_decode($content, true);
        
        if (is_array($data)) {
            // Remove performance metrics from hash calculation
            if (isset($data['meta'])) {
                unset($data['meta']['response_time_ms']);
                unset($data['meta']['cache_hit']);
                unset($data['meta']['timestamp']);
                unset($data['meta']['execution_time_ms']);
            }
            
            if (isset($data['data']['meta'])) {
                unset($data['data']['meta']['execution_time_ms']);
                unset($data['data']['meta']['cache_hit']);
                unset($data['data']['meta']['timestamp']);
            }
            
            // Re-encode for hashing
            $content = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        
        // Generate MD5 hash
        return '"' . md5($content) . '"';
    }
    
    /**
     * Check if client ETag matches server ETag
     * 
     * Handles weak ETags (W/"...") and multiple ETags in If-None-Match header
     * 
     * @param string $ifNoneMatch If-None-Match header value
     * @param string $etag Server ETag value
     * @return bool
     */
    protected function etagMatches(string $ifNoneMatch, string $etag): bool
    {
        // Remove quotes from server ETag for comparison
        $etagValue = trim($etag, '"');
        
        // If-None-Match can contain multiple ETags (comma-separated)
        $clientEtags = array_map('trim', explode(',', $ifNoneMatch));
        
        foreach ($clientEtags as $clientEtag) {
            // Remove quotes and weak indicator (W/")
            $clientEtagValue = trim($clientEtag, '"');
            $clientEtagValue = preg_replace('/^W\//', '', $clientEtagValue);
            
            // Compare ETag values
            if ($clientEtagValue === $etagValue) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Get Cache-Control header value from response
     * 
     * Preserves existing Cache-Control or returns default
     * 
     * @param mixed $response
     * @return string
     */
    protected function getCacheControl($response): string
    {
        if ($response->headers->has('Cache-Control')) {
            return $response->headers->get('Cache-Control');
        }
        
        // Default cache control for API responses
        return 'public, max-age=300';
    }
}


