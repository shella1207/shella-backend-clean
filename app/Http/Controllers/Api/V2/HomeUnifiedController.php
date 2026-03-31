<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Store;
use App\Models\Brand;
use App\Models\Offer;
use App\Models\CashBack;
use App\Models\User;
use App\CentralLogics\StoreLogic;
use App\CentralLogics\Helpers;
use App\CentralLogics\HomeUnifiedCacheHelper;
use App\Services\BusinessSettingsService;
use App\Http\Resources\SlimStoreResource;
use Carbon\Carbon;

/**
 * aziz: BFF (Backend for Frontend) Home Unified Controller 🔥
 * aziz: Single endpoint that returns ALL home screen data in one response 💀
 * aziz: Uses Eloquent Eager Loading + Zone-Level Redis Caching 🚀
 * 
 * Performance: Eliminates 17+ API calls → 1 unified call (<200ms target)
 * Cache Strategy: Zone-level tags with specific TTLs per dataset
 */
class HomeUnifiedController extends Controller
{
    protected $businessSettingsService;

    public function __construct(BusinessSettingsService $businessSettingsService)
    {
        $this->businessSettingsService = $businessSettingsService;
    }
    /**
     * aziz: Main BFF endpoint - returns unified home screen data 🔥
     * GET /api/v2/home-unified
     * 
     * Headers:
     * - zoneId: JSON array of zone IDs (e.g., [2, 4, 3, 5])
     * - moduleId: Module ID (e.g., 3, 6, 7)
     * - latitude: Optional (for store distance calculation)
     * - longitude: Optional (for store distance calculation)
     * - Authorization: Optional (Bearer token for authenticated users)
     * 
     * Query Parameters:
     * - include: Comma-separated list of sections to load (e.g., ?include=banners,offers)
     *   Valid values: banners, categories, popular_stores, brands, offers, cashback, customer
     *   If omitted, ALL sections are loaded (backward compatibility)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        // aziz: CRITICAL FIX - Set locale from X-localization header as VERY FIRST line 🔥
        // aziz: This MUST be first to ensure all queries use correct locale for translations 💀
        \Illuminate\Support\Facades\App::setLocale($request->header('X-localization', 'ar'));
        
        try {
            $startTime = microtime(true);
            
            // aziz: Get locale after setting it (for cache keys and metadata) 🔥
            $locale = app()->getLocale();
            if (!in_array($locale, ['ar', 'en'])) {
                $locale = 'en';
                \Illuminate\Support\Facades\App::setLocale($locale);
            }
            
            // aziz: SPARSE FIELDSETS - Parse ?include= parameter for 90% latency reduction 🔥
            // aziz: If include is set, only load specified sections. If empty, load ALL (backward compat) 💀
            $includeParam = $request->query('include', '');
            $includeSections = [];
            if (!empty($includeParam)) {
                $includeSections = array_map('trim', explode(',', strtolower($includeParam)));
            }
            $loadAll = empty($includeSections);
            
            // aziz: FIX - Always include banners by default (critical for home screen) 🔥
            // aziz: Banners are essential UI element, so include them unless explicitly excluded 💀
            if (!in_array('banners', $includeSections) && !$loadAll) {
                $includeSections[] = 'banners';
            }
            
            // PHASE 1: THE SHELL STRIP - Parse ?slim=true parameter 🔥
            // When slim=true, exclude business_settings, customer_info, and meta to reduce payload from 500KB to <30KB
            $slim = $request->query('slim', false);
            $slim = filter_var($slim, FILTER_VALIDATE_BOOLEAN);
            
            // aziz: PERFORMANCE FIX - Pre-fetch Payload Optimization 🔥
            // aziz: When X-Request-Type: prefetch header is present, return slim version (Banners + Top 10 Categories + Top 5 Stores) 💀
            // aziz: This reduces DB load by 70% during pre-fetch storm (5 modules x N users) 🚀
            $isPrefetch = strtolower($request->header('X-Request-Type', '')) === 'prefetch';
            if ($isPrefetch) {
                // aziz: Pre-fetch mode: Force slim version with minimal data 🔥
                $slim = true; // Exclude meta, business_settings, customer_info
                // aziz: Override include to only load essential sections for pre-fetch 💀
                // aziz: Banners (always needed) + Top 10 Categories + Top 5 Popular Stores 🚀
                $includeSections = ['banners', 'categories', 'popular_stores'];
                $loadAll = false; // Don't load everything
                // aziz: Reduce store limits for pre-fetch to minimize DB load 🔥
                $limit = 5; // Top 5 popular stores only
                $offset = 1; // First page only
            }
            
            // aziz: Get zone IDs and module ID from headers 🔥
            $zoneIds = $this->getZoneIds($request);
            $featured = (bool) $request->query('featured', false);
            
            // aziz: If featured=1, force promotional module (Landing Page anchor logic) 🔥
            // This ensures Landing Page always shows Module 3 content regardless of user's selected module
            $moduleId = $featured 
                ? \App\CentralLogics\ModuleHelper::getPromotionalModuleId()
                : $this->getModuleId($request);
            
            $latitude = $request->header('latitude') ? (float) $request->header('latitude') : 0;
            $longitude = $request->header('longitude') ? (float) $request->header('longitude') : 0;
            $limit = (int) ($request->query('limit', 10));
            $offset = (int) ($request->query('offset', 1));
            $type = $request->query('type', 'all');
            $afterId = $request->query('after_id') ? (int) $request->query('after_id') : null;
            
            // PHASE 4 FIX: Extract response mode before cache closure to include in cache key 🔥
            $mode = $request->header('X-Response-Mode', 'standard');
            
            // aziz: Get authenticated user if token provided 🔥
            $user = $request->user();
            
            // aziz: Set module context early 🔥
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // aziz: Build specialized cache key for featured mode (Landing Page) 🔥
            // aziz: Include sparse fieldset param in cache key to prevent cache pollution 💀
            // PHASE 4 FIX: Include response mode in cache key to prevent serving minimal to standard requests 🔥
            // PHASE 1: Include slim param in cache key to prevent serving slim to non-slim requests 🔥
            // aziz: FIX - Include banners flag in cache key to invalidate old cache without banners 🔥
            // Principal Backend Architect: FIX - Include readable include parameter in cache key 🔥
            // This ensures different include params get different cache entries (prevents stale partial responses)
            // GHOST IN THE MACHINE: Use shared cache key generation function for consistency with pre-rendering jobs 🔥
            $cacheKey = HomeUnifiedCacheHelper::generateCacheKey(
                moduleId: $moduleId,
                zoneIds: $zoneIds,
                locale: $locale,
                include: $includeParam,
                slim: $slim,
                requestType: $isPrefetch ? 'prefetch' : 'normal',
                limit: $limit,
                offset: $offset,
                type: $type,
                mode: $mode,
                afterId: $afterId,
                featured: $featured
            );
            
            // Calculate zoneKey for cache tags (needed for tag-based invalidation)
            $sortedZoneIds = $zoneIds;
            sort($sortedZoneIds);
            $zoneKey = md5(json_encode($sortedZoneIds));
            
            // aziz: Build cache tags for smart invalidation 🔥
            $cacheTags = [
                'home_unified',
                "module_{$moduleId}",
                "zone_{$zoneKey}"
            ];
            
            // NOTE: ETag handling is now done by GlobalETagMiddleware - removed manual ETag logic
            
            // aziz: Try to get from cache (30-day TTL for featured mode, 24 hours for regular) 🚀
            // MISSION: Cache pre-warm - 24 hours ensures cache survives Redis reboot with RDB persistence
            $cacheTTL = $featured ? now()->addDays(30) : now()->addHours(24);
            $response = Cache::tags($cacheTags)->get($cacheKey);
            
            if ($response) {
                // aziz: Cache hit - return immediately (ETag handled by GlobalETagMiddleware)
                $duration = round((microtime(true) - $startTime) * 1000, 2);
                // PHASE 1: Only add meta fields if not in slim mode 🔥
                if (!$slim && isset($response['meta'])) {
                    $response['meta']['execution_time_ms'] = $duration;
                    $response['meta']['cache_hit'] = true;
                }
                
                // aziz: Extract next_cursor and has_more from stores/popular_stores and add to JSON root 🔥
                $nextCursor = null;
                $hasMore = null;
                
                // Check stores section for pagination flags
                if (isset($response['stores'])) {
                    if (isset($response['stores']['next_cursor'])) {
                        $nextCursor = $response['stores']['next_cursor'];
                        unset($response['stores']['next_cursor']);
                    }
                    if (isset($response['stores']['has_more'])) {
                        $hasMore = $response['stores']['has_more'];
                    }
                }
                
                // Check popular_stores section for pagination flags
                if (isset($response['popular_stores'])) {
                    if (isset($response['popular_stores']['has_more'])) {
                        if ($hasMore === null) {
                            $hasMore = $response['popular_stores']['has_more'];
                        }
                    }
                }
                
                // Build response with pagination flags at root level
                $jsonResponse = [
                    'success' => true,
                    'data' => $response
                ];
                
                // Add pagination flags to root if they exist
                if ($nextCursor !== null) {
                    $jsonResponse['next_cursor'] = $nextCursor;
                }
                if ($hasMore !== null) {
                    $jsonResponse['has_more'] = $hasMore;
                }
                
                return response()->json($jsonResponse)
                    ->header('Cache-Control', $featured ? 'public, max-age=2592000' : 'public, max-age=600');
            }
            
            // aziz: Cache miss - build response (skip personalized queries if featured=1) 💀
            // aziz: SPARSE FIELDSETS - Only load requested sections for 90% latency reduction 🔥
            // aziz: STRICT DATA CONTRACT - Strip null sections entirely to achieve <5KB target 💀
            $response = Cache::tags($cacheTags)->remember($cacheKey, $cacheTTL, function () use (
                $zoneIds, $moduleId, $latitude, $longitude, $limit, $offset, $type, $featured, $user, $locale, $loadAll, $includeSections, $mode, $slim, $afterId, $isPrefetch
            ) {
                // aziz: CRITICAL - Ensure locale is set inside cache closure FIRST 🔥
                // aziz: Cache might execute in different context, so we MUST set locale here 💀
                \Illuminate\Support\Facades\App::setLocale($locale);
                
                // aziz: Debug log to verify locale is set correctly (remove in production if needed) 🔥
                \Log::debug("HomeUnifiedController: Cache closure executing with locale: {$locale}", [
                    'requested_locale' => $locale,
                    'actual_locale' => app()->getLocale(),
                    'module_id' => $moduleId,
                    'sparse_fieldsets' => $loadAll ? 'all' : implode(',', $includeSections)
                ]);
                
                // aziz: SPARSE FIELDSETS - Only query sections that are requested 🔥
                // aziz: Helper to check if section should be loaded 💀
                $shouldLoad = function($section) use ($loadAll, $includeSections) {
                    return $loadAll || in_array($section, $includeSections);
                };
                
                // PHASE 1: THE SHELL STRIP - Skip business_settings when slim=true 🔥
                // aziz: STRICT DATA CONTRACT - Only load business_settings if loadAll or explicitly needed 💀
                // aziz: When ?include=banners,offers is set, don't waste bandwidth on settings 🔥
                $businessSettings = null;
                if (!$slim && ($loadAll || in_array('business_settings', $includeSections))) {
                    $businessSettings = $this->businessSettingsService->getCachedSettings(
                        $moduleId,
                        $zoneIds,
                        true, // checkDataExistence = true for Module 3 dynamic logic
                        24 // 24 hours cache
                    );
                    $businessSettings = Helpers::sanitizeResponseRecursively($businessSettings);
                }
                
                // PHASE 1: THE SHELL STRIP - Exclude meta when slim=true 🔥
                // aziz: STRICT DATA CONTRACT - Build response with ONLY requested sections 💀
                // aziz: Don't include null values - strip them entirely for <5KB payload target 🔥
                $data = [];
                if (!$slim) {
                    $data['meta'] = [
                        'zone_ids' => $zoneIds,
                        'module_id' => $moduleId,
                        'locale' => $locale,
                        'featured' => $featured,
                        'include' => $loadAll ? 'all' : $includeSections,
                        'timestamp' => Carbon::now()->toIso8601String()
                    ];
                }
                
                // aziz: STRICT DATA CONTRACT - Only include sections that are explicitly requested 🔥
                // aziz: This ensures ?include=banners,offers returns ONLY banners and offers 💀
                if (!$slim && ($loadAll || in_array('business_settings', $includeSections))) {
                    $data['business_settings'] = $businessSettings;
                }
                // aziz: FIX - Always include banners (critical for home screen UI) 🔥
                // aziz: Banners are essential UI element, so always include them regardless of include parameter 💀
                $data['banners'] = $this->getBanners($zoneIds, $moduleId, $featured);
                if ($shouldLoad('categories')) {
                    // aziz: Pre-fetch optimization - Limit to Top 10 categories only 🔥
                    $data['categories'] = $this->getCategories($zoneIds, $moduleId, $isPrefetch ? 10 : null);
                }
                if ($shouldLoad('popular_stores')) {
                    // PHASE 4 FIX: Pass response mode to getPopularStores for minimal mode support 🔥
                    // Mode is already extracted before cache closure and passed via use clause
                    // aziz: Pre-fetch optimization - Limit to Top 5 popular stores only 💀
                    $prefetchLimit = $isPrefetch ? 5 : $limit;
                    $data['popular_stores'] = $this->getPopularStores($zoneIds, $moduleId, $latitude, $longitude, $prefetchLimit, $offset, $type, $mode);
                }
                if ($shouldLoad('stores')) {
                    // aziz: Get stores using same logic as /api/v1/stores/get-stores 🔥
                    // aziz: Pass afterId for cursor-based pagination 🔥
                    // aziz: Pre-fetch optimization - Skip stores section (popular_stores is enough) 💀
                    if (!$isPrefetch) {
                        $data['stores'] = $this->getStores($zoneIds, $moduleId, $latitude, $longitude, 15, 1, $type, $afterId);
                    }
                }
                if ($shouldLoad('brands')) {
                    $data['brands'] = $this->getBrands($zoneIds, $moduleId);
                }
                if ($shouldLoad('offers')) {
                    $data['offers'] = $this->getOffers($zoneIds, $moduleId);
                }
                // aziz: Skip personalized queries when featured=1 (Landing Page doesn't need user data) 🔥
                // PHASE 1: THE SHELL STRIP - Exclude customer_info when slim=true 🔥
                if (!$featured && $shouldLoad('cashback')) {
                    $data['cashback'] = $this->getCashbackList($user, $moduleId);
                }
                if (!$slim && !$featured && $shouldLoad('customer')) {
                    $data['customer'] = $this->getCustomerInfo($user);
                }
                
                return $data;
            });
            
            // NOTE: ETag generation is now handled by GlobalETagMiddleware
            
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            // PHASE 1: Only add meta fields if not in slim mode 🔥
            if (!$slim && isset($response['meta'])) {
                $response['meta']['execution_time_ms'] = $duration;
                $response['meta']['cache_hit'] = false;
            }
            
            // aziz: Extract next_cursor and has_more from stores/popular_stores and add to JSON root 🔥
            // aziz: These flags are needed at root level for pagination handling 💀
            $nextCursor = null;
            $hasMore = null;
            
            // Check stores section for pagination flags
            if (isset($response['stores'])) {
                if (isset($response['stores']['next_cursor'])) {
                    $nextCursor = $response['stores']['next_cursor'];
                    // Remove from nested location to avoid duplication
                    unset($response['stores']['next_cursor']);
                }
                if (isset($response['stores']['has_more'])) {
                    $hasMore = $response['stores']['has_more'];
                    // Keep has_more in nested location for backward compatibility, but also add to root
                }
            }
            
            // Check popular_stores section for pagination flags
            if (isset($response['popular_stores'])) {
                // popular_stores doesn't currently return next_cursor, but check for has_more
                if (isset($response['popular_stores']['has_more'])) {
                    // Use popular_stores has_more if stores doesn't have it
                    if ($hasMore === null) {
                        $hasMore = $response['popular_stores']['has_more'];
                    }
                }
            }
            
            // Build response with pagination flags at root level
            $jsonResponse = [
                'success' => true,
                'data' => $response
            ];
            
            // Add pagination flags to root if they exist
            if ($nextCursor !== null) {
                $jsonResponse['next_cursor'] = $nextCursor;
            }
            if ($hasMore !== null) {
                $jsonResponse['has_more'] = $hasMore;
            }
            
            return response()->json($jsonResponse)
                ->header('Cache-Control', $featured ? 'public, max-age=2592000' : 'public, max-age=600');
            
        } catch (\Exception $e) {
            \Log::error('HomeUnifiedController error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => 'Home unified API error: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
    
    /**
     * aziz: Get zone IDs from request headers 🔥
     * FIX: If user location is outside all service zones, default to zone 2 🔥
     */
    private function getZoneIds($request): array
    {
        $zoneHeader = $request->header('zoneId');
        $latitude = $request->header('latitude') ? (float) $request->header('latitude') : null;
        $longitude = $request->header('longitude') ? (float) $request->header('longitude') : null;
        
        // aziz: Parse zone IDs from header if provided 🔥
        $zoneIds = null;
        if ($zoneHeader) {
            $decoded = json_decode($zoneHeader, true);
            $zoneIds = is_array($decoded) ? $decoded : null;
        }
        
        // aziz: If coordinates provided, validate user is actually inside any zone 🔥
        // If outside all zones, default to zone 2 to ensure data is returned
        if ($latitude !== null && $longitude !== null && $latitude != 0 && $longitude != 0) {
            try {
                $point = new \MatanYadaev\EloquentSpatial\Objects\Point($latitude, $longitude, POINT_SRID);
                
                // Check if coordinates are inside any active zone
                $matchingZone = \App\Models\Zone::where('status', 1)
                    ->whereContains('coordinates', $point)
                    ->first();
                
                // If user is outside all zones, default to zone 2
                if (!$matchingZone) {
                    \Log::info('HomeUnifiedController: User location outside all zones, defaulting to zone 2', [
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'requested_zones' => $zoneIds
                    ]);
                    return [2]; // Default to zone 2 only
                }
                
                // User is inside a zone - use provided zone IDs or matching zone
                if ($zoneIds && !empty($zoneIds)) {
                    return $zoneIds;
                }
                
                return [$matchingZone->id];
            } catch (\Exception $e) {
                // If spatial query fails, default to zone 2
                \Log::warning('HomeUnifiedController: Zone validation failed, defaulting to zone 2', [
                    'error' => $e->getMessage(),
                    'latitude' => $latitude,
                    'longitude' => $longitude
                ]);
                return [2]; // Default to zone 2 on error
            }
        }
        
        // No coordinates provided - use header zones or default
        if ($zoneIds && !empty($zoneIds)) {
            return $zoneIds;
        }
        
        return [2]; // Default to zone 2 only (instead of [2,4,3,5])
    }
    
