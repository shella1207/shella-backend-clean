<?php

namespace App\CentralLogics;

/**
 * HomeUnifiedCacheHelper
 * 
 * Shared cache key generation for HomeUnifiedV2 endpoint
 * Ensures consistent cache keys between API endpoint and pre-rendering jobs
 * 
 * CRITICAL: Zone IDs are sorted before hashing to ensure consistent cache keys
 * regardless of input order (e.g., [2,4,3,5] vs [3,2,5,4] = same cache key)
 */
class HomeUnifiedCacheHelper
{
    /**
     * Generate cache key for HomeUnifiedV2 endpoint
     * 
     * @param int $moduleId Module ID
     * @param array $zoneIds Zone IDs array (e.g., [2, 4, 3, 5])
     * @param string $locale Language code (e.g., 'ar', 'en')
     * @param string $include Include fields (e.g., 'banners,offers') - empty string = all
     * @param bool $slim Slim mode flag
     * @param string $requestType Request type ('prefetch' or 'normal')
     * @param int $limit Limit (default: 10 for slim, 300 for standard)
     * @param int $offset Offset (default: 1)
     * @param string $type Filter type (default: 'all')
     * @param string $mode Response mode (default: 'standard')
     * @param int|null $afterId After ID for cursor pagination (default: null)
     * @param bool $featured Featured mode flag (default: false)
     * @return string Cache key
     */
    public static function generateCacheKey(
        int $moduleId,
        array $zoneIds,
        string $locale,
        string $include = '',
        bool $slim = false,
        string $requestType = 'normal',
        int $limit = 10,
        int $offset = 1,
        string $type = 'all',
        string $mode = 'standard',
        ?int $afterId = null,
        bool $featured = false
    ): string {
        // 1. CRITICAL FIX: Sort zone IDs before hashing to ensure consistent cache keys
        // Zone IDs can come in different orders: [2,4,3,5] vs [3,2,5,4]
        // Without sorting, they generate different cache keys = cache miss
        $sortedZoneIds = $zoneIds;
        sort($sortedZoneIds);
        $zoneKey = md5(json_encode($sortedZoneIds));
        
        // 2. Normalize include fields (sort alphabetically)
        $loadAll = empty($include);
        if ($loadAll) {
            $includeKey = 'all';
        } else {
            $sections = array_map('trim', explode(',', strtolower($include)));
            sort($sections); // Sort to ensure consistent cache keys regardless of parameter order
            $includeKey = 'inc_' . implode('_', $sections); // Keep 'inc_' prefix (current format)
        }
        
        // 3. Format slim key (keep current format: 'slim' or 'full')
        $slimKey = $slim ? 'slim' : 'full';
        
        // 4. Format version (cache versioning)
        $bannersVersion = 'v2';
        
        // 5. Format afterId (conditional - for cursor pagination)
        $afterIdKey = $afterId ? "_{$afterId}" : '';
        
        // 6. Format request type (prefetch vs normal)
        $prefetchKey = $requestType === 'prefetch' ? '_prefetch' : '';
        
        // 7. Build cache key (match current format EXACTLY)
        if ($featured) {
            // Featured mode: simplified cache key (no pagination/type params)
            return "home_unified_featured_{$zoneKey}_{$locale}_{$includeKey}_{$mode}_{$slimKey}_{$bannersVersion}{$prefetchKey}";
        } else {
            // Regular mode: includes pagination params
            return "home_unified_{$moduleId}_{$zoneKey}_{$locale}_{$limit}_{$offset}_{$type}_{$includeKey}_{$mode}_{$slimKey}_{$bannersVersion}{$afterIdKey}{$prefetchKey}";
        }
    }
}
