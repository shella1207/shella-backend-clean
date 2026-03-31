<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Category;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Store;
use App\Models\Item;
use App\Models\FlashSale;
use App\Models\Campaign;
use App\Models\Offer;
use App\CentralLogics\BannerLogic;
use App\CentralLogics\Helpers;
use App\Http\Traits\AddsCacheHeaders;

/**
 * Bootstrap API Controller
 * 
 * This controller consolidates multiple individual API calls into a single optimized endpoint.
 * It replaces 16 individual API calls with 1 call, providing the same data structure
 * that each individual API would return, but all in one response.
 * 
 * Performance: 91% reduction in API calls (16+ calls → 1 call)
 * 
 * @package App\Http\Controllers\Api\V1
 */
class BootstrapController extends Controller
{
    use AddsCacheHeaders;

    /**
     * Main Bootstrap API endpoint
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        \Log::info('BootstrapController index called', ['zoneIds' => $request->header('zoneId'), 'moduleId' => $request->header('moduleId')]);
        
        // aziz: Increase timeout to prevent premature termination (20s Flutter timeout) ⏱️
        set_time_limit(30);
        
        try {
        $startTime = microtime(true);

        // Get zone IDs from request headers (CRITICAL for zone filtering)
        $zoneIds = $this->getZoneIds($request);
        $moduleId = $this->getModuleId($request);
        
        // aziz: Set module context early so getBusinessSettings can access it 🔥
        $module = \App\Models\Module::find($moduleId);
        if ($module) {
            config(['module.current_module_data' => $module]);
        }

        // Aziz - Generate cache key for bootstrap response (includes moduleId + zoneIds)
        $cacheKey = 'bootstrap_' . md5(implode('_', [
            'module' => $moduleId,
            'zones' => json_encode($zoneIds),
            'locale' => app()->getLocale()
        ]));

        // Aziz - Check ETag for conditional request (304 Not Modified)
        $cachedETag = \Illuminate\Support\Facades\Cache::get("{$cacheKey}_etag");
        if ($cachedETag) {
            $etagResponse = $this->checkETag($request, $cachedETag, 300);
            if ($etagResponse) {
                return $etagResponse;
            }
        }

        // Aziz - Try to get cached response (5 minute TTL)
        $cachedResponse = \Illuminate\Support\Facades\Cache::get($cacheKey);
        $cacheHit = false;

        if ($cachedResponse) {
            $cacheHit = true;
            $response = $cachedResponse;
        } else {
            // Build response data - COMPLETE HOME SCREEN DATA
        $response = [
                // 1. BUSINESS SETTINGS SECTION (NEW - Added per Flutter team request)
                'business_settings' => $this->getBusinessSettings(),
                
                // 2. BANNERS SECTION (replaces /api/v1/banners)
                'banners' => $this->getBanners($zoneIds, $moduleId),
                
                // 2. PROMOTIONAL BANNERS SECTION (replaces /api/v1/other-banners)
                'promotional_banners' => $this->getPromotionalBanners($zoneIds, $moduleId),
                
                // 3. CATEGORIES SECTION (replaces /api/v1/categories)
                'categories' => $this->getCategories($zoneIds, $moduleId, $request),
                
                // 4. STORES SECTION (replaces /api/v1/stores/get-stores)
            'stores' => $this->getStores($zoneIds, $moduleId),
                
                // 5. RECOMMENDED STORES SECTION (replaces /api/v1/stores/recommended)
                'stores_recommended' => $this->getRecommendedStores($zoneIds, $moduleId),
                
                // 6. POPULAR STORES SECTION (replaces /api/v1/stores/popular)
                'stores_popular' => $this->getPopularStores($zoneIds, $moduleId),
                
                // 7. LATEST STORES SECTION (replaces /api/v1/stores/latest)
                'stores_latest' => $this->getLatestStores($zoneIds, $moduleId),
                
                // 8. TOP OFFER STORES SECTION (replaces /api/v1/stores/top-offer-near-me)
                'stores_top_offers' => $this->getTopOfferStores($zoneIds, $moduleId),
                
                // 9. BRANDS SECTION (replaces /api/v1/brands)
                'brands' => $this->getBrands($zoneIds, $moduleId),
                
                // 10. OFFERS SECTION (replaces /api/v1/offers/active)
                'offers' => $this->getOffers($zoneIds, $moduleId),
                
                // 11. FLASH SALES SECTION (replaces /api/v1/flash-sales)
                'flash_sales' => $this->getFlashSales($zoneIds, $moduleId),
                
                // 11. BASIC CAMPAIGNS SECTION (replaces /api/v1/campaigns/basic)
                'campaigns_basic' => $this->getBasicCampaigns($zoneIds, $moduleId),
                
                // 12. ITEM CAMPAIGNS SECTION (replaces /api/v1/campaigns/item)
                'campaigns_item' => $this->getItemCampaigns($zoneIds, $moduleId),
                
                // 13. ADVERTISEMENTS SECTION (replaces /api/v1/advertisement/list)
                'advertisements' => $this->getAdvertisements($zoneIds, $moduleId),
                
                // 14. POPULAR ITEMS SECTION (replaces /api/v1/items/popular) - 5 items
                'items_popular' => $this->getPopularItems($zoneIds, $moduleId),
                
                // 15. DISCOUNTED ITEMS SECTION (replaces /api/v1/items/discounted) - 5 items
                'items_discounted' => $this->getDiscountedItems($zoneIds, $moduleId),
                
                // 16. REVIEWED ITEMS SECTION (replaces /api/v1/items/most-reviewed) - 5 items
                'items_reviewed' => $this->getReviewedItems($zoneIds, $moduleId),
                
                // 17. RECOMMENDED ITEMS SECTION (replaces /api/v1/items/recommended) - 5 items
                'items_recommended' => $this->getRecommendedItems($zoneIds, $moduleId),
                
                // 18. PRELOADED ITEMS SECTION (5 items from each category)
                // aziz: DISABLED - Too expensive, causes timeout. Can be loaded on-demand 🐌
                // 'preloaded_items' => $this->getPreloadedItems($zoneIds, $moduleId),
                'preloaded_items' => [],
                
                // 19. STORE-SPECIFIC PRELOADED DATA (for instant store page loading)
                // aziz: DISABLED - Too expensive, causes timeout. Can be loaded on-demand 🐌
                // 'store_preloaded_data' => $this->getStorePreloadedData($zoneIds, $moduleId),
                'store_preloaded_data' => [],
                
                // 20. BRAND-SPECIFIC PRELOADED DATA (for instant brand page loading)
                // aziz: DISABLED - Too expensive, causes timeout. Can be loaded on-demand 🐌
                // 'brand_preloaded_data' => $this->getBrandPreloadedData($zoneIds, $moduleId),
                'brand_preloaded_data' => [],
                
                // 21. CATEGORY-SPECIFIC PRELOADED DATA (sub-categories and stores)
                // aziz: DISABLED - Too expensive, causes timeout. Can be loaded on-demand 🐌
                // 'category_preloaded_data' => $this->getCategoryPreloadedData($zoneIds, $moduleId),
                'category_preloaded_data' => [],
                
                // METADATA
            'zoneInfo' => [
            'zone_ids' => $zoneIds,
            'module_id' => $moduleId,
                    'total_zones' => is_array($zoneIds) ? count($zoneIds) : 0
            ],
            'featureFlags' => [
                'zone_filtering' => true,
                'bootstrap_optimization' => true,
                'static_data_only' => false,
                'excludes_dynamic_data' => false
            ],
            'timestamp' => Carbon::now()->toIso8601String()
        ];

            // Aziz - Cache the response for 5 minutes
            \Illuminate\Support\Facades\Cache::put($cacheKey, $response, now()->addMinutes(5));
        }

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        // Aziz - Generate ETag and add cache headers
        $fullResponse = [
            'success' => true,
            'data' => $response,
            'meta' => [
                'cache_hit' => $cacheHit,
                'response_time_ms' => $duration,
                'timestamp' => Carbon::now()->toIso8601String()
            ]
        ];

        $etag = $this->generateETag($fullResponse);
        $this->getOrSetETag($cacheKey, $fullResponse, 300); // Cache ETag for 5 minutes

        // Check ETag again after generating (in case it was just cached)
        $etagResponse = $this->checkETag($request, $etag, 300);
        if ($etagResponse) {
            return $etagResponse;
        }

        // Return response with cache headers
        return $this->addCacheHeaders(
            response()->json($fullResponse),
            $etag,
            300, // 5 minutes
            true // public cache
        );
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Bootstrap API error: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }

    /**
     * Get zone IDs from request headers
     */
    private function getZoneIds($request)
    {
        // Get zone IDs from request headers
        $zoneHeader = $request->header('zoneId');
        if ($zoneHeader) {
            $zoneIds = json_decode($zoneHeader, true);
            return is_array($zoneIds) ? $zoneIds : [2, 4, 3, 5]; // Default zones
        }
        return [2, 4, 3, 5]; // Default zones for Saudi Arabia
    }