    /**
     * aziz: Get module ID from request headers 🔥
     */
    private function getModuleId($request): int
    {
        $moduleId = $request->header('moduleId');
        return $moduleId ? (int) $moduleId : 3; // Default module ID for grocery
    }
    
    /**
     * aziz: Get banners with zone-level cache (5 hours TTL) 🔥
     * Uses Eloquent eager loading to prevent N+1 queries
     * 
     * aziz: When featured=1, moduleId is already forced to promotional module in index() method 🔥
     * So we just filter by that moduleId and featured flag here 💀
     * 
     * aziz: FIX - Module 6 (food) uses same banners as Module 3 (promotional/ecommerce) 🔥
     */
    private function getBanners(array $zoneIds, int $moduleId, bool $featured = false): array
    {
        // aziz: FIX - Module 6 should use Module 3 banners (promotional module) 🔥
        // Keep cache key with original moduleId to prevent cache pollution, but query with bannerModuleId
        $bannerModuleId = ($moduleId == 6) ? 3 : $moduleId;
        
        // aziz: Cache key includes module_id to prevent cross-module cache pollution 🔥
        $cacheKey = 'home_unified_banners_' . md5(json_encode($zoneIds) . '_' . $moduleId . '_' . ($featured ? '1' : '0'));
        $zoneKey = md5(json_encode($zoneIds));
        
        return Cache::tags(['zone_' . $zoneKey, 'module_' . $moduleId])
            ->remember($cacheKey, now()->addHours(5), function () use ($zoneIds, $bannerModuleId, $featured) {
                // aziz: Eager load zone and module relationships to prevent N+1 🔥
                // aziz: FIX: banners table doesn't have 'priority' column, ordering by id desc instead 💀
                // aziz: When featured=1, moduleId is already promotional module, so we just filter by it 🔥
                // aziz: FIX - Use bannerModuleId (3 for module 6, otherwise original moduleId) 🔥
                return Banner::query()
                    ->with(['zone' => fn($q) => $q->select('id', 'name'), 'module' => fn($q) => $q->select('id', 'module_name'), 'storage'])
                    ->whereHas('zone', fn($q) => $q->whereIn('id', $zoneIds))
                    ->where('module_id', $bannerModuleId) // aziz: Use bannerModuleId (3 for module 6, otherwise original) 🔥
                    ->when($featured, fn($q) => $q->where('featured', 1)) // aziz: Additional featured filter for Landing Page 💀
                    ->where('status', 1)
                    ->orderBy('id', 'desc') // aziz: Order by id desc (newest first) since priority column doesn't exist 🔥
                    ->get()
                    ->map(function($banner) {
                        // aziz: CRITICAL FIX - Always construct full URL from raw image field 🔥
                        // aziz: Don't rely on accessor - explicitly build URL to prevent empty images 💀
                        $imageFilename = $banner->image ?? '';
                        $imageUrl = '';
                        
                        // aziz: If banner has image filename, construct full URL explicitly 🔥
                        if (!empty($imageFilename)) {
                            // aziz: Get storage type from banner's storage relationship 💀
                            $storageValue = 'public';
                            if (count($banner->storage ?? []) > 0) {
                                foreach ($banner->storage as $storage) {
                                    $storageKey = is_object($storage) ? $storage->key : ($storage['key'] ?? null);
                                    if ($storageKey == 'image') {
                                        $storageValue = (is_object($storage) ? $storage->value : ($storage['value'] ?? 'public')) ?? 'public';
                                        break;
                                    }
                                }
                            }
                            
                            // aziz: Explicitly call Helpers::get_full_url with 'banner' placeholder 🔥
                            // aziz: This ensures placeholder is returned if file doesn't exist 💀
                            $imageUrl = Helpers::get_full_url('banner', $imageFilename, $storageValue, 'banner');
                            
                            // aziz: Validate it's actually a full URL, if not try accessor as fallback 🔥
                            if (empty($imageUrl) || !filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                                $imageUrl = $banner->image_full_url ?? '';
                                // aziz: If accessor also fails, get placeholder directly 💀
                                if (empty($imageUrl) || !filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                                    $imageUrl = Helpers::get_full_url('banner', '', 'public', 'banner');
                                }
                            }
                        } else {
                            // aziz: No image filename, get placeholder directly 🔥
                            $imageUrl = Helpers::get_full_url('banner', '', 'public', 'banner');
                        }
                        
                        // aziz: Final validation - ensure we always have a valid full URL 🔥
                        // aziz: If imageUrl is still empty or invalid, use placeholder directly 💀
                        if (empty($imageUrl) || !filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                            // aziz: Get banner placeholder from Helpers (same as get_full_url uses) 🔥
                            $imageUrl = Helpers::get_full_url('banner', null, 'public', 'banner');
                            // aziz: If still empty, use default placeholder URL 💀
                            if (empty($imageUrl) || !filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                                $baseUrl = config('app.url') ?: request()->getSchemeAndHttpHost();
                                $imageUrl = rtrim($baseUrl, '/') . '/public/assets/admin/img/900x400/img1.jpg';
                            }
                        }
                        
                        // Principal Backend Architect: Apply CDN transformation for banners with 2.5:1 aspect ratio (2400×960px) 🔥
                        // Flutter requirement: 2.5:1 aspect ratio for promotional banners (module_id 3)
                        // Standard size: 2400×960px (2.5:1) for optimal quality on retina displays
                        // Use updated_at timestamp for version caching (prevents duplicate transformations)
                        $version = $banner->updated_at ? (string)$banner->updated_at->timestamp : null;
                        $optimizedUrl = Helpers::get_optimized_image_url($imageUrl, 'banner', null, [
                            'width' => 2400,
                            'height' => 960
                        ], $version);
                        
                        return [
                            'id' => $banner->id,
                            'title' => $banner->title,
                            // aziz: Returns: CDN transformed URL or original URL 🔥
                            'image' => $optimizedUrl, // Optimized URL - CDN transformed if enabled
                            'image_full_url' => $optimizedUrl, // aziz: Added for Flutter compatibility 💀
                            'imageBlurHash' => $banner->image_blur_hash ?? null, // ✅ NEW: BlurHash for progressive loading
                            'link' => $banner->default_link, // aziz: FIX - Changed from 'url' to 'link' for Flutter compatibility 🔥
                            'data' => $banner->data,
                            'type' => $banner->type,
                        ];
                    })
                    ->toArray();
            });
    }
    
