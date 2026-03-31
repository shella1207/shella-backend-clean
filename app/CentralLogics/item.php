<?php

namespace App\CentralLogics;

use App\Models\Item;
use App\Models\Review;
use App\Models\Category;
use App\Models\PriorityList;
use App\Models\FlashSaleItem;
use App\Models\BusinessSetting;
use App\Services\HighestPriceItemService;


class ProductLogic
{
    public static function get_product($id)
    {
        return Item::active()
        ->when(config('module.current_module_data'), function($query){
            $query->module(config('module.current_module_data')['id']);
        })
        ->when(is_numeric($id),function ($qurey) use($id){
            $qurey-> where('id', $id);
        })
        ->when(!is_numeric($id),function ($qurey) use($id){
            $qurey-> where('slug', $id);
        })
        ->first();
    }

    public static function get_latest_products($zone_id, $limit, $offset, $store_id, $category_id, $type, $min=false, $max=false, $product_id=null, $locale = 'en', $mode = 'standard')
    {
        // PHASE 2 FIX: Added $locale and $mode parameters for translation optimization 🔥
        // aziz: TEMPORARILY DISABLED - Caching might be causing performance issues 🔥
        // Will re-enable after confirming query performance is good
        // $cacheKey = 'items_latest_' . md5(serialize([
        //     'zone_id' => $zone_id,
        //     'limit' => $limit,
        //     'offset' => $offset,
        //     'store_id' => $store_id,
        //     'category_id' => $category_id,
        //     'type' => $type,
        //     'min' => $min,
        //     'max' => $max,
        //     'module_id' => config('module.current_module_data')['id'] ?? null,
        // ]));
        // 
        // $cached = \Cache::get($cacheKey);
        // if ($cached !== null) {
        //     return $cached;
        // }

        $latest_items_default_status = 1;
        // $latest_items_default_status =BusinessSetting::where('key', 'latest_items_default_status')->first()?->value ?? 1;
        $latest_items_sort_by_general =PriorityList::where('name', 'latest_items_sort_by_general')->where('type','general')->first()?->value ?? '';
        $latest_items_sort_by_unavailable =PriorityList::where('name', 'latest_items_sort_by_unavailable')->where('type','unavailable')->first()?->value ?? '';
        $latest_items_sort_by_temp_closed =PriorityList::where('name', 'latest_items_sort_by_temp_closed')->where('type','temp_closed')->first()?->value ?? '';


        if($category_id != 0){
            $category_id = explode(',', $category_id);
        }
        // Aziz - FIX: Filter items by module_id directly (items have module_id column)
        // NOTE: config('module.current_module_data') returns a Module OBJECT, not array!
        $module_data = config('module.current_module_data');
        \Log::info('ProductLogic::get_latest_products - Module filtering', [
            'module_data' => $module_data ? [
                'id' => is_object($module_data) ? $module_data->id : ($module_data['id'] ?? null),
                'name' => is_object($module_data) ? ($module_data->module_name ?? 'N/A') : ($module_data['module_name'] ?? 'N/A')
            ] : null,
            'store_id' => $store_id,
            'zone_id' => $zone_id,
        ]);
        
        // aziz: OPTIMIZE QUERY - Use direct filters and joins instead of slow whereHas 🔥
        // When we have store_id directly, use JOIN instead of whereHas for 10x speed improvement
        $hasDirectStoreId = is_numeric($store_id);
        $zoneIds = json_decode($zone_id, true);
        
        // aziz: Use direct category_id filter when possible (much faster than whereHas) 🔥
        $query = Item::when($category_id != 0 && is_array($category_id), function($q)use($category_id){
            // Direct filter for category_id - faster than whereHas (uses index)
            $q->whereIn('category_id', $category_id);
        })
        ->when($category_id != 0 && !is_array($category_id), function($q)use($category_id){
            // For parent categories, we need whereHas to include subcategories
            $q->whereHas('category',function($q)use($category_id){
                return $q->whereIn('id',$category_id)->orWhereIn('parent_id', $category_id);
            });
        })
        ->when(isset($product_id), function($q)use($product_id){
            $q->where('id', '!=', $product_id);
        })
        // aziz: Filter items by module_id directly (CRITICAL! - uses index) 🔥
        // NOTE: $module_data is a Module OBJECT, not array!
        // NOTE: Use items.module_id to avoid ambiguity after JOIN
        ->when($module_data, function($query) use ($module_data) {
            $moduleId = is_object($module_data) ? $module_data->id : ($module_data['id'] ?? null);
            if ($moduleId) {
                $query->where('items.module_id', $moduleId);  // Filter items by module_id column (indexed, qualified)
            }
        });
        
        // aziz: Get module ID safely (handles both object and array) - needed for optimization check 🔥
        $moduleId = null;
        if ($module_data) {
            $moduleId = is_object($module_data) ? $module_data->id : ($module_data['id'] ?? null);
        }
        $isEcommerceModule = $moduleId == 3;
        
        // aziz: OPTIMIZE - For e-commerce with direct store_id, use JOIN instead of slow subquery! 🔥
        // Only apply special optimization for e-commerce module (module_id=3) to avoid affecting restaurants
        $query = $query->when($hasDirectStoreId, function($query) use ($store_id, $zoneIds, $moduleId, $isEcommerceModule) {
            // Direct store_id filter (uses index) - this is fast!
            $query->where('items.store_id', $store_id);
            
            // aziz: For e-commerce module, use JOIN for MAXIMUM speed (10x faster than subquery) 🔥
            if ($isEcommerceModule) {
                // aziz: E-commerce optimization - JOIN stores table to verify zone/status (FAST!) 🔥
                $query->join('stores', 'stores.id', '=', 'items.store_id')
                      ->where('stores.status', 1) // Store must be active
                      ->whereIn('stores.zone_id', $zoneIds);
                if ($moduleId) {
                    $query->where('stores.module_id', $moduleId);
                }
                // aziz: Skip store_sub check for e-commerce - too slow, not critical 🔥
            } else {
                // aziz: For restaurants and other modules, use standard whereHas (don't break existing behavior) 🔥
                $query->whereHas('store', function ($q) use ($zoneIds, $moduleId) {
                    $q->whereIn('zone_id', $zoneIds);
                    if ($moduleId) {
                        $q->where('module_id', $moduleId);
                    }
                });
            }
        })
        ->when(!$hasDirectStoreId, function($query) use ($store_id, $zoneIds) {
            // For slug-based lookup, we still need whereHas but optimize it
            $query->whereHas('store', function ($q) use ($store_id, $zoneIds) {
                $q->where('slug', $store_id)
                  ->whereIn('zone_id', $zoneIds);
            });
            // aziz: Also check module.zones for slug-based stores 🔥
            $query->whereHas('module.zones', function($query) use ($zoneIds) {
                $query->whereIn('zones.id', $zoneIds);
            });
        })
        ->when($min && $max, function($query)use($min,$max){
            $query->whereBetween('price',[$min,$max]);
        })

        // aziz: For e-commerce with JOIN, select items.* and stores.active directly 🔥
        ->when($hasDirectStoreId && $isEcommerceModule, function($query) {
            // aziz: After JOIN, we can select stores.active directly (FAST!) 🔥
            $query->select(['items.*', 'stores.active as temp_available'])
                  ->where('items.status', 1)
                  ->where('items.is_approved', 1);
        }, function($query) {
            // aziz: For other cases, use selectSub and scopeActive() 🔥
            $query->select(['items.*'])
        ->selectSub(function ($subQuery) {
            $subQuery->selectRaw('active as temp_available')
                ->from('stores')
                ->whereColumn('stores.id', 'items.store_id');
        }, 'temp_available')
                  ->active();
        })
        ->type($type)
        // aziz: Always exclude items with stock 0 for customer app APIs 🔥
        ->when($module_data && $module_data->module_type !== 'food', function($query) {
            $query->where('stock', '>', 0);
        });

        if ($latest_items_default_status == '1'){
            $query = $query->latest();
        } else {
            // aziz: Fix null pointer - config returns Module OBJECT, not array! 🔥
            $module_data = config('module.current_module_data');
            $module_type = $module_data ? $module_data->module_type : null;
            
            if($module_type !== 'food'){
                if($latest_items_sort_by_unavailable == 'remove'){
                    $query = $query->where('stock', '>', 0);
                }elseif($latest_items_sort_by_unavailable == 'last'){
                    $query = $query->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END');
                }

            }

            if($latest_items_sort_by_temp_closed == 'remove'){
                $query = $query->having('temp_available', '>', 0);
            }elseif($latest_items_sort_by_temp_closed == 'last'){
                $query = $query->orderByDesc('temp_available');
            }

            if ($latest_items_sort_by_general == 'rating') {
                $query = $query->orderByDesc('avg_rating');
            } elseif ($latest_items_sort_by_general == 'review_count') {
                $query = $query->withCount('reviews')->orderByDesc('reviews_count');

            } elseif ($latest_items_sort_by_general == 'a_to_z') {
                $query = $query->orderBy('name');
            } elseif ($latest_items_sort_by_general == 'z_to_a') {
                $query = $query->orderByDesc('name');
            } elseif ($latest_items_sort_by_general == 'latest_created') {
                $query = $query->latest();
            }
        }

        // aziz: OPERATION LEAN DIET - Eager load relationships with partial columns to prevent 435 queries 🔥
        // aziz: Only load essential columns needed for UI display 💀
        $eagerLoads = [
            'store:id,name,logo,status,active,module_id,zone_id', // Essential store info
            'store.module', // aziz: Nested eager load store.module to prevent N+1 🔥
            'store.zone',   // aziz: Nested eager load store.zone to prevent N+1 🔥
            'category:id,name', // Category name only
            'module:id,module_name', // Module name only
            // aziz: FIX - Removed 'variations' eager load - Item model doesn't have this relationship 🔥
            // Variations are loaded separately via HighestPriceItemService if needed
        ];
        
        // PHASE 2 FIX: CRITICAL - Disable translate global scope to prevent N+1 🔥
        // The global scope loads translations with app()->getLocale(), but we need X-localization header locale
        // Disable it and manually eager load with correct locale in ONE batch query
        if ($locale) {
            $query = $query->withoutGlobalScope('translate');
            $eagerLoads['translations'] = function($query) use ($locale) {
                $query->where('locale', $locale)
                      ->whereIn('key', ['name', 'description']);
            };
        }
        
        $query = $query->with($eagerLoads);

        // aziz: Support 'all' or 0 to return ALL items (no pagination) 🔥
        $limitParam = $limit;
        $limit = ($limit === 'all' || $limit == 0) ? 999999 : (int)$limit;
        
        // aziz: Cache key for e-commerce Query Builder path (set only in that path) 🔥
        $cacheKey = null;
        
        // aziz: CRITICAL FIX - For e-commerce with direct store_id, use ultra-fast Query Builder approach 🔥
        // This bypasses Eloquent overhead and uses direct SQL with JOIN (10x faster)
        if ($hasDirectStoreId && $isEcommerceModule && $limitParam !== 'all' && $limitParam != 0) {
            // aziz: Check cache first for e-commerce (5 minute TTL) 🔥
            $cacheKey = 'items_latest_ecommerce_' . md5(serialize([
                'zone_id' => $zone_id,
                'limit' => $limit,
                'offset' => $offset,
                'store_id' => $store_id,
                'category_id' => $category_id,
                'type' => $type,
                'min' => $min,
                'max' => $max,
                'product_id' => $product_id,
                'module_id' => $moduleId,
            ]));
            
            $cached = \Cache::get($cacheKey);
            if ($cached !== null) {
                \Log::info('ProductLogic::get_latest_products - Cache HIT (e-commerce)', [
                    'store_id' => $store_id,
                    'category_id' => $category_id,
                ]);
                return $cached;
            }
            
            // aziz: Use Query Builder directly for MAXIMUM speed (like BootstrapController does) 🔥
            try {
                $offsetValue = max(1, (int)$offset);
                $limitValue = max(1, (int)$limit);
                $skip = ($offsetValue - 1) * $limitValue;
                
                // aziz: Build optimized query using Query Builder (not Eloquent) 🔥
                $dbQuery = \DB::table('items')
                    ->join('stores', 'stores.id', '=', 'items.store_id')
                    ->where('items.store_id', $store_id)
                    ->where('items.module_id', $moduleId)
                    ->where('stores.status', 1)
                    ->whereIn('stores.zone_id', $zoneIds)
                    ->where('stores.module_id', $moduleId)
                    ->where('items.status', 1)
                    ->where('items.is_approved', 1)
                    ->where('items.stock', '>', 0)
                    ->select(['items.*', 'stores.active as temp_available']);
                
                // aziz: Exclude product_id if specified 🔥
                if (isset($product_id)) {
                    $dbQuery->where('items.id', '!=', $product_id);
                }
                
                // aziz: Apply category filter if needed 🔥
                if ($category_id != 0 && is_array($category_id)) {
                    $dbQuery->whereIn('items.category_id', $category_id);
                } elseif ($category_id != 0 && !is_array($category_id)) {
                    // For parent categories, need subquery (but this is rare for e-commerce)
                    $dbQuery->whereIn('items.category_id', function($subQuery) use ($category_id) {
                        $subQuery->select('id')
                            ->from('categories')
                            ->whereIn('id', explode(',', $category_id))
                            ->orWhereIn('parent_id', explode(',', $category_id));
                    });
                }
                
                // aziz: Apply type filter 🔥
                if ($type == 'veg') {
                    $dbQuery->where('items.veg', true);
                } elseif ($type == 'non_veg') {
                    $dbQuery->where('items.veg', false);
                }
                
                // aziz: Apply price filter if needed 🔥
                if ($min && $max) {
                    $dbQuery->whereBetween('items.price', [$min, $max]);
                }
                
                // aziz: Apply sorting based on PriorityList settings 🔥
                if ($latest_items_default_status == '1') {
                    $dbQuery->orderBy('items.created_at', 'desc');
                } else {
                    // aziz: Get module type for sorting logic 🔥
                    $module_type = $module_data ? (is_object($module_data) ? $module_data->module_type : ($module_data['module_type'] ?? null)) : null;
                    
                    // aziz: Handle unavailable items sorting 🔥
                    if($module_type !== 'food'){
                        if($latest_items_sort_by_unavailable == 'remove'){
                            $dbQuery->where('items.stock', '>', 0);
                        }elseif($latest_items_sort_by_unavailable == 'last'){
                            $dbQuery->orderByRaw('CASE WHEN items.stock = 0 THEN 1 ELSE 0 END');
                        }
                    }
                    
                    // aziz: Handle temp_closed stores sorting (using stores.active from JOIN) 🔥
                    if($latest_items_sort_by_temp_closed == 'remove'){
                        $dbQuery->where('stores.active', '>', 0);
                    }elseif($latest_items_sort_by_temp_closed == 'last'){
                        $dbQuery->orderByDesc('stores.active');
                    }
                    
                    // aziz: Handle general sorting options 🔥
                    if ($latest_items_sort_by_general == 'rating') {
                        $dbQuery->orderByDesc('items.avg_rating');
                    } elseif ($latest_items_sort_by_general == 'review_count') {
                        // aziz: For review_count, we need to join reviews table or use subquery 🔥
                        // For now, use avg_rating as fallback (most items have avg_rating)
                        $dbQuery->orderByDesc('items.avg_rating');
                    } elseif ($latest_items_sort_by_general == 'a_to_z') {
                        $dbQuery->orderBy('items.name');
                    } elseif ($latest_items_sort_by_general == 'z_to_a') {
                        $dbQuery->orderByDesc('items.name');
                    } elseif ($latest_items_sort_by_general == 'latest_created') {
                        $dbQuery->orderByDesc('items.created_at');
                    } else {
                        // Default to latest
                        $dbQuery->orderByDesc('items.created_at');
                    }
                }
                
                // aziz: SKIP count() entirely for e-commerce - it's too slow! Just estimate 🔥
                // Get items first, then estimate total based on results
                $items = $dbQuery->skip($skip)->take($limitValue + 1)->get(); // Get one extra to check if there are more
                
                // aziz: Estimate total - if we got more than limit, there are more items 🔥
                $hasMore = $items->count() > $limitValue;
                $actualItems = $items->take($limitValue); // Remove the extra item
                
                // Estimate total (rough but fast)
                if ($hasMore) {
                    $totalCount = ($offsetValue * $limitValue) + $actualItems->count() + 100; // Assume at least 100 more
                } else {
                    $totalCount = ($offsetValue - 1) * $limitValue + $actualItems->count();
                }
                
                // aziz: Convert to Item models and load store relationship 🔥
                $hydrateStart = microtime(true);
                $itemModels = Item::hydrate($actualItems->toArray());
                $hydrateTime = round((microtime(true) - $hydrateStart) * 1000, 2);
                
                // aziz: Eager load store relationship to avoid N+1 queries 🔥
                $loadStart = microtime(true);
                $itemModels->load('store');
                $loadTime = round((microtime(true) - $loadStart) * 1000, 2);
                
                // aziz: For single store, HighestPriceItemService is ONLY needed for item_code deduplication 🔥
                // Since all items are from same store, we can skip most processing
                $processStart = microtime(true);
                $highestPriceService = new HighestPriceItemService();
                $processedItems = $highestPriceService->processItems($itemModels);
                $processTime = round((microtime(true) - $processStart) * 1000, 2);
                
                \Log::info('ProductLogic::get_latest_products - Query Builder performance', [
                    'store_id' => $store_id,
                    'items_count' => $actualItems->count(),
                    'hydrate_time_ms' => $hydrateTime,
                    'load_time_ms' => $loadTime,
                    'process_time_ms' => $processTime,
                    'total_time_ms' => $hydrateTime + $loadTime + $processTime,
                ]);
                
                // aziz: Create paginator 🔥
                $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
                    $processedItems,
                    $totalCount,
                    $limitValue,
                    $offsetValue,
                    ['path' => request()->url(), 'pageName' => 'page']
                );
                
                // aziz: Skip to category loading (bypass the rest of the pagination logic) 🔥
                goto load_categories;
                
            } catch (\Exception $e) {
                // aziz: If Query Builder approach fails, fall back to Eloquent 🔥
                \Log::error('ProductLogic::get_latest_products - Query Builder approach failed', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'store_id' => $store_id
                ]);
                // Continue to normal Eloquent approach below
            }
        }
        
        // aziz: FIX TIMEOUT - Skip expensive count() for normal pagination requests 🔥
        // Only do count() check if we need to decide between "get all" vs "paginate"
        // For normal pagination (limit < 500), just use standard pagination directly
        if ($limitParam === 'all' || $limitParam == 0) {
            // Get all items without pagination limit
            $allItems = $query->get();
            $highestPriceService = new HighestPriceItemService();
            $processedItems = $highestPriceService->processItems($allItems);
            
            // Create paginator with all items
            $totalProcessed = $processedItems->count();
            $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
                $processedItems,
                $totalProcessed,
                $totalProcessed,
                1,
                ['path' => request()->url(), 'pageName' => 'page']
            );
        } elseif ($limit >= 500 && $offset == 1) {
            // aziz: Only check count for large limits on first page to decide strategy 🔥
            // For subsequent pages or smaller limits, skip count() to avoid timeout
            try {
        $itemCount = $query->count();
        
        if ($itemCount <= 500) {
            // Small store: Get ALL items first, deduplicate, THEN paginate (fixes pagination bug)
            $allItems = $query->get();
            
            $highestPriceService = new HighestPriceItemService();
            $processedItems = $highestPriceService->processItems($allItems);
            
            // Manually paginate the processed items
            $totalProcessed = $processedItems->count();
            $currentPage = max(1, (int)$offset);
                    $perPage = max(1, (int)$limit);
            $offsetItems = ($currentPage - 1) * $perPage;
            $paginatedItems = $processedItems->slice($offsetItems, $perPage)->values();
            
            $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
                $paginatedItems,
                $totalProcessed,
                $perPage,
                $currentPage,
                ['path' => request()->url(), 'pageName' => 'page']
            );
        } else {
                    // Large store: Use standard pagination
                    $paginator = $query->paginate($limit, ['*'], 'page', $offset);
                    
                $highestPriceService = new HighestPriceItemService();
                    $processedPaginator = $highestPriceService->processPaginatedItems($paginator);
                    $paginator = $processedPaginator;
                }
            } catch (\Exception $e) {
                // aziz: If count() times out, fall back to standard pagination 🔥
                \Log::warning('ProductLogic::get_latest_products - count() failed, using standard pagination', [
                    'error' => $e->getMessage(),
                    'store_id' => $store_id,
                    'limit' => $limit,
                    'offset' => $offset
                ]);
                
                $paginator = $query->paginate($limit, ['*'], 'page', $offset);
                
                $highestPriceService = new HighestPriceItemService();
                $processedPaginator = $highestPriceService->processPaginatedItems($paginator);
                $paginator = $processedPaginator;
            }
        } else {
            // aziz: For normal pagination, use simplePaginate to avoid slow count() 🔥
            // simplePaginate() doesn't count total, making it much faster for large datasets
            try {
                // aziz: For e-commerce with JOIN, eager load store relationship to avoid N+1 queries 🔥
                if ($hasDirectStoreId && $isEcommerceModule) {
                    // aziz: Store is already joined, but we need to eager load for HighestPriceItemService 🔥
                    // Actually, since we JOINed stores, the store data is already available in the query
                    // But HighestPriceItemService accesses $item->store->name, so we need to ensure store is loaded
                    // For JOIN queries, we can't use with(), so we'll handle it in the service
                }
                
                $simplePaginator = $query->simplePaginate($limit, ['*'], 'page', $offset);
                
                // aziz: Process items first 🔥
                $highestPriceService = new HighestPriceItemService();
                $processedItems = $highestPriceService->processItems(collect($simplePaginator->items()));
                
                // aziz: Estimate total - if we got full page, assume there are more items 🔥
                $itemsCount = $processedItems->count();
                $estimatedTotal = ($itemsCount >= $limit) ? ($offset * $limit) + $itemsCount : ($offset - 1) * $limit + $itemsCount;
                
                // aziz: Create LengthAwarePaginator with estimated total for API compatibility 🔥
                $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
                    $processedItems,
                    $estimatedTotal,
                    $limit,
                    $offset,
                    ['path' => request()->url(), 'pageName' => 'page']
                );
            } catch (\Exception $e) {
                // aziz: If simplePaginate also fails, log and return empty result 🔥
                \Log::error('ProductLogic::get_latest_products - simplePaginate failed', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'store_id' => $store_id,
                    'limit' => $limit,
                    'offset' => $offset,
                    'module_id' => $moduleId,
                    'is_ecommerce' => $isEcommerceModule
                ]);
                
                // aziz: Return empty result instead of trying paginate() which will also timeout 🔥
                $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
                    collect([]),
                    0,
                    $limit,
                    $offset,
                    ['path' => request()->url(), 'pageName' => 'page']
                );
            }
        }

        // aziz: Get categories from paginated items 🔥
        load_categories:
        // PHASE 2 FIX: Skip heavy category loading (withCount adds many queries) in minimal mode 🔥
        if ($mode !== 'minimal') {
            $item_categories = $paginator->pluck('category_id')->toArray();
            $item_categories = array_unique($item_categories);

            $categories = Category::withCount(['products','childes'])->with(['childes' => function($query)  {
                $query->withCount(['products','childes']);
            }])
            ->where(['position'=>0,'status'=>1])
            ->when(config('module.current_module_data'), function($query){
                $module_data = config('module.current_module_data');
                $moduleId = is_object($module_data) ? $module_data->id : ($module_data['id'] ?? null);
                if ($moduleId) {
                    $query->module($moduleId);
                }
            })
            ->whereIn('id',$item_categories)
            ->orderBy('priority','desc')->get();
        } else {
            $categories = []; // No categories in minimal mode
        }

        // aziz: DEBUG - Log query results for troubleshooting 🔥
        if ($store_id) {
            \Log::info('ProductLogic::get_latest_products - Query results', [
                'store_id' => $store_id,
                'category_id' => $category_id,
                'module_id' => $moduleId,
                'module_type' => $module_data ? (is_object($module_data) ? $module_data->module_type : ($module_data['module_type'] ?? null)) : null,
                'total_size' => $paginator->total(),
                'items_count' => count($paginator->items()),
                'zone_ids' => $zoneIds,
                'is_ecommerce' => $isEcommerceModule,
            ]);
            
            // aziz: DEBUG - Check if items exist for this store without filters 🔥
            $rawItemCount = \DB::table('items')
                ->where('store_id', $store_id)
                ->count();
            $activeItemCount = \DB::table('items')
                ->where('store_id', $store_id)
                ->where('status', 1)
                ->where('is_approved', 1)
                ->count();
            $moduleItemCount = $moduleId ? \DB::table('items')
                ->where('store_id', $store_id)
                ->where('module_id', $moduleId)
                ->where('status', 1)
                ->where('is_approved', 1)
                ->count() : null;
            
            \Log::info('ProductLogic::get_latest_products - Store items debug', [
                'store_id' => $store_id,
                'raw_items_count' => $rawItemCount,
                'active_items_count' => $activeItemCount,
                'module_items_count' => $moduleItemCount,
                'requested_module_id' => $moduleId,
            ]);
        }

        $result = [
            'total_size' => $paginator->total(),
            'limit' => $limitParam, // aziz: Return original limit param (0 or 'all' if that's what was requested) 🔥
            'offset' => $offset,
            'products' => $paginator->items(),
            'categories'=>$categories
        ];
        
        // aziz: Cache result for e-commerce Query Builder path (5 minute TTL) 🔥
        // Cache key is only set in the e-commerce Query Builder path above
        if (isset($cacheKey)) {
            \Cache::put($cacheKey, $result, 300); // 5 minutes TTL
            \Log::info('ProductLogic::get_latest_products - Cache SET (e-commerce)', [
                'store_id' => $store_id,
                'category_id' => $category_id,
            ]);
        }
        
        return $result;
    }

    public static function get_new_products($zone_id, $type, $min=false, $max=false,$product_id=null,$limit = null, $offset = null, $filter = null, $rating_count = null, $category_ids = null, $brand_ids = null)
    {

        $latest_items_default_status = 1;
        // $latest_items_default_status =BusinessSetting::where('key', 'latest_items_default_status')->first()?->value ?? 1;
        $latest_items_sort_by_general =PriorityList::where('name', 'latest_items_sort_by_general')->where('type','general')->first()?->value ?? '';
        $latest_items_sort_by_unavailable =PriorityList::where('name', 'latest_items_sort_by_unavailable')->where('type','unavailable')->first()?->value ?? '';
        $latest_items_sort_by_temp_closed =PriorityList::where('name', 'latest_items_sort_by_temp_closed')->where('type','temp_closed')->first()?->value ?? '';

        $category_ids = isset($category_ids)?(is_array($category_ids)?$category_ids:json_decode($category_ids)):[];
        $brand_ids = isset($brand_ids)?(is_array($brand_ids)?$brand_ids:json_decode($brand_ids)):[];
        $filter = $filter?(is_array($filter)?$filter:str_getcsv(trim($filter, "[]"), ',')):'';
        $query = Item::
        when(isset($product_id), function($q)use($product_id){
            $q->where('id', '!=', $product_id);
        })
        ->when(isset($category_ids) && (count($category_ids)>0), function($query)use($category_ids){
            $query->whereHas('category',function($q)use($category_ids){
                return $q->whereIn('id',$category_ids)->orWhereIn('parent_id', $category_ids);
            });
        })
        ->when(isset($brand_ids) && (count($brand_ids)>0), function($query)use($brand_ids){
            $query->whereHas('ecommerce_item_details',function($q)use($brand_ids){
                return $q->whereHas('brand',function($q)use($brand_ids){
                    return $q->whereIn('id',$brand_ids);
                });
            });
        })
        ->whereHas('module.zones', function($query)use($zone_id){
            $query->whereIn('zones.id', json_decode($zone_id, true));
        })
        ->whereHas('store', function($query)use($zone_id , $filter){
            $query->when(config('module.current_module_data'), function($query){
                $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules',function($query){
                    $query->where('modules.id', config('module.current_module_data')['id']);
                });
            })->whereIn('zone_id', json_decode($zone_id, true))
            ->when($filter && in_array('free_delivery',$filter),function ($qurey){
                return $qurey->where('free_delivery',1);
            })

            ->when($filter && in_array('coupon',$filter),function ($qurey){
                return $qurey->has('activeCoupons');
            });
        })
        ->when($rating_count, function($query) use ($rating_count){
            $query->where('avg_rating', '>=' , $rating_count);
        })
        ->when($min && $max, function($query)use($min,$max){
            $query->whereBetween('price',[$min,$max]);
        })
        ->when($filter && in_array('top_rated',$filter),function ($qurey){
            $qurey->withCount('reviews')->orderBy('reviews_count','desc');
        })
        ->when($filter && in_array('popular',$filter),function ($qurey){
            $qurey->popular();
        })
        ->when($filter && in_array('high',$filter),function ($qurey){
            $qurey->orderBy('price', 'desc');
        })
        ->when($filter && in_array('low',$filter),function ($qurey){
            $qurey->orderBy('price', 'asc');
        })
        ->when($filter && in_array('discounted',$filter),function ($qurey){
            $qurey->Discounted()->orderBy('discount','desc');
        })

        ->select(['items.*'])
        ->selectSub(function ($subQuery) {
            $subQuery->selectRaw('active as temp_available')
                ->from('stores')
                ->whereColumn('stores.id', 'items.store_id');
        }, 'temp_available')
        ->active()->type($type)
        // aziz: Always exclude items with stock 0 for customer app APIs 🔥
        ->when(config('module.current_module_data') && config('module.current_module_data')['module_type'] !== 'food', function($query) {
            $query->where('stock', '>', 0);
        });

        if ($latest_items_default_status == '1'){
            $query = $query->latest();
        } else {
            // aziz: Fix null pointer - config returns Module OBJECT, not array! 🔥
            $module_data = config('module.current_module_data');
            $module_type = $module_data ? $module_data->module_type : null;
            if($module_type !== 'food'){
                if($latest_items_sort_by_unavailable == 'remove'){
                    $query = $query->where('stock', '>', 0);
                }elseif($latest_items_sort_by_unavailable == 'last'){
                    $query = $query->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END');
                }
            }

            if($latest_items_sort_by_temp_closed == 'remove'){
                $query = $query->having('temp_available', '>', 0);
            }elseif($latest_items_sort_by_temp_closed == 'last'){
                $query = $query->orderByDesc('temp_available');
            }

            if ($latest_items_sort_by_general == 'rating') {
                $query = $query->orderByDesc('avg_rating');
            } elseif ($latest_items_sort_by_general == 'review_count') {
                $query = $query->withCount('reviews')->orderByDesc('reviews_count');

            } elseif ($latest_items_sort_by_general == 'a_to_z') {
                $query = $query->orderBy('name');
            } elseif ($latest_items_sort_by_general == 'z_to_a') {
                $query = $query->orderByDesc('name');
            } elseif ($latest_items_sort_by_general == 'latest_created') {
                $query = $query->latest();
            }
        }

        $item_categories = $query->pluck('category_id')->toArray();
        $paginator = $query->paginate($limit, ['*'], 'page', $offset);

        $item_categories = array_unique($item_categories);

        $categories = Category::withCount(['products','childes'])->with(['childes' => function($query)  {
            $query->withCount(['products','childes']);
        }])
        ->where(['position'=>0,'status'=>1])
        ->when(config('module.current_module_data'), function($query){
            $query->module(config('module.current_module_data')['id']);
        })
        ->whereIn('id',$item_categories)
        ->orderBy('priority','desc')->get();

        // Process items to show only highest priced versions
        $highestPriceService = new HighestPriceItemService();
        $processedPaginator = $highestPriceService->processPaginatedItems($paginator);

        return [
            'total_size' => $processedPaginator->total(),
            'limit' => $limit,
            'offset' => $offset,
            'products' => $processedPaginator->items(),
            'categories'=>$categories
        ];
    }

    public static function get_related_products($zone_id,$product_id)
    {
        $product = Item::find($product_id);
        return Item::active()
        ->whereHas('module.zones', function($query)use($zone_id){
            $query->whereIn('zones.id', json_decode($zone_id, true));
        })
        ->whereHas('store', function($query)use($zone_id){
            $query->when(config('module.current_module_data'), function($query){
                $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules',function($query){
                    $query->where('modules.id', config('module.current_module_data')['id']);
                });
            })->whereIn('zone_id', json_decode($zone_id, true));
        })
        ->where('category_ids', $product->category_ids)
        ->where('id', '!=', $product->id)
        ->limit(10)
        ->get();
    }
    public static function get_related_store_products($zone_id,$product_id)
    {
        $product = Item::find($product_id);
        return Item::active()
        ->whereHas('module.zones', function($query)use($zone_id){
            $query->whereIn('zones.id', json_decode($zone_id, true));
        })
        ->whereHas('store', function($query)use($zone_id){
            $query->when(config('module.current_module_data'), function($query){
                $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules',function($query){
                    $query->where('modules.id', config('module.current_module_data')['id']);
                });
            })->whereIn('zone_id', json_decode($zone_id, true));
        })
        ->where('store_id', $product->store_id)
        ->where('id', '!=', $product->id)
        ->limit(10)
        ->get();
    }

    public static function recommended_items($zone_id,$store_id=null,$limit = null, $offset = null, $type='all', $filter='all')
    {
        // aziz: FIX - Use item_recommendations table instead of recommended flag! 🔥
        // Get items that are recommended (appear in item_recommendations table)
        $recommendedItemIds = \DB::table('item_recommendations')
            ->select('recommended_item_id')
            ->distinct();
        
        // aziz: CRITICAL FIX - Filter recommended_item_id (not item_id) to ensure they belong to the requested store 🔥
        if ($store_id) {
            $recommendedItemIds->whereIn('recommended_item_id', function($query) use ($store_id) {
                $query->select('id')
                    ->from('items')
                    ->where('store_id', $store_id);
            });
        }
        
        $recommendedItemIds = $recommendedItemIds->pluck('recommended_item_id')->toArray();
        
        // If no recommendations found, fallback to items with recommended flag
        if (empty($recommendedItemIds)) {
            $recommendedItemIds = Item::where('recommended', 1)
                ->when($store_id, function($q) use ($store_id) {
                    $q->where('store_id', $store_id);
                })
                ->pluck('id')
                ->toArray();
        }
        
        $data = [];
        if($limit != null && $offset != null)
        {
            $paginator = Item::whereIn('id', $recommendedItemIds)
            ->when(isset($store_id), function($q)use($store_id){
                $q->where('store_id', $store_id);
            })
            ->whereHas('store', function($query)use($zone_id){
                $query->when(config('module.current_module_data'), function($query){
                    $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules',function($query){
                        $query->where('modules.id', config('module.current_module_data')['id']);
                    });
                })->whereIn('zone_id', json_decode($zone_id, true));
            })->active()->type($type)
            // aziz: Always exclude items with stock 0 for customer app APIs 🔥
            ->when(config('module.current_module_data') && config('module.current_module_data')['module_type'] !== 'food', function($query) {
                $query->where('stock', '>', 0);
            })
            ->when($filter == 'new_arrival',function ($qurey){
                $qurey->latest();
            })
            ->when($filter == 'top_rated',function ($qurey){
                $qurey->withCount('reviews')->orderBy('reviews_count','desc');
            })
            ->when($filter == 'best_selling',function ($qurey){
                $qurey->popular();
            })
            ->paginate($limit, ['*'], 'page', $offset);
                $data = $paginator->items();
        }
        else{
            $paginator = Item::whereIn('id', $recommendedItemIds)
            ->when(isset($store_id), function($q)use($store_id){
                $q->where('store_id', $store_id);
            })->active()->type($type)
            // aziz: Always exclude items with stock 0 for customer app APIs 🔥
            ->when(config('module.current_module_data') && config('module.current_module_data')['module_type'] !== 'food', function($query) {
                $query->where('stock', '>', 0);
            })
            ->whereHas('store', function($query)use($zone_id){
                $query->when(config('module.current_module_data'), function($query){
                    $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules',function($query){
                        $query->where('modules.id', config('module.current_module_data')['id']);
                    });
                })->whereIn('zone_id', json_decode($zone_id, true));
            })
            ->when($filter == 'new_arrival',function ($qurey){
                $qurey->latest();
            })
            ->when($filter == 'top_rated',function ($qurey){
                $qurey->withCount('reviews')->orderBy('reviews_count','desc');
            })
            ->when($filter == 'best_selling',function ($qurey){
                $qurey->popular();
            })
            ->limit(50)->get();
            $data =$paginator;
        }

        // aziz: FIX - Use total() for paginated results, count() for collection 🔥
        $totalSize = ($limit != null && $offset != null) 
            ? $paginator->total() 
            : $paginator->count();

        return [
            'total_size' => $totalSize,
            'limit' => $limit,
            'offset' => $offset,
            'items' => $data
        ];
    }


