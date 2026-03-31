<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\App;
use App\CentralLogics\HomeUnifiedCacheHelper;
use App\CentralLogics\ModuleHelper;
use App\Http\Controllers\Api\V2\HomeUnifiedController;

/**
 * PreRenderHomeUnifiedJob
 * 
 * Pre-renders HomeUnifiedV2 response for a specific zone × module combination
 * This is the "Sleep-Working" job that generates JSON while users sleep
 * 
 * Purpose: Store pre-rendered JSON in Redis with 48-hour TTL
 * When a user requests the same zone × module, server responds in ~100ms (cache hit)
 */
class PreRenderHomeUnifiedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes max execution
    public $tries = 3; // Retry up to 3 times on failure
    public $backoff = [60, 120]; // Retry delays: 1 min, 2 min

    protected $moduleId;
    protected $zoneIds;
    protected $locale;

    /**
     * Create a new job instance.
     *
     * @param int $moduleId Module ID
     * @param array $zoneIds Zone IDs array (e.g., [2, 4, 3, 5])
     * @param string $locale Language code ('ar' or 'en')
     */
    public function __construct(int $moduleId, array $zoneIds, string $locale)
    {
        $this->moduleId = $moduleId;
        $this->zoneIds = $zoneIds;
        $this->locale = $locale;
        
        // Use cache-warm queue for pre-rendering jobs
        $this->onQueue('cache-warm');
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $startTime = microtime(true);
        
        try {
            // Set locale for translations
            App::setLocale($this->locale);
            
            // Generate cache key using shared helper (matches API endpoint)
            $cacheKey = HomeUnifiedCacheHelper::generateCacheKey(
                moduleId: $this->moduleId,
                zoneIds: $this->zoneIds,
                locale: $this->locale,
                include: 'banners,categories,popular_stores', // Slim prefetch payload
                slim: true,
                requestType: 'prefetch',
                limit: 10,
                offset: 1,
                type: 'all',
                mode: 'standard',
                afterId: null,
                featured: false
            );
            
            // Calculate zoneKey for cache tags
            $sortedZoneIds = $this->zoneIds;
            sort($sortedZoneIds);
            $zoneKey = md5(json_encode($sortedZoneIds));
            
            $cacheTags = [
                'home_unified',
                "module_{$this->moduleId}",
                "zone_{$zoneKey}"
            ];
            
            // Check if cache already exists (skip if fresh - more than 24 hours remaining)
            $existingCache = Cache::tags($cacheTags)->get($cacheKey);
            if ($existingCache) {
                // Try to get TTL for cache entry
                try {
                    $redis = Cache::tags($cacheTags)->getRedis();
                    $redisKey = $redis->keys('*' . md5($cacheKey) . '*')[0] ?? null;
                    if ($redisKey) {
                        $ttl = $redis->ttl($redisKey);
                        
                        // Skip if cache is still fresh (more than 24 hours remaining)
                        if ($ttl > 86400) {
                            Log::info("PreRenderHomeUnifiedJob: Cache already fresh, skipping", [
                                'module_id' => $this->moduleId,
                                'zone_ids' => $this->zoneIds,
                                'locale' => $this->locale,
                                'cache_key' => $cacheKey,
                                'ttl_remaining' => $ttl
                            ]);
                            return;
                        }
                    }
                } catch (\Exception $e) {
                    // If TTL check fails, proceed with pre-rendering anyway
                    Log::debug("PreRenderHomeUnifiedJob: Could not check TTL, proceeding", [
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            // Create a mock request that matches prefetch request parameters
            // This ensures HomeUnifiedController generates cache with correct key
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($this->zoneIds));
            $request->headers->set('moduleId', (string)$this->moduleId);
            $request->headers->set('X-localization', $this->locale);
            $request->headers->set('X-Request-Type', 'prefetch');
            $request->query->set('include', 'banners,categories,popular_stores');
            $request->query->set('slim', 'true');
            $request->query->set('limit', '10');
            $request->query->set('offset', '1');
            $request->query->set('type', 'all');
            
            // Set module context
            $module = \App\Models\Module::find($this->moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Call HomeUnifiedController::index() to generate and cache response
            // The controller will check cache first, and if miss, generate and store it
            // Since we're calling with same parameters as prefetch request, it will use correct cache key
            $controller = app(HomeUnifiedController::class);
            $response = $controller->index($request);
            
            // Verify cache was stored
            $cachedResponse = Cache::tags($cacheTags)->get($cacheKey);
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            
            if ($cachedResponse) {
                Log::info("PreRenderHomeUnifiedJob: Successfully pre-rendered cache", [
                    'module_id' => $this->moduleId,
                    'zone_ids' => $this->zoneIds,
                    'locale' => $this->locale,
                    'cache_key' => $cacheKey,
                    'duration_ms' => $duration
                ]);
            } else {
                Log::warning("PreRenderHomeUnifiedJob: Cache not stored (may have failed)", [
                    'module_id' => $this->moduleId,
                    'zone_ids' => $this->zoneIds,
                    'locale' => $this->locale,
                    'cache_key' => $cacheKey,
                    'duration_ms' => $duration
                ]);
            }
            
        } catch (\Exception $e) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            Log::error("PreRenderHomeUnifiedJob: Failed to pre-render cache", [
                'module_id' => $this->moduleId,
                'zone_ids' => $this->zoneIds,
                'locale' => $this->locale,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'duration_ms' => $duration
            ]);
            
            // Re-throw to trigger retry mechanism
            throw $e;
        }
    }
}