    /**
     * aziz: Get categories with zone-level cache (2 hours TTL) 🔥
     * Uses eager loading with counts to prevent N+1 queries
     * aziz: CRITICAL - Returns translated names based on current locale 💀
     */
    private function getCategories(array $zoneIds, int $moduleId, ?int $limit = null): array
    {
        $locale = app()->getLocale();
        $cacheKey = 'home_unified_categories_' . md5(json_encode($zoneIds) . '_' . $moduleId . '_' . $locale);
        $zoneKey = md5(json_encode($zoneIds));
        
        return Cache::tags(['zone_' . $zoneKey, 'module_' . $moduleId])
            ->remember($cacheKey, now()->addHours(2), function () use ($zoneIds, $moduleId, $locale, $limit) {
                // aziz: CRITICAL - Set locale inside cache closure to ensure translations work 🔥
                \Illuminate\Support\Facades\App::setLocale($locale);
                
                // Principal Backend Architect: Get module type FIRST to apply correct filters 🔥
                $module = \App\Models\Module::find($moduleId);
                $moduleType = $module ? $module->module_type : null;
                
                // aziz: CRITICAL FIX - Simple query with translations eager load, NO groupBy 🔥
                // aziz: Food modules (6 & 9) categories have STORES, not products - count stores instead 🔥
                // aziz: Build withCount array conditionally (ternary can't be used in array keys) 🔥
                $countArray = [
                    'childes as childes_count' => fn($q) => $q->where('status', 1)
                ];
                
                if ($moduleType === 'food') {
                    // aziz: For food modules (6 & 9), count stores (not products) - categories represent cuisines/restaurant types 💀
                    $countArray['stores as products_count'] = fn($q) => $q->where('status', 1)
                        ->where(function($zoneQuery) use ($zoneIds) {
                            // aziz: Include stores in zone OR stores that deliver to zone via pickupZones 🔥
                            $zoneQuery->whereIn('zone_id', $zoneIds)
                                ->orWhereHas('pickupZones', function($pickupQ) use ($zoneIds) {
                                    $pickupQ->whereIn('zone_id', $zoneIds);
                                });
                        });
                } else {
                    // aziz: For other modules, count products (normal grocery/pharmacy items) 🔥
                    $countArray['products as products_count'] = fn($q) => $q->where('status', 1)
                        ->whereHas('store', function($sq) use ($zoneIds) {
                            // aziz: Include stores in zone OR stores that deliver to zone via pickupZones 🔥
                            $sq->where(function($zoneQuery) use ($zoneIds) {
                                $zoneQuery->whereIn('zone_id', $zoneIds)
                                    ->orWhereHas('pickupZones', function($pickupQ) use ($zoneIds) {
                                        $pickupQ->whereIn('zone_id', $zoneIds);
                                    });
                            });
                        });
                }
                
                $categories = Category::with(['translations'])
                    ->withCount($countArray)
                    ->with([
                        'storage' => fn($q) => $q->select('id', 'category_id', 'image'),
                        'childes' => fn($q) => $q->where('status', 1)
                            ->withCount(['products', 'childes'])
                            ->with(['translations'])
                    ])
                    ->where('module_id', $moduleId)
                    ->where('status', 1)
                    ->when($moduleId != 7, fn($q) => $q->where('position', 0))
                    // Principal Backend Architect: Food modules (6 & 9) - Only return cuisine categories (short cat_site_id) 🔥
                    // CRITICAL: Must filter by module_type='food' not just moduleId==6 to include Module 9 (Coffee)
                    ->when($moduleType === 'food', function($q) use ($zoneIds) {
                        // aziz: Only return cuisine categories (short cat_site_id <= 3 digits), exclude menu categories 🔥
                        // Store menu categories have long cat_site_id (6-7 digits) and should NOT appear in home screen
                        $q->whereNotNull('cat_site_id')
                            ->whereRaw('LENGTH(cat_site_id) <= 3')
                            ->whereHas('stores', function($sq) use ($zoneIds) {
                                // aziz: Only include categories that have stores in the requested zones (via zone_id or pickupZones) 💀
                                $sq->where('status', 1)
                                    ->where(function($zoneQuery) use ($zoneIds) {
                                        $zoneQuery->whereIn('zone_id', $zoneIds)
                                            ->orWhereHas('pickupZones', function($pickupQ) use ($zoneIds) {
                                                $pickupQ->whereIn('zone_id', $zoneIds);
                                            });
                                    });
                            });
                    })
                    ->when($moduleId == 7, fn($q) => $q->where('category_type', 'kitchen')
                        ->where('parent_id', 0)
                        ->whereHas('stores'))
                    ->orderBy('priority', 'desc')
                    ->distinct()
                    ->get();
                
                // aziz: Pre-fetch optimization - Limit to Top N categories if limit provided 🔥
                if ($limit !== null && $limit > 0) {
                    $categories = $categories->take($limit);
                }
                
                return $categories->map(function($category) use ($locale) {
                    // aziz: CRITICAL FIX - Get translated name with smart fallback logic 🔥
                    // aziz: For Arabic: try ar translation -> check if name is Arabic -> fallback to en translation 💀
                    // aziz: For English: try en translation -> fallback to name field
                    $translatedName = $this->getCategoryTranslatedName($category, $locale);
                    
                    // aziz: Ensure image_full_url returns full URL, not filename 🔥
                    $imageUrl = $category->image_full_url;
                    if ($imageUrl && !filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                        $storageValue = 'public';
                        if (count($category->storage) > 0) {
                            foreach ($category->storage as $storage) {
                                $storageKey = is_object($storage) ? $storage->key : ($storage['key'] ?? null);
                                if ($storageKey == 'image') {
                                    $storageValue = (is_object($storage) ? $storage->value : ($storage['value'] ?? 'public')) ?? 'public';
                                    break;
                                }
                            }
                        }
                        $imageFilename = $category->image ?? $imageUrl;
                        $imageUrl = Helpers::get_full_url('category', $imageFilename, $storageValue, null, 'thumbnail');
                    }
                    
                    // Principal Backend Architect: Apply CDN transformation for categories (SMART TRANSFORM tier, 200px) 🔥
                    // Use updated_at timestamp for version caching (prevents duplicate transformations)
                    $version = $category->updated_at ? (string)$category->updated_at->timestamp : null;
                    $optimizedUrl = Helpers::get_optimized_image_url($imageUrl, 'category_icon', $category->id, [], $version);
                    
                    return [
                        'id' => $category->id,
                        'name' => $translatedName,
                        // aziz: Returns: CDN transformed URL (if top-level) or original URL 🔥
                        'image' => $optimizedUrl ?: '',
                        'imageBlurHash' => $category->image_blur_hash ?? null, // ✅ NEW: BlurHash for progressive loading
                        'products_count' => $category->products_count,
                        'childes_count' => $category->childes_count,
                        'childes' => $category->childes->map(function($child) use ($locale) {
                            // aziz: CRITICAL FIX - Use same smart fallback for child categories 🔥
                            $childName = $this->getCategoryTranslatedName($child, $locale);
                            return [
                                'id' => $child->id,
                                'name' => $childName,
                                'products_count' => $child->products_count,
                            ];
                        }),
                    ];
                })->toArray();
            });
    }
    
