<?php

namespace App\Http\Traits;

use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * AddsCacheHeaders Trait
 * 
 * Provides reusable methods for adding HTTP cache headers to API responses.
 * Supports ETag generation, Cache-Control headers, and 304 Not Modified responses.
 * 
 * @package App\Http\Traits
 */
trait AddsCacheHeaders
{
    /**
     * Generate ETag from response content
     * 
     * @param mixed $content Response content (array, object, or string)
     * @return string ETag hash
     */
    protected function generateETag($content): string
    {
        if (is_array($content) || is_object($content)) {
            return md5(json_encode($content));
        }
        return md5((string) $content);
    }

    /**
     * Check if request has matching ETag and return 304 if unchanged
     * 
     * @param \Illuminate\Http\Request $request
     * @param string $etag ETag value to check
     * @param int $maxAge Cache max-age in seconds
     * @return \Illuminate\Http\Response|null 304 response if unchanged, null otherwise
     */
    protected function checkETag($request, string $etag, int $maxAge = 300): ?Response
    {
        $ifNoneMatch = $request->header('If-None-Match');
        
        if ($ifNoneMatch && $ifNoneMatch === $etag) {
            return response()->json([], 304)
                ->header('ETag', $etag)
                ->header('Cache-Control', "public, max-age={$maxAge}")
                ->header('Last-Modified', gmdate('D, d M Y H:i:s', time()) . ' GMT');
        }
        
        return null;
    }

    /**
     * Add cache headers to response
     * 
     * @param \Illuminate\Http\JsonResponse $response
     * @param string $etag ETag value
     * @param int $maxAge Cache max-age in seconds
     * @param bool $isPublic Whether cache is public (true) or private (false)
     * @return \Illuminate\Http\JsonResponse Response with cache headers
     */
    protected function addCacheHeaders($response, string $etag, int $maxAge = 300, bool $isPublic = true)
    {
        $cacheControl = ($isPublic ? 'public' : 'private') . ", max-age={$maxAge}";
        
        return $response
            ->header('ETag', $etag)
            ->header('Cache-Control', $cacheControl)
            ->header('Last-Modified', gmdate('D, d M Y H:i:s', time()) . ' GMT')
            ->header('Vary', 'Accept, moduleId, zoneId');
    }

    /**
     * Get cached ETag or generate new one
     * 
     * @param string $cacheKey Cache key for ETag storage
     * @param mixed $content Response content to generate ETag from
     * @param int $ttlSeconds Time to live in seconds
     * @return string ETag value
     */
    protected function getOrSetETag(string $cacheKey, $content, int $ttlSeconds = 300): string
    {
        $etagKey = "{$cacheKey}_etag";
        $cachedETag = Cache::get($etagKey);
        
        if ($cachedETag) {
            return $cachedETag;
        }
        
        $etag = $this->generateETag($content);
        Cache::put($etagKey, $etag, now()->addSeconds($ttlSeconds));
        
        return $etag;
    }
}

