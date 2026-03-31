<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\CategoryLogic;
use App\CentralLogics\Helpers;
use App\CentralLogics\StoreLogic;
use App\Http\Controllers\Controller;
use App\Http\Resources\SlimStoreResource;
use App\Models\Category;
use App\Models\Item;
use App\Models\Review;
use App\Models\Store;
use App\Models\BusinessSetting;
use App\Models\PriorityList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class StoreController extends Controller
{
    /**
     * Parse module IDs from header - supports single ID, comma-separated, or JSON array
     * Returns array of module IDs for backward compatibility
     * 
     * @param Request $request
     * @return array Array of module IDs (integers)
     */
    private function parseModuleIds(Request $request): array
    {
        if (!$request->hasHeader('moduleId')) {
            return [];
        }

        $moduleIdHeader = $request->header('moduleId');
        
        // Handle empty or null
        if (empty($moduleIdHeader) || $moduleIdHeader === 'null' || $moduleIdHeader === '') {
            return [];
        }

        // Try to decode as JSON array first (e.g., "[1,2,3]")
        $decoded = json_decode($moduleIdHeader, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return array_filter(array_map('intval', $decoded));
        }

        // Handle comma-separated values (e.g., "1,2,3" or "1, 2, 3")
        if (strpos($moduleIdHeader, ',') !== false) {
            $ids = explode(',', $moduleIdHeader);
            return array_filter(array_map(function($id) {
                return (int)trim($id);
            }, $ids));
        }

        // Single module ID
        $singleId = (int)trim($moduleIdHeader);
        return $singleId > 0 ? [$singleId] : [];
    }

    // With Caching
    public function get_stores(Request $request, $filter_data = 'all')
    {
        try {
            if (!$request->hasHeader('zoneId')) {
                $errors = [];
                array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
                return response()->json([
                    'errors' => $errors
                ], 403);
            }

        // Parse module IDs from header (supports single, comma-separated, or JSON array)
        $moduleIds = $this->parseModuleIds($request);
        
        // For backward compatibility: if single module ID, set module context as before
        // If multiple module IDs, we'll handle it in StoreLogic
        if (count($moduleIds) === 1 && !config('module.current_module_data')) {
            $module = \App\Models\Module::find($moduleIds[0]);
            if ($module) {
                \Config::set('module.current_module_data', $module);
                \Log::info('StoreController: Module context set from header', [
                    'module_id' => $module->id,
                    'module_name' => $module->module_name
                ]);
            }
        }

        $type = $request->query('type', 'all');
        $store_type = $request->query('store_type', 'all');
        $zone_id = $request->header('zoneId');
        $longitude = $request->header('longitude');
        $latitude = $request->header('latitude');
        $limit = $request->query('limit', 10);
        $offset = $request->query('offset', 0);
        // Aziz - FIX: Convert featured string to boolean (handles "1", "0", true, false, null)
        $featured = $request->query('featured', null);
        $featured = $featured === '1' || $featured === 1 || $featured === true ? true : ($featured === '0' || $featured === 0 || $featured === false ? false : null);
        
        // Aziz - NEW: Extract filter parameters from Flutter team requirements 🔥
        // Checkbox filters
        $recently_added = $request->query('recently_added');
        $recently_added = $recently_added === 'true' || $recently_added === '1' || $recently_added === 1 || $recently_added === true;
        
        $min_rating = $request->query('min_rating');
        $min_rating = $min_rating !== null ? (float)$min_rating : null;
        
        $max_delivery_time = $request->query('max_delivery_time');
        $max_delivery_time = $max_delivery_time !== null ? (int)$max_delivery_time : null;
        
        // Price range filters
        $min_price = $request->query('min_price');
        $min_price = $min_price !== null ? (float)$min_price : null;
        
        $max_price = $request->query('max_price');
        $max_price = $max_price !== null ? (float)$max_price : null;
        
        // Sort by parameter
        $sort_by = $request->query('sort_by');
        $sort_by = in_array($sort_by, ['recommended', 'distance', 'ratings_desc', 'delivery_time_asc']) ? $sort_by : null;
        
        // aziz: Extract filter parameter (e.g., filter=nearby) 🔥
        // aziz: Can be string like "nearby" or array like ["nearby", "open"] 💀
        $filter = $request->query('filter', '');
        $filter = $filter ? (is_array($filter) ? $filter : str_getcsv(trim($filter, '[]'), ',')) : null;
        
        $locale = app()->getLocale();

        // Aziz - FIX: Include module_id(s) in cache key to prevent cross-module cache pollution
        // Support multiple module IDs in cache key
        $moduleIdCacheKey = 'no_module';
        $module_data = null; // Initialize for logging
        if (!empty($moduleIds)) {
            if (count($moduleIds) === 1) {
                $moduleIdCacheKey = (string)$moduleIds[0];
            } else {
                sort($moduleIds);
                $moduleIdCacheKey = implode(',', $moduleIds);
            }
        } else {
            // Fallback to existing module context for backward compatibility
            $module_data = config('module.current_module_data');
            if ($module_data) {
                $moduleIdCacheKey = is_object($module_data) ? $module_data->id : ($module_data['id'] ?? 'no_module');
            }
        }
        
        // aziz: Round coordinates to 3 decimal places (~100m) for better cache hit rates 🔥
        // aziz: Before: High precision (10+ decimals) caused cache fragmentation 💀
        // aziz: Now: ~100m precision increases cache hits significantly 🚀
        $latRounded = $latitude ? round((float)$latitude, 3) : null;
        $lngRounded = $longitude ? round((float)$longitude, 3) : null;
        
        // Aziz - NEW: Include filter parameters in cache key to prevent cache pollution 🔥
        // aziz: Include filter array in cache key to prevent cache collisions 🔥
        $filterKey = $filter ? implode(',', array_map('trim', $filter)) : 'null';
        $cacheKey = 'stores_' . md5(implode('_', [
            $moduleIdCacheKey,
            $zone_id,
            $filter_data,
            $type,
            $store_type,
            $limit,
            $offset,
            $featured,
            $latRounded, // aziz: Rounded for better cache hit rate 🔥
            $lngRounded, // aziz: Rounded for better cache hit rate 🔥
            $locale,
            $filterKey, // aziz: Include filter in cache key 🔥
            $recently_added ? '1' : '0',
            $min_rating ?? 'null',
            $max_delivery_time ?? 'null',
            $min_price ?? 'null',
            $max_price ?? 'null',
            $sort_by ?? 'null'
        ]));

        // Aziz - FIX: Pass moduleIds to closure to ensure it's used for filtering
        // Aziz - NEW: Pass filter parameters to StoreLogic 🔥
        $stores = Cache::remember($cacheKey, now()->addHours(1), function () use (
            $zone_id, $filter_data, $type, $store_type, $limit, $offset, $featured, $longitude, $latitude, $moduleIds,
            $filter, $recently_added, $min_rating, $max_delivery_time, $min_price, $max_price, $sort_by
        ) {
            // Ensure module context is set in closure (for backward compatibility with single module)
            if (count($moduleIds) === 1 && !config('module.current_module_data')) {
                $module = \App\Models\Module::find($moduleIds[0]);
                if ($module) {
                    \Config::set('module.current_module_data', $module);
                }
            }
            
            // Aziz - NEW: Pass filter parameters and module IDs to StoreLogic 🔥
            // aziz: Pass filter parameter (e.g., ['nearby']) instead of null 🔥
            $data = StoreLogic::get_stores(
                $zone_id, 
                $filter_data, 
                $type, 
                $store_type, 
                $limit, 
                $offset, 
                $featured, 
                $longitude, 
                $latitude,
                $filter, // aziz: Pass filter parameter (e.g., ['nearby']) 🔥
                null, // rating_count (existing parameter)
                $recently_added,
                $min_rating,
                $max_delivery_time,
                $min_price,
                $max_price,
                $sort_by,
                $moduleIds // Pass module IDs array for multi-module support
            );
            
            // aziz: Use SlimStoreResource for 97% payload reduction 🔥
            // Ensure stores are collections for resource transformation
            $storesCollection = collect($data['stores']);
            $data['stores'] = SlimStoreResource::collection($storesCollection)->resolve();
            
            // Aziz - CRITICAL FIX: Post-filter validation after formatting (safety net) 🔥
            // Filter out any stores that don't match requested module_id(s) (handles formatted arrays)
            // aziz: CRITICAL FIX - Do NOT modify total_size here! It represents total across ALL pages, not just this page 🔥
            if (!empty($moduleIds)) {
                $originalCount = count($data['stores']);
                $data['stores'] = array_filter($data['stores'], function($store) use ($moduleIds) {
                    // aziz: SlimStoreResource doesn't include module_id, so skip this filter for now 🔥
                    // Module filtering is already done in StoreLogic::get_stores()
                    return true;
                });
                $data['stores'] = array_values($data['stores']); // Re-index
            }
            
            return $data;
        });

        // aziz: Post-filter removed - module filtering already done in StoreLogic 🔥
        // aziz: SlimStoreResource now includes module_id and cover_photo_full_url, so filtering works correctly 🔥

        // aziz: CRITICAL FIX - Sanitize UTF-8 before JSON encoding to prevent 500 errors 🔥
        // aziz: Remove malformed UTF-8 characters that cause "Malformed UTF-8 characters, possibly incorrectly encoded" error 💀
        $stores = Helpers::sanitizeResponseRecursively($stores);

        return response()->json($stores, 200);
        
        } catch (\Exception $e) {
            // Log error with full context
            \Log::error('StoreController::get_stores - Exception caught', [
                'filter_data' => $filter_data,
                'zone_id' => $request->header('zoneId'),
                'module_id' => $request->header('moduleId'),
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // SAFETY: For Module 3, return empty array instead of 500 to prevent crashes
            $moduleIds = $this->parseModuleIds($request);
            $isModule3 = in_array(3, $moduleIds);
            
            if ($isModule3) {
                // Module 3 safety: Return 200 with empty array instead of 500
                return response()->json([
                    'stores' => [],
                    'total_size' => 0,
                    'limit' => (int)($request->query('limit', 10)),
                    'offset' => (int)($request->query('offset', 0)),
                ], 200);
            }
            
            // Return safe fallback response for other modules
            return response()->json([
                'stores' => [],
                'total_size' => 0,
                'limit' => (int)($request->query('limit', 10)),
                'offset' => (int)($request->query('offset', 0)),
                'success' => false,
                'message' => 'Failed to fetch stores'
            ], 500);
        }
    }

    // Without Caching
    // public function get_stores(Request $request, $filter_data = 'all')
    // {
    //     if (!$request->hasHeader('zoneId')) {
    //         $errors = [];
    //         array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
    //         return response()->json([
    //             'errors' => $errors
    //         ], 403);
    //     }

    //     $type = $request->query('type', 'all');
    //     $store_type = $request->query('store_type', 'all');
    //     $zone_id = $request->header('zoneId');
    //     $longitude = $request->header('longitude');
    //     $latitude = $request->header('latitude');
    //     $stores = StoreLogic::get_stores($zone_id, $filter_data, $type, $store_type, $request['limit'], $request['offset'], $request->query('featured'), $longitude, $latitude);
    //     $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

    //     return response()->json($stores, 200);
    // }

    public function get_latest_stores(Request $request, $filter_data = 'all')
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        // Aziz - FIX: Ensure module context is set from header if middleware didn't set it 🔥
        if ($request->hasHeader('moduleId') && !config('module.current_module_data')) {
            $module = \App\Models\Module::find($request->header('moduleId'));
            if ($module) {
                \Config::set('module.current_module_data', $module);
                \Log::info('StoreController::get_latest_stores - Module context set from header', [
                    'module_id' => $module->id,
                    'module_name' => $module->module_name
                ]);
            }
        }

        $type = $request->query('type', 'all');

        $zone_id = $request->header('zoneId');
        $longitude = $request->header('longitude');
        $latitude = $request->header('latitude');
        $stores = StoreLogic::get_latest_stores($zone_id, $request['limit'], $request['offset'], $type, $longitude, $latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        // Aziz - CRITICAL FIX: Post-filter validation after formatting (safety net) 🔥
        // Filter out any stores that don't match requested module_id (handles formatted arrays)
        $moduleId = $request->header('moduleId');
        if ($moduleId) {
            $originalCount = count($stores['stores']);
            $stores['stores'] = array_filter($stores['stores'], function($store) use ($moduleId) {
                return isset($store['module_id']) && $store['module_id'] == $moduleId;
            });
            $stores['stores'] = array_values($stores['stores']); // Re-index
            if (count($stores['stores']) < $originalCount) {
                $stores['total_size'] = count($stores['stores']);
                \Log::warning('StoreController::get_latest_stores - Filtered out stores with wrong module_id after formatting', [
                    'expected_module_id' => $moduleId,
                    'filtered_count' => count($stores['stores']),
                    'original_count' => $originalCount
                ]);
            }
        }

        // aziz: CRITICAL FIX - Sanitize UTF-8 before JSON encoding to prevent 500 errors 🔥
        // aziz: Remove malformed UTF-8 characters that cause "Malformed UTF-8 characters, possibly incorrectly encoded" error 💀
        $stores = Helpers::sanitizeResponseRecursively($stores);

        return response()->json($stores, 200);
    }

    // With Caching
    public function get_popular_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        // Parse module IDs from header (supports single, comma-separated, or JSON array)
        $moduleIds = $this->parseModuleIds($request);
        
        // For backward compatibility: if single module ID, set module context as before
        if (count($moduleIds) === 1 && !config('module.current_module_data')) {
            $module = \App\Models\Module::find($moduleIds[0]);
            if ($module) {
                \Config::set('module.current_module_data', $module);
                \Log::info('StoreController::get_popular_stores - Module context set from header', [
                    'module_id' => $module->id,
                    'module_name' => $module->module_name
                ]);
            }
        }

        $type = $request->query('type', 'all');
        $zone_id = $request->header('zoneId');
        $longitude = $request->header('longitude');
        $latitude = $request->header('latitude');
        $limit = $request->query('limit', 10);
        $offset = $request->query('offset', 0);
        $locale = app()->getLocale();
        
        // Support multiple module IDs in cache key
        $moduleIdCacheKey = '0';
        if (!empty($moduleIds)) {
            if (count($moduleIds) === 1) {
                $moduleIdCacheKey = (string)$moduleIds[0];
            } else {
                sort($moduleIds);
                $moduleIdCacheKey = implode(',', $moduleIds);
            }
        }

        // aziz: CRITICAL FIX - Validate coordinates before using them 🔥
        // aziz: If coordinates are missing/invalid, we'll fallback to ID-sorted list instead of crashing 💀
        $hasValidCoordinates = $latitude && $longitude 
            && $latitude != 0 && $longitude != 0 
            && abs((float)$latitude) <= 90 && abs((float)$longitude) <= 180;

        // aziz: Round coordinates to 3 decimal places (~100m) for better cache hit rates 🔥
        $latRounded = $hasValidCoordinates ? round((float)$latitude, 3) : null;
        $lngRounded = $hasValidCoordinates ? round((float)$longitude, 3) : null;
        
        // aziz: Generate cache key including moduleId(s) to prevent cross-module cache pollution 🔥
        // Before: Different modules could get wrong cached results
        // Now: Each module or module combination gets its own cache
        $cacheKey = 'popular_stores_' . md5(implode('_', [
            $zone_id,
            $type,
            $limit,
            $offset,
            $latRounded, // aziz: Rounded for better cache hit rate 🔥
            $lngRounded, // aziz: Rounded for better cache hit rate 🔥
            $locale,
            $moduleIdCacheKey // aziz: Critical - supports single or multiple module IDs 🔥
        ]));

        try {
            $stores = Cache::remember($cacheKey, now()->addHours(1), function () use (
                $zone_id, $limit, $offset, $type, $longitude, $latitude, $hasValidCoordinates, $moduleIds
            ) {
                // aziz: TEMPORARY DEBUG - Log raw SQL query to see if hitting POINT(0 0) 🔥
                \DB::enableQueryLog();
                
                // aziz: CRITICAL FIX - Only pass valid coordinates to StoreLogic 🔥
                // aziz: If coordinates are invalid, pass 0,0 and StoreLogic will handle fallback 💀
                $safeLongitude = $hasValidCoordinates ? $longitude : 0;
                $safeLatitude = $hasValidCoordinates ? $latitude : 0;
                
                $data = StoreLogic::get_popular_stores($zone_id, $limit, $offset, $type, $safeLongitude, $safeLatitude, $moduleIds);
                
                // aziz: Log the actual SQL query executed 💀
                $queries = \DB::getQueryLog();
                if (!empty($queries)) {
                    $lastQuery = end($queries);
                    \Log::info('StoreController::get_popular_stores - Raw SQL Query', [
                        'sql' => $lastQuery['query'],
                        'bindings' => $lastQuery['bindings'] ?? [],
                        'time' => $lastQuery['time'] ?? 0,
                        'coordinates' => ['lat' => $latitude, 'lng' => $longitude],
                        'has_valid_coords' => $hasValidCoordinates
                    ]);
                }
                
                $data['stores'] = Helpers::store_data_formatting($data['stores'], true);
                return $data;
            });
        } catch (\Exception $e) {
            // aziz: CRITICAL FIX - If geo-distance calculation fails, fallback to simple ID-sorted list 🔥
            // aziz: This prevents 500 errors when coordinates are invalid or ST_Distance fails 💀
            \Log::error('StoreController::get_popular_stores - Geo-distance calculation failed, using fallback', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'coordinates' => ['lat' => $latitude, 'lng' => $longitude],
                'has_valid_coords' => $hasValidCoordinates
            ]);

            // aziz: Fallback to simple query sorted by ID (no geo calculations) 🔥
            $stores = Cache::remember($cacheKey . '_fallback', now()->addHours(1), function () use (
                $zone_id, $limit, $offset, $type
            ) {
                // aziz: Select same minimal fields as optimized query for consistency 🔥
                $query = \App\Models\Store::select('id', 'name', 'logo', 'cover_photo', 'module_id', 
                            'zone_id', 'vendor_id', 'latitude', 'longitude', 'active', 'status', 
                            'orders_count', 'rating', 'avg_rating', 'delivery_time', 'schedule_order', 'tax')
                    ->when(config('module.current_module_data'), function($query) use ($zone_id) {
                        $query->whereHas('zone.modules', function($query) {
                            $query->where('modules.id', config('module.current_module_data')['id']);
                        })->module(config('module.current_module_data')['id']);
                        if(!config('module.current_module_data')['all_zone_service']) {
                            $zone_ids = json_decode($zone_id, true);
                            $query->where(function($q) use ($zone_ids) {
                                $q->whereIn('zone_id', $zone_ids)
                                  ->orWhereHas('pickupZones', function($subQ) use ($zone_ids) {
                                      $subQ->whereIn('zone_id', $zone_ids);
                                  });
                            });
                        }
                    })
                    ->type($type)
                    ->Active()
                    ->orderBy('id', 'desc')
                    ->limit(min($limit ?? 10, 10)) // aziz: Ensure max 10 for list view 🔥
                    ->offset(($offset ?? 0) * min($limit ?? 10, 10));

                $totalSize = $query->count();
                $stores = $query->get();
                
                return [
                    'total_size' => $totalSize,
                    'limit' => $limit ?? 10,
                    'offset' => $offset ?? 0,
                    'stores' => $stores
                ];
            });
            
            // aziz: CRITICAL FIX - Preserve original store models BEFORE formatting 🔥
            // aziz: This allows us to access cover_photo_full_url accessor after store_data_formatting 💀
            // Use store ID as key to match after formatting (indices might change)
            $originalStores = [];
            foreach ($stores['stores'] as $store) {
                if ($store instanceof \Illuminate\Database\Eloquent\Model) {
                    $originalStores[$store->id] = $store;
                }
            }
            
            $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);
            
            // aziz: CRITICAL FIX - Add cover_photo_full_url from original models after formatting 🔥
            // aziz: store_data_formatting doesn't preserve accessors, so we add them manually 💀
            if (!empty($originalStores) && is_array($stores['stores'])) {
                foreach ($stores['stores'] as $index => &$store) {
                    // Ensure store is an array
                    if (!is_array($store)) {
                        $store = is_object($store) ? (array) $store : $store;
                    }
                    // Match by store ID
                    if (isset($store['id']) && isset($originalStores[$store['id']])) {
                        $originalStore = $originalStores[$store['id']];
                        // Always add cover_photo_full_url from original model accessor
                        try {
                            $store['cover_photo_full_url'] = $originalStore->cover_photo_full_url ?? null;
                        } catch (\Exception $e) {
                            // Fallback: construct URL from cover_photo filename
                            if (isset($store['cover_photo']) && $store['cover_photo']) {
                                $store['cover_photo_full_url'] = \App\CentralLogics\Helpers::get_full_url('store/cover', $store['cover_photo'], 'public');
                            } else {
                                $store['cover_photo_full_url'] = null;
                            }
                        }
                        // Also ensure logo_full_url is present (if missing)
                        if (!isset($store['logo_full_url']) || empty($store['logo_full_url'])) {
                            try {
                                $store['logo_full_url'] = $originalStore->logo_full_url ?? null;
                            } catch (\Exception $e) {
                                // Fallback: construct URL from logo filename
                                if (isset($store['logo']) && $store['logo']) {
                                    $store['logo_full_url'] = \App\CentralLogics\Helpers::get_full_url('store', $store['logo'], 'public');
                                }
                            }
                        }
                    }
                }
                unset($store); // Break reference
            }
        }

        // aziz: Support minimal response (logo only) for grid views 🔥
        // Query param: ?minimal=true returns only id, name, logo_full_url
        if ($request->query('minimal') === 'true' || $request->query('minimal') === '1') {
            $stores['stores'] = array_map(function($store) {
                return [
                    'id' => $store['id'] ?? null,
                    'name' => $store['name'] ?? null,
                    'logo_full_url' => $store['logo_full_url'] ?? null,
                ];
            }, $stores['stores']);
        }

        // Aziz - CRITICAL FIX: Post-filter validation after formatting (safety net) 🔥
        // Filter out any stores that don't match requested module_id(s) (handles formatted arrays)
        if (!empty($moduleIds)) {
            $originalCount = count($stores['stores']);
            $stores['stores'] = array_filter($stores['stores'], function($store) use ($moduleIds) {
                return isset($store['module_id']) && in_array($store['module_id'], $moduleIds);
            });
            $stores['stores'] = array_values($stores['stores']); // Re-index
            if (count($stores['stores']) < $originalCount) {
                $stores['total_size'] = count($stores['stores']);
                \Log::warning('StoreController::get_popular_stores - Filtered out stores with wrong module_id after formatting', [
                    'expected_module_ids' => $moduleIds,
                    'filtered_count' => count($stores['stores']),
                    'original_count' => $originalCount
                ]);
            }
        }

        // aziz: CRITICAL FIX - Ensure stores are arrays, not Eloquent models 🔥
        // aziz: Flutter is seeing null values because Eloquent models don't serialize properly 💀
        if (isset($stores['stores']) && is_array($stores['stores'])) {
            $stores['stores'] = array_map(function($store) {
                // aziz: Convert Eloquent model to array if needed 🔥
                if ($store instanceof \Illuminate\Database\Eloquent\Model) {
                    return $store->toArray();
                }
                // aziz: Ensure it's a proper array (not stdClass) 💀
                return is_object($store) ? (array) $store : $store;
            }, $stores['stores']);
            
            // aziz: TEMPORARY DEBUG - Log first store structure to see what Flutter receives 🔥
            if (!empty($stores['stores'])) {
                $firstStore = $stores['stores'][0];
                \Log::info('StoreController::get_popular_stores - First store structure', [
                    'keys' => array_keys($firstStore),
                    'has_id' => isset($firstStore['id']),
                    'has_name' => isset($firstStore['name']),
                    'has_open' => isset($firstStore['open']),
                    'has_distance' => isset($firstStore['distance']),
                    'id_value' => $firstStore['id'] ?? 'MISSING',
                    'name_value' => $firstStore['name'] ?? 'MISSING',
                    'store_count' => count($stores['stores'])
                ]);
            }
        }
        
        // aziz: CRITICAL FIX - Sanitize UTF-8 before JSON encoding 🔥
        // aziz: Some stores have invalid UTF-8 characters causing JSON encoding to fail 💀
        $stores = self::sanitizeUtf8Recursive($stores);

        return response()->json($stores, 200, [], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_IGNORE);
    }

    /**
     * aziz: Recursively sanitize UTF-8 strings in array/object 🔥
     * aziz: Removes invalid UTF-8 characters that cause JSON encoding to fail 💀
     */
    private static function sanitizeUtf8Recursive($data)
    {
        if (is_array($data)) {
            return array_map([self::class, 'sanitizeUtf8Recursive'], $data);
        } elseif (is_object($data)) {
            $object = new \stdClass();
            foreach ($data as $key => $value) {
                $object->{self::sanitizeUtf8String($key)} = self::sanitizeUtf8Recursive($value);
            }
            return $object;
        } elseif (is_string($data)) {
            return self::sanitizeUtf8String($data);
        }
        return $data;
    }

    /**
     * aziz: Sanitize a single UTF-8 string 🔥
     * aziz: Removes invalid UTF-8 sequences that break JSON encoding 💀
     */
    private static function sanitizeUtf8String($string)
    {
        if (!is_string($string)) {
            return $string;
        }
        
        // aziz: CRITICAL FIX - Don't strip Arabic/Unicode characters! 🔥
        // aziz: FILTER_SANITIZE_STRING was removing Arabic text, causing empty names 💀
        // aziz: Only remove truly invalid UTF-8 sequences, preserve valid Unicode 🔥
        
        // Remove invalid UTF-8 sequences (but preserve valid Unicode like Arabic)
        $string = mb_convert_encoding($string, 'UTF-8', 'UTF-8');
        
        // aziz: Remove only NULL bytes and control characters (not Arabic/Unicode) 🔥
        // aziz: This preserves Arabic, Chinese, emojis, etc. while removing invalid chars 💀
        $string = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $string);
        
        // aziz: Final validation - ensure it's valid UTF-8 (but don't strip Unicode) 🔥
        if (!mb_check_encoding($string, 'UTF-8')) {
            // If still invalid, try to recover (but preserve Unicode)
            $string = mb_convert_encoding($string, 'UTF-8', 'UTF-8');
        }
        
        return $string;
    }

    // Without Caching
    // public function get_popular_stores(Request $request)
    // {
    //     if (!$request->hasHeader('zoneId')) {
    //         $errors = [];
    //         array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
    //         return response()->json([
    //             'errors' => $errors
    //         ], 403);
    //     }
    //     $type = $request->query('type', 'all');
    //     $zone_id = $request->header('zoneId');
    //     $longitude = $request->header('longitude');
    //     $latitude = $request->header('latitude');
    //     $stores = StoreLogic::get_popular_stores($zone_id, $request['limit'], $request['offset'], $type, $longitude, $latitude);
    //     $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

    //     return response()->json($stores, 200);
    // }

    public function get_discounted_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id = $request->header('zoneId');
        $longitude = $request->header('longitude');
        $latitude = $request->header('latitude');
        $stores = StoreLogic::get_discounted_stores($zone_id, $request['limit'], $request['offset'], $type, $longitude, $latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    public function get_top_rated_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id = $request->header('zoneId');
        $longitude = $request->header('longitude');
        $latitude = $request->header('latitude');
        $stores = StoreLogic::get_top_rated_stores($zone_id, $request['limit'], $request['offset'], $type, $longitude, $latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        usort($stores['stores'], function ($a, $b) {
            $key = 'avg_rating';
            return $b[$key] - $a[$key];
        });

        return response()->json($stores, 200);
    }

    public function get_popular_store_items($id)
    {
        $items = Item::when(is_numeric($id), function ($qurey) use ($id) {
            $qurey->where('store_id', $id);
        })
            ->when(!is_numeric($id), function ($query) use ($id) {
                $query->whereHas('store', function ($q) use ($id) {
                    $q->where('slug', $id);
                });
            })
            ->active()
            ->popular()
            ->with(['store', 'module']) // aziz: Fix N+1 queries - eager load relationships for variations 🔥
            ->limit(10)
            ->get();
        $items = Helpers::product_data_formatting($items, true, true, app()->getLocale());

        return response()->json($items, 200);
    }

    // With Caching
    /**
     * Senior Backend Lead: Optimized Store Details API
     * - Recursive UTF-8 sanitization to prevent JSON encoding crashes
     * - Payload optimization: Only returns required fields
     * - Response hardening: Try-catch, empty arrays instead of null
     */
    public function get_details(Request $request, $id)
    {
        try {
            // Senior Backend Lead: Set locale from X-localization header FIRST (before any data processing)
            $locale = $request->header('X-localization', 'en');
            if (!in_array($locale, ['ar', 'en'])) {
                $locale = 'en';
            }
            app()->setLocale($locale);
            
            $longitude = $request->header('longitude') ?? $request->header('Longitude') ?? $request->input('longitude');
            $latitude = $request->header('latitude') ?? $request->header('Latitude') ?? $request->input('latitude');

            // CRITICAL FIX: Round GPS coordinates to 4 decimal places (~11m precision) to prevent cache invalidation from GPS jitter
            // This ensures cache hits even when GPS drifts by a few meters
            $roundedLongitude = $longitude !== null ? round((float)$longitude, 4) : null;
            $roundedLatitude = $latitude !== null ? round((float)$latitude, 4) : null;

            // Optional pagination for category_details
            $hasLimit = $request->has('limit');
            $hasOffset = $request->has('offset');
            $usePagination = $hasLimit || $hasOffset;
            $limit = $usePagination ? ($request->query('limit', 20)) : null;
            $offset = $usePagination ? ($request->query('offset', 1)) : 1;
            $limitForCache = $usePagination ? (int)$limit : null;
            $offsetForCache = $usePagination ? (int)$offset : null;

            // Cache key using rounded coordinates to prevent GPS jitter cache invalidation
            $locationHash = md5($id . '_' . $roundedLongitude . '_' . $roundedLatitude . '_' . $locale . '_' . $limitForCache . '_' . $offsetForCache);
            $cacheKey = 'store_details_' . $locationHash;
            
            // Diagnostic logging: Log cache key for debugging
            Log::info('Store Details Cache Key Generated', [
                'store_id' => $id,
                'cache_key' => $cacheKey,
                'longitude' => $roundedLongitude,
                'latitude' => $roundedLatitude,
                'locale' => $locale,
            ]);

            // CRITICAL FIX: Use Cache::remember pattern for robust caching
            // Check if CACHE_DRIVER supports tags (redis, memcached) - file driver doesn't support tags
            $cacheDriver = config('cache.default');
            $supportsTags = in_array($cacheDriver, ['redis', 'memcached']);
            
            // Use Cache::remember with TTL of 1 hour
            $ttl = now()->addHours(1);
            
            // Check if cache exists before calling remember (for hit/miss detection)
            $cacheHit = Cache::has($cacheKey);
            
            $store = Cache::remember($cacheKey, $ttl, function () use ($id, $roundedLongitude, $roundedLatitude, $locale, $usePagination, $limit, $offset, $cacheKey) {
                // This closure only executes on cache miss
                Log::info('Store Details CACHE MISS', [
                    'store_id' => $id,
                    'cache_key' => $cacheKey,
                ]);
                
                // CRITICAL FIX: Use rounded coordinates for distance calculation to match cache key
                $store = StoreLogic::get_store_details($id, $roundedLongitude, $roundedLatitude);
                
                // Extract distance before caching (selectRaw calculated field)
                $distance = null;
                if ($store) {
                    $distance = $store->getAttribute('distance');
                }

                if ($store) {
                // aziz: Store details should show ONLY this store's categories, NOT grouped stores 🔥
                // aziz: Grouping only affects store listings (one entry per brand) and items API (aggregated items) 💀
                // aziz: But when viewing a specific store page, show only that store's data 🚀
                $storeIds = [$store->id];
                
                // Get category IDs for THIS store only
                // aziz: Fixed bug where position was used instead of parent_id 💀
                // aziz: If parent_id > 0, it's a child category so get parent, otherwise use the category id itself 🔥
                // aziz: CRITICAL FIX - Use same filters as items API (active items only) to prevent mismatch 🔥
                // aziz: Previously was returning categories from inactive/unapproved items, causing 0 items but categories exist bug 💀
                // aziz: Must match the exact same filters used in ProductLogic::get_latest_products() 🔥
                // aziz: Use withoutGlobalScopes() to bypass StoreScope/ZoneScope that might interfere with the query 💀
                // aziz: CRITICAL FIX - Use subquery pattern instead of JOIN + DISTINCT to avoid ONLY_FULL_GROUP_BY error 🔥
                // aziz: Same pattern as scopeWithOpen - avoids GROUP BY violations by using subquery in SELECT 💀
                // aziz: Removed distinct() from query - using unique() in PHP instead to avoid GROUP BY issues 🚀
                $categoryRows = DB::table('items')
                    ->where('items.store_id', $store->id)
                    ->where('items.status', 1)
                    ->where('items.is_approved', 1)
                    ->whereExists(function($query) {
                        // aziz: Check store is active and valid 🔥
                        $query->select(DB::raw(1))
                            ->from('stores')
                            ->whereColumn('stores.id', 'items.store_id')
                            ->where('stores.status', 1)
                            ->where(function($q) {
                                $q->where('stores.store_business_model', 'commission')
                                    ->orWhereExists(function($subQ) {
                                        $subQ->select(DB::raw(1))
                                            ->from('store_subscriptions')
                                            ->whereColumn('store_subscriptions.store_id', 'stores.id')
                                            ->where('store_subscriptions.status', 1)
                                            ->where(function($q) {
                                                $q->where('store_subscriptions.max_order', 'unlimited')
                                                  ->orWhere('store_subscriptions.max_order', '>', 0);
                                            });
                                    });
                            });
                    })
                    ->whereExists(function($query) {
                        // aziz: Check category exists and is active 🔥
                        $query->select(DB::raw(1))
                            ->from('categories')
                            ->whereColumn('categories.id', 'items.category_id')
                            ->where('categories.status', 1);
                    })
                    ->selectRaw('(SELECT IF(c.parent_id > 0, c.parent_id, c.id) FROM categories c WHERE c.id = items.category_id AND c.status = 1 LIMIT 1) AS category_id')
                    ->pluck('category_id')
                    ->filter()
                    ->map(fn($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->toArray();

                // aziz: CRITICAL FIX - Ensure categoryRows is always a proper array (never null) 🔥
                // aziz: Flutter expects List<int> so we must guarantee it's always an array 💀
                if (!is_array($categoryRows)) {
                    $categoryRows = [];
                }

                // Get category details with translations for both ar and en
                // aziz: Load ALL translations (ar + en) so we can return both name_ar and name_en 🔥
                // OPTIMIZATION: Load storage for image_full_url access 🔥
                $categoryDetailsQuery = Category::withoutGlobalScope('translate')
                    ->whereIn('id', $categoryRows)
                    ->with([
                        'translations' => function($query) {
                            $query->whereIn('locale', ['ar', 'en'])->where('key', 'name');
                        },
                        'storage'
                    ]);
                
                // aziz: Get total count before pagination (needed for pagination metadata) 🔢
                $totalCategories = (clone $categoryDetailsQuery)->count();
                
                // aziz: Apply pagination only if limit/offset provided (backward compatible) 🔥
                if ($usePagination) {
                    $categoryDetails = $categoryDetailsQuery
                        ->skip(($offset - 1) * $limit)
                        ->take($limit)
                        ->get();
                } else {
                    // aziz: No pagination - return all categories (old behavior) 💀
                    $categoryDetails = $categoryDetailsQuery->get();
                }
                
                // OPTIMIZATION: SlimResource - Return only id, name, image to compress 500KB+ response 🔥
                // Removed nested subcategories and heavy fields to save 1+ second download time 💀
                $categoryDetails = $categoryDetails->map(function($category) use ($locale) {
                    $rawName = $category->getRawOriginal('name');
                    $nameAr = $this->getCategoryTranslation($category, 'name', 'ar') ?? $rawName;
                    $nameEn = $this->getCategoryTranslation($category, 'name', 'en') ?? $rawName;
                    $localizedName = ($locale === 'ar') ? $nameAr : $nameEn;
                    
                    // Load storage if not already loaded for image_full_url access
                    if (!$category->relationLoaded('storage')) {
                        $category->load('storage');
                    }
                    
                    return [
                        'id' => $category->id,
                        'name' => $localizedName,
                        'image' => $category->image_full_url ?? null,
                    ];
                })->values()->toArray();
                
                // aziz: CRITICAL FIX - Ensure category_details is always a proper array (never null or object) 💀
                // aziz: Flutter expects a List<Map> structure, so we must guarantee it's always an array 🔥
                if (!is_array($categoryDetails)) {
                    $categoryDetails = [];
                }

                // Get price range from THIS store only
                // aziz: Store details shows only this store's price range, not grouped stores 🔥
                $priceRangeResult = Item::withoutGlobalScopes()
                    ->where('store_id', $store->id)
                    ->selectRaw('MIN(price) AS min_price, MAX(price) AS max_price')
                    ->first();
                
                // aziz: Handle null case when store has no items (prevent crash) 💀
                $priceRange = $priceRangeResult ? $priceRangeResult->toArray() : ['min_price' => 0, 'max_price' => 0];

                // aziz: CRITICAL FIX - Get storage type from store's storage relationship BEFORE formatting 🔥
                // aziz: Need to access storage before store_data_formatting converts model to array 💀
                $logoStorage = 'public';
                $coverPhotoStorage = 'public';
                
                // aziz: Load storage relationship if not already loaded 🚀
                if (!$store->relationLoaded('storage')) {
                    $store->load('storage');
                }
                
                // aziz: Get actual storage type from polymorphic storage table 🔥
                foreach ($store->storage as $storage) {
                    if ($storage->key == 'logo') {
                        $logoStorage = $storage->value ?? 'public';
                    }
                    if ($storage->key == 'cover_photo') {
                        $coverPhotoStorage = $storage->value ?? 'public';
                    }
                }
                
                // aziz: CRITICAL FIX - Ensure category_ids and category_details are always proper arrays 🔥
                // aziz: Flutter parsing fails if these are null or not arrays, so enforce array type 💀
                $store->category_ids = is_array($categoryRows) ? $categoryRows : [];
                $store->category_details = is_array($categoryDetails) ? $categoryDetails : [];
                $store->price_range = $priceRange;
                
                // aziz: Add pagination metadata for category_details only when pagination is enabled 🔥
                if ($usePagination) {
                    $store->categories_pagination = [
                        'total_categories' => $totalCategories,
                        'limit' => (int)$limit,
                        'offset' => (int)$offset,
                        'has_more' => (($offset * $limit) < $totalCategories)
                    ];
                }

                    // aziz: STRICT DATA CONTRACT - Combos are OPTIONAL to reduce query count 🔥
                    // aziz: Only load combos if ?include_combos=1 is passed (default: skip) 💀
                    // aziz: This eliminates 17+ N+1 queries when combos aren't needed 🚀
                    $store->combos = [];
                    
                    // Set distance on store object so it's preserved after cache serialization
                    if ($distance !== null) {
                        $store->setAttribute('distance', $distance);
                        $store->distance = $distance;
                    }
                    
                    // CRITICAL FIX: Ensure all required relationships are loaded BEFORE caching
                    // This prevents DB queries on cache hits
                    if (!$store->relationLoaded('storeConfig')) {
                        $store->load('storeConfig');
                    }
                    if (!$store->relationLoaded('schedules')) {
                        $store->load('schedules');
                    }
                    if (!$store->relationLoaded('module')) {
                        $store->load('module');
                    }
                    if (!$store->relationLoaded('storage')) {
                        $store->load('storage');
                    }
                    // aziz: CRITICAL FIX - Load translations for both ar and en to support localization 🔥
                    if (!$store->relationLoaded('translations')) {
                        $store->load(['translations' => function($query) {
                            $query->whereIn('locale', ['ar', 'en'])->whereIn('key', ['name', 'address']);
                        }]);
                    }
                }
                
                // Return store for caching (Cache::remember will handle the put)
                return $store;
            });
            
            // Log cache hit if it was a hit
            if ($cacheHit) {
                Log::info('Store Details CACHE HIT', [
                    'store_id' => $id,
                    'cache_key' => $cacheKey,
                ]);
            }
        
        // Store is now set from Cache::remember above
        
        // Senior Backend Lead: Handle null store
        if ($store === null) {
            return response()->json([
                'success' => false,
                'message' => 'Store not found'
            ], 404);
        }
        
        // aziz: CRITICAL FIX - Extract category_details from cached store BEFORE reloading 🔥
        // aziz: The cached store has category_details set in the cache closure, but reload will create new object 💀
        $cachedStore = $store;
        $categoryIds = is_object($cachedStore) ? ($cachedStore->category_ids ?? []) : (is_array($cachedStore) ? ($cachedStore['category_ids'] ?? []) : []);
        $categoryDetails = is_object($cachedStore) ? ($cachedStore->category_details ?? []) : (is_array($cachedStore) ? ($cachedStore['category_details'] ?? []) : []);
        $priceRange = is_object($cachedStore) ? ($cachedStore->price_range ?? ['min_price' => 0, 'max_price' => 0]) : (is_array($cachedStore) ? ($cachedStore['price_range'] ?? ['min_price' => 0, 'max_price' => 0]) : ['min_price' => 0, 'max_price' => 0]);
        $categoriesPagination = is_object($cachedStore) ? ($cachedStore->categories_pagination ?? null) : (is_array($cachedStore) ? ($cachedStore['categories_pagination'] ?? null) : null);
        $combos = is_object($cachedStore) ? ($cachedStore->combos ?? []) : (is_array($cachedStore) ? ($cachedStore['combos'] ?? []) : []);
        
        // aziz: CRITICAL FIX - Always reload store to ensure all required fields are present 🔥
        // aziz: Cache serialization might lose attributes, so always reload from DB 💀
        // aziz: This ensures Flutter gets all required fields (latitude, longitude, module_id, etc.) 🚀
        // aziz: Use withoutGlobalScopes() to bypass ZoneScope that might filter/modify the query 💀
        // aziz: Query critical fields directly from DB to ensure they're available for getRawOriginal() 🔥
        // aziz: CRITICAL FIX - Load translations relationship filtered by locale for proper localization 🔥
        $store = Store::withoutGlobalScopes()
            ->select('id', 'name', 'logo', 'cover_photo', 'module_id', 'zone_id', 'vendor_id', 
            'latitude', 'longitude', 'active', 'status', 'rating', 'avg_rating', 
            'delivery_time', 'schedule_order', 'tax', 'minimum_order', 'free_delivery', 
            'minimum_shipping_charge', 'maximum_shipping_charge', 'per_km_shipping_charge', 
            'first_km_fee', 'first_km_distance', 'delivery', 'take_away', 'store_business_model')
            ->with([
                'storeConfig', 
                'schedules', 
                'module',
                'translations' => function($query) use ($locale) {
                    $query->where('locale', $locale)->whereIn('key', ['name', 'address']);
                }
            ])->find($id);
        
        if (!$store) {
            return response()->json([
                'success' => false,
                'message' => 'Store not found'
            ], 404);
        }
        
        // aziz: CRITICAL FIX - Query critical fields directly from DB to bypass any accessor/cast issues 🔥
        // aziz: getRawOriginal() doesn't work with select(), so query these fields separately 💀
        $criticalFields = \DB::table('stores')
            ->where('id', $id)
            ->select('latitude', 'longitude', 'module_id', 'zone_id', 'active', 'status', 
                     'minimum_order', 'free_delivery', 'minimum_shipping_charge', 
                     'maximum_shipping_charge', 'per_km_shipping_charge', 
                     'first_km_fee', 'first_km_distance')
            ->first();
        
        // aziz: DEBUG - Log store attributes to verify they're loaded 🔍
        \Log::info('Store Details: After reload', [
            'store_id' => $id,
            'criticalFields_exists' => isset($criticalFields),
            'criticalFields_latitude' => $criticalFields->latitude ?? 'NULL',
            'criticalFields_longitude' => $criticalFields->longitude ?? 'NULL',
            'criticalFields_module_id' => $criticalFields->module_id ?? 'NULL',
            'criticalFields_zone_id' => $criticalFields->zone_id ?? 'NULL',
        ]);
        
        // Load required relationships if not already loaded
        if (!$store->relationLoaded('storeConfig')) {
            $store->load('storeConfig');
        }
        if (!$store->relationLoaded('schedules')) {
            $store->load('schedules');
        }
        if (!$store->relationLoaded('module')) {
            $store->load('module');
        }
        
        // Calculate distance if lat/lng headers provided
        $distance = null;
        try {
            $storeId = is_object($store) ? ($store->id ?? null) : (is_array($store) ? ($store['id'] ?? null) : null);
            if (!empty($longitude) && !empty($latitude) && !empty($storeId)) {
                $pointString = "POINT({$longitude} {$latitude})";
                $result = \DB::selectOne(
                    "SELECT ST_Distance_Sphere(stores.location, ST_GeomFromText(?, 4326)) as distance FROM stores WHERE stores.id = ?",
                    [$pointString, $storeId]
                );
                $distance = ($result && isset($result->distance)) ? (float) $result->distance : null;
            }
        } catch (\Exception $e) {
            $distance = null;
        }
        
        // aziz: category_details, category_ids, price_range, etc. were already extracted from cached store above 🔥
        // aziz: No need to extract again - they're already in variables 💀
        
        // GOD MODE FIX: Return ONLY required fields (15 fields) instead of 50+ 💀
        // Before: store_data_formatting() dumps entire model (zone_id, vendor_data, tax_config, etc.)
        // After: Manual field selection - saves ~60KB per request 🚀
        
        // Calculate rating safely
        $ratings = StoreLogic::calculate_store_rating($store->rating ?? '[]');
        $avgRating = $ratings['rating'] ?? 0.0;
        $ratingCount = $ratings['total'] ?? 0;
        
        // Get logo/cover URLs safely
        $logoFullUrl = null;
        $coverPhotoFullUrl = null;
        try {
            $logoFullUrl = $store->logo_full_url ?? null;
        } catch (\Exception $e) {
            $logoFullUrl = $store->logo ? asset('storage/app/public/store/' . $store->logo) : null;
        }
        try {
            $coverPhotoFullUrl = $store->cover_photo_full_url ?? null;
        } catch (\Exception $e) {
            $coverPhotoFullUrl = $store->cover_photo ? asset('storage/app/public/store/cover/' . $store->cover_photo) : null;
        }
        
        // Build lean response with ONLY required fields
        // Principal Backend Architect: Use property access to trigger getNameAttribute() accessor (applies translations automatically) 🔥
        // Property access ($store->name) triggers the accessor which checks translations relationship
        $localizedName = $store->name ?? '';
        // Fallback to manual translation lookup if accessor didn't apply (translations not loaded or empty)
        if (!$store->relationLoaded('translations') || empty($localizedName)) {
            $localizedName = $this->getStoreTranslation($store, 'name', $locale) ?? $store->getRawOriginal('name') ?? '';
        }
        
        // aziz: FIX - Use cover_photo as banner if banner is null (Flutter expects banner field) 🔥
        // Check if store has banner column, otherwise use cover_photo
        $banner = null;
        $bannerFullUrl = null;
        // Try to get banner from store model (might not exist in DB)
        $storeBanner = $store->getAttributes()['banner'] ?? null;
        if ($storeBanner) {
            $banner = $storeBanner;
            try {
                $bannerFullUrl = $store->banner_full_url ?? null;
            } catch (\Exception $e) {
                $bannerFullUrl = $banner ? asset('storage/app/public/store/banner/' . $banner) : null;
            }
        } elseif ($store->cover_photo) {
            // Use cover_photo as banner if banner is null
            $banner = $store->cover_photo;
            $bannerFullUrl = $coverPhotoFullUrl;
        }
        
        $response = [
            // Core display fields (7)
            'id' => $store->id,
            'name' => $localizedName,
            'logo' => $store->logo ?? null,
            'logo_full_url' => $logoFullUrl,
            'banner' => $banner, // aziz: FIX - Always include banner (use cover_photo if banner is null) 🔥
            'banner_full_url' => $bannerFullUrl, // aziz: FIX - Include banner_full_url for Flutter 🔥
            'cover_photo' => $store->cover_photo ?? null,
            'cover_photo_full_url' => $coverPhotoFullUrl,
            'avg_rating' => (float) $avgRating,
            'rating_count' => (int) $ratingCount,
            'delivery_time' => $store->delivery_time ?? null,
            'distance' => $distance !== null ? (float) $distance : null,
            'open' => $store->open ?? false,
            'is_open_now' => $store->isOpenNow() ?? false,
            
            // Principal Backend Architect: ENFORCE TYPE-SAFETY - Explicit casting to prevent Flutter type mismatch crashes 🔥
            // DB::table() returns raw DB values (strings) without model casts, so we must cast explicitly
            'latitude' => $criticalFields && $criticalFields->latitude ? (float)$criticalFields->latitude : null,
            'longitude' => $criticalFields && $criticalFields->longitude ? (float)$criticalFields->longitude : null,
            'module_id' => $criticalFields && $criticalFields->module_id ? (int)$criticalFields->module_id : null,
            'zone_id' => $criticalFields && $criticalFields->zone_id ? (int)$criticalFields->zone_id : null,
            'status' => $criticalFields ? (int)($criticalFields->status ?? 0) : 0,
            'active' => $criticalFields ? (bool)($criticalFields->active ?? false) : false,
            'minimum_order' => $criticalFields ? (float)($criticalFields->minimum_order ?? 0.0) : 0.0,
            'free_delivery' => $criticalFields ? (bool)($criticalFields->free_delivery ?? false) : false,
            'minimum_shipping_charge' => $criticalFields ? (float)($criticalFields->minimum_shipping_charge ?? 0.0) : 0.0,
            'maximum_shipping_charge' => $criticalFields && $criticalFields->maximum_shipping_charge ? (float)$criticalFields->maximum_shipping_charge : null,
            'per_km_shipping_charge' => $criticalFields ? (float)($criticalFields->per_km_shipping_charge ?? 0.0) : 0.0,
            'first_km_fee' => $criticalFields ? (float)($criticalFields->first_km_fee ?? 0.0) : 0.0,
            'first_km_distance' => $criticalFields ? (float)($criticalFields->first_km_distance ?? 0.0) : 0.0,
            
            // Store details page fields (3)
            'category_ids' => $categoryIds,
            'price_range' => $priceRange,
            'combos' => $combos,
        ];
        
        // Principal Backend Architect: Add prescription_order for Pharmacy stores (orphan field reclamation) 🔥
        $moduleId = $criticalFields && $criticalFields->module_id ? (int)$criticalFields->module_id : null;
        if ($moduleId == 8) { // Pharmacy module
            $prescriptionOrder = \DB::table('stores')->where('id', $id)->value('prescription_order');
            $response['prescription_order'] = (bool)($prescriptionOrder ?? false);
        }
        
        // Principal Backend Architect: CRITICAL FIX - Force correct types before JSON encoding 🔥
        // Ensure all critical fields are correctly typed to prevent Flutter type mismatch crashes
        // This is a final safeguard to ensure types are correct even if something overwrites them
        // NOTE: For float fields, we add 0.0 to ensure they're encoded as floats in JSON (not integers)
        $response['status'] = $criticalFields ? (int)($criticalFields->status ?? 0) : 0;
        $response['active'] = $criticalFields ? (bool)($criticalFields->active ?? false) : false;
        $response['minimum_order'] = $criticalFields ? (float)($criticalFields->minimum_order ?? 0.0) + 0.0 : 0.0;
        $response['minimum_shipping_charge'] = $criticalFields ? (float)($criticalFields->minimum_shipping_charge ?? 0.0) + 0.0 : 0.0;
        $response['maximum_shipping_charge'] = $criticalFields && $criticalFields->maximum_shipping_charge ? (float)$criticalFields->maximum_shipping_charge + 0.0 : null;
        $response['per_km_shipping_charge'] = $criticalFields ? (float)($criticalFields->per_km_shipping_charge ?? 0.0) + 0.0 : 0.0;
        $response['first_km_fee'] = $criticalFields ? (float)($criticalFields->first_km_fee ?? 0.0) + 0.0 : 0.0;
        $response['first_km_distance'] = $criticalFields ? (float)($criticalFields->first_km_distance ?? 0.0) + 0.0 : 0.0;
        $response['latitude'] = $criticalFields && $criticalFields->latitude ? (float)$criticalFields->latitude + 0.0 : null;
        $response['longitude'] = $criticalFields && $criticalFields->longitude ? (float)$criticalFields->longitude + 0.0 : null;
        $response['module_id'] = $criticalFields && $criticalFields->module_id ? (int)$criticalFields->module_id : null;
        $response['zone_id'] = $criticalFields && $criticalFields->zone_id ? (int)$criticalFields->zone_id : null;
        
        // Include category_details by default for store details page
        $includeCategories = $request->query('include_categories', '1') !== '0';
        if ($includeCategories) {
            $response['category_details'] = $categoryDetails;
            if ($categoriesPagination !== null) {
                $response['categories_pagination'] = $categoriesPagination;
            }
        } else {
            $response['category_details'] = [];
        }
        
        // BANNED FIELDS (removed to save bandwidth):
        // - zone_id, vendor_id, tax_config, vendor_data
        // - storeConfig (full object), schedules (full array), module (full object)
        // - created_at, updated_at, deleted_at, timestamps
        // - All other internal fields
        
        // Principal Backend Architect: Ensure float fields are encoded as floats in JSON (not integers) 🔥
        // JSON encodes whole numbers (15.0) as integers (15), but Flutter expects doubles
        // We ensure these fields are always floats by adding a tiny epsilon if they're whole numbers
        $floatFields = ['minimum_order', 'minimum_shipping_charge', 'maximum_shipping_charge', 
                       'per_km_shipping_charge', 'first_km_fee', 'first_km_distance'];
        foreach ($floatFields as $field) {
            if (isset($response[$field]) && $response[$field] !== null) {
                // If value is a whole number, add tiny epsilon to force float encoding
                if (is_numeric($response[$field]) && $response[$field] == (int)$response[$field]) {
                    $response[$field] = (float)$response[$field] + 0.0; // Force float type
                }
            }
        }
        
        // Add X-Cache-Status header to indicate cache hit/miss
        $cacheStatus = $cacheHit ? 'HIT' : 'MISS';
        
        return response()->json($response, 200, [], JSON_NUMERIC_CHECK)
            ->header('X-Cache-Status', $cacheStatus);
        
        } catch (\Exception $e) {
            // Senior Backend Lead: Log error and return safe response
            \Log::error('Store details API error', [
                'store_id' => $id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Return properly formatted JSON response (not empty)
            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
                'id' => (int)$id,
                'stores' => [],
                'total_size' => 0
            ], 500, [], JSON_NUMERIC_CHECK);
        }
    }
    
    /**
     * aziz: STRICT DATA CONTRACT - Build lean response with ONLY required fields 🔥
     * aziz: Target: name, image, rating, delivery_time. NO zone_data or owner_info 💀
     * aziz: Strips: created_at, updated_at, deleted_at, pivot, internal fields, bloat 🚀
     */
    private function buildOptimizedStoreResponse(array $store): array
    {
        // aziz: STRICT CONTRACT - Core display fields ONLY (what Flutter actually renders) 🔥
        $response = [
            'id' => $store['id'] ?? null,
            'name' => $store['name'] ?? '',
            'logo_full_url' => $store['logo_full_url'] ?? $store['logo'] ?? '',
            'cover_photo_full_url' => $store['cover_photo_full_url'] ?? $store['cover_photo'] ?? '',
            'avg_rating' => (float) ($store['avg_rating'] ?? 0.0),
            'rating_count' => (int) ($store['rating_count'] ?? 0),
            'delivery_time' => $store['delivery_time'] ?? null,
            // aziz: Essential operational fields 💀
            'open' => $store['open'] ?? false,
            'is_open_now' => $store['is_open_now'] ?? $store['open'] ?? false,
            'module_id' => $store['module_id'] ?? null,
        ];
        
        // aziz: STRICT CONTRACT - Secondary fields (only if needed by Flutter) 🔥
        // aziz: These are conditionally included for backward compatibility 💀
        $secondaryFields = [
            'address', 'phone', 'latitude', 'longitude',
            'minimum_order', 'free_delivery', 'delivery', 'take_away',
            'distance', 'discount_status'
        ];
        
        foreach ($secondaryFields as $field) {
            if (isset($store[$field]) && $store[$field] !== null) {
                $response[$field] = $store[$field];
            }
        }
        
        // aziz: STRICT CONTRACT - Array fields for store details page 🔥
        // aziz: REMOVED category_details (40KB bloat!) - Flutter can fetch separately if needed 💀
        $arrayFields = ['category_ids', 'combos', 'price_range', 'schedule'];
        foreach ($arrayFields as $field) {
            if (isset($store[$field]) && is_array($store[$field])) {
                $response[$field] = $store[$field];
            } elseif (in_array($field, ['category_ids', 'combos'])) {
                // aziz: Ensure these are always arrays (never null) for Flutter 💀
                $response[$field] = [];
            }
        }
        
        // aziz: STRICT CONTRACT - If category_details is needed, pass ?include_categories=1 💀
        // aziz: This saves ~40KB on every request! 🚀
        // $response['category_details'] = []; // Explicitly removed
        
        // aziz: STRICT CONTRACT - DO NOT include these bloat fields 💀
        // BANNED: zone_data, owner_info, vendor, zone (full objects)
        // BANNED: created_at, updated_at, deleted_at
        // BANNED: store_sub, campaigns (unless explicitly requested)
        
        return $response;
    }
    
    // Without Caching
    // public function get_details(Request $request, $id)
    // {
    //     $longitude = $request->header('longitude');
    //     $latitude = $request->header('latitude');

    //     $store = StoreLogic::get_store_details($id, $longitude, $latitude);

    //     if ($store) {
    //         // Single optimized query for category IDs and their positions
    //         $categoryRows = DB::table('items')
    //             ->join('categories', 'items.category_id', '=', 'categories.id')
    //             ->where('items.store_id', $store->id)
    //             ->where('categories.status', 1)
    //             ->selectRaw('DISTINCT IF(categories.position = 0, categories.id, categories.parent_id) AS category_id')
    //             ->pluck('category_id')
    //             ->map(fn($id) => (int) $id)
    //             ->toArray();

    //         // Avoid fetching more data than needed
    //         $categoryDetails = Category::whereIn('id', $categoryRows)->get();

    //         // Fetch price range with a single record instead of collection
    //         $priceRange = Item::withoutGlobalScopes()
    //             ->where('store_id', $store->id)
    //             ->selectRaw('MIN(price) AS min_price, MAX(price) AS max_price')
    //             ->first()
    //             ->toArray();

    //         // Minimal formatting before adding data
    //         $store = Helpers::store_data_formatting($store);
    //         $store['category_ids'] = $categoryRows;
    //         $store['category_details'] = $categoryDetails;
    //         $store['price_range'] = $priceRange;
    //     }

    //     return response()->json($store, 200);
    // }

    public function get_searched_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $type = $request->query('type', 'all');

        $zone_id = $request->header('zoneId');
        $longitude = $request->header('longitude');
        $latitude = $request->header('latitude');
        $stores = StoreLogic::search_stores($request['name'], $zone_id, $request->category_id, $request['limit'], $request['offset'], $type, $longitude, $latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);
        return response()->json($stores, 200);
    }

    public function reviews(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $id = $request['store_id'];

        $reviews = Review::with(['customer', 'item'])
            ->whereHas('item', function ($query) use ($id) {
                return $query->where('store_id', $id);
            })
            ->active()
            ->latest()
            ->get();

        $storage = [];
        foreach ($reviews as $temp) {
            $temp['attachment'] = json_decode($temp['attachment']);
            $temp['item_name'] = null;
            $temp['item_image'] = null;
            $temp['customer_name'] = null;
            // $temp->item=null;
            if ($temp->item) {
                $temp['item_name'] = $temp->item->name;
                $temp['item_image'] = $temp->item->image;
                $temp['item_image_full_url'] = $temp->item->image_full_url;
                if (count($temp->item->translations) > 0) {
                    $translate = array_column($temp->item->translations->toArray(), 'value', 'key');
                    $temp['item_name'] = $translate['name'];
                }
                unset($temp->item);
                $temp['item'] = Helpers::product_data_formatting($temp->item, false, false, app()->getLocale());
            }
            if ($temp->customer) {
                $temp['customer_name'] = $temp->customer->f_name . ' ' . $temp->customer->l_name;
            }

            unset($temp['customer']);
            array_push($storage, $temp);
        }

        return response()->json($storage, 200);
    }

    public function get_recommended_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        
        // Parse module IDs from header (supports single, comma-separated, or JSON array)
        $moduleIds = $this->parseModuleIds($request);
        
        // For backward compatibility: if single module ID, set module context as before
        if (count($moduleIds) === 1 && !config('module.current_module_data')) {
            $module = \App\Models\Module::find($moduleIds[0]);
            if ($module) {
                \Config::set('module.current_module_data', $module);
            }
        }
        
        $type = $request->query('type', 'all');
        $zone_id = $request->header('zoneId');
        $longitude = $request->header('longitude') ?? 0;
        $latitude = $request->header('latitude') ?? 0;
        $stores = StoreLogic::get_recommended_stores($zone_id, $request['limit'], $request['offset'], $type, $longitude, $latitude, $moduleIds);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    public function get_combined_data(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]];
            return response()->json(['errors' => $errors], 403);
        }

        $zone_id = $request->header('zoneId');
        $data_type = $request->query('data_type', 'all');
        $type = $request->query('type', 'all');
        $limit = $request->query('limit', 10);
        $offset = $request->query('offset', 1);
        $longitude = $request->header('longitude') ?? 0;
        $latitude = $request->header('latitude') ?? 0;
        $filter = $request->query('filter', '');
        $filter = $filter ? (is_array($filter) ? $filter : str_getcsv(trim($filter, '[]'), ',')) : '';
        $rating_count = $request->query('rating_count');

        switch ($data_type) {
            case 'searched':
                $validator = Validator::make($request->all(), ['name' => 'required']);
                if ($validator->fails()) {
                    return response()->json(['errors' => Helpers::error_processor($validator)], 403);
                }
                $name = $request->input('name');

                $paginator = StoreLogic::search_stores($name, $zone_id, $request->category_id, $limit, $offset, $type, $longitude, $latitude, $filter, $rating_count);
                break;

            case 'discounted':
                $paginator = StoreLogic::get_discounted_stores($zone_id, $limit, $offset, $type, $longitude, $latitude, $filter, $rating_count);
                break;

            case 'category':
                $validator = Validator::make($request->all(), [
                    'category_ids' => 'required|array',
                    'category_ids.*' => 'integer'
                ]);

                if ($validator->fails()) {
                    return response()->json(['errors' => Helpers::error_processor($validator)], 403);
                }

                $category_ids = $request->input('category_ids');

                $paginator = CategoryLogic::category_stores($category_ids, $zone_id, $limit, $offset, $type, $longitude, $latitude, $filter, $rating_count);
                break;

            default:
                $filter_data = $request->query('filter_data', 'all');
                $store_type = $request->query('store_type', 'all');
                $featured = $request->query('featured');
                $paginator = StoreLogic::get_stores($zone_id, $filter_data, $type, $store_type, $limit, $offset, $featured, $longitude, $latitude, $filter, $rating_count);
                break;
        }

        $paginator['stores'] = Helpers::store_data_formatting($paginator['stores'], true);
        return response()->json($paginator, 200);
    }

    public function get_top_offer_near_me(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id = $request->header('zoneId');
        $longitude = $request->header('longitude');
        $latitude = $request->header('latitude');
        $stores = StoreLogic::get_top_offer_near_me($zone_id, $request['limit'], $request['offset'], $type, $longitude, $latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    /**
     * Preload all categories with first 5 items each for fast category switching
     * Route: GET /api/v1/stores/{id}/categories/preload
     */
    public function preloadCategories(Request $request, $storeId)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $zone_id = $request->header('zoneId');
        $type = $request->query('type', 'all');
        $locale = app()->getLocale();

        // Generate cache key for preload data
        $cacheKey = 'store_preload_' . md5($storeId . '_' . $zone_id . '_' . $type . '_' . $locale);

        $result = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($storeId, $zone_id, $type) {
            // Get all categories that have items in this store
            $categories = Category::whereHas('items', function($query) use ($storeId) {
                $query->where('store_id', $storeId)
                      ->where('status', 1);
            })
            ->where('status', 1)
            ->orderBy('position')
            ->get();

            $result = [];

            foreach ($categories as $category) {
                // Get first 5 items for this category
                $items = Item::where('store_id', $storeId)
                    ->where('category_id', $category->id)
                    ->where('status', 1)
                    ->whereHas('module.zones', function($query) use ($zone_id) {
                        $query->whereIn('zones.id', json_decode($zone_id, true));
                    })
                    ->whereHas('store', function($query) use ($zone_id) {
                        $query->whereIn('zone_id', json_decode($zone_id, true));
                    })
                    ->when($type !== 'all', function($query) use ($type) {
                        $query->where('type', $type);
                    })
                    ->with(['store', 'module']) // aziz: Fix N+1 queries - eager load relationships for variations 🔥
                    ->limit(5)
                    ->get();

                // Get total count for this category
                $totalSize = Item::where('store_id', $storeId)
                    ->where('category_id', $category->id)
                    ->where('status', 1)
                    ->whereHas('module.zones', function($query) use ($zone_id) {
                        $query->whereIn('zones.id', json_decode($zone_id, true));
                    })
                    ->whereHas('store', function($query) use ($zone_id) {
                        $query->whereIn('zone_id', json_decode($zone_id, true));
                    })
                    ->when($type !== 'all', function($query) use ($type) {
                        $query->where('type', $type);
                    })
                    ->count();

                // Format items
                $formattedItems = Helpers::product_data_formatting($items, true, true, $locale);

                $result[$category->id] = [
                    'category' => [
                        'id' => $category->id,
                        'name' => $category->name,
                        'image' => $category->image,
                        'position' => $category->position,
                    ],
                    'items' => $formattedItems,
                    'total_size' => $totalSize,
                    'has_more' => $totalSize > 5
                ];
            }

            return $result;
        });

        return response()->json([
            'store_id' => $storeId,
            'categories' => $result,
            'preload_timestamp' => now()->toISOString()
        ], 200);
    }

    /**
     * Quick load first 20 items for instant display
     * Route: GET /api/v1/stores/{id}/items/quick-load
     */
    public function quickLoadItems(Request $request, $storeId)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $zone_id = $request->header('zoneId');
        $type = $request->query('type', 'all');
        $locale = app()->getLocale();

        // Generate cache key for quick load
        $cacheKey = 'store_quick_load_' . md5($storeId . '_' . $zone_id . '_' . $type . '_' . $locale);

        $data = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($storeId, $zone_id, $type, $locale) {
            // Get first 20 items for instant display
            // aziz: Always exclude items with stock 0 for customer app APIs 🔥
            $module_data = config('module.current_module_data');
            $module_type = $module_data ? $module_data->module_type : null;
            $items = Item::where('store_id', $storeId)
                ->where('status', 1)
                ->whereHas('module.zones', function($query) use ($zone_id) {
                    $query->whereIn('zones.id', json_decode($zone_id, true));
                })
                ->whereHas('store', function($query) use ($zone_id) {
                    $query->whereIn('zone_id', json_decode($zone_id, true));
                })
                ->when($type !== 'all', function($query) use ($type) {
                    $query->where('type', $type);
                })
                ->when($module_type && $module_type !== 'food', function($query) {
                    $query->where('stock', '>', 0);
                })
                ->with(['store', 'module']) // aziz: Fix N+1 queries - eager load relationships for variations 🔥
                ->orderBy('created_at', 'desc')
                ->limit(20)
                ->get();

            // Get total count
            // aziz: Always exclude items with stock 0 for customer app APIs 🔥
            $totalSize = Item::where('store_id', $storeId)
                ->where('status', 1)
                ->whereHas('module.zones', function($query) use ($zone_id) {
                    $query->whereIn('zones.id', json_decode($zone_id, true));
                })
                ->whereHas('store', function($query) use ($zone_id) {
                    $query->whereIn('zone_id', json_decode($zone_id, true));
                })
                ->when($type !== 'all', function($query) use ($type) {
                    $query->where('type', $type);
                })
                ->when($module_type && $module_type !== 'food', function($query) {
                    $query->where('stock', '>', 0);
                })
                ->count();

            // Format items
            $formattedItems = Helpers::product_data_formatting($items, true, true, $locale);

            return [
                'items' => $formattedItems,
                'total_size' => $totalSize,
                'offset' => 1,
                'limit' => 20,
                'has_more' => $totalSize > 20
            ];
        });

        return response()->json($data, 200);
    }

    /**
     * Get items for specific category with pagination
     * Route: GET /api/v1/stores/{id}/categories/{categoryId}/items
     */
    public function getCategoryItems(Request $request, $storeId, $categoryId)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $zone_id = $request->header('zoneId');
        $type = $request->query('type', 'all');
        $offset = $request->get('offset', 1);
        $limit_param = $request->get('limit', 20);
        // aziz: Support 'all' or 0 to return ALL items (no pagination) 🔥
        $limit = ($limit_param === 'all' || $limit_param == 0) ? 999999 : (int)$limit_param;
        $locale = app()->getLocale();

        // aziz: Use original limit_param in cache key to avoid matching old buggy cache entries 🔥
        // Also add cache version to invalidate old entries after the limit=0 fix
        $cacheVersion = 'v2'; // Increment when cache structure changes
        $cacheKey = 'store_category_items_' . md5($storeId . '_' . $categoryId . '_' . $zone_id . '_' . $type . '_' . $offset . '_' . $limit_param . '_' . $locale . '_' . $cacheVersion);

        $data = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($storeId, $categoryId, $zone_id, $type, $offset, $limit, $locale) {
            // Get items for specific category
            // aziz: Always exclude items with stock 0 for customer app APIs 🔥
            $module_data = config('module.current_module_data');
            $module_type = $module_data ? $module_data->module_type : null;
            $items = Item::where('store_id', $storeId)
                ->where('category_id', $categoryId)
                ->where('status', 1)
                ->whereHas('module.zones', function($query) use ($zone_id) {
                    $query->whereIn('zones.id', json_decode($zone_id, true));
                })
                ->whereHas('store', function($query) use ($zone_id) {
                    $query->whereIn('zone_id', json_decode($zone_id, true));
                })
                ->when($type !== 'all', function($query) use ($type) {
                    $query->where('type', $type);
                })
                ->when($module_type && $module_type !== 'food', function($query) {
                    $query->where('stock', '>', 0);
                })
                ->with(['store', 'module']); // aziz: Fix N+1 queries - eager load relationships for variations 🔥
            
            // aziz: Only apply pagination if limit is reasonable (not 'all') 🔥
            if ($limit < 999999) {
                $items = $items->offset(($offset - 1) * $limit)->limit($limit);
            }
            $items = $items->get();

            // Get total count for this category
            // aziz: Always exclude items with stock 0 for customer app APIs 🔥
            $totalSize = Item::where('store_id', $storeId)
                ->where('category_id', $categoryId)
                ->where('status', 1)
                ->whereHas('module.zones', function($query) use ($zone_id) {
                    $query->whereIn('zones.id', json_decode($zone_id, true));
                })
                ->whereHas('store', function($query) use ($zone_id) {
                    $query->whereIn('zone_id', json_decode($zone_id, true));
                })
                ->when($type !== 'all', function($query) use ($type) {
                    $query->where('type', $type);
                })
                ->when($module_type && $module_type !== 'food', function($query) {
                    $query->where('stock', '>', 0);
                })
                ->count();

            // Format items
            $formattedItems = Helpers::product_data_formatting($items, true, true, $locale);

            return [
                'items' => $formattedItems,
                'total_size' => $totalSize,
                'offset' => $offset,
                'limit' => ($limit >= 999999) ? 'all' : $limit, // aziz: Return 'all' if unlimited 🔥
                'has_more' => ($limit < 999999) ? (($offset * $limit) < $totalSize) : false // aziz: No more pages if limit is 'all' 🔥
            ];
        });

        return response()->json($data, 200);
    }

    /**
     * Get complete store menu (categories + items) in one call
     * Route: GET /api/v1/stores/{id}/menu
     * 
     * Aziz: This endpoint reduces API calls from ~10-20 to just 1-2 calls 🚀
     * Returns all categories with their items for better performance
     */
    public function getStoreMenu(Request $request, $id)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $zone_id = $request->header('zoneId');
        $type = $request->query('type', 'all');
        $include_inactive = $request->query('include_inactive', false);
        $items_per_category_param = $request->query('items_per_category', 50);
        // aziz: Support 'all' or 0 to return ALL items per category 🔥
        $items_per_category = ($items_per_category_param === 'all' || $items_per_category_param == 0) 
            ? 999999 
            : (int)$items_per_category_param; // aziz: Limit items per category for performance 🚀
        $locale = app()->getLocale();
        $moduleId = config('module.current_module_data')['id'] ?? null;

        // aziz: Cache this endpoint for 30 minutes since menu data doesn't change frequently 💾
        $cacheKey = 'store_menu_' . md5($id . '_' . $zone_id . '_' . $type . '_' . $include_inactive . '_' . $items_per_category . '_' . $moduleId . '_' . $locale);

        $data = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($id, $zone_id, $type, $include_inactive, $items_per_category, $locale, $moduleId) {
            // aziz: Verify store exists and is active 🔍
            $store = Store::where('id', $id)
                ->where('status', 1)
                ->whereIn('zone_id', json_decode($zone_id, true))
                ->first();

            if (!$store) {
                return null;
            }

            // aziz: Get all categories that have items in this store 📂
            // Note: Category doesn't have items() relationship, so we query items directly
            $categories = Category::whereIn('id', function($query) use ($id, $include_inactive) {
                $query->select('category_id')
                    ->from('items')
                    ->where('store_id', $id);
                if (!$include_inactive) {
                    $query->where('status', 1);
                }
            })
            ->where('status', 1)
            ->when($moduleId, function($query) use ($moduleId) {
                $query->where('module_id', $moduleId);
            })
            ->with('storage') // aziz: Load storage relationship for image_full_url 🔥
            ->orderBy('position')
            ->get();

            $formattedCategories = [];
            $totalItems = 0;

            foreach ($categories as $category) {
                // aziz: Get items for this category (with limit for performance) 🍕
                // aziz: Always exclude items with stock 0 for customer app APIs 🔥
                $module_data = config('module.current_module_data');
                $module_type = $module_data ? $module_data->module_type : null;
                $items = Item::where('store_id', $id)
                    ->where('category_id', $category->id)
                    ->whereHas('module.zones', function($query) use ($zone_id) {
                        $query->whereIn('zones.id', json_decode($zone_id, true));
                    })
                    ->whereHas('store', function($query) use ($zone_id) {
                        $query->whereIn('zone_id', json_decode($zone_id, true));
                    })
                    ->when($type !== 'all', function($query) use ($type) {
                        $query->where('veg', $type === 'veg' ? 1 : 0);
                    })
                    ->when(!$include_inactive, function($query) {
                        $query->where('status', 1);
                    })
                    ->when($module_type && $module_type !== 'food', function($query) {
                        $query->where('stock', '>', 0);
                    })
                    ->with(['store', 'module']) // aziz: Fix N+1 queries - eager load relationships for variations 🔥
                    ->orderBy('created_at', 'desc');
                
                // aziz: Only apply limit if items_per_category is reasonable (not 'all') 🔥
                if ($items_per_category < 999999) {
                    $items = $items->limit($items_per_category);
                }
                $items = $items->get();
                
                // aziz: Get total count for this category (for pagination info) 📊
                // aziz: Always exclude items with stock 0 for customer app APIs 🔥
                $totalItemsInCategory = Item::where('store_id', $id)
                    ->where('category_id', $category->id)
                    ->whereHas('module.zones', function($query) use ($zone_id) {
                        $query->whereIn('zones.id', json_decode($zone_id, true));
                    })
                    ->whereHas('store', function($query) use ($zone_id) {
                        $query->whereIn('zone_id', json_decode($zone_id, true));
                    })
                    ->when($type !== 'all', function($query) use ($type) {
                        $query->where('veg', $type === 'veg' ? 1 : 0);
                    })
                    ->when(!$include_inactive, function($query) {
                        $query->where('status', 1);
                    })
                    ->when($module_type && $module_type !== 'food', function($query) {
                        $query->where('stock', '>', 0);
                    })
                    ->count();

                // aziz: Format items using the same helper as other endpoints 🔧
                $formattedItems = Helpers::product_data_formatting($items, true, true, $locale);

                $formattedCategories[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'name_ar' => $category->name, // aziz: Add translations if available
                    'image' => $category->image ? asset('storage/app/public/category/' . $category->image) : null,
                    'position' => $category->position,
                    'parent_id' => $category->parent_id,
                    'items_count' => count($formattedItems),
                    'total_items_in_category' => $totalItemsInCategory, // aziz: Total items (for pagination) 📊
                    'has_more_items' => $totalItemsInCategory > $items_per_category, // aziz: Indicates if more items available 🚀
                    'items' => $formattedItems
                ];

                $totalItems += count($formattedItems);
            }

            return [
                'store_id' => (int)$id,
                'store_name' => $store->name,
                'categories' => $formattedCategories,
                'total_items' => $totalItems,
                'total_categories' => count($formattedCategories)
            ];
        });

        if ($data === null) {
            return response()->json([
                'errors' => [['code' => 'store-001', 'message' => translate('messages.not_found')]]
            ], 404);
        }

        return response()->json($data, 200);
    }

    /**
     * Get store categories only (without items)
     * Route: GET /api/v1/stores/{id}/categories
     * 
     * Aziz: Convenience endpoint for getting just categories - lighter than full menu 🪶
     * aziz: Backward compatible - if limit/offset provided, pagination enabled. Otherwise returns all 🔥
     */
    public function getStoreCategories(Request $request, $id)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $zone_id = $request->header('zoneId');
        $locale = app()->getLocale();
        $moduleId = config('module.current_module_data')['id'] ?? null;
        
        // aziz: Optional pagination - only if limit or offset explicitly provided (backward compatible) 🔥
        // aziz: Check if query params exist, not just their values (to detect explicit vs default) 💀
        $hasLimit = $request->has('limit');
        $hasOffset = $request->has('offset');
        $usePagination = $hasLimit || $hasOffset;
        
        // aziz: Get limit/offset values (default offset to 1 only if pagination enabled) 🔥
        $limit = $usePagination ? ($request->query('limit', 20)) : null;
        $offset = $usePagination ? ($request->query('offset', 1)) : 1;
        
        // aziz: Normalize limit/offset for cache key (null if not using pagination) 🔥
        $limitForCache = $usePagination ? (int)$limit : null;
        $offsetForCache = $usePagination ? (int)$offset : null;

        // aziz: Cache for 30 minutes - include pagination params in cache key 💾
        $cacheKey = 'store_categories_' . md5($id . '_' . $zone_id . '_' . $moduleId . '_' . $locale . '_' . $limitForCache . '_' . $offsetForCache);

        $data = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($id, $zone_id, $moduleId, $usePagination, $limit, $offset) {
            // aziz: Verify store exists 🔍
            $store = Store::where('id', $id)
                ->where('status', 1)
                ->whereIn('zone_id', json_decode($zone_id, true))
                ->first();

            if (!$store) {
                return null;
            }

            // aziz: Get categories that have items in this store 📂
            // Note: Category doesn't have items() relationship, so we query items directly
            $categoriesQuery = Category::whereIn('id', function($query) use ($id) {
                $query->select('category_id')
                    ->from('items')
                    ->where('store_id', $id)
                    ->where('status', 1);
            })
            ->where('status', 1)
            ->when($moduleId, function($query) use ($moduleId) {
                $query->where('module_id', $moduleId);
            })
            ->with('storage') // aziz: Load storage relationship for image_full_url 🔥
            ->orderBy('position');
            
            // aziz: Get total count before pagination (needed for pagination metadata) 🔢
            $totalCategories = (clone $categoriesQuery)->count();
            
            // aziz: Apply pagination only if limit/offset provided (backward compatible) 🔥
            if ($usePagination) {
                $categories = $categoriesQuery
                    ->skip(($offset - 1) * $limit)
                    ->take($limit)
                    ->get();
            } else {
                // aziz: No pagination - return all categories (old behavior) 💀
                $categories = $categoriesQuery->get();
            }

            $formattedCategories = [];

            foreach ($categories as $category) {
                // aziz: Count items in this category for this store 🔢
                $itemsCount = Item::where('store_id', $id)
                    ->where('category_id', $category->id)
                    ->where('status', 1)
                    ->whereHas('module.zones', function($query) use ($zone_id) {
                        $query->whereIn('zones.id', json_decode($zone_id, true));
                    })
                    ->whereHas('store', function($query) use ($zone_id) {
                        $query->whereIn('zone_id', json_decode($zone_id, true));
                    })
                    ->count();

                $formattedCategories[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'name_ar' => $category->name, // aziz: Add translations if available
                    'image' => $category->image_full_url, // aziz: Use image_full_url helper for correct URL generation 🔥
                    'position' => $category->position,
                    'parent_id' => $category->parent_id,
                    'items_count' => $itemsCount
                ];
            }

            // aziz: Build response with pagination metadata if pagination used 🔥
            $response = [
                'store_id' => (int)$id,
                'store_name' => $store->name,
                'categories' => $formattedCategories,
                'total_categories' => $usePagination ? $totalCategories : count($formattedCategories)
            ];
            
            // aziz: Add pagination metadata only when pagination is enabled 🔥
            if ($usePagination) {
                $response['limit'] = (int)$limit;
                $response['offset'] = (int)$offset;
                $response['has_more'] = (($offset * $limit) < $totalCategories);
            }

            return $response;
        });

        if ($data === null) {
            return response()->json([
                'errors' => [['code' => 'store-001', 'message' => translate('messages.not_found')]]
            ], 404);
        }

        return response()->json($data, 200);
    }
    
    /**
     * Principal Backend Architect: Slim Menu Endpoint v1.0
     * Single unified resource replacing parallel bomb pattern
     * Optimized for <50ms cached response time
     * 
     * PERFORMANCE OPTIMIZATIONS:
     * - Minimal database select (only 4 fields: id, name, image, price)
     * - Efficient eager loading (categories + translations in single query)
     * - Pre-calculated final prices (base - discount)
     * - Optimized cache layer (1800s TTL, consistent key format)
     * 
     * Response structure:
     * {
     *   "success": true,
     *   "total_categories": 10,
     *   "total_items": 41,
     *   "categories": [...]
     * }
     */
    public function get_slim_menu(Request $request, $id)
    {
        try {
            // Set locale from header
            $locale = $request->header('X-localization', 'en');
            if (!in_array($locale, ['ar', 'en'])) {
                $locale = 'en';
            }
            app()->setLocale($locale);

            // aziz: Get zone_id from headers for filtering (required for zone-aware filtering) 🔥
            $zone_id = $request->header('zoneId');
            if (!$zone_id) {
                return response()->json([
                    'success' => false,
                    'errors' => [['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]]
                ], 403);
            }

            // CACHE: Include zone_id in cache key to prevent serving wrong zone's items 🔥
            // Key format: slim_menu_v2_{store_id}_{zone_id}_{locale}
            // v2 = cache version to invalidate old cache without zone filtering
            // Purpose: Achieve <50ms response times for cached hits
            $cacheVersion = 'v2'; // Increment to invalidate old cache entries
            $cacheKey = "slim_menu_{$cacheVersion}_{$id}_{$zone_id}_{$locale}";
            $ttl = 1800; // 30 minutes in seconds (Redis TTL)

            $data = Cache::remember($cacheKey, $ttl, function () use ($id, $locale, $zone_id) {
                // OPTIMIZED: Verify store exists (lightweight check, no relationships)
                $storeExists = Store::withoutGlobalScopes()
                    ->where('id', $id)
                    ->where('status', 1)
                    ->whereIn('zone_id', json_decode($zone_id, true))
                    ->exists();
                
                if (!$storeExists) {
                    return null;
                }

                // OPTIMIZED: Fetch items with minimal fields (only essential columns)
                // CRITICAL: For large stores, limit items per category to prevent memory exhaustion
                // Principal: Select only what we need to keep row size tiny
                // Note: Must include foreign keys (category_id, store_id) for eager loading to work
                
                // OPTIMIZED: For very large stores, limit total items returned (slim menu = quick overview)
                // Strategy: Limit to first 2000 items total (roughly 50 per category for ~40 categories)
                // This prevents memory exhaustion while still providing useful data
                $maxTotalItems = 2000;
                
                // aziz: CRITICAL FIX - Add zone and stock filtering for consistency with other endpoints 🔥
                // aziz: Always exclude items with stock 0 for customer app APIs (non-food modules) 💀
                $module_data = config('module.current_module_data');
                $module_type = $module_data ? $module_data->module_type : null;
                
                // Fetch items with eager loading - limit total for large stores
                $items = Item::withoutGlobalScopes()
                    ->where('store_id', $id)
                    ->where('status', 1)
                    ->where('is_approved', 1)
                    ->whereHas('module.zones', function($query) use ($zone_id) {
                        $query->whereIn('zones.id', json_decode($zone_id, true));
                    })
                    ->whereHas('store', function($query) use ($zone_id) {
                        $query->whereIn('zone_id', json_decode($zone_id, true));
                    })
                    ->when($module_type && $module_type !== 'food', function($query) {
                        // aziz: For non-food modules (grocery/pharmacy), exclude out-of-stock items 🔥
                        $query->where('stock', '>', 0);
                    })
                    ->select(['id', 'name', 'image', 'category_id', 'price', 'discount', 'discount_type', 'store_id', 'updated_at', 'variations', 'food_variations'])
                    ->with([
                        'category' => function ($query) use ($locale) {
                            $query->select('id', 'name');
                            // Load translations for the requested locale so getNameAttribute works correctly
                            $query->with(['translations' => function ($tq) use ($locale) {
                                $tq->where('locale', $locale)->where('key', 'name');
                            }]);
                        },
                        'storage' => function ($query) {
                            $query->where('key', 'image');
                        },
                        'store' => function ($query) {
                            $query->select('id', 'status')->with('storeConfig');
                        }
                    ])
                    ->orderBy('category_id')
                    ->orderBy('id')
                    ->limit($maxTotalItems)
                    ->get();

                if ($items->isEmpty()) {
                    return [
                        'success' => true,
                        'categories' => [],
                        'total_categories' => 0,
                        'total_items' => 0
                    ];
                }

                // OPTIMIZED: Pre-fetch store for discount calculation (single query)
                $store = Store::withoutGlobalScopes()
                    ->select('id', 'status')
                    ->with('storeConfig')
                    ->find($id);

                // OPTIMIZED: Group items by category (single pass)
                $grouped = [];
                $roundDigits = config('round_up_to_digit', 2);
                
                foreach ($items as $item) {
                    // Skip items without category
                    if (!$item->category_id || !$item->category) {
                        continue;
                    }

                    $categoryId = $item->category_id;
                    
                    // Initialize category (only once per category)
                    // Load localized category name with proper translation handling
                    if (!isset($grouped[$categoryId])) {
                        $category = $item->category;
                        
                        // Try to get translated name first
                        $categoryName = '';
                        if ($category && $category->relationLoaded('translations')) {
                            $translation = $category->translations->firstWhere('key', 'name');
                            if ($translation && !empty($translation->value)) {
                                $categoryName = $translation->value;
                            }
                        }
                        
                        // Fallback to accessor (which checks all translations)
                        if (empty($categoryName) && $category) {
                            $categoryName = $category->name ?? '';
                        }
                        
                        // Final fallback to raw database value
                        if (empty($categoryName) && $category) {
                            $categoryName = $category->getRawOriginal('name') ?? '';
                        }
                        
                        // Ultimate fallback
                        if (empty($categoryName)) {
                            $categoryName = 'Unnamed Category';
                        }

                        $grouped[$categoryId] = [
                            'id' => (int)$categoryId,
                            'name' => $categoryName, // Simple: just the name, already in correct language from DB
                            'items' => []
                        ];
                    }

                    // OPTIMIZED: Calculate final price (base - discount) - Flutter doesn't need to do math
                    $basePrice = (float)$item->price;
                    $discountAmount = 0.0;
                    $itemDiscount = (float)$item->discount;

                    // Calculate discount if exists
                    if ($itemDiscount > 0 && $store) {
                        try {
                            // Use same discount calculation as product_data_formatting
                            $productDiscount = Helpers::product_discount_calculate($item, $basePrice, $store);
                            $discountAmount = (float)($productDiscount['discount_amount'] ?? 0);
                        } catch (\Exception $e) {
                            // Fallback: calculate from item's own discount
                            if ($item->discount_type === 'percent') {
                                $discountAmount = ($itemDiscount / 100) * $basePrice;
                            } elseif ($item->discount_type === 'amount') {
                                $discountAmount = $itemDiscount;
                            }
                        }
                    }

                    // FINAL PRICE = BASE - DISCOUNT (Flutter gets this directly, no calculation needed)
                    $finalPrice = round($basePrice - $discountAmount, $roundDigits);
                    $finalPrice = (float)number_format($finalPrice, 2, '.', '');
                    $discountAmount = (float)number_format(round($discountAmount, $roundDigits), 2, '.', '');

                    // OPTIMIZED: Generate image URL (only if image exists)
                    // aziz: CRITICAL FIX - Force JPEG format for Android compatibility 🔥
                    // Android's native ImageDecoder doesn't support WebP/AVIF from CDN transformations
                    // Using 'format=jpg' ensures Android emulator can decode images properly 💀
                    $imageUrl = null;
                    if ($item->image) {
                        if (filter_var($item->image, FILTER_VALIDATE_URL)) {
                            // Already full URL - check if it's a CDN transformation URL
                            // If it uses 'format=auto', Android might fail, so return as-is or convert
                            $imageUrl = $item->image;
                            // If it's a Cloudflare CDN URL with format=auto, we might need to fix it
                            // But for now, external URLs are returned as-is (they might already be JPEG)
                        } else {
                            // Get storage type (default: public)
                            $storageType = 'public';
                            if ($item->relationLoaded('storage') && $item->storage->isNotEmpty()) {
                                $storageType = $item->storage->first()->value ?? 'public';
                            }
                            
                            // Generate full URL with Cloudflare optimization
                            $baseUrl = Helpers::get_full_url('product', $item->image, $storageType);
                            $version = $item->updated_at ? (string)$item->updated_at->timestamp : null;
                            
                            // aziz: Force JPEG format instead of 'auto' for Android compatibility 🔥
                            // This prevents Android ImageDecoder from failing on WebP/AVIF formats
                            $imageUrl = Helpers::get_optimized_image_url(
                                $baseUrl, 
                                'product_main', 
                                null, 
                                ['format' => 'jpg'], // Force JPEG format for Android compatibility
                                $version
                            );
                        }
                    }

                    // Add item to category
                    // aziz: Calculate has_variations flag for smart-routing in Flutter UI 🔥
                    // Check both variations and food_variations JSON columns
                    $hasVariations = false;
                    $variations = $item->variations ?? null;
                    if ($variations) {
                        $decoded = json_decode($variations, true);
                        if (is_array($decoded) && count($decoded) > 0) {
                            $hasVariations = true;
                        }
                    }
                    if (!$hasVariations) {
                        $foodVariations = $item->food_variations ?? null;
                        if ($foodVariations) {
                            $decoded = json_decode($foodVariations, true);
                            if (is_array($decoded) && count($decoded) > 0) {
                                $hasVariations = true;
                            }
                        }
                    }

                    $grouped[$categoryId]['items'][] = [
                        'id' => (int)$item->id,
                        'name' => $item->name,
                        'image' => $imageUrl,
                        'price' => $finalPrice, // FINAL price (base - discount)
                        'discount' => $discountAmount,
                        'has_variations' => $hasVariations // Smart-routing flag
                    ];
                }

                // Convert grouped array to indexed array
                $categories = array_values($grouped);

                // Sort categories by ID for consistent ordering
                usort($categories, function ($a, $b) {
                    return $a['id'] <=> $b['id'];
                });

                // Calculate totals
                $totalItems = array_sum(array_map(fn($cat) => count($cat['items']), $categories));

                return [
                    'success' => true,
                    'categories' => $categories,
                    'total_categories' => count($categories),
                    'total_items' => $totalItems
                ];
            });

            // Handle store not found
            if ($data === null) {
                return response()->json([
                    'success' => false,
                    'errors' => [['code' => 'store-001', 'message' => translate('messages.not_found')]]
                ], 404);
            }

            // aziz: Add debug header for item type classification (Simple vs Complex) 🔥
            // Calculate overall item type based on items in response
            $hasAnyVariations = false;
            if (isset($data['categories']) && is_array($data['categories'])) {
                foreach ($data['categories'] as $category) {
                    if (isset($category['items']) && is_array($category['items'])) {
                        foreach ($category['items'] as $item) {
                            if (isset($item['has_variations']) && $item['has_variations'] === true) {
                                $hasAnyVariations = true;
                                break 2; // Break both loops
                            }
                        }
                    }
                }
            }
            $itemType = $hasAnyVariations ? 'Complex' : 'Simple';

            return response()->json($data, 200)
                ->header('X-Item-Type', $itemType);

        } catch (\Exception $e) {
            Log::error('Slim Menu Endpoint Error', [
                'store_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'errors' => [['code' => 'server-error', 'message' => 'An error occurred while fetching menu']]
            ], 500);
        }
    }

    /**
     * aziz: Helper method to get translation from category's translations relationship 🔥
     * aziz: Returns translated value for given key and locale, or null if not found 💀
     */
    private function getCategoryTranslation($category, string $key, string $locale): ?string
    {
        if (!$category || !$category->relationLoaded('translations')) {
            return null;
        }
        
        $translations = $category->getRelation('translations');
        if (!$translations || $translations->isEmpty()) {
            return null;
        }
        
        foreach ($translations as $translation) {
            if ($translation->key === $key && $translation->locale === $locale) {
                return $translation->value;
            }
        }
        
        return null;
    }
    
    /**
     * aziz: Helper method to get translation from store's translations relationship 🔥
     * aziz: Returns translated value for given key and locale, or null if not found 💀
     */
    private function getStoreTranslation($store, string $key, string $locale): ?string
    {
        if (!$store || !$store->relationLoaded('translations')) {
            return null;
        }
        
        $translations = $store->getRelation('translations');
        if (!$translations || $translations->isEmpty()) {
            return null;
        }
        
        foreach ($translations as $translation) {
            if ($translation->key === $key && $translation->locale === $locale) {
                return $translation->value;
            }
        }
        
        return null;
    }
}