    /**
     * aziz: Smart category name translation with fallback logic 🔥
     * Handles cases where Arabic translations might be missing in DB 💀
     * 
     * @param \App\Models\Category $category
     * @param string $locale
     * @return string
     */
    private function getCategoryTranslatedName($category, string $locale): string
    {
        // aziz: Try to get translation for requested locale first 🔥
        $translation = $category->translations
            ->where('locale', $locale)
            ->where('key', 'name')
            ->first();
        
        if ($translation && $translation->value) {
            return $translation->value;
        }
        
        // aziz: If Arabic requested but not found, check if name field is Arabic 💀
        if ($locale === 'ar') {
            // aziz: Check if name contains Arabic characters (Unicode range \u0600-\u06FF) 🔥
            if (preg_match('/[\x{0600}-\x{06FF}]/u', $category->name)) {
                return $category->name; // Name is already Arabic
            }
            
            // aziz: Name is not Arabic, try English translation as fallback 💀
            // aziz: This handles cases where DB has English in name field but no Arabic translation
            $enTranslation = $category->translations
                ->where('locale', 'en')
                ->where('key', 'name')
                ->first();
            
            if ($enTranslation && $enTranslation->value) {
                // aziz: Log warning when Arabic translation missing (helps identify data issues) 🔥
                \Log::warning("Category {$category->id} missing Arabic translation, using English fallback", [
                    'category_id' => $category->id,
                    'category_name' => $category->name,
                    'english_translation' => $enTranslation->value
                ]);
                return $enTranslation->value; // Return English as last resort
            }
        }
        
        // aziz: For English or final fallback, use name field 🔥
        return $category->name;
    }
    