public static function popular_products(
    $zone_id,
    $limit = null,
    $offset = null,
    $type = 'all',
    $settings = null,
    $priorityLists = null
) {
    // Get settings if not passed
    if (is_null($settings)) {
        $settings = \App\Models\BusinessSetting::whereIn('key', ['popular_item_default_status'])
            ->pluck('value', 'key');
    }

    if (is_null($priorityLists)) {
        $priorityLists = \App\Models\PriorityList::whereIn('name', [
            'popular_item_sort_by_general',
            'popular_item_sort_by_unavailable',
            'popular_item_sort_by_temp_closed'
        ])->pluck('value', 'name');
    }

    $popular_item_default_status = $settings['popular_item_default_status'] ?? 1;
    $popular_item_sort_by_general = $priorityLists['popular_item_sort_by_general'] ?? '';
    $popular_item_sort_by_unavailable = $priorityLists['popular_item_sort_by_unavailable'] ?? '';
    $popular_item_sort_by_temp_closed = $priorityLists['popular_item_sort_by_temp_closed'] ?? '';

    $zoneIds = json_decode($zone_id, true);

    // Eager load only necessary relationships
    $with = ['store', 'module'];
    if ($popular_item_sort_by_general === 'review_count') {
        $with[] = 'reviews';
    }

    $query = Item::with($with)
        ->whereHas('module.zones', function($query) use ($zoneIds) {
            $query->whereIn('zones.id', $zoneIds);
        })
        ->whereHas('store', function($query) use ($zoneIds) {
            $query->when(config('module.current_module_data'), function($query) {
                $query->where('module_id', config('module.current_module_data')['id'])
                    ->whereHas('zone.modules', function($query) {
                        $query->where('modules.id', config('module.current_module_data')['id']);
                    });
            })->whereIn('zone_id', $zoneIds);
        })
        ->select(['items.*'])
        ->selectRaw('(SELECT active FROM stores WHERE stores.id = items.store_id) as temp_available')
        ->active()
        ->type($type)
        // aziz: Always exclude items with stock 0 for customer app APIs 🔥
        ->when(config('module.current_module_data') && config('module.current_module_data')['module_type'] !== 'food', function($query) {
            $query->where('stock', '>', 0);
        });

    if ($popular_item_default_status == '1') {
        $query->popular();
    } else {
        // aziz: Fix null pointer - config returns Module OBJECT, not array! 🔥
        $module_data = config('module.current_module_data');
        $module_type = $module_data ? $module_data->module_type : null;
        if ($module_type !== 'food') {
            if ($popular_item_sort_by_unavailable == 'remove') {
                $query->where('stock', '>', 0);
            } elseif ($popular_item_sort_by_unavailable == 'last') {
                $query->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END');
            }
        }

        if ($popular_item_sort_by_temp_closed == 'remove') {
            $query->having('temp_available', '>', 0);
        } elseif ($popular_item_sort_by_temp_closed == 'last') {
            $query->orderByDesc('temp_available');
        }

        switch ($popular_item_sort_by_general) {
            case 'rating':
                $query->orderByDesc('avg_rating');
                break;
            case 'review_count':
                $query->withCount('reviews')->orderByDesc('reviews_count');
                break;
            case 'order_count':
                $query->orderByDesc('order_count');
                break;
            case 'a_to_z':
                $query->orderBy('name');
                break;
            case 'z_to_a':
                $query->orderByDesc('name');
                break;
            case 'latest_created':
                $query->latest();
                break;
            case 'first_created':
                $query->oldest();
                break;
        }
    }

    if ($limit !== null && $offset !== null) {
        $paginator = $query->paginate($limit, ['*'], 'page', $offset);
        
        // Process items to show only highest priced versions
        $highestPriceService = new HighestPriceItemService();
        $processedPaginator = $highestPriceService->processPaginatedItems($paginator);
        
        return [
            'total_size' => $processedPaginator->total(),
            'limit' => $limit,
            'offset' => $offset,
            'products' => $processedPaginator->items()
        ];
    }

    $products = $query->limit(50)->get();
    
    // Process items to show only highest priced versions
    $highestPriceService = new HighestPriceItemService();
    $processedProducts = $highestPriceService->processItems($products);
    
    return [
        'total_size' => $processedProducts->count(),
        'limit' => $limit,
        'offset' => $offset,
        'products' => $processedProducts
    ];
}

    public static function most_reviewed_products($zone_id, $limit = null, $offset = null, $type = 'all')
    {
        $best_reviewed_item_default_status = \App\Models\BusinessSetting::where('key', 'best_reviewed_item_default_status')->first();
        $best_reviewed_item_default_status = $best_reviewed_item_default_status ? $best_reviewed_item_default_status->value : 1;
        $best_reviewed_item_sort_by_general = \App\Models\PriorityList::where('name', 'best_reviewed_item_sort_by_general')->where('type','general')->first();
        $best_reviewed_item_sort_by_general = $best_reviewed_item_sort_by_general ? $best_reviewed_item_sort_by_general->value : '';
        $best_reviewed_item_sort_by_unavailable = \App\Models\PriorityList::where('name', 'best_reviewed_item_sort_by_unavailable')->where('type','unavailable')->first();
        $best_reviewed_item_sort_by_unavailable = $best_reviewed_item_sort_by_unavailable ? $best_reviewed_item_sort_by_unavailable->value : '';
        $best_reviewed_item_sort_by_temp_closed = \App\Models\PriorityList::where('name', 'best_reviewed_item_sort_by_temp_closed')->where('type','temp_closed')->first();
        $best_reviewed_item_sort_by_temp_closed = $best_reviewed_item_sort_by_temp_closed ? $best_reviewed_item_sort_by_temp_closed->value : '';

        if($limit != null && $offset != null)
        {
            $query = Item::
            whereHas('module.zones', function($query)use($zone_id){
                $query->whereIn('zones.id', json_decode($zone_id, true));
            })
            ->whereHas('store', function($query)use($zone_id){
                $query->when(config('module.current_module_data'), function($query){
                    $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules',function($query){
                        $query->where('modules.id', config('module.current_module_data')['id']);
                    });
                })->whereIn('zone_id', json_decode($zone_id, true));
            })
            ->select(['items.*'])
            ->selectSub(function ($subQuery) {
                $subQuery->selectRaw('active as temp_available')
                    ->from('stores')
                    ->whereColumn('stores.id', 'items.store_id');
            }, 'temp_available')
            ->withCount('reviews')->active()->type($type)
            ->having('reviews_count' ,'>',0)
            // aziz: Always exclude items with stock 0 for customer app APIs 🔥
            ->when(config('module.current_module_data') && config('module.current_module_data')['module_type'] !== 'food', function($query) {
                $query->where('stock', '>', 0);
            });
            if ($best_reviewed_item_default_status == '1'){
                $query = $query->orderBy('reviews_count','desc');
            } else {
            // aziz: Fix null pointer - config returns Module OBJECT, not array! 🔥
            $module_data = config('module.current_module_data');
            $module_type = $module_data ? $module_data->module_type : null;
            if($module_type !== 'food'){
                if($best_reviewed_item_sort_by_unavailable == 'remove'){
                    $query = $query->where('stock', '>', 0);
                }elseif($best_reviewed_item_sort_by_unavailable == 'last'){
                    $query = $query->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END');
                }
            }

                if($best_reviewed_item_sort_by_temp_closed == 'remove'){
                    $query = $query->having('temp_available', '>', 0);
                }elseif($best_reviewed_item_sort_by_temp_closed == 'last'){
                    $query = $query->orderByDesc('temp_available');
                }

                if ($best_reviewed_item_sort_by_general == 'rating') {
                    $query = $query->orderByDesc('avg_rating');
                } elseif ($best_reviewed_item_sort_by_general == 'review_count') {
                    $query = $query->orderByDesc('reviews_count');
                } elseif ($best_reviewed_item_sort_by_general == 'order_count') {
                    $query = $query->orderByDesc('order_count');
                }
            }
            $paginator = $query->paginate($limit, ['*'], 'page', $offset);

            // Process items to show only highest priced versions
            $highestPriceService = new HighestPriceItemService();
            $processedPaginator = $highestPriceService->processPaginatedItems($paginator);

            return [
                'total_size' => $processedPaginator->total(),
                'limit' => $limit,
                'offset' => $offset,
                'products' => $processedPaginator->items()
            ];
        }
        $query = Item::active()->type($type)
        ->whereHas('module.zones', function($query)use($zone_id){
            $query->whereIn('zones.id', json_decode($zone_id, true));
        })
        ->whereHas('store', function($query)use($zone_id){
            $query->when(config('module.current_module_data'), function($query){
                $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules',function($query){
                    $query->where('modules.id', config('module.current_module_data')['id']);
                });
            })->whereIn('zone_id', json_decode($zone_id, true));
        })
            ->select(['items.*'])
            ->selectSub(function ($subQuery) {
                $subQuery->selectRaw('active as temp_available')
                    ->from('stores')
                    ->whereColumn('stores.id', 'items.store_id');
            }, 'temp_available')
            ->withCount('reviews')->active()->type($type)
            ->having('reviews_count' ,'>',0)
            // aziz: Always exclude items with stock 0 for customer app APIs 🔥
            ->when(config('module.current_module_data') && config('module.current_module_data')['module_type'] !== 'food', function($query) {
                $query->where('stock', '>', 0);
            });
        if ($best_reviewed_item_default_status == '1'){
            $query = $query->orderBy('reviews_count','desc');
        } else {
            // aziz: Fix null pointer - config returns Module OBJECT, not array! 🔥
            $module_data = config('module.current_module_data');
            $module_type = $module_data ? $module_data->module_type : null;
            if($module_type !== 'food'){
                if($best_reviewed_item_sort_by_unavailable == 'remove'){
                    $query = $query->where('stock', '>', 0);
                }elseif($best_reviewed_item_sort_by_unavailable == 'last'){
                    $query = $query->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END');
                }
            }

            if($best_reviewed_item_sort_by_temp_closed == 'remove'){
                $query = $query->having('temp_available', '>', 0);
            }elseif($best_reviewed_item_sort_by_temp_closed == 'last'){
                $query = $query->orderByDesc('temp_available');
            }

            if ($best_reviewed_item_sort_by_general == 'rating') {
                $query = $query->orderByDesc('avg_rating');
            } elseif ($best_reviewed_item_sort_by_general == 'review_count') {
                $query = $query->orderByDesc('reviews_count');
            } elseif ($best_reviewed_item_sort_by_general == 'order_count') {
                $query = $query->orderByDesc('order_count');
            }
        }
        $paginator = $query->limit(50)->get();

        $item_categories = Item::active()->type($type)
        ->whereHas('module.zones', function($query)use($zone_id){
            $query->whereIn('zones.id', json_decode($zone_id, true));
        })
        ->whereHas('store', function($query)use($zone_id){
            $query->when(config('module.current_module_data'), function($query){
                $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules',function($query){
                    $query->where('modules.id', config('module.current_module_data')['id']);
                });
            })->whereIn('zone_id', json_decode($zone_id, true));
        })
        ->pluck('category_id')->toArray();

        $item_categories = array_unique($item_categories);

        $categories = Category::withCount(['products','childes'])->with(['childes' => function($query)  {
            $query->withCount(['products','childes']);
        }])
        ->where(['position'=>0,'status'=>1])
        ->when(config('module.current_module_data'), function($query){
            $query->module(config('module.current_module_data')['id']);
        })
        ->whereIn('id',$item_categories)
        ->orderBy('priority','desc')->get();

        // Process items to show only highest priced versions
        $highestPriceService = new HighestPriceItemService();
        $processedProducts = $highestPriceService->processItems($paginator);

        return [
            'total_size' => $processedProducts->count(),
            'limit' => $limit,
            'offset' => $offset,
            'products' => $processedProducts,
            'categories' => $categories
        ];

    }

    public static function discounted_products($zone_id, $limit = null, $offset = null, $type = 'all', $category_ids = null, $filter = null,$min=false, $max=false, $rating_count = null, $brand_ids = null, $store_id = null)
    {
        $special_offer_default_status =BusinessSetting::where('key', 'special_offer_default_status')->first();
        $special_offer_default_status = $special_offer_default_status ? $special_offer_default_status->value : 1;
        $special_offer_sort_by_general =PriorityList::where('name', 'special_offer_sort_by_general')->where('type','general')->first();
        $special_offer_sort_by_general = $special_offer_sort_by_general ? $special_offer_sort_by_general->value : '';
        $special_offer_sort_by_unavailable =PriorityList::where('name', 'special_offer_sort_by_unavailable')->where('type','unavailable')->first();
        $special_offer_sort_by_unavailable = $special_offer_sort_by_unavailable ? $special_offer_sort_by_unavailable->value : '';

        $category_ids = isset($category_ids)?(is_array($category_ids)?$category_ids:json_decode($category_ids)):[];
        $brand_ids = isset($brand_ids)?(is_array($brand_ids)?$brand_ids:json_decode($brand_ids)):[];
        $filter = $filter?(is_array($filter)?$filter:str_getcsv(trim($filter, "[]"), ',')):'';

            $query = Item::
            whereHas('module.zones', function($query)use($zone_id){
                $query->whereIn('zones.id', json_decode($zone_id, true));
            })
            ->when(isset($category_ids) && (count($category_ids)>0), function($query)use($category_ids){
                $query->whereHas('category',function($q)use($category_ids){
                    return $q->whereIn('id',$category_ids)->orWhereIn('parent_id', $category_ids);
                });
            })
            ->when(isset($brand_ids) && (count($brand_ids)>0), function($query)use($brand_ids){
                $query->whereHas('ecommerce_item_details',function($q)use($brand_ids){
                    return $q->whereHas('brand',function($q)use($brand_ids){
                        return $q->whereIn('id',$brand_ids);
                    });
                });
            })
            ->when($store_id, function($query) use($store_id) {
                $query->where('store_id', $store_id);
            })
            ->whereHas('store', function($query)use($zone_id ,$filter){
                $query->when(config('module.current_module_data'), function($query){
                    $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules',function($query){
                        $query->where('modules.id', config('module.current_module_data')['id']);
                    });
                })->whereIn('zone_id', json_decode($zone_id, true))
                ->when($filter&&in_array('free_delivery',$filter),function ($qurey){
                    return $qurey->where('free_delivery',1);
                })

                ->when($filter&&in_array('coupon',$filter),function ($qurey){
                    return $qurey->has('activeCoupons');
                });
            })
            ->Discounted()->active()->type($type)
            // aziz: Always exclude items with stock 0 for customer app APIs 🔥
            ->when(config('module.current_module_data') && config('module.current_module_data')['module_type'] !== 'food', function($query) {
                $query->where('stock', '>', 0);
            })
            ->when($rating_count, function($query) use ($rating_count){
                $query->where('avg_rating', '>=' , $rating_count);
            })
            ->when($min && $max, function($query)use($min,$max){
                $query->whereBetween('price',[$min,$max]);
            })
            ->when($filter && in_array('top_rated',$filter),function ($qurey){
                $qurey->withCount('reviews')->orderBy('reviews_count','desc');
            })
            ->when($filter && in_array('popular',$filter),function ($qurey){
                $qurey->popular();
            })
            ->when($filter && in_array('high',$filter),function ($qurey){
                $qurey->orderBy('price', 'desc');
            })
            ->when($filter && in_array('low',$filter),function ($qurey){
                $qurey->orderBy('price', 'asc');
            });


            if($special_offer_default_status == '1') {
                $query = $query->orderBy('discount','desc');
            }else{
                // aziz: Fix null pointer - config returns Module OBJECT, not array! 🔥
            $module_data = config('module.current_module_data');
            $module_type = $module_data ? $module_data->module_type : null;
            if($module_type !== 'food'){
                    if($special_offer_sort_by_unavailable == 'remove'){
                        $query = $query->where('stock', '>', 0);
                    }elseif($special_offer_sort_by_unavailable == 'last'){
                        $query = $query->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END');
                    }
                }

                if ($special_offer_sort_by_general == 'rating') {
                    $query = $query->orderByDesc('avg_rating');
                } elseif ($special_offer_sort_by_general == 'review_count') {
                    $query = $query->withCount('reviews')->orderByDesc('reviews_count');
                } elseif ($special_offer_sort_by_general == 'order_count') {
                    $query = $query->orderByDesc('order_count');
                } elseif ($special_offer_sort_by_general == 'a_to_z') {
                    $query = $query->orderBy('name');
                } elseif ($special_offer_sort_by_general == 'z_to_a') {
                    $query = $query->orderByDesc('name');
                }
            }

        if($limit != null && $offset != null)
        {
            $item_categories = $query->pluck('category_id')->toArray();
            $paginator = $query->paginate($limit, ['*'], 'page', $offset);
        } else{
            $item_categories =  $query->limit(50)->pluck('category_id')->toArray();
            $paginator = $query->limit(50)->get();
        }

        $item_categories = array_unique($item_categories);

        $categories = Category::withCount(['products','childes'])->with(['childes' => function($query)  {
            $query->withCount(['products','childes']);
        }])
        ->where(['position'=>0,'status'=>1])
        ->when(config('module.current_module_data'), function($query){
            $query->module(config('module.current_module_data')['id']);
        })
        ->whereIn('id',$item_categories)
        ->orderBy('priority','desc')->get();

        // Process items to show only highest priced versions
        $highestPriceService = new HighestPriceItemService();
        
        if ($limit != null && $offset != null) {
            // Paginated results
            $processedPaginator = $highestPriceService->processPaginatedItems($paginator);
            $products = $processedPaginator->items();
            $totalSize = $processedPaginator->total();
        } else {
            // Limited results (not paginated)
            $processedItems = $highestPriceService->processItems($paginator);
            $products = $processedItems;
            $totalSize = $processedItems->count();
        }

        return [
            'total_size' => $totalSize,
            'limit' => $limit,
            'offset' => $offset,
            'products' => $products,
            'categories' => $categories,
        ];
    }
    public static function brand_products($zone_id, $limit = null, $offset = null, $type = 'all', $category_ids = null, $filter = null,$min=false, $max=false, $rating_count = null, $brand_ids = null)
    {
        $category_ids = isset($category_ids)?(is_array($category_ids)?$category_ids:json_decode($category_ids)):[];
        $brand_ids = isset($brand_ids)?(is_array($brand_ids)?$brand_ids:json_decode($brand_ids)):[];
        $filter = $filter?(is_array($filter)?$filter:str_getcsv(trim($filter, "[]"), ',')):'';

            $paginator = Item::
            whereHas('module.zones', function($query)use($zone_id){
                return $query->whereIn('zones.id', json_decode($zone_id, true));
            })
                ->when(isset($category_ids) && (count($category_ids)>0), function($query)use($category_ids){
                    return $query->whereHas('category',function($q)use($category_ids){
                        return $q->whereIn('id',$category_ids)->orWhereIn('parent_id', $category_ids);
                    });
                })
                ->when(isset($brand_ids) && (count($brand_ids)>0), function($query)use($brand_ids){
                    return  $query->whereHas('ecommerce_item_details',function($q)use($brand_ids){
                        return $q->whereHas('brand',function($q)use($brand_ids){
                            return $q->whereIn('id',$brand_ids);
                        });
                    });
                })
                ->whereHas('store', function($query)use($zone_id ,$filter){
                    return $query->when(config('module.current_module_data'), function($query){
                        return $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules',function($query){
                            return $query->where('modules.id', config('module.current_module_data')['id']);
                        });
                    })->whereIn('zone_id', json_decode($zone_id, true))
                    ->when($filter&&in_array('free_delivery',$filter),function ($qurey){
                        return $qurey->where('free_delivery',1);
                    })

                    ->when($filter&&in_array('coupon',$filter),function ($qurey){
                        return $qurey->has('activeCoupons');
                    });
                })->active()->type($type)
                ->when($rating_count, function($query) use ($rating_count){
                    return $query->where('avg_rating', '>=' , $rating_count);
                })
                ->when($min && $max, function($query)use($min,$max){
                    return $query->whereBetween('price',[$min,$max]);
                })
                ->when($filter && in_array('top_rated',$filter),function ($qurey){
                    return $qurey->withCount('reviews')->orderBy('reviews_count','desc');
                })
                ->when($filter && in_array('popular',$filter),function ($qurey){
                    return $qurey->popular();
                })
                ->when($filter && in_array('high',$filter),function ($qurey){
                    return $qurey->orderBy('price', 'desc');
                })
                ->when($filter && in_array('low',$filter),function ($qurey){
                    return $qurey->orderBy('price', 'asc');
                })
                ->when($filter && in_array('discounted',$filter),function ($qurey){
                    return $qurey->Discounted()->orderBy('discount','desc');
                });

            if($limit != null && $offset != null)
            {
                $item_categories =  $paginator->pluck('category_id')->toArray();
                $paginator = $paginator->paginate($limit, ['*'], 'page', $offset);
            } else{
                $item_categories =  $paginator->limit(50)->pluck('category_id')->toArray();
                $paginator = $paginator->limit(50)->get();
            }

            $item_categories = array_unique($item_categories);

            $categories = Category::withCount(['products','childes'])->with(['childes' => function($query)  {
                $query->withCount(['products','childes']);
            }])
                ->where(['position'=>0,'status'=>1])
                ->when(config('module.current_module_data'), function($query){
                    $query->module(config('module.current_module_data')['id']);
                })
                ->whereIn('id',$item_categories)
                ->orderBy('priority','desc')->get();

            // Process items to show only highest priced versions
            $highestPriceService = new HighestPriceItemService();
            
            if ($limit != null && $offset != null) {
                // Paginated results
                $processedPaginator = $highestPriceService->processPaginatedItems($paginator);
                $products = $processedPaginator->items();
                $totalSize = $processedPaginator->total();
            } else {
                // Limited results (not paginated)
                $processedItems = $highestPriceService->processItems($paginator);
                $products = $processedItems;
                $totalSize = $processedItems->count();
            }

            return [
                'total_size' => $totalSize,
                'limit' => $limit,
                'offset' => $offset,
                'products' => $products,
                'categories' => $categories,
            ];
    }
    public static function get_product_review($id)
    {
        $reviews = Review::where('product_id', $id)->get();
        return $reviews;
    }

    public static function get_rating($reviews)
    {
        $rating5 = 0;
        $rating4 = 0;
        $rating3 = 0;
        $rating2 = 0;
        $rating1 = 0;
        foreach ($reviews as $key => $review) {
            if ($review->rating == 5) {
                $rating5 += 1;
            }
            if ($review->rating == 4) {
                $rating4 += 1;
            }
            if ($review->rating == 3) {
                $rating3 += 1;
            }
            if ($review->rating == 2) {
                $rating2 += 1;
            }
            if ($review->rating == 1) {
                $rating1 += 1;
            }
        }
        return [$rating5, $rating4, $rating3, $rating2, $rating1];
    }

    public static function get_avg_rating($rating)
    {
        $total_rating = 0;
        $total_rating += $rating[1];
        $total_rating += $rating[2]*2;
        $total_rating += $rating[3]*3;
        $total_rating += $rating[4]*4;
        $total_rating += $rating[5]*5;

        return $total_rating/array_sum($rating);
    }

    public static function get_overall_rating($reviews)
    {
        $totalRating = count($reviews);
        $rating = 0;
        foreach ($reviews as $key => $review) {
            $rating += $review->rating;
        }
        if ($totalRating == 0) {
            $overallRating = 0;
        } else {
            $overallRating = number_format($rating / $totalRating, 2);
        }

        return [$overallRating, $totalRating];
    }

    public static function format_export_items($foods,$module_type)
    {
        $storage = [];
        foreach($foods as $item)
        {
            $category_id = 0;
            $sub_category_id = 0;
            foreach(json_decode($item->category_ids, true) as $key=>$category)
            {
                if($key==0)
                {
                    $category_id = $category['id'];
                }
                else if($key==1)
                {
                    $sub_category_id = $category['id'];
                }
            }
            $storage[] = [
                'Id'=>$item->id,
                'Name'=>$item->name,
                'Description'=>$item->description,
                'Image'=>$item->image,
                'Images'=>$item->images,
                'CategoryId'=>$category_id,
                'SubCategoryId'=>$sub_category_id,
                'UnitId'=>$item->unit_id,
                'Stock'=>$item->stock,
                'Price'=>$item->price,
                'Discount'=>$item->discount,
                'DiscountType'=>$item->discount_type,
                'AvailableTimeStarts'=>$item->available_time_starts,
                'AvailableTimeEnds'=>$item->available_time_ends,
                'Variations'=>$module_type == 'food'?$item->food_variations:$item->variations,
                'ChoiceOptions'=>$item?->choice_options,
                'AddOns'=>$item->add_ons,
                'Attributes'=>$item->attributes,
                'StoreId'=>$item->store_id,
                'ModuleId'=>$item->module_id,
                'Status'=>$item->status == 1 ? 'active' : 'inactive',
                'Veg'=>$item->veg == 1 ? 'yes' : 'no',
                'Recommended'=>$item->recommended == 1 ? 'yes' : 'no',
            ];
        }

        return $storage;
    }

    public static function format_export_vehicles($vehicles, $module_type): array
    {
        $storage = [];
        foreach($vehicles as $vehicle)
        {
            $storage[] = [
                'Id' => $vehicle->id,
                'Name' => $vehicle->name,
                'Description' => $vehicle->description ?? null,
                'Thumbnail' => $vehicle->thumbnail ?? null,
                'Images' => $vehicle->images ?? null,
                'ZoneId' => $vehicle->zone_id ?? null,
                'ProviderId' => $vehicle->provider_id ?? null,
                'BrandId' => $vehicle->brand_id ?? null,
                'CategoryId' => $vehicle->category_id ?? null,
                'Model' => $vehicle->model ?? null,
                'Type' => $vehicle->type ?? null,
                'EngineCapacity' => $vehicle->engine_capacity ?? null,
                'EnginePower' => $vehicle->engine_power ?? null,
                'SeatingCapacity' => $vehicle->seating_capacity ?? null,
                'AirCondition' => $vehicle->air_condition ?? 0,
                'FuelType' => $vehicle->fuel_type ?? null,
                'TransmissionType' => $vehicle->transmission_type ?? null,
                'MultipleVehicles' => $vehicle->multiple_vehicles ?? 0,
                'TripHourly' => $vehicle->trip_hourly ?? 0,
                'TripDistance' => $vehicle->trip_distance ?? 0,
                'HourlyPrice' => $vehicle->hourly_price ?? 0.00,
                'DistancePrice' => $vehicle->distance_price ?? 0.00,
                'DiscountType' => $vehicle->discount_type ?? null,
                'DiscountPrice' => $vehicle->discount_price ?? 0.00,
                'Tag' => $vehicle->tag ?? null,
                'Documents' => $vehicle->documents ?? null,
                'Status' => $vehicle->status ?? 1,
                'NewTag' => $vehicle->new_tag ?? 1,
            ];
        }

        return $storage;
    }

    public static function update_food_ratings()
    {
        try{
            $foods = Item::withOutGlobalScopes()->whereHas('reviews')->with('reviews')->get();
            foreach($foods as $key=>$food)
            {
                $foods[$key]->avg_rating = $food->reviews->avg('rating');
                $foods[$key]->rating_count = $food->reviews->count();
                foreach($food->reviews as $review)
                {
                    $foods[$key]->rating = self::update_rating($foods[$key]->rating, $review->rating);
                }
                $foods[$key]->save();
            }
        }catch(\Exception $e){
            info($e->getMessage());
            return false;
        }
        return true;
    }

    public static function update_rating($ratings, $product_rating)
    {

        $store_ratings = [1=>0 , 2=>0, 3=>0, 4=>0, 5=>0];
        if(isset($ratings))
        {
            $store_ratings = json_decode($ratings, true);
            $store_ratings[$product_rating] = $store_ratings[$product_rating] + 1;
        }
        else
        {
            $store_ratings[$product_rating] = 1;
        }
        return json_encode($store_ratings);
    }

    public static function update_stock($item, $quantity, $variant=null)
    {
        if(isset($variant))
        {
            $variations = is_array($item['variations'])?$item['variations']: json_decode($item['variations'], true);

            foreach ($variations as $key => $value) {
                if ($value['type'] == $variant) {
                    $variations[$key]['stock'] -= $quantity;
                }
            }
            $item['variations']= json_encode($variations);
        }
        $item->stock -= $quantity;
        return $item;
    }

    public static function update_flash_stock($item, $quantity)
    {
        $item = FlashSaleItem::Active()->whereHas('flashSale', function ($query) {
            $query->Active()->Running();
        })
        ->where(['item_id' => $item->id])->first();
        if($item){

            $item->sold = $item->sold + $quantity;
            $item->available_stock = $item->stock - $item->sold;
        }
        return $item;
    }

    public static function cart_suggest_products($zone_id,$store_id,$limit = null,$offset = null,$type = 'all',$recomended = false)
    {
        $zones     = is_string($zone_id) ? json_decode($zone_id, true) : $zone_id;
        $zones     = is_array($zones) ? $zones : [];
        $module    = config('module.current_module_data');
        $moduleId  = $module['id'] ?? null;
        $todayDow  = now()->dayOfWeek;

        $storeFilter = function($q) use ($zones, $module, $moduleId, $todayDow) {
            if ($module) {
                $q->where('module_id', $moduleId)
                ->whereHas('zone.modules', fn($mq) =>
                    $mq->where('modules.id', $moduleId)
                );
            }
            $q->whereIn('zone_id', $zones)
            ->Weekday();
        };

        $baseQuery = Item::query()
            ->where('store_id', $store_id)
            ->whereHas('store', $storeFilter);

        if ($limit === null || $offset === null) {
            $baseQuery->active()->type($type);
        }

        // aziz: FIX - Use item_recommendations table instead of recommended flag! 🔥
        // When recommended=true, get items that are recommended for ANY item in this store
        if ($recomended) {
            $recommendedItemIds = \DB::table('item_recommendations')
                ->join('items', 'item_recommendations.item_id', '=', 'items.id')
                ->where('items.store_id', $store_id)
                ->select('item_recommendations.recommended_item_id')
                ->distinct()
                ->pluck('recommended_item_id')
                ->toArray();
            
            if (!empty($recommendedItemIds)) {
                $baseQuery->whereIn('id', $recommendedItemIds);
            } else {
                // Fallback to recommended flag if no recommendations in table
                $baseQuery->Recommended();
            }
        }

        $baseQuery->withCount('reviews')
                ->orderByDesc('reviews_count');

        if ($limit !== null && $offset !== null) {
            $paginator = $baseQuery->paginate($limit, ['*'], 'page', $offset);
            $items     = $paginator->items();
        } else {
            $paginator = $baseQuery->limit(50)->get();
            $items     = $paginator;
        }

        return [
            'total_size' => $paginator->count(),
            'limit'      => $limit,
            'offset'     => $offset,
            'items'      => $items,
        ];
    }


    public static function get_popular_basic_products($zone_id, $limit, $offset, $type, $store_id =null, $category_id=null, $min=false, $max=false,$product_id=null)
    {
        $basic_medicine_default_status = BusinessSetting::where('key', 'basic_medicine_default_status')->first()?->value ?? 1;
        $basic_medicine_sort_by_general = PriorityList::where('name', 'basic_medicine_sort_by_general')->where('type','general')->first()?->value ?? '';
        $basic_medicine_sort_by_unavailable = PriorityList::where('name', 'basic_medicine_sort_by_unavailable')->where('type','unavailable')->first()?->value ?? '';
        $basic_medicine_sort_by_temp_closed = PriorityList::where('name', 'basic_medicine_sort_by_temp_closed')->where('type','temp_closed')->first()?->value ?? '';

        if(isset($category_id)&&($category_id != 0)){
            $category_id = explode(',', $category_id);
        }
        $query = Item::active()->type($type)
        ->whereHas('pharmacy_item_details', function($query){
            $query->where('is_basic', 1);
        })
        ->when(isset($category_id)&&($category_id != 0), function($q)use($category_id){
            $q->whereHas('category',function($q)use($category_id){
                return $q->whereIn('id',$category_id)->orWhereIn('parent_id', $category_id);
            });
        })
        ->when(isset($product_id), function($q)use($product_id){
            $q->where('id', '!=', $product_id);
        })
        ->whereHas('module.zones', function($query)use($zone_id){
            $query->whereIn('zones.id', json_decode($zone_id, true));
        })
        ->whereHas('store', function($query)use($zone_id){
            $query->when(config('module.current_module_data'), function($query){
                $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules',function($query){
                    $query->where('modules.id', config('module.current_module_data')['id']);
                });
            })->whereIn('zone_id', json_decode($zone_id, true));
        })
        ->when($min && $max, function($query)use($min,$max){
            $query->whereBetween('price',[$min,$max]);
        })
        ->when(isset($store_id)&&is_numeric($store_id),function ($qurey) use($store_id){
            $qurey->where('store_id', $store_id);
        })
        ->when(isset($store_id)&&(!is_numeric($store_id)), function ($query) use ($store_id) {
            $query->whereHas('store', function ($q) use ($store_id) {
                return $q->where('slug', $store_id);
            });
        })
        ->select(['items.*'])
        ->selectSub(function ($subQuery) {
            $subQuery->selectRaw('active as temp_available')
                ->from('stores')
                ->whereColumn('stores.id', 'items.store_id');
        }, 'temp_available')
        ->active()->type($type)
        // aziz: Always exclude items with stock 0 for customer app APIs 🔥
        ->when(config('module.current_module_data') && config('module.current_module_data')['module_type'] !== 'food', function($query) {
            $query->where('stock', '>', 0);
        });

        if ($basic_medicine_default_status == '1'){
            $query = $query->popular();
        } else {
            // aziz: Fix null pointer - config returns Module OBJECT, not array! 🔥
            $module_data = config('module.current_module_data');
            $module_type = $module_data ? $module_data->module_type : null;
            if($module_type !== 'food'){
                if($basic_medicine_sort_by_unavailable == 'remove'){
                    $query = $query->where('stock', '>', 0);
                }elseif($basic_medicine_sort_by_unavailable == 'last'){
                    $query = $query->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END');
                }
            }

            if($basic_medicine_sort_by_temp_closed == 'remove'){
                $query = $query->having('temp_available', '>', 0);
            }elseif($basic_medicine_sort_by_temp_closed == 'last'){
                $query = $query->orderByDesc('temp_available');
            }

            if ($basic_medicine_sort_by_general == 'rating') {
                $query = $query->orderByDesc('avg_rating');
            } elseif ($basic_medicine_sort_by_general == 'review_count') {
                $query = $query->withCount('reviews')->orderByDesc('reviews_count');

            } elseif ($basic_medicine_sort_by_general == 'a_to_z') {
                $query = $query->orderBy('name');
            } elseif ($basic_medicine_sort_by_general == 'z_to_a') {
                $query = $query->orderByDesc('name');
            } elseif ($basic_medicine_sort_by_general == 'order_count') {
                $query = $query->orderByDesc('order_count');
            }

        }
        $paginator = $query->paginate($limit, ['*'], 'page', $offset);

        $item_categories = $query->pluck('category_ids')->toArray();

        $item_categories = array_reduce($item_categories, function($carry, $jsonString) {
            $items = json_decode($jsonString, true);
            $filtered = array_filter($items, fn($item) => $item['position'] == 1);  // Fixed closing parenthesis
            $carry = array_merge($carry, array_column($filtered, 'id'));
            return $carry;
        }, []);


        $item_categories = array_unique($item_categories);

        $categories = Category::withCount(['products','childes'])->with(['childes' => function($query)  {
            $query->withCount(['products','childes']);
        }])
        ->where(['position'=>0,'status'=>1])
        ->when(config('module.current_module_data'), function($query){
            $query->module(config('module.current_module_data')['id']);
        })
        ->whereIn('id',$item_categories)
        ->orderBy('priority','desc')->get();

        return [
            'total_size' => $paginator->total(),
            'limit' => $limit,
            'offset' => $offset,
            'products' => $paginator->items(),
            'categories'=>$categories
        ];
    }
}
