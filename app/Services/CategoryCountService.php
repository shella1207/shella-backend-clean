<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

/**
 * CategoryCountService
 * 
 * Service for managing category product count caching and cache invalidation.
 * This service ensures data consistency by automatically invalidating caches
 * when products are added, updated, or deleted.
 */
class CategoryCountService
{
    /**
     * Invalidate all cache entries related to a specific category
     * 
     * aziz: Fixed the pattern matching issue - Cache::forget() doesn't support wildcards,
     * so we gotta use Redis directly for pattern matching. This is the way! 🔥
     * 
     * This method clears all cached data for a category including:
     * - Product listings
     * - Product counts (direct and recursive)
     * - Child category listings
     * 
     * @param int $categoryId The category ID to invalidate cache for
     * @return void
     */
    public static function invalidateCache($categoryId)
    {
        try {
            $redis = Redis::connection('cache');
            // Get prefix from cache config - Laravel adds this automatically to Cache:: methods
            $prefix = config('cache.prefix', 'shellafood_cache');
            
            // Define cache key patterns to clear (with prefix that Laravel uses)
            $patterns = [
                "{$prefix}:category_products:cat_{$categoryId}:*",
                "{$prefix}:category_count:cat_{$categoryId}:*",
                "{$prefix}:category_childes:parent_{$categoryId}",
                "{$prefix}:all_products:category_{$categoryId}:*",
            ];
            
            // Use SCAN to find matching keys (non-blocking, production-safe)
            // aziz: SCAN is the way to go - KEYS blocks the entire Redis server on big datasets 💀
            foreach ($patterns as $pattern) {
                $cursor = 0;
                do {
                    // SCAN with pattern matching - way better than KEYS for production
                    $result = $redis->scan($cursor, ['match' => $pattern, 'count' => 100]);
                    
                    // aziz: FIX - Handle case where scan returns false (Redis connection issue)
                    if ($result === false || !is_array($result)) {
                        break; // Exit loop if scan fails
                    }
                    
                    $cursor = $result[0] ?? 0;
                    $keys = $result[1] ?? [];
                    
                    // Delete found keys in batches
                    if (!empty($keys)) {
                        $redis->del($keys);
                    }
                } while ($cursor !== 0);
            }
            
            // Also clear the base category cache key without include_children variations
            // These use Cache::forget() which handles prefix automatically
            $baseKeys = [
                "category_products:cat_{$categoryId}",
                "category_count:cat_{$categoryId}",
            ];
            
            foreach ($baseKeys as $key) {
                Cache::forget($key);
            }
        } catch (\Exception $e) {
            // aziz: FIX - Silently fail cache invalidation if Redis is unavailable
            // Don't break order creation just because cache clearing fails
            \Log::warning('CategoryCountService::invalidateCache failed', [
                'category_id' => $categoryId,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Get cached product count for a category
     * 
     * @param int $categoryId
     * @param bool $includeChildren
     * @param string $zoneId
     * @param string $type
     * @return int
     */
    public static function getCachedCount($categoryId, $includeChildren, $zoneId, $type = 'all')
    {
        $cacheKey = "category_count:cat_{$categoryId}:zone_{$zoneId}:type_{$type}:include_{$includeChildren}";
        
        return Cache::remember($cacheKey, now()->addHours(6), function() use ($categoryId, $includeChildren, $zoneId, $type) {
            // This would contain the counting logic if needed
            // For now, we rely on the CategoryLogic::products() method
            return 0;
        });
    }
}