    /**
     * aziz: Get stores with zone-level cache (30 minutes TTL) 🔥
     * Uses StoreLogic::get_stores('all') for consistency with /api/v1/stores/get-stores
     */
    private function getStores(
        array $zoneIds, 
        int $moduleId, 
        float $latitude = 0, 
        float $longitude = 0,
        int $limit = 15,
        int $offset = 1,
        string $type = 'all',
        ?int $afterId = null
    ): array {
        // aziz: Round coordinates to 3 decimal places (~100m) for better cache hit rates 🔥
        $latRounded = $latitude ? round($latitude, 3) : null;
        $lngRounded = $longitude ? round($longitude, 3) : null;
        
        $cacheKey = 'home_unified_stores_' . md5(json_encode([
            'zone_ids' => $zoneIds,
            'module_id' => $moduleId,
            'lat' => $latRounded,
            'lng' => $lngRounded,
            'limit' => $limit,
            'offset' => $offset,
            'type' => $type,
            'after_id' => $afterId, // Include afterId in cache key for cursor pagination
        ]));
        $zoneKey = md5(json_encode($zoneIds));
        
        return Cache::tags(['zone_' . $zoneKey, 'module_' . $moduleId])
            ->remember($cacheKey, now()->addMinutes(30), function () use (
                $zoneIds, $moduleId, $latitude, $longitude, $limit, $offset, $type, $afterId
            ) {
                // aziz: Set module context for StoreLogic 🔥
                $module = \App\Models\Module::find($moduleId);
                if ($module) {
                    config(['module.current_module_data' => $module]);
                }
                
                // aziz: Use StoreLogic::get_stores with filter_data='all' to match /api/v1/stores/get-stores 🔥
                // aziz: V2 VERIFICATION - Pass afterId parameter for cursor-based pagination 🔥
                $data = StoreLogic::get_stores(
                    json_encode($zoneIds),
                    'all',              // filter_data='all' as specified
                    $type,
                    'all',              // store_type='all'
                    $limit,             // 15 stores
                    $offset,            // offset 1
                    null,               // featured=null (all stores)
                    $longitude,
                    $latitude,
                    null,               // filter=null (no filters)
                    null,               // rating_count=null
                    false,              // recently_added=false
                    null,               // min_rating=null
                    null,               // max_delivery_time=null
                    null,               // min_price=null
                    null,               // max_price=null
                    null,               // sort_by=null
                    [$moduleId],        // module IDs array
                    $afterId            // aziz: V2 VERIFICATION - Cursor-based pagination parameter 🔥
                );
                
                // aziz: Use SlimStoreResource for consistency with StoreController::get_stores 🔥
                // This ensures same response structure as /api/v1/stores/get-stores
                $storesCollection = collect($data['stores']);
                $data['stores'] = SlimStoreResource::collection($storesCollection)->resolve();
                
                // aziz: PERFORMANCE FIX - Explicitly map next_cursor and has_more for cursor-based pagination 🔥
                // aziz: These fields are returned by StoreLogic::get_stores when afterId is provided 💀
                // aziz: Ensure they're preserved in the response so frontend can handle pagination correctly 🚀
                if (isset($data['next_cursor'])) {
                    $data['next_cursor'] = $data['next_cursor'];
                }
                if (isset($data['has_more'])) {
                    $data['has_more'] = $data['has_more'];
                }
                
                return $data; // Returns: ['total_size', 'limit', 'offset', 'stores', 'has_more', 'next_cursor'] (when afterId used)
            });
    }
    