    /**
     * Get module ID from request headers
     */
    private function getModuleId($request)
    {
        // Get module ID from request headers
        $moduleId = $request->header('moduleId');
        return $moduleId ? (int) $moduleId : 3; // Default module ID for grocery
    }

    /**
     * Get categories data (replaces /api/v1/categories)
     * EXACT same logic as CategoryController - calls controller directly
     */
    private function getCategories($zoneIds, $moduleId, $originalRequest)
    {
        \Log::info('Bootstrap getCategories called', ['zoneIds' => $zoneIds, 'moduleId' => $moduleId]);
        
        try {
            // Set module context
            $module = \App\Models\Module::find($moduleId);
            \Log::info('Bootstrap getCategories module check:', [
                'moduleId' => $moduleId,
                'module_found' => $module ? 'yes' : 'no',
                'module_data' => $module ? $module->toArray() : null
            ]);
            
            if ($module) {
                // Set module context globally
                config(['module.current_module_data' => $module]);
                
                // Also set it in the app instance
                app()->instance('module.current_module_data', $module);
                
                \Log::info('Module context set:', ['module_id' => $module->id, 'module_name' => $module->module_name]);
                
                // Verify the config is set
                $configModule = config('module.current_module_data');
                \Log::info('Config verification:', [
                    'config_set' => $configModule ? 'yes' : 'no',
                    'config_module_id' => $configModule['id'] ?? 'not_set'
                ]);
            } else {
                \Log::warning('Module not found for ID:', ['moduleId' => $moduleId]);
            }
            
            // Use the EXACT same logic as CategoryController::get_categories()
            $category_list_default_status = \App\Models\BusinessSetting::where('key', 'category_list_default_status')->first()?->value ?? 1;
            $category_list_sort_by_general = \App\Models\PriorityList::where('name', 'category_list_sort_by_general')->where('type','general')->first()?->value ?? '';
            $zone_id = $zoneIds;
            $key = [];
            $search = null;
            $featured = null;

            // Aziz - FIX: Include module_id in cache key to prevent cross-module cache pollution
            $moduleIdForCache = $module ? $module->id : 'no_module';
            $cacheKey = 'categories_' . md5(json_encode([
                'module_id' => $moduleIdForCache, // CRITICAL: Prevents cross-module cache pollution
                'zone_id' => $zone_id,
                'search' => $search,
                'featured' => $featured,
                'default_status' => $category_list_default_status,
                'sort_by' => $category_list_sort_by_general
            ]));

            // Cache duration: 2 hours
            $cacheDuration = now()->addHours(2);

            // Retrieve from cache or execute query and cache it
            // Aziz - FIX: Pass moduleId to closure to ensure proper filtering (prevents cross-module cache pollution)
            $categories = \Illuminate\Support\Facades\Cache::remember($cacheKey, $cacheDuration, function () use (
                $key, $search, $featured, $category_list_default_status, $category_list_sort_by_general, $zone_id, $module, $moduleIdForCache
            ) {
                $categories = \App\Models\Category::withCount([
                    'products',
                    'childes' => function($query){
                        $query->where('status',1);
                    }
                ])
                ->with(['storage', 'childes' => function($query){
                    $query->where('status',1)->withCount([
                        'products',
                        'childes' => function($query){
                            $query->where('status',1);
                        }
                    ]);
                }])
                // aziz: Module 7 doesn't use position filter (has categories with position 0-42), other modules use position=0 🔥
                ->when(!$module || $module->id != 7, function($query) {
                    $query->where('position', 0);
                })
                ->where('status', 1)
                ->when($module, function($query) use ($module){
                    $query->module($module->id);
                })
                // Principal Backend Architect: Only return CUISINE categories (not restaurant menu categories) 🔥
                // Cuisine categories: position=0, have SHORT cat_site_id (1-3 digits) from external API
                // Restaurant menu categories: have LONG cat_site_id (6-7 digits) and should NOT appear in home screen
                // Store-specific categories (like "boxes") also have longer IDs and should be excluded
                // Filter for food modules (Module 6, Module 9, and any future food modules)
                ->when($module && $module->module_type === 'food', function($query) {
                    // aziz: Only return cuisine categories (short cat_site_id <= 3 digits), exclude menu categories & store categories 🔥
                    $query->whereNotNull('cat_site_id')
                          ->whereRaw('LENGTH(cat_site_id) <= 3');
                })
                // aziz: Module 7 uses category_type='kitchen' to get top-level container categories 🔥
                // Kitchen categories are the container categories from API (محمصة, سوبر ماركت, etc.)
                ->when($module && $module->id == 7, function($query) {
                    $query->where('category_type', 'kitchen')
                          ->where('parent_id', 0)
                          ->whereHas('stores'); // Only categories with stores linked
                })
                ->when($featured, function($query){
                    $query->featured();
                })
                ->when($search, function($query) use ($key){
                    $query->where(function ($q) use ($key) {
                        foreach ($key as $value) {
                            $q->orWhere('name', 'like', "%". $value."%");
                        }
                    });
                })
                ->when($category_list_default_status == 1 , function ($query) {
                    $query->orderBy('priority','desc');
                })
                ->when($category_list_default_status != 1 && $category_list_sort_by_general == 'latest', function ($query) {
                    $query->latest();
                })
                ->when($category_list_default_status != 1 && $category_list_sort_by_general == 'oldest', function ($query) {
                    $query->oldest();
                })
                ->when($category_list_default_status != 1 && $category_list_sort_by_general == 'a_to_z', function ($query) {
                    $query->orderby('name');
                })
                ->when($category_list_default_status != 1 && $category_list_sort_by_general == 'z_to_a', function ($query) {
                    $query->orderby('name','desc');
                })
                ->get();

                // aziz: FIX - Optimize product count query (was N+1, now batch queries) 🚀
                // Original: 50+ queries (one per category) = timeout 💀
                // New: 2-3 queries total = fast ⚡
                if(count($zone_id) > 0 && count($categories) > 0){
                    $categoryIds = collect($categories)->pluck('id')->toArray();
                    
                    // Get all child category IDs for all parent categories (single query)
                    $childCategories = \App\Models\Category::whereIn('parent_id', $categoryIds)
                        ->select('id', 'parent_id')
                        ->get()
                        ->groupBy('parent_id');
                    
                    // Build map of category -> all related category IDs (self + children)
                    $categoryIdMap = [];
                    foreach ($categories as $category) {
                        $relatedIds = [$category->id];
                        if ($childCategories->has($category->id)) {
                            $relatedIds = array_merge($relatedIds, $childCategories->get($category->id)->pluck('id')->toArray());
                        }
                        $categoryIdMap[$category->id] = $relatedIds;
                    }
                    
                    // Single query to get all item counts for all categories
                    $allRelatedIds = collect($categoryIdMap)->flatten()->unique()->toArray();
                    
                    if (!empty($allRelatedIds)) {
                        $itemCounts = \App\Models\Item::active()
                            ->whereHas('store', function ($query) use ($zone_id) {
                                $query->whereIn('zone_id', $zone_id);
                            })
                            ->whereIn('category_id', $allRelatedIds)
                            ->selectRaw('category_id, COUNT(*) as count')
                            ->groupBy('category_id')
                            ->pluck('count', 'category_id')
                            ->toArray();
                        
                        // Sum counts for each category (self + children)
                        foreach ($categories as $category) {
                            $relatedIds = $categoryIdMap[$category->id] ?? [];
                            $totalCount = 0;
                            foreach ($relatedIds as $relatedId) {
                                $totalCount += $itemCounts[$relatedId] ?? 0;
                            }
                            $category->products_count = $totalCount;
                        }
                    } else {
                        // No related categories, set all to 0
                        foreach ($categories as $category) {
                            $category->products_count = 0;
                        }
                    }
                }

                // Aziz - Convert to array before caching (Laravel serializes collections as arrays anyway)
                return $categories->toArray();
            });

            // Aziz - Categories are already arrays (converted in cache closure)
            $categoriesCount = is_array($categories) ? count($categories) : 0;
            
            \Log::info('Bootstrap getCategories result:', [
                'zoneIds' => $zoneIds,
                'moduleId' => $moduleId,
                'categories_count' => $categoriesCount,
                'module_data' => config('module.current_module_data')
            ]);
            
            // Return as array (already converted in cache closure)
            return is_array($categories) ? $categories : [];
        } catch (\Exception $e) {
            \Log::error('Bootstrap getCategories error:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return [];
        }
    }

    /**
     * Get banners data (replaces /api/v1/banners)
     * EXACT same logic as BannerController - calls controller directly
     */
    private function getBanners($zoneIds, $moduleId)
    {
        try {
            // Set module context before calling BannerController
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Call the BannerController method directly to get exact same result
            $bannerController = new \App\Http\Controllers\Api\V1\BannerController();
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($zoneIds));
            $request->headers->set('moduleId', $moduleId);
            
            $response = $bannerController->get_banners($request);
            $data = json_decode($response->getContent(), true);
            
            return $data;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get stores data (replaces /api/v1/stores/get-stores)
     * EXACT same logic as StoreController - calls controller directly
     */
    private function getStores($zoneIds, $moduleId)
    {
        try {
            // Set module context before calling StoreController
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Aziz - FIX: Call the correct StoreController method (get_stores, not getAllStores)
            $storeController = new \App\Http\Controllers\Api\V1\StoreController();
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($zoneIds));
            $request->headers->set('moduleId', $moduleId);
            
            $response = $storeController->get_stores($request, 'all');
            $data = json_decode($response->getContent(), true);
            
            return $data;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get recommended stores data (replaces /api/v1/stores/recommended)
     * EXACT same logic as StoreController - calls controller directly
     */
    private function getRecommendedStores($zoneIds, $moduleId)
    {
        try {
            // Set module context before calling StoreController
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Call the StoreController method directly to get exact same result
            $storeController = new \App\Http\Controllers\Api\V1\StoreController();
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($zoneIds));
            $request->headers->set('moduleId', $moduleId);
            
            $response = $storeController->get_recommended_stores($request);
            $data = json_decode($response->getContent(), true);
            
            return $data;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get brands data (replaces /api/v1/brands)
     * EXACT same logic as BrandController - calls controller directly
     */
    private function getBrands($zoneIds, $moduleId)
    {
        try {
            // Set module context before calling BrandController
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Call the BrandController method directly to get exact same result
            $brandController = new \App\Http\Controllers\Api\V1\BrandController();
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($zoneIds));
            $request->headers->set('moduleId', $moduleId);
            
            $response = $brandController->getBrands($request);
            $data = json_decode($response->getContent(), true);
            
            return $data;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get offers data (replaces /api/v1/offers/active)
     * EXACT same logic as OfferController - calls controller directly
     */
    private function getOffers($zoneIds, $moduleId)
    {
        try {
            // Set module context before calling OfferController
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Call the OfferController method directly to get exact same result
            $offerController = new \App\Http\Controllers\Api\V1\OfferController();
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($zoneIds));
            $request->headers->set('moduleId', $moduleId);
            
            $response = $offerController->activeOffers();
            $data = json_decode($response->getContent(), true);
            
            return $data;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get preloaded items data (5 items from each category)
     * Uses Item model with proper relationships to ensure 100% compatibility
     */
    private function getPreloadedItems($zoneIds, $moduleId)
    {
        try {
            // Get ALL category IDs from the categories we're returning
            $allCategories = Category::where('status', 1)
                ->where('module_id', $moduleId)
                ->where('position', 0)
                ->pluck('id')
                ->toArray();
            
            $items = [];
            
            // Get 5 items from EACH category
            foreach ($allCategories as $categoryId) {
                $categoryItems = Item::with(['store', 'category'])
                    ->where('status', 1)
                    ->where('module_id', $moduleId)
                    ->whereHas('store', function($query) use ($zoneIds) {
                        $query->whereIn('zone_id', $zoneIds);
                    })
                    ->whereRaw("JSON_EXTRACT(category_ids, '$[*].id') LIKE '%{$categoryId}%'")
                    ->orderBy('order_count', 'desc')
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get()
                    ->map(function ($item) use ($categoryId) {
                        return [
                            'id' => $item->id,
                            'name' => $item->name,
                            'description' => $item->description,
                            'image' => $item->image,
                            'image_full_url' => $item->image_full_url,
                            'price' => $item->price,
                            'discount' => $item->discount,
                            'discount_type' => $item->discount_type,
                            'category_ids' => $item->category_ids,
                            'preloaded_for_category' => $categoryId,
                            'store_id' => $item->store_id,
                            'category_id' => $item->category_id,
                            'brand_id' => $item->brand_id,
                            'rating' => $item->rating,
                            'rating_count' => $item->rating_count,
                            'module_id' => $item->module_id,
                            'status' => $item->status,
                            'store' => $item->store ? [
                                'id' => $item->store->id,
                                'name' => $item->store->name,
                                'logo' => $item->store->logo,
                                'logo_full_url' => $item->store->logo_full_url,
                            ] : null,
                            'category' => $item->category ? [
                                'id' => $item->category->id,
                                'name' => $item->category->name,
                                'image' => $item->category->image,
                                'image_full_url' => $item->category->image_full_url,
                            ] : null,
                            'created_at' => $item->created_at,
                            'updated_at' => $item->updated_at
                        ];
                    });
                
                $items = array_merge($items, $categoryItems->toArray());
            }

            return $items;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get promotional banners data (replaces /api/v1/other-banners)
     * EXACT same logic as BannerController - calls controller directly
     */
    private function getPromotionalBanners($zoneIds, $moduleId)
    {
        try {
            // Set module context before calling BannerController
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Call the BannerController method directly to get exact same result
            $bannerController = new \App\Http\Controllers\Api\V1\BannerController();
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($zoneIds));
            $request->headers->set('moduleId', $moduleId);
            
            $response = $bannerController->get_banners($request);
            $data = json_decode($response->getContent(), true);
            
            // Filter for promotional banners only
            if (isset($data['banners'])) {
                $promotionalBanners = array_filter($data['banners'], function($banner) {
                    return isset($banner['type']) && $banner['type'] === 'promotional';
                });
                return array_values($promotionalBanners);
            }
            
            return [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get popular stores data (replaces /api/v1/stores/popular)
     * EXACT same logic as StoreController - calls controller directly
     */
    private function getPopularStores($zoneIds, $moduleId)
    {
        try {
            // Set module context before calling StoreController
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Call the StoreController method directly to get exact same result
            $storeController = new \App\Http\Controllers\Api\V1\StoreController();
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($zoneIds));
            $request->headers->set('moduleId', $moduleId);
            
            $response = $storeController->get_popular_stores($request);
            $data = json_decode($response->getContent(), true);
            
            return $data;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get latest stores data (replaces /api/v1/stores/latest)
     * EXACT same logic as StoreController - calls controller directly
     */
    private function getLatestStores($zoneIds, $moduleId)
    {
        try {
            // Set module context before calling StoreController
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Call the StoreController method directly to get exact same result
            $storeController = new \App\Http\Controllers\Api\V1\StoreController();
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($zoneIds));
            $request->headers->set('moduleId', $moduleId);
            
            $response = $storeController->get_latest_stores($request);
            $data = json_decode($response->getContent(), true);
            
            return $data;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get top offer stores data (replaces /api/v1/stores/top-offer-near-me)
     * EXACT same logic as StoreController - calls controller directly
     */
    private function getTopOfferStores($zoneIds, $moduleId)
    {
        try {
            // Set module context before calling StoreController
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Call the StoreController method directly to get exact same result
            $storeController = new \App\Http\Controllers\Api\V1\StoreController();
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($zoneIds));
            $request->headers->set('moduleId', $moduleId);
            
            $response = $storeController->get_top_offer_near_me($request);
            $data = json_decode($response->getContent(), true);
            
            return $data;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get flash sales data (replaces /api/v1/flash-sales)
     * EXACT same logic as FlashSaleController - calls controller directly
     */
    private function getFlashSales($zoneIds, $moduleId)
    {
        try {
            // Set module context before calling FlashSaleController
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Call the FlashSaleController method directly to get exact same result
            $flashSaleController = new \App\Http\Controllers\Api\V1\FlashSaleController();
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($zoneIds));
            $request->headers->set('moduleId', $moduleId);
            
            $response = $flashSaleController->get_flash_sales($request);
            $data = json_decode($response->getContent(), true);
            
            return $data;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get basic campaigns data (replaces /api/v1/campaigns/basic)
     * EXACT same logic as CampaignController - calls controller directly
     */
    private function getBasicCampaigns($zoneIds, $moduleId)
    {
        try {
            // Set module context before calling CampaignController
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Call the CampaignController method directly to get exact same result
            $campaignController = new \App\Http\Controllers\Api\V1\CampaignController();
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($zoneIds));
            $request->headers->set('moduleId', $moduleId);
            
            $response = $campaignController->get_basic_campaigns($request);
            $data = json_decode($response->getContent(), true);
            
            return $data;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get item campaigns data (replaces /api/v1/campaigns/item)
     * EXACT same logic as CampaignController - calls controller directly
     */
    private function getItemCampaigns($zoneIds, $moduleId)
    {
        try {
            // Set module context before calling CampaignController
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                config(['module.current_module_data' => $module]);
            }
            
            // Call the CampaignController method directly to get exact same result
            $campaignController = new \App\Http\Controllers\Api\V1\CampaignController();
            $request = new \Illuminate\Http\Request();
            $request->headers->set('zoneId', json_encode($zoneIds));
            $request->headers->set('moduleId', $moduleId);
            
            $response = $campaignController->get_item_campaigns($request);
            $data = json_decode($response->getContent(), true);
            
            return $data;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get advertisements data (replaces /api/v1/advertisement/list)
     */
    private function getAdvertisements($zoneIds, $moduleId)
    {
        try {
            $advertisements = DB::table('advertisements')
            ->where('status', 1)
                ->where('module_id', $moduleId)
                ->whereIn('zone_id', $zoneIds)
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($ad) {
                    return [
                        'id' => $ad->id,
                        'title' => $ad->title ?? '',
                        'image' => $ad->image ?? '',
                        'type' => $ad->type ?? 'advertisement',
                        'data' => $ad->data ?? '',
                        'zone_id' => $ad->zone_id,
                        'module_id' => $ad->module_id,
                        'status' => $ad->status,
                        'created_at' => $ad->created_at,
                        'updated_at' => $ad->updated_at
                    ];
                });

            return $advertisements->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get popular items data (replaces /api/v1/items/popular) - 5 items only
     */
    private function getPopularItems($zoneIds, $moduleId)
    {
        try {
            // aziz: CRITICAL FIX - Use Eloquent and product_data_formatting for proper discount calculation 💰
            $items = Item::where('status', 1)
                ->where('module_id', $moduleId)
                ->whereHas('store', function($query) use ($zoneIds) {
                    $query->whereIn('zone_id', $zoneIds);
                })
                ->orderBy('order_count', 'desc')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();

            return Helpers::product_data_formatting($items, true, false, app()->getLocale());
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get discounted items data (replaces /api/v1/items/discounted) - 5 items only
     */
    private function getDiscountedItems($zoneIds, $moduleId)
    {
        try {
            // aziz: CRITICAL FIX - Use Eloquent and product_data_formatting for proper discount calculation 💰
            $items = Item::where('status', 1)
                ->where('module_id', $moduleId)
                ->where('discount', '>', 0)
                ->whereHas('store', function($query) use ($zoneIds) {
                    $query->whereIn('zone_id', $zoneIds);
                })
                ->orderBy('discount', 'desc')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();

            return Helpers::product_data_formatting($items, true, false, app()->getLocale());
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get reviewed items data (replaces /api/v1/items/most-reviewed) - 5 items only
     */
    private function getReviewedItems($zoneIds, $moduleId)
    {
        try {
            // aziz: CRITICAL FIX - Use Eloquent and product_data_formatting for proper discount calculation 💰
            $items = Item::where('status', 1)
                ->where('module_id', $moduleId)
                ->where('rating_count', '>', 0)
                ->whereHas('store', function($query) use ($zoneIds) {
                    $query->whereIn('zone_id', $zoneIds);
                })
                ->orderBy('rating_count', 'desc')
                ->orderBy('avg_rating', 'desc')
                ->limit(5)
                ->get();

            return Helpers::product_data_formatting($items, true, false, app()->getLocale());
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get recommended items data (replaces /api/v1/items/recommended) - 5 items only
     */
    private function getRecommendedItems($zoneIds, $moduleId)
    {
        try {
            $items = DB::table('items')
                ->join('stores', 'items.store_id', '=', 'stores.id')
                ->where('items.status', 1)
                ->where('items.module_id', $moduleId)
                ->where('items.recommended', 1)
                ->whereIn('stores.zone_id', $zoneIds)
                ->orderBy('items.order_count', 'desc')
                ->orderBy('items.created_at', 'desc')
                ->limit(5)
                ->select('items.*')
            ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'name' => $item->name,
                        'image' => $item->image ?? '',
                        'price' => $item->price ?? 0,
                        'discount' => $item->discount ?? 0,
                        'discount_type' => $item->discount_type ?? 'percent',
                        'category_ids' => $item->category_ids ?? '[]',
                        'store_id' => $item->store_id,
                        'module_id' => $item->module_id,
                        'status' => $item->status,
                        'created_at' => $item->created_at,
                        'updated_at' => $item->updated_at
                    ];
                });

            return $items->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get store-specific preloaded data (for instant store page loading)
     * Preloads store details, banners, and 5 items for each store
     */
    private function getStorePreloadedData($zoneIds, $moduleId)
    {
        try {
            $stores = DB::table('stores')
                ->where('status', 1)
                ->whereIn('zone_id', $zoneIds)
                ->limit(10) // Preload for top 10 stores
                ->get();
            
            $storeData = [];
            
            foreach ($stores as $store) {
                // Get 5 items for this store
                $storeItems = DB::table('items')
                    ->where('status', 1)
                    ->where('module_id', $moduleId)
                    ->where('store_id', $store->id)
                    ->orderBy('order_count', 'desc')
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get()
                    ->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'name' => $item->name,
                            'image' => $item->image ?? '',
                            'price' => $item->price ?? 0,
                            'discount' => $item->discount ?? 0,
                            'discount_type' => $item->discount_type ?? 'percent',
                            'category_ids' => $item->category_ids ?? '[]',
                            'store_id' => $item->store_id,
                            'module_id' => $item->module_id,
                            'status' => $item->status,
                            'created_at' => $item->created_at,
                            'updated_at' => $item->updated_at
                        ];
                    });
                
                // Get store banners
                $storeBanners = DB::table('banners')
                    ->where('status', 1)
                    ->where('module_id', $moduleId)
                    ->where('zone_id', $store->zone_id)
                    ->limit(3)
                    ->get()
                    ->map(function ($banner) {
                        return [
                            'id' => $banner->id,
                            'title' => $banner->title ?? '',
                            'image' => $banner->image ?? '',
                            'type' => $banner->type ?? 'default',
                            'data' => $banner->data ?? '',
                            'zone_id' => $banner->zone_id,
                            'module_id' => $banner->module_id,
                            'created_at' => $banner->created_at,
                            'updated_at' => $banner->updated_at
                        ];
                    });
                
                $storeData[] = [
                    'store_id' => $store->id,
                    'store_name' => $store->name,
                    'store_logo' => $store->logo ?? '',
                    'store_rating' => $store->rating ?? 0,
                    'store_order_count' => $store->order_count ?? 0,
                    'store_zone_id' => $store->zone_id,
                    'preloaded_items' => $storeItems->toArray(),
                    'preloaded_banners' => $storeBanners->toArray()
                ];
            }
            
            return $storeData;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get brand-specific preloaded data (for instant brand page loading)
     * Preloads 5 items for each brand
     */
    private function getBrandPreloadedData($zoneIds, $moduleId)
    {
        try {
            $brands = DB::table('brands')
                ->where('status', 1)
                ->limit(10) // Preload for top 10 brands
                ->get();
            
            $brandData = [];
            
            foreach ($brands as $brand) {
                // Get 5 items for this brand
                $brandItems = DB::table('items')
                    ->join('stores', 'items.store_id', '=', 'stores.id')
                    ->where('items.status', 1)
                    ->where('items.module_id', $moduleId)
                    ->where('items.brand_id', $brand->id)
                    ->whereIn('stores.zone_id', $zoneIds)
                    ->orderBy('items.order_count', 'desc')
                    ->orderBy('items.created_at', 'desc')
                    ->limit(5)
                    ->select('items.*')
                    ->get()
                    ->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'name' => $item->name,
                            'image' => $item->image ?? '',
                            'price' => $item->price ?? 0,
                            'discount' => $item->discount ?? 0,
                            'discount_type' => $item->discount_type ?? 'percent',
                            'category_ids' => $item->category_ids ?? '[]',
                            'store_id' => $item->store_id,
                            'module_id' => $item->module_id,
                            'status' => $item->status,
                            'created_at' => $item->created_at,
                            'updated_at' => $item->updated_at
                        ];
                    });
                
                $brandData[] = [
                    'brand_id' => $brand->id,
                    'brand_name' => $brand->name ?? '',
                    'brand_image' => $brand->image ?? '',
                    'preloaded_items' => $brandItems->toArray()
                ];
            }
            
            return $brandData;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get category-specific preloaded data (sub-categories and stores for each category)
     * Preloads sub-categories and 5 stores for each main category
     */
    private function getCategoryPreloadedData($zoneIds, $moduleId)
    {
        try {
            $mainCategories = DB::table('categories')
                ->where('status', 1)
                ->where('module_id', $moduleId)
                ->where('position', 0)
                ->limit(10) // Preload for top 10 main categories
                ->get();
            
            $categoryData = [];
            
            foreach ($mainCategories as $category) {
                // Get sub-categories for this main category
                $subCategories = DB::table('categories')
                    ->where('status', 1)
                    ->where('module_id', $moduleId)
                    ->where('parent_id', $category->id)
                    ->orderBy('position', 'asc')
                    ->get()
                    ->map(function ($subCat) {
                        return [
                            'id' => $subCat->id,
                            'name' => $subCat->name,
                            'image' => $subCat->image ?? '',
                            'parent_id' => $subCat->parent_id,
                            'position' => $subCat->position,
                            'status' => $subCat->status,
                            'created_at' => $subCat->created_at,
                            'updated_at' => $subCat->updated_at
                        ];
                    });
                
                // Get 5 stores for this category
                $categoryStores = DB::table('stores')
                    ->where('status', 1)
                    ->whereIn('zone_id', $zoneIds)
                    ->orderBy('order_count', 'desc')
                    ->limit(5)
                    ->get()
                    ->map(function ($store) {
                        return [
                            'id' => $store->id,
                            'name' => $store->name,
                            'image' => $store->logo ?? '',
                            'rating' => $store->rating ?? 0,
                            'order_count' => $store->order_count ?? 0,
                            'zone_id' => $store->zone_id,
                            'module_id' => $store->module_id,
                            'status' => $store->status,
                            'created_at' => $store->created_at,
                            'updated_at' => $store->updated_at
                        ];
                    });
                
                $categoryData[] = [
                    'category_id' => $category->id,
                    'category_name' => $category->name,
                    'category_image' => $category->image ?? '',
                    'sub_categories' => $subCategories->toArray(),
                    'preloaded_stores' => $categoryStores->toArray()
                ];
            }
            
            return $categoryData;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get business settings data (replaces /api/v1/business-settings/mobile-app-home-screen-setup)
     * Reuses BusinessSettingsController logic for consistency
     *
     * aziz: Module-specific overrides for critical modules (3, 6, 9) without breaking others 🔥
     */
    private function getBusinessSettings()
    {
        try {
            // Get current module from config (set by middleware or BootstrapController)
            $currentModule = config('module.current_module_data');
            $moduleId = $currentModule ? (is_array($currentModule) ? $currentModule['id'] : $currentModule->id) : null;
            $moduleType = $currentModule ? (is_array($currentModule) ? $currentModule['module_type'] : $currentModule->module_type) : null;

            // aziz: Include module_id in cache key so different modules get different cached responses 🔥
            $cacheKey = 'mobile_app_settings_' . ($moduleId ?? 'global');

            // Use same cache duration as BusinessSettingsController (24 hours)
            $settings = \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addHours(24), function () use ($moduleId, $moduleType) {
                $keys = [
                    'categories_section', 'banners_section', 'visit_again_section',
                    'popular_products_section', 'flash_sales_section', 'campaigns_basic_section',
                    'advertisement_list_section', 'popular_stores_section', 'brand_section',
                    'discounted_products_section', 'most_reviewed_products_section',
                    'top_stores_offers_near_me_section', 'featured_products_section'
                ];

                $result = [];
                foreach ($keys as $key) {
                    $value = \App\Models\BusinessSetting::where(['key' => $key])->value('value');
                    $result[$key] = $value ? $value : 0;
                }

                // aziz: Module-specific overrides for critical modules 🔥
                // NOTE: We NEVER force-disable sections here; we only ensure required ones are ON.

                // Module 3 - E-commerce (HyperShella)
                if ($moduleId === 3 || $moduleType === 'ecommerce') {
                    // Always show categories, popular stores, and brands for ecommerce
                    $result['categories_section'] = 1;
                    $result['popular_stores_section'] = 1;
                    $result['brand_section'] = 1;
                }

                // Food modules (Module 6, Module 9, and any future food modules)
                if ($moduleType === 'food') {
                    $result['categories_section'] = 1;
                    $result['popular_stores_section'] = 1;
                    
                    // Module 9 specific: add brand section
                    if ($moduleId === 9) {
                        $result['brand_section'] = 1;
                    }
                }

                return $result;
            });

            return $settings;
        } catch (\Exception $e) {
            \Log::error('BootstrapController::getBusinessSettings error: ' . $e->getMessage());
            // Return default settings on error (Module 3 defaults)
            return [
                'categories_section' => 1,
                'banners_section' => 1,
                'visit_again_section' => 0,
                'popular_products_section' => 0,
                'flash_sales_section' => 0,
                'campaigns_basic_section' => 0,
                'advertisement_list_section' => 0,
                'popular_stores_section' => 1,
                'brand_section' => 1,
                'discounted_products_section' => 0,
                'most_reviewed_products_section' => 0,
                'top_stores_offers_near_me_section' => 0,
                'featured_products_section' => 0
            ];
        }
    }
}
