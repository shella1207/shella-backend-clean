<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\CategoryLogic;
use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Item;
use App\Models\PriorityList;
use App\Http\Resources\SlimStoreResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{
    // With Caching
    public function get_categories(Request $request, $search = null)
    {
        try {
            $category_list_default_status = BusinessSetting::where('key', 'category_list_default_status')->first()?->value ?? 1;
            $category_list_sort_by_general = PriorityList::where('name', 'category_list_sort_by_general')->where('type','general')->first()?->value ?? '';
            $zone_id = $request->header('zoneId') ? json_decode($request->header('zoneId'), true) : [];
            $key = explode(' ', $search);
            $featured = $request->query('featured');

            // Aziz - FIX: Include module_id in cache key to prevent cross-module cache pollution
            // NOTE: config('module.current_module_data') returns a Module OBJECT, not array!
            // aziz: Also check request header as fallback (middleware might not have run) 🔥
            $module_data = config('module.current_module_data');
            if (!$module_data && $request->hasHeader('moduleId')) {
                $module = \App\Models\Module::find($request->header('moduleId'));
                if ($module) {
                    config(['module.current_module_data' => $module]);
                    $module_data = $module;
                }
            }
            $moduleId = $module_data ? $module_data->id : 'no_module';
            
            // Ensure $module_data is set for closure (can be null for non-module requests)
            if (!$module_data && $moduleId !== 'no_module') {
                $module_data = \App\Models\Module::find($moduleId);
            }
            $cacheKey = 'categories_' . md5(json_encode([
                'module_id' => $moduleId,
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
            $categories = Cache::remember($cacheKey, $cacheDuration, function () use (
                $key, $search, $featured, $category_list_default_status, $category_list_sort_by_general, $zone_id, $moduleId, $module_data
            ) {
                // Aziz - FIX: Ensure module context is set in closure (cache might execute later)
                if ($moduleId !== 'no_module' && !config('module.current_module_data')) {
                    $module = \App\Models\Module::find($moduleId);
                    if ($module) {
                        \Config::set('module.current_module_data', $module);
                        $module_data = $module;
                    }
                }
                
                // Principal Backend Architect: Module 3 (eCommerce) - Recursive sub_categories with products_count 🔥
                $isEcommerceModule = ($moduleId == 3);
                
                $categories = Category::withCount([
                    'products',
                    'childes' => function($query){
                        $query->where('status',1);
                    }
                ])
                ->with(['storage', 'childes' => function($query) use ($isEcommerceModule){
                    $query->where('status',1)->withCount([
                        'products',
                        'childes' => function($query) use ($isEcommerceModule){
                            $query->where('status',1);
                            // For eCommerce, recursively load deeper levels
                            if ($isEcommerceModule) {
                                $query->with(['childes' => function($deepQuery) {
                                    $deepQuery->where('status',1)->withCount('products');
                                }]);
                            }
                        }
                    ]);
                }])
                // aziz: Module 7 doesn't use position filter (has categories with position 0-42), other modules use position=0 🔥
                ->when($moduleId == 'no_module' || $moduleId != 7, function($query) {
                    $query->where('position', 0);
                })
                ->where('status', 1)
                // Aziz - FIX: Use moduleId directly instead of config (more reliable in closures)
                ->when($moduleId !== 'no_module', function($query) use ($moduleId){
                    $query->where('module_id', $moduleId);
                })
                // Principal Backend Architect: Only return CUISINE categories (not restaurant menu categories) 🔥
                // Cuisine categories: position=0, have SHORT cat_site_id (1-3 digits) from external API
                // Restaurant menu categories: have LONG cat_site_id (6-7 digits) and should NOT appear in home screen
                // Filter for food modules (Module 6, Module 9, and any future food modules) - other modules don't have this distinction
                ->when($module_data && isset($module_data->module_type) && $module_data->module_type === 'food', function($query) use ($zone_id) {
                    // aziz: Only return cuisine categories (short cat_site_id <= 3 digits), exclude menu categories 🔥
                    $query->whereNotNull('cat_site_id')
                          ->whereRaw('LENGTH(cat_site_id) <= 3')
                          // aziz: CRITICAL FIX - Only return categories that have stores in requested zones (matches unified endpoint) 🔥
                          ->whereHas('stores', function($sq) use ($zone_id) {
                              $zone_ids = is_array($zone_id) ? $zone_id : json_decode($zone_id, true);
                              if (!is_array($zone_ids)) {
                                  $zone_ids = [$zone_ids];
                              }
                              $sq->where('status', 1)
                                  ->where(function($zoneQuery) use ($zone_ids) {
                                      $zoneQuery->whereIn('zone_id', $zone_ids)
                                          ->orWhereHas('pickupZones', function($pickupQ) use ($zone_ids) {
                                              $pickupQ->whereIn('zone_id', $zone_ids);
                                          });
                                  });
                          });
                })
                // Aziz - FIX: Module 7 needs TRUE top-level categories (container categories, not store menu categories) 🎯
                // Criteria: parent_id=0, has stores linked, NO items (items = store menu categories, not top-level)
                // aziz: This filters out store menu categories that have items - only returns container categories 🔥
                ->when($moduleId == 7, function($query) {
                    $query->where('parent_id', 0)
                          ->whereHas('stores') // Only categories with stores linked
                          ->whereDoesntHave('products'); // Exclude categories with items (store menu categories)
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

                // OPTIMIZED: Batch zone filtering using withCount instead of foreach loop
                // This eliminates N+1 queries by fetching counts in a single batch query
                if(count($zone_id) > 0){
                    $categoryIds = $categories->pluck('id')->toArray();
                    
                    // Batch query: Get products_count and order_count for all categories at once
                    $productCounts = Item::active()
                        ->whereHas('store', function ($query) use ($zone_id) {
                            $query->whereIn('zone_id', $zone_id);
                        })
                        ->whereHas('category', function($q) use ($categoryIds) {
                            $q->whereIn('id', $categoryIds)
                              ->orWhereIn('parent_id', $categoryIds);
                        })
                        ->selectRaw('
                            CASE 
                                WHEN categories.parent_id > 0 THEN categories.parent_id 
                                ELSE categories.id 
                            END as category_id,
                            COUNT(items.id) as products_count,
                            COALESCE(SUM(items.order_count), 0) as order_count
                        ')
                        ->join('categories', 'items.category_id', '=', 'categories.id')
                        ->where('categories.status', 1) // Fix ambiguous status column
                        ->groupBy('category_id')
                        ->pluck('products_count', 'category_id')
                        ->toArray();
                    
                    $orderCounts = Item::active()
                        ->whereHas('store', function ($query) use ($zone_id) {
                            $query->whereIn('zone_id', $zone_id);
                        })
                        ->whereHas('category', function($q) use ($categoryIds) {
                            $q->whereIn('id', $categoryIds)
                              ->orWhereIn('parent_id', $categoryIds);
                        })
                        ->selectRaw('
                            CASE 
                                WHEN categories.parent_id > 0 THEN categories.parent_id 
                                ELSE categories.id 
                            END as category_id,
                            COALESCE(SUM(items.order_count), 0) as order_count
                        ')
                        ->join('categories', 'items.category_id', '=', 'categories.id')
                        ->where('categories.status', 1) // Fix ambiguous status column
                        ->groupBy('category_id')
                        ->pluck('order_count', 'category_id')
                        ->toArray();
                    
                    // Assign counts to categories (no foreach with queries)
                    foreach ($categories as $category) {
                        $categoryId = $category->id;
                        $category['products_count'] = $productCounts[$categoryId] ?? 0;
                        $category['order_count'] = $orderCounts[$categoryId] ?? 0;
                    }

                    if($category_list_default_status != 1 && $category_list_sort_by_general == 'order_count'){
                        $categories = $categories->sortByDesc('order_count')->values()->all();
                    }
                }
                
                // Principal Backend Architect: Module 3 (eCommerce) - Format recursive sub_categories with products_count 🔥
                if ($moduleId == 3) {
                    $categories = $categories->map(function($category) use ($zone_id) {
                        try {
                            $categoryArray = $category->toArray();
                            
                            // Recursively format childes as sub_categories with products_count
                            if (isset($category->childes) && $category->childes && $category->childes->count() > 0) {
                                $categoryArray['sub_categories'] = $this->formatRecursiveSubCategories($category->childes, $zone_id);
                            } else {
                                $categoryArray['sub_categories'] = [];
                            }
                            
                            // Remove childes key (replace with sub_categories)
                            unset($categoryArray['childes']);
                            
                            return $categoryArray;
                        } catch (\Exception $e) {
                            // If formatting fails, return basic category data
                            \Log::error('Error formatting category for module 3', [
                                'category_id' => $category->id ?? null,
                                'error' => $e->getMessage(),
                                'trace' => $e->getTraceAsString()
                            ]);
                            return $category->toArray();
                        }
                    });
                    
                    // Convert collection to array for JSON response
                    $categories = $categories->values()->all();
                }

                return $categories;
            });

            return response()->json($categories, 200);
        } catch (\Exception $e) {
            \Log::error('Error in get_categories endpoint', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'module_id' => $request->header('moduleId'),
                'zone_id' => $request->header('zoneId')
            ]);
            return response()->json([], 200);
        }
    }


    // Without Caching
    // public function get_categories(Request $request,$search=null)
    // {
    //     try {
    //         $category_list_default_status = BusinessSetting::where('key', 'category_list_default_status')->first()?->value ?? 1;
    //         $category_list_sort_by_general = PriorityList::where('name', 'category_list_sort_by_general')->where('type','general')->first()?->value ?? '';
    //         $zone_id=  $request->header('zoneId') ? json_decode($request->header('zoneId'), true) : [];
    //         $key = explode(' ', $search);
    //         $featured = $request->query('featured');
    //         $categories = Category::withCount(['products','childes'=> function($query){
    //             $query->where('status',1);
    //         } ])->with(['childes' => function($query)  {
    //             $query->where('status',1)->withCount(['products','childes'=> function($query){
    //                 $query->where('status',1);
    //             }]);
    //         }])
    //         ->where(['position'=>0,'status'=>1])
    //         ->when(config('module.current_module_data'), function($query){
    //             $query->module(config('module.current_module_data')['id']);
    //         })
    //         ->when($featured, function($query){
    //             $query->featured();
    //         })
    //         ->when($search, function($query)use($key){
    //             $query->where(function ($q) use ($key) {
    //                 foreach ($key as $value) {
    //                     $q->orWhere('name', 'like', "%". $value."%");
    //                 }
    //             });
    //         })
    //         ->when($category_list_default_status  == 1 , function ($query) {
    //             $query->orderBy('priority','desc');
    //         })


    //         ->when($category_list_default_status  != 1 &&  $category_list_sort_by_general == 'latest', function ($query) {
    //             $query->latest();
    //         })
    //         ->when($category_list_default_status  != 1 &&  $category_list_sort_by_general == 'oldest', function ($query) {
    //             $query->oldest();
    //         })
    //         ->when($category_list_default_status  != 1 &&  $category_list_sort_by_general == 'a_to_z', function ($query) {
    //             $query->orderby('name');
    //         })
    //         ->when($category_list_default_status  != 1 &&  $category_list_sort_by_general == 'z_to_a', function ($query) {
    //             $query->orderby('name','desc');
    //         })
    //         ->get();

    //         if(count($zone_id) > 0){
    //             foreach ($categories as $category) {
    //                 $productCountQuery = Item::active()
    //                     ->whereHas('store', function ($query) use ($zone_id) {
    //                         $query->whereIn('zone_id', $zone_id);
    //                     })
    //                     ->whereHas('category',function($q)use($category){
    //                         return $q->whereId($category->id)->orWhere('parent_id', $category->id);
    //                     })
    //                     ->withCount('orders');

    //                 $productCount = $productCountQuery->count();
    //                 $orderCount = $productCountQuery->sum('order_count');

    //                 $category['products_count'] = $productCount;
    //                 $category['order_count'] = $orderCount;
    //             }
    //             if($category_list_default_status  != 1 &&  $category_list_sort_by_general == 'order_count'){

    //                 $categories = $categories->sortByDesc('order_count')->values()->all();
    //             }
    //         }
    //         return response()->json($categories, 200);
    //     } catch (\Exception $e) {
    //         return response()->json([], 200);
    //     }
    // }

    // With Caching
    public function get_childes($id)
    {
        // cache key based on parent id
        $cacheKey = "category_childes:parent_{$id}";

        // cache duration: 2 hours
        $cacheDuration = now()->addHours(2);

        try {
            $categories = Cache::remember($cacheKey, $cacheDuration, function () use ($id) {
                return Category::with('parent')
                    ->withCount('products')
                    ->where(['parent_id' => $id, 'status' => 1])
                    ->orderBy('priority', 'desc')
                    ->get();
            });

            return response()->json($categories, 200);
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    }


    // Without Caching
    // public function get_childes($id)
    // {
    //     try {
    //         $categories = Category::with('parent')
    //         ->withCount('products')->
    //         where(['parent_id' => $id,'status'=>1])->orderBy('priority','desc')->get();
    //         return response()->json($categories, 200);
    //     } catch (\Exception $e) {
    //         return response()->json([], 200);
    //     }
    // }


    // With Caching
    public function get_products($id, Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'limit' => 'required',
            'offset' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $zone_id = $request->header('zoneId');
        $limit   = $request->input('limit');
        $offset  = $request->input('offset');
        $type    = $request->query('type', 'all');

        // Add include_children parameter with smart default
        $includeChildren = $request->query('include_children', null);
        
        // Smart default: true for root categories (position=0), false for child categories
        if ($includeChildren === null) {
            $category = Category::find($id);
            $includeChildren = $category && $category->position == 0;
        } else {
            $includeChildren = filter_var($includeChildren, FILTER_VALIDATE_BOOLEAN);
        }

        // aziz: Include module_id in cache key to prevent cross-module cache pollution 🔥
        // NOTE: config('module.current_module_data') returns a Module OBJECT, not array!
        $module_data = config('module.current_module_data');
        $moduleId = $module_data ? $module_data->id : 'no_module';
        // generate unique cache key with include_children and module_id
        $cacheKey = "category_products:cat_{$id}:zone_{$zone_id}:limit_{$limit}:offset_{$offset}:type_{$type}:include_{$includeChildren}:module_{$moduleId}";

        // cache duration: 2 hours
        $cacheDuration = now()->addHours(2);

        $data = Cache::remember($cacheKey, $cacheDuration, function () use ($id, $zone_id, $limit, $offset, $type, $includeChildren) {
            $result = CategoryLogic::products($id, $zone_id, $limit, $offset, $type, $includeChildren);
            $result['products'] = Helpers::product_data_formatting(
                $result['products'], true, false, app()->getLocale()
            );
            return $result;
        });

        return response()->json($data, 200);
    }


    // Without Caching
    // public function get_products($id, Request $request)
    // {
    //     if (!$request->hasHeader('zoneId')) {
    //         $errors = [];
    //         array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
    //         return response()->json([
    //             'errors' => $errors
    //         ], 403);
    //     }
    //     $validator = Validator::make($request->all(), [
    //         'limit' => 'required',
    //         'offset' => 'required',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json(['errors' => Helpers::error_processor($validator)], 403);
    //     }

    //     $zone_id= $request->header('zoneId');

    //     $type = $request->query('type', 'all');

    //     $data = CategoryLogic::products($id, $zone_id, $request['limit'], $request['offset'], $type);
    //     $data['products'] = Helpers::product_data_formatting($data['products'] , true, false, app()->getLocale());
    //     return response()->json($data, 200);
    // }


    // With Caching
    public function get_category_products(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'limit' => 'required',
            'offset' => 'required',
            'category_ids' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $zone_id      = $request->header('zoneId');
        $limit        = $request->input('limit');
        $offset       = $request->input('offset');
        $type         = $request->query('type', 'all');
        $category_ids = $request->input('category_ids') ? json_decode($request->input('category_ids')) : [];

        // generate a unique cache key
        $cacheKey = 'category_products:' . md5(json_encode([
            'zone' => $zone_id,
            'limit' => $limit,
            'offset' => $offset,
            'type' => $type,
            'categories' => $category_ids,
        ]));

        // cache duration: 2 hours
        $cacheDuration = now()->addHours(2);

        $data = Cache::remember($cacheKey, $cacheDuration, function () use ($category_ids, $zone_id, $limit, $offset, $type) {
            $result = CategoryLogic::category_products($category_ids, $zone_id, $limit, $offset, $type);
            $result['products'] = Helpers::product_data_formatting(
                $result['products'], true, false, app()->getLocale()
            );
            return $result;
        });

        return response()->json($data, 200);
    }


    // Without Caching
    // public function get_category_products(Request $request)
    // {
    //     if (!$request->hasHeader('zoneId')) {
    //         $errors = [];
    //         array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
    //         return response()->json([
    //             'errors' => $errors
    //         ], 403);
    //     }
    //     $validator = Validator::make($request->all(), [
    //         'limit' => 'required',
    //         'offset' => 'required',
    //         'category_ids' => 'required',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json(['errors' => Helpers::error_processor($validator)], 403);
    //     }

    //     $zone_id= $request->header('zoneId');

    //     $type = $request->query('type', 'all');
    //     $category_ids = $request['category_ids']?json_decode($request['category_ids']):'';

    //     $data = CategoryLogic::category_products($category_ids, $zone_id, $request['limit'], $request['offset'], $type);
    //     $data['products'] = Helpers::product_data_formatting($data['products'] , true, false, app()->getLocale());
    //     return response()->json($data, 200);
    // }


    public function get_stores($id, Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $validator = Validator::make($request->all(), [
            'limit' => 'required',
            'offset' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        // aziz: Get module context for cache key and filtering 🔥
        $module_data = config('module.current_module_data');
        if (!$module_data && $request->hasHeader('moduleId')) {
            $module = \App\Models\Module::find($request->header('moduleId'));
            if ($module) {
                config(['module.current_module_data' => $module]);
                $module_data = $module;
            }
        }
        $moduleId = $module_data ? $module_data->id : 'no_module';

        $zone_id = $request->header('zoneId');
        $longitude = $request->header('longitude') ? (float) $request->header('longitude') : 0;
        $latitude = $request->header('latitude') ? (float) $request->header('latitude') : 0;
        $type = $request->query('type', 'all');
        $limit = (int) $request->input('limit');
        $offset = (int) $request->input('offset');
        $mode = $request->header('X-Response-Mode', 'standard');

        // aziz: Round coordinates to 3 decimal places (~100m) for better cache hit rates 🔥
        $latRounded = $latitude ? round($latitude, 3) : null;
        $lngRounded = $longitude ? round($longitude, 3) : null;

        // aziz: Build cache key with all relevant parameters 🔥
        $cacheKey = 'category_stores_' . md5(json_encode([
            'category_id' => $id,
            'zone_id' => $zone_id,
            'module_id' => $moduleId,
            'limit' => $limit,
            'offset' => $offset,
            'type' => $type,
            'lat' => $latRounded,
            'lng' => $lngRounded,
            'mode' => $mode,
        ]));

        // aziz: Cache duration: 30 minutes (stores change frequently) 🔥
        $cacheDuration = now()->addMinutes(30);

        // aziz: Enable query logging for performance monitoring 🔥
        \Illuminate\Support\Facades\DB::enableQueryLog();
        $queryStartTime = microtime(true);
        
        // aziz: Get from cache or execute query 🔥
        $data = Cache::remember($cacheKey, $cacheDuration, function () use ($id, $zone_id, $limit, $offset, $type, $longitude, $latitude) {
            $data = CategoryLogic::stores($id, $zone_id, $limit, $offset, $type, $longitude, $latitude);
            
            // aziz: CategoryLogic::stores() returns stores as array (->values()->all()) 🔥
            // aziz: Extract store IDs and reload as Eloquent models for SlimStoreResource 💀
            $storesArray = $data['stores'] ?? [];
            $storeIds = [];
            
            foreach ($storesArray as $store) {
                $storeId = null;
                if ($store instanceof \Illuminate\Database\Eloquent\Model) {
                    $storeId = $store->id;
                } elseif (is_object($store) && isset($store->id)) {
                    $storeId = (int) $store->id;
                } elseif (is_array($store) && isset($store['id'])) {
                    $storeId = (int) $store['id'];
                }
                if ($storeId) {
                    $storeIds[] = $storeId;
                }
            }
            
            // aziz: Reload stores as Eloquent models with distance/open calculation 🔥
            if (!empty($storeIds)) {
                $query = \App\Models\Store::whereIn('id', array_unique($storeIds));
                
                // aziz: Calculate distance and open status if coordinates provided 🔥
                if ($longitude && $latitude) {
                    $query->withOpenWithDeliveryTime($longitude, $latitude);
                } else {
                    // Calculate open status from schedule
                    $currentDay = now()->dayOfWeek;
                    $currentTime = now()->format('H:i:s');
                    $query->selectRaw('*, 
                        IF(((select count(*) from `store_schedule` where `stores`.`id` = `store_schedule`.`store_id` and `store_schedule`.`day` = '.$currentDay.' and `store_schedule`.`opening_time` < "'.$currentTime.'" and `store_schedule`.`closing_time` > "'.$currentTime.'") > 0), true, false) as open,
                        999999999 as distance,
                        9999 as min_delivery_time
                    ');
                }
                
                $storesCollection = $query->get();
            } else {
                $storesCollection = collect([]);
            }
            
            // aziz: Use SlimStoreResource for slim response (same as get_stores) 🔥
            $data['stores'] = SlimStoreResource::collection($storesCollection)->resolve();
            
            return $data;
        });

        // aziz: Get query statistics 🔥
        $queries = \Illuminate\Support\Facades\DB::getQueryLog();
        $queryCount = count($queries);
        $queryTime = (microtime(true) - $queryStartTime) * 1000; // Convert to ms
        
        // aziz: CRITICAL FIX - Sanitize UTF-8 before JSON encoding 🔥
        $data = Helpers::sanitizeResponseRecursively($data);
        
        // aziz: Add performance metadata to response (for debugging) 🔥
        if (config('app.debug')) {
            $data['_performance'] = [
                'query_count' => $queryCount,
                'query_time_ms' => round($queryTime, 2),
                'cache_hit' => Cache::has($cacheKey),
            ];
        }
        
        // aziz: Use response()->json() with JSON flags to handle UTF-8 errors 🔥
        return response()->json($data, 200, [], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_IGNORE)
            ->header('Cache-Control', 'public, max-age=1800'); // 30 minutes
    }


    public function get_category_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $validator = Validator::make($request->all(), [
            'limit' => 'required',
            'offset' => 'required',
            'category_ids' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $type = $request->query('type', 'all');
        $category_ids = $request['category_ids']?json_decode($request['category_ids']):'';

        $data = CategoryLogic::category_stores($category_ids, $zone_id, $request['limit'], $request['offset'], $type,$longitude,$latitude);
        $data['stores'] = Helpers::store_data_formatting($data['stores'] , true);
        return response()->json($data, 200);
    }


    // With Caching
    public function get_all_products($id, Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $zone_id = $request->header('zoneId');

        // create a unique cache key
        $cacheKey = "all_products:category_{$id}:zone_{$zone_id}";

        // cache duration: 2 hours
        $cacheDuration = now()->addHours(2);

        try {
            $products = Cache::remember($cacheKey, $cacheDuration, function () use ($id, $zone_id) {
                return Helpers::product_data_formatting(
                    CategoryLogic::all_products($id, $zone_id),
                    true,
                    false,
                    app()->getLocale()
                );
            });

            return response()->json($products, 200);
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    }


    // Without Caching
    // public function get_all_products($id,Request $request)
    // {
    //     if (!$request->hasHeader('zoneId')) {
    //         $errors = [];
    //         array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
    //         return response()->json([
    //             'errors' => $errors
    //         ], 403);
    //     }
    //     $zone_id= $request->header('zoneId');

    //     try {
    //         return response()->json(Helpers::product_data_formatting(CategoryLogic::all_products($id, $zone_id), true, false, app()->getLocale()), 200);
    //     } catch (\Exception $e) {
    //         return response()->json([], 200);
    //     }
    // }


    // With Caching
    public function get_featured_category_products(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'limit' => 'required',
            'offset' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $zone_id = $request->header('zoneId');
        $limit   = $request->input('limit');
        $offset  = $request->input('offset');
        $type    = $request->query('type', 'all');

        // Create a unique cache key
        $cacheKey = "featured_category_products:zone_{$zone_id}:limit_{$limit}:offset_{$offset}:type_{$type}";

        // Cache duration: 2 hours
        $cacheDuration = now()->addHours(2);

        $data = Cache::remember($cacheKey, $cacheDuration, function () use ($zone_id, $limit, $offset, $type) {
            $result = CategoryLogic::featured_category_products($zone_id, $limit, $offset, $type);
            $result['products'] = Helpers::product_data_formatting(
                $result['products'], true, false, app()->getLocale()
            );
            return $result;
        });

        return response()->json($data, 200);
    }

    // Without Caching
    // public function get_featured_category_products(Request $request)
    // {
    //     if (!$request->hasHeader('zoneId')) {
    //         $errors = [];
    //         array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
    //         return response()->json([
    //             'errors' => $errors
    //         ], 403);
    //     }
    //     $validator = Validator::make($request->all(), [
    //         'limit' => 'required',
    //         'offset' => 'required',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json(['errors' => Helpers::error_processor($validator)], 403);
    //     }

    //     $zone_id= $request->header('zoneId');

    //     $type = $request->query('type', 'all');

    //     $data = CategoryLogic::featured_category_products($zone_id, $request['limit'], $request['offset'], $type);
    //     $data['products'] = Helpers::product_data_formatting($data['products'] , true, false, app()->getLocale());
    //     return response()->json($data, 200);
    // }


    // With Caching
    public function get_popular_category_list(Request $request)
    {
        // aziz: Get module ID from header and validate 🔥
        $module_id = $request->header('moduleId', '0');
        
        // aziz: Ensure module context is set from header if middleware didn't set it 🔥
        if ($request->hasHeader('moduleId') && !config('module.current_module_data')) {
            $module = \App\Models\Module::find($request->header('moduleId'));
            if ($module) {
                \Config::set('module.current_module_data', $module);
            }
        }
        
        // aziz: Get trending parameters if provided 🔥
        $is_trending = $request->query('trending', false);
        $hours = $request->query('hours', 24);
        $locale = app()->getLocale();
        
        // aziz: Generate cache key including moduleId to prevent cross-module cache pollution 🔥
        // Different modules must get their own cached categories
        $cacheKey = 'popular_category_list_' . md5(implode('_', [
            $module_id,
            $is_trending,
            $hours,
            $locale
        ]));

        // cache duration: 2 hours
        $cacheDuration = now()->addHours(2);

        $categories = Cache::remember($cacheKey, $cacheDuration, function () use ($is_trending, $hours) {
            // aziz: If trending, filter items by recent orders (last N hours) 🔥
            $itemQuery = Item::where('order_count', '>=', 1);
            
            if ($is_trending && $hours) {
                // Get items with orders in the last N hours
                $cutoffDate = now()->subHours((int)$hours);
                $itemQuery->where('updated_at', '>=', $cutoffDate);
            }
            
            $avg_items = (clone $itemQuery)->avg('order_count') ?? 0;
            $items = $itemQuery->where('order_count', '>', $avg_items)->pluck('category_ids');

            $get_popular_category_ids = $items->flatMap(function ($categoryIds) {
                $categories = json_decode($categoryIds, true);
                return collect($categories)->pluck('id');
            })->unique();

            // aziz: Always filter by module - this is CRITICAL 🔥
            return Category::when(config('module.current_module_data'), function ($query) {
                    $query->module(config('module.current_module_data')['id']);
                })
                ->whereIn('id', $get_popular_category_ids->toArray())
                ->where(['position' => 0, 'status' => 1])
                ->take(20)
                ->get();
        });

        return response()->json($categories, 200);
    }


    // Without Caching
    // public function get_popular_category_list()
   // {

    //     $avg_items=Item::where('order_count','>=', 1 )->avg('order_count') ?? 0;

    //     $items= Item::where('order_count','>', $avg_items )->pluck('category_ids');
    //     $get_popular_category_ids = $items->flatMap(function($categoryIds) {
    //         $categories = json_decode($categoryIds, true);
    //             return collect($categories)->pluck('id');
    //         })->unique();
    //     $categories= Category::when(config('module.current_module_data'), function($query){
    //         $query->module(config('module.current_module_data')['id']);
    //     })
    //     ->whereIn('id',$get_popular_category_ids->toArray())->where(['position'=>0,'status'=>1])->take(20)->get();
    //     return response()->json($categories, 200);
    // }
    
    /**
     * Principal Backend Architect: Recursively format sub_categories with products_count for eCommerce 🔥
     * 
     * @param \Illuminate\Database\Eloquent\Collection $childes
     * @param array $zone_id
     * @return array
     */
    private function formatRecursiveSubCategories($childes, $zone_id = [])
    {
        if (empty($childes) || $childes->count() == 0) {
            return [];
        }
        
        return $childes->map(function($child) use ($zone_id) {
            $childArray = $child->toArray();
            
            // Calculate products_count for this subcategory (including children)
            $categoryIds = [$child->id];
            if (isset($child->childes) && $child->childes->count() > 0) {
                $categoryIds = array_merge($categoryIds, $this->getAllCategoryChildrenIds($child->id));
            }
            
            $productsCount = 0;
            if (!empty($zone_id)) {
                $productsCount = Item::active()
                    ->whereHas('store', function ($query) use ($zone_id) {
                        $query->whereIn('zone_id', $zone_id);
                    })
                    ->whereIn('category_id', $categoryIds)
                    ->count();
            } else {
                $productsCount = Item::active()
                    ->whereIn('category_id', $categoryIds)
                    ->count();
            }
            
            $childArray['products_count'] = $productsCount;
            
            // Recursively format nested sub_categories
            if (isset($child->childes) && $child->childes->count() > 0) {
                $childArray['sub_categories'] = $this->formatRecursiveSubCategories($child->childes, $zone_id);
            } else {
                $childArray['sub_categories'] = [];
            }
            
            // Remove childes key (replace with sub_categories)
            unset($childArray['childes']);
            
            return $childArray;
        })->values()->toArray();
    }
    
    /**
     * Get all category children IDs recursively
     * 
     * @param int $categoryId
     * @return array
     */
    private function getAllCategoryChildrenIds($categoryId)
    {
        $ids = [];
        $children = Category::where('parent_id', $categoryId)->where('status', 1)->pluck('id')->toArray();
        
        foreach ($children as $childId) {
            $ids[] = $childId;
            $ids = array_merge($ids, $this->getAllCategoryChildrenIds($childId));
        }
        
        return $ids;
    }
}