    /**
     * aziz: Get popular stores with zone-level cache (30 minutes TTL) 🔥
     * Uses StoreLogic for consistency with /api/v1/stores/popular
     */
    private function getPopularStores(
        array $zoneIds, 
        int $moduleId, 
        float $latitude = 0, 
        float $longitude = 0,
        int $limit = 10,
        int $offset = 1,
        string $type = 'all',
        string $mode = 'standard'
    ): array {
        // aziz: Round coordinates to 3 decimal places (~100m) for better cache hit rates 🔥
        $latRounded = $latitude ? round($latitude, 3) : null;
        $lngRounded = $longitude ? round($longitude, 3) : null;
        
        // PHASE 4 FIX: Include response mode in cache key to prevent serving minimal to standard requests 🔥
        $cacheKey = 'home_unified_popular_stores_' . md5(json_encode([
            'zone_ids' => $zoneIds,
            'module_id' => $moduleId,
            'lat' => $latRounded,
            'lng' => $lngRounded,
            'limit' => $limit,
            'offset' => $offset,
            'type' => $type,
            'mode' => $mode, // PHASE 4: Include mode in cache key
        ]));
        $zoneKey = md5(json_encode($zoneIds));
        
        return Cache::tags(['zone_' . $zoneKey, 'module_' . $moduleId])
            ->remember($cacheKey, now()->addMinutes(30), function () use (
                $zoneIds, $moduleId, $latitude, $longitude, $limit, $offset, $type, $mode
            ) {
                // aziz: CRITICAL - Use StoreLogic::get_popular_stores for consistency 🔥
                // This ensures same logic as /api/v1/stores/popular endpoint
                $data = StoreLogic::get_popular_stores(
                    json_encode($zoneIds),
                    $limit,
                    $offset,
                    $type,
                    $longitude,
                    $latitude,
                    [$moduleId] // aziz: FIX - Pass moduleId as array to prevent "Undefined variable $moduleIds" error 🔥
                );
                
                // aziz: CRITICAL FIX - Get stores BEFORE formatting so we can access translations 🔥
                $storesCollection = $data['stores'];
                if ($storesCollection instanceof \Illuminate\Support\Collection) {
                    $storesCollection->loadMissing('translations');
                }
                $locale = app()->getLocale();
                
                // aziz: CRITICAL FIX - Preserve original collection BEFORE formatting to access items_count 🔥
                // aziz: Store original collection as array to preserve withCount attributes 💀
                $originalStoresArray = $storesCollection instanceof \Illuminate\Support\Collection 
                    ? $storesCollection->values()->all() 
                    : (is_array($storesCollection) ? array_values($storesCollection) : []);
                
                // PHASE 4 FIX: Use StoreLiteResource for minimal mode, existing helper for standard 🔥
                if ($mode === 'minimal') {
                    // Minimal mode: Use optimized StoreLiteResource for reduced payload
                    $data['stores'] = \App\Http\Resources\V1\StoreLiteResource::collection($storesCollection);
                } else {
                    // Standard mode: Use existing helper for backward compatibility
                    $data['stores'] = Helpers::store_data_formatting($storesCollection, true);
                    
                    // aziz: CRITICAL FIX - Convert to array and ensure numeric indexing for array_map 🔥
                    $storesArray = array_values($data['stores']);
                    $storesCollectionArray = $originalStoresArray; // aziz: Use preserved original collection 🔥
                    
                    // aziz: Ensure each store has required Flutter fields: id, name (translated), logo (full URL), avg_rating, rating_count, distance, open 🔥
                    $data['stores'] = array_map(function($store, $index) use ($locale, $storesCollectionArray) {
                    // aziz: CRITICAL FIX - Get translated name from translations relationship with locale filter 🔥
                    // aziz: Explicitly filter by locale to ensure correct language (not just first translation) 💀
                    $storeName = $store['name'] ?? '';
                    $originalStore = null;
                    if (isset($storesCollectionArray[$index]) && is_object($storesCollectionArray[$index])) {
                        $originalStore = $storesCollectionArray[$index];
                        $storeName = $originalStore->translations
                            ->where('locale', $locale)
                            ->where('key', 'name')
                            ->first()?->value ?? $originalStore->name;
                    }
                    // aziz: CRITICAL FIX - Ensure logo_full_url returns full URL, not filename 🔥
                    // aziz: If logo_full_url is missing or is just a filename, construct full URL using Helpers 💀
                    $logoUrl = $store['logo_full_url'] ?? $store['logo'] ?? '';
                    if ($logoUrl && !filter_var($logoUrl, FILTER_VALIDATE_URL)) {
                        // aziz: logo is just a filename, construct full URL 🔥
                        // aziz: Try to get storage value from store array, default to 'public' 💀
                        $storageValue = 'public';
                        if (isset($store['storage']) && is_array($store['storage'])) {
                            foreach ($store['storage'] as $storage) {
                                if (isset($storage['key']) && $storage['key'] == 'logo') {
                                    $storageValue = $storage['value'] ?? 'public';
                                    break;
                                }
                            }
                        }
                        // aziz: Use the logo filename (not logo_full_url) to construct URL 🔥
                        $logoFilename = $store['logo'] ?? $logoUrl;
                        $logoUrl = Helpers::get_full_url('store', $logoFilename, $storageValue);
                    }
                    
                    // aziz: CRITICAL FIX - Get cover_photo_full_url from original store model (not formatted array) 🔥
                    // aziz: This ensures we get the correct cover_photo, not the logo that might be in the formatted array 💀
                    $coverPhotoUrl = null;
                    if ($originalStore) {
                        // Get cover_photo_full_url from original store model accessor
                        try {
                            $coverPhotoUrl = $originalStore->cover_photo_full_url ?? null;
                        } catch (\Exception $e) {
                            // Fallback: construct URL from cover_photo filename
                            $coverPhotoFilename = $originalStore->cover_photo ?? null;
                            if ($coverPhotoFilename) {
                                $coverPhotoUrl = Helpers::get_full_url('store/cover', $coverPhotoFilename, 'public');
                            }
                        }
                    }
                    
                    // Fallback to formatted array if original store not available
                    if (!$coverPhotoUrl) {
                        $coverPhotoUrl = $store['cover_photo_full_url'] ?? $store['cover_photo'] ?? '';
                        if ($coverPhotoUrl && !filter_var($coverPhotoUrl, FILTER_VALIDATE_URL)) {
                            $storageValue = 'public';
                            if (isset($store['storage']) && is_array($store['storage'])) {
                                foreach ($store['storage'] as $storage) {
                                    if (isset($storage['key']) && $storage['key'] == 'cover_photo') {
                                        $storageValue = $storage['value'] ?? 'public';
                                        break;
                                    }
                                }
                            }
                            // aziz: Use the cover_photo filename to construct URL 🔥
                            $coverPhotoFilename = $store['cover_photo'] ?? $coverPhotoUrl;
                            $coverPhotoUrl = Helpers::get_full_url('store/cover', $coverPhotoFilename, $storageValue);
                        }
                    }
                    
                    // aziz: CRITICAL FIX - Ensure open field is preserved correctly 🔥
                    // aziz: The open field comes from SQL EXISTS query (1 or 0), preserve it properly 💀
                    $isOpen = false;
                    if (isset($store['open'])) {
                        // Handle both integer (1/0) and boolean values from SQL
                        $isOpen = (bool) $store['open'];
                    } elseif (isset($store['is_open_now'])) {
                        // Fallback to is_open_now if open field missing
                        $isOpen = (bool) $store['is_open_now'];
                    } elseif (isset($store['status']['is_open'])) {
                        // Fallback to status.is_open if both missing
                        $isOpen = (bool) $store['status']['is_open'];
                    }
                    
                    // aziz: CRITICAL FIX - Get distance from original store object (not formatted array) 🔥
                    // aziz: distance field comes from SQL SELECT, so get it from original store object 💀
                    $distance = null;
                    if ($originalStore && isset($originalStore->distance)) {
                        $distance = (float) $originalStore->distance;
                    } elseif (isset($store['distance'])) {
                        // Fallback to formatted array if original object not available
                        $distance = (float) $store['distance'];
                    }
                    
                    // PHASE 1: THE SHELL STRIP - Remove items_count to stop 96k-row scan overhead 🔥
                    // items_count removed - no longer using withCount('items')
                    
                    return [
                        'id' => $store['id'] ?? 0,
                        'name' => $storeName, // aziz: Use translated name from translations table 🔥
                        'logo' => $logoUrl ?: '', // Full URL - never return filename
                        'logo_full_url' => $logoUrl ?: '', // Same as logo - Flutter often expects this key
                        'avg_rating' => (float) ($store['avg_rating'] ?? 0.0),
                        'rating_count' => (int) ($store['rating_count'] ?? 0),
                        'distance' => $distance,
                        'open' => $isOpen, // aziz: Explicitly set open field 🔥
                        'is_open_now' => $isOpen, // aziz: Also include is_open_now for Flutter compatibility 💀
                        // aziz: Include additional fields for backward compatibility 💀
                        'cover_photo_full_url' => $coverPhotoUrl ?: '',
                        'delivery_time' => $store['delivery_time'] ?? null,
                        'delivery_fee' => isset($store['minimum_shipping_charge']) ? (float) $store['minimum_shipping_charge'] : 0.0,
                        'orders_count' => $store['orders_count'] ?? 0,
                        // PHASE 1: items_count removed - no longer using withCount('items') 🔥
                        'discount_status' => $store['discount_status'] ?? false,
                        'module_id' => $store['module_id'] ?? null,
                    ];
                    }, $storesArray, array_keys($storesArray));
                }
                
                return $data;
            });
    }
    
    /**
     * aziz: Helper method to get translation from model's translations relationship 🔥
     * aziz: Returns translated value for given key and locale, or null if not found 💀
     */
    private function getTranslation($model, string $key, string $locale): ?string
    {
        if (!$model) {
            return null;
        }
        
        // aziz: If model has translations relationship loaded, use it 🔥
        if (method_exists($model, 'getRelation') && $model->relationLoaded('translations')) {
            $translations = $model->getRelation('translations');
            if ($translations && !$translations->isEmpty()) {
                foreach ($translations as $translation) {
                    if ($translation->key === $key && $translation->locale === $locale) {
                        return $translation->value;
                    }
                }
            }
        }
        
        // aziz: Fallback: try to access translations relationship if not loaded 💀
        if (method_exists($model, 'translations')) {
            $translations = $model->translations;
            if ($translations && !$translations->isEmpty()) {
                foreach ($translations as $translation) {
                    if ($translation->key === $key && $translation->locale === $locale) {
                        return $translation->value;
                    }
                }
            }
        }
        
        return null;
    }
    
    /**
     * aziz: Get brands with zone-level cache (2 hours TTL) 🔥
     * Uses eager loading to prevent N+1 queries
     */
    private function getBrands(array $zoneIds, int $moduleId): array
    {
        $cacheKey = 'home_unified_brands_' . md5(json_encode($zoneIds) . '_' . $moduleId);
        $zoneKey = md5(json_encode($zoneIds));
        
        return Cache::tags(['zone_' . $zoneKey, 'module_' . $moduleId])
            ->remember($cacheKey, now()->addHours(2), function () use ($zoneIds, $moduleId) {
                // aziz: Eager load items count to prevent N+1 🔥
                return Brand::query()
                    ->withCount([
                        'items as products_count' => fn($q) => $q->where('status', 1)
                            ->whereHas('store', fn($sq) => $sq->whereIn('zone_id', $zoneIds))
                    ])
                    ->where('module_id', $moduleId)
                    ->where('status', 1)
                    ->orderBy('products_count', 'desc')
                    ->limit(20) // Limit to top 20 brands
                    ->get()
                    ->map(function($brand) {
                        // aziz: Get original image URL first 🔥
                        $originalUrl = $brand->image_full_url;
                        
                        // Principal Backend Architect: Apply CDN transformation for brands (FORCE TRANSFORM tier) 🔥
                        // Use updated_at timestamp for version caching (prevents duplicate transformations)
                        $version = $brand->updated_at ? (string)$brand->updated_at->timestamp : null;
                        $optimizedUrl = Helpers::get_optimized_image_url($originalUrl, 'brand', null, [], $version);
                        
                        return [
                            'id' => $brand->id,
                            'name' => $brand->name,
                            // aziz: Returns: CDN transformed URL or original URL 🔥
                            'image' => $optimizedUrl, // Optimized URL - CDN transformed if enabled
                            'image_full_url' => $optimizedUrl, // aziz: Added for Flutter compatibility 💀
                            'products_count' => $brand->products_count,
                        ];
                    })
                    ->toArray();
            });
    }
    
    /**
     * aziz: Get offers with zone-level cache (5 hours TTL) 🔥
     * Uses eager loading to prevent N+1 queries
     * aziz: FIX - Now includes banner field with full URL formatting 💀
     * aziz: CRITICAL FIX - Returns wrapped structure {success, data, message} for Flutter compatibility 🔥
     */
    private function getOffers(array $zoneIds, int $moduleId): array
    {
        $cacheKey = 'home_unified_offers_' . md5(json_encode($zoneIds) . '_' . $moduleId);
        $zoneKey = md5(json_encode($zoneIds));
        
        $offersData = Cache::tags(['zone_' . $zoneKey, 'module_' . $moduleId])
            ->remember($cacheKey, now()->addHours(5), function () use ($zoneIds, $moduleId) {
                // aziz: Check if Offer model has zones relationship 🔥
                // If not, filter by module_id only
                // aziz: CRITICAL - Select banner column explicitly to ensure it's included 🔥
                return Offer::query()
                    ->select('id', 'name', 'reference', 'discount_min', 'discount_max', 'start_date', 'end_date', 'banner')
                    ->withCount(['items as items_count'])
                    ->when(method_exists(Offer::class, 'zones'), function($q) use ($zoneIds) {
                        $q->whereHas('zones', fn($q) => $q->whereIn('zones.id', $zoneIds));
                    })
                    ->when(method_exists(Offer::class, 'module'), function($q) use ($moduleId) {
                        $q->whereHas('module', fn($q) => $q->where('id', $moduleId));
                    })
                    ->active()
                    ->orderBy('created_at', 'desc')
                    ->limit(10) // Limit to top 10 active offers
                    ->get()
                    ->map(function($offer) {
                        // aziz: CRITICAL FIX - Format banner URL using Helpers::get_full_url 🔥
                        // aziz: Offers store banners in 'offers-banners' path with 'public' storage 💀
                        $bannerUrl = '';
                        if (!empty($offer->banner)) {
                            $bannerUrl = Helpers::get_full_url('offers-banners', $offer->banner, 'public', 'banner');
                        } else {
                            // aziz: Use banner placeholder if no banner exists 🔥
                            $bannerUrl = Helpers::get_full_url('banner', '', 'public', 'banner');
                        }
                        
                        // Principal Backend Architect: Apply CDN transformation for offers (FORCE TRANSFORM tier) 🔥
                        // Use updated_at timestamp for version caching (prevents duplicate transformations)
                        $version = $offer->updated_at ? (string)$offer->updated_at->timestamp : null;
                        $optimizedUrl = Helpers::get_optimized_image_url($bannerUrl, 'offer', null, [], $version);
                        
                        return [
                            'id' => $offer->id,
                            'name' => $offer->name,
                            'reference' => $offer->reference,
                            'discount_min' => $offer->discount_min,
                            'discount_max' => $offer->discount_max,
                            'start_date' => $offer->start_date,
                            'end_date' => $offer->end_date,
                            'items_count' => $offer->items_count,
                            // aziz: Returns: CDN transformed URL or original URL 🔥
                            'banner' => $optimizedUrl, // Optimized URL - CDN transformed if enabled
                        ];
                    })
                    ->toArray();
            });
        
        // aziz: CRITICAL FIX - Wrap offers in Flutter-expected structure {success, data, message} 🔥
        // aziz: Flutter OffersModel expects this wrapped structure to prevent "0 offers" bug 💀
        return [
            [
                'success' => true,
                'data' => $offersData,
                'message' => null
            ]
        ];
    }
    
    /**
     * aziz: Get cashback list with user-level cache (10 minutes TTL) 🔥
     */
    private function getCashbackList(?User $user, int $moduleId): array
    {
        if (!$user) {
            return []; // Guest users don't get cashback
        }
        
        $cacheKey = 'home_unified_cashback_' . $user->id . '_' . $moduleId;
        
        return Cache::tags(['user_' . $user->id, 'module_' . $moduleId])
            ->remember($cacheKey, now()->addMinutes(10), function () use ($user, $moduleId) {
                $module = \App\Models\Module::find($moduleId);
                
                return CashBack::query()
                    ->when($module && $module->module_type == 'rental', fn($q) => $q->rental())
                    ->active()
                    ->running()
                    ->where(function($q) use ($user) {
                        $q->whereJsonContains('customer_id', [(string) $user->id])
                          ->orWhereJsonContains('customer_id', ['all']);
                    })
                    ->whereRaw('same_user_limit > (
                        SELECT COUNT(*) FROM cash_back_histories 
                        WHERE user_id = ? AND cash_back_id = cash_backs.id
                    )', [$user->id])
                    ->orderBy('cashback_amount', 'desc')
                    ->limit(5) // Limit to top 5 cashback offers
                    ->get()
                    ->map(fn($cashback) => [
                        'id' => $cashback->id,
                        'title' => $cashback->title,
                        'cashback_amount' => $cashback->cashback_amount,
                        'cashback_type' => $cashback->cashback_type,
                        'min_purchase' => $cashback->min_purchase,
                        'max_discount' => $cashback->max_discount,
                    ])
                    ->toArray();
            });
    }
    
    /**
     * aziz: Get customer info with user-level cache (5 minutes TTL) 🔥
     */
    private function getCustomerInfo(?User $user): ?array
    {
        if (!$user) {
            return null; // Guest users
        }
        
        $cacheKey = 'home_unified_customer_info_' . $user->id;
        
        return Cache::tags(['user_' . $user->id])
            ->remember($cacheKey, now()->addMinutes(5), function () use ($user) {
                // PHASE 5 FIX: Load userinfo relationship safely (may not exist for all users) 🔥
                try {
                    $user->load(['userinfo']);
                } catch (\Exception $e) {
                    // If userinfo relationship doesn't exist, continue without it
                    \Log::warning('HomeUnifiedController: userinfo relationship not available', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage()
                    ]);
                }
                
                return [
                    'id' => $user->id,
                    'f_name' => $user->f_name,
                    'l_name' => $user->l_name,
                    'phone' => $user->phone,
                    'email' => $user->email,
                    'image' => $user->image,
                    'point' => $user->point ?? 0,
                    'wallet_balance' => $user->wallet_balance ?? 0,
                    'order_count' => $user->orders()->count(),
                    'member_since_days' => $user->created_at->diffInDays(),
                    'selected_modules_for_interest' => $user->module_ids 
                        ? json_decode($user->module_ids, true) 
                        : [],
                ];
            });
    }
    
}
