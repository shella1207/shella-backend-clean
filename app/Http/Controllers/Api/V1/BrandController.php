<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Item;
use App\Models\Brand;
use App\Models\PriorityList;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Models\BusinessSetting;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class BrandController extends Controller
{

    // With Caching
    public function getBrands(Request $request)
    {
        $sortBy = $request->query('sort_by', 'newest');
        $storeId = $request->query('store_id');
        
        // aziz: Read moduleId directly from request header 🔥 
        // This is the primary source - config might not be set properly by middleware
        $moduleId = $request->header('moduleId');
        
        // aziz: Fallback to config if header not provided (shouldn't happen but safety first) 🛡️
        if (!$moduleId && config('module.current_module_data')) {
            $moduleId = config('module.current_module_data')['id'] ?? null;
        }
        
        // aziz: Ensure module context is set for any downstream code that might need it
        if ($moduleId && !config('module.current_module_data')) {
            $module = \App\Models\Module::find($moduleId);
            if ($module) {
                \Config::set('module.current_module_data', $module);
            }
        }

        // aziz: Include moduleId in cache key to prevent cross-module cache pollution 🔥
        // Before: Different modules could get wrong cached results
        // Now: Each module gets its own cache bucket
        $cacheKey = "brands:module_{$moduleId}:sort_by_{$sortBy}:store_{$storeId}";

        // Cache duration in seconds (2 hours)
        $cacheDuration = 7200;

        $result = Cache::remember($cacheKey, $cacheDuration, function () use ($sortBy, $storeId, $moduleId) {
            // aziz: Filter brands by module_id - MUST filter or we get wrong brands! 🔥
            $brands = Brand::where('status', 1)
                ->when($moduleId, function($query) use ($moduleId) {
                    $query->where('module_id', $moduleId);
                })
                ->withCount(['items as products_count' => function($query) use ($storeId, $moduleId) {
                    $query->where('status', 1);
                    if ($storeId) {
                        $query->where('store_id', $storeId);
                    }
                    if ($moduleId) {
                        $query->where('module_id', $moduleId);
                    }
                }]);

            switch ($sortBy) {
                case 'oldest':
                    $brands = $brands->oldest();
                    break;
                case 'a_to_z':
                    $brands = $brands->orderBy('name', 'asc');
                    break;
                case 'z_to_a':
                    $brands = $brands->orderBy('name', 'desc');
                    break;
                case 'products_count':
                    $brands = $brands->orderBy('products_count', 'desc');
                    break;
                case 'newest':
                default:
                    $brands = $brands->latest();
                    break;
            }

            return $brands->get(['id', 'name', 'status', 'products_count']);
        });

        return response()->json($result, 200);
    }


    // Without Caching
    // public function getBrands(Request $request)
    // {
    //     $sortBy = $request->query('sort_by', 'newest');
    //     $storeId = $request->query('store_id');
    //     $brands = Brand::where('status', 1)
    //         ->withCount(['items as products_count' => function($query) use ($storeId) {
    //             $query->where('status', 1);
    //             if ($storeId) {
    //                 $query->where('store_id', $storeId);
    //             }
    //         }]);

    //     switch ($sortBy) {
    //         case 'oldest':
    //             $brands = $brands->oldest();
    //             break;
    //         case 'a_to_z':
    //             $brands = $brands->orderBy('name', 'asc');
    //             break;
    //         case 'z_to_a':
    //             $brands = $brands->orderBy('name', 'desc');
    //             break;
    //         case 'products_count':
    //             $brands = $brands->orderBy('products_count', 'desc');
    //             break;
    //         case 'newest':
    //         default:
    //             $brands = $brands->latest();
    //             break;
    //     }

    //     $result = $brands->get(['id', 'name', 'status', 'products_count']);
    //     return response()->json($result, 200);
    // }

    // With Caching
    public function getBrandItems(Request $request)
    {
        try {
            // Support both path parameter and query parameter for backward compatibility
            $brandId = $request->route('brand_id') ?? $request->query('brand_id');
            $status = $request->query('status', 1);
            $storeId = $request->query('store_id');
            if (!$brandId) {
                return response()->json(['success' => false, 'message' => 'brand_id is required'], 400);
            }
            $limit = (int) $request->query('limit', 20);
            $offset = (int) $request->query('offset', 0);
            
            // Support both header and query parameter for moduleId
            $moduleId = $request->header('moduleId') ?? $request->query('moduleId');
            
            if (!$moduleId) {
                return response()->json([
                    'errors' => [
                        ['code' => 'moduleId', 'message' => 'Module id required']
                    ]
                ], 400);
            }

            // aziz: Include moduleId in cache key to prevent cross-module cache pollution 🔥
            $cacheKey = "brand_items:module_{$moduleId}:brand_{$brandId}:status_{$status}:store_{$storeId}:limit_{$limit}:offset_{$offset}";

            // Cache duration in seconds (e.g., 2 hours)
            $cacheDuration = 7200;

            $result = Cache::remember($cacheKey, $cacheDuration, function () use ($brandId, $status, $storeId, $limit, $offset, $moduleId) {
                // aziz: Filter items by module_id - critical for proper filtering 🔥
                $query = Item::where('brand_id', $brandId)
                    ->when($moduleId, function($query) use ($moduleId) {
                        $query->where('module_id', $moduleId);
                    })
                    ->when($status !== null, function($query) use ($status) {
                        $query->where('status', $status);
                    })
                    ->when($storeId, function($query) use ($storeId) {
                        $query->where('store_id', $storeId);
                    });

                $total = $query->count();
                $items = $query->skip($offset)->take($limit)->get();

                Helpers::product_data_formatting($items, true, false, app()->getLocale());

                return [
                    'products_count' => $total,
                    'limit' => $limit,
                    'offset' => $offset,
                    'page_products_count' => $items->count(),
                    'products' => $items
                ];
            });

            return response()->json($result, 200);
        } catch (\Throwable $e) {
            \Log::error('getBrandItems ERROR', [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Internal error',
                'error' => app()->environment('production') ? null : $e->getMessage(),
            ], 500);
        }
    }

    // Without Caching
    //     public function getBrandItems(Request $request)
    // {
    //     $brandId = $request->query('brand_id');
    //     $status = $request->query('status', 1);
    //     $storeId = $request->query('store_id');
    //     if (!$brandId) {
    //         return response()->json(['error' => 'brand_id is required'], 400);
    //     }
    //     $limit = (int) $request->query('limit', 20);
    //     $offset = (int) $request->query('offset', 0);
    //     $query = Item::where('brand_id', $brandId)
    //         ->when($status !== null, function($query) use ($status) {
    //             $query->where('status', $status);
    //         })
    //         ->when($storeId, function($query) use ($storeId) {
    //             $query->where('store_id', $storeId);
    //         });
    //     $total = $query->count();
    //     $items = $query->skip($offset)->take($limit)->get();
    //     Helpers::product_data_formatting($items, true, false, app()->getLocale());
    //     return response()->json([
    //         'products_count' => $total,
    //         'limit' => $limit,
    //         'offset' => $offset,
    //         'page_products_count' => $items->count(),
    //         'products' => $items
    //     ], 200);
    // }


    // public function get_brands(Request $request,$search=null)
    // {

    //     try {
    //         $brand_default_status = BusinessSetting::where('key', 'brand_default_status')->first()?->value ?? 1;
    //         $brand_sort_by_general = PriorityList::where('name', 'brand_sort_by_general')->where('type','general')->first()?->value ?? '';
    //         $key = explode(' ', $search);

    //         $zone_id= $request->header('zoneId');
    //         $module_id= $request->header('moduleId');

    //         $brands = Brand::Active()
    //         ->withCount(['items' => function($query) use($zone_id, $module_id) {
    //             $query->whereHas('item.store', function($q) use($zone_id, $module_id) {
    //                 $q->whereIn('zone_id', json_decode($zone_id, true))
    //                 ->where('module_id', $module_id);
    //             });
    //         }])
    //         ->when($search, function($query)use($key){
    //             $query->where(function ($q) use ($key) {
    //                 foreach ($key as $value) {
    //                     $q->orWhere('name', 'like', "%". $value."%");
    //                 }
    //             });
    //         })
    //         ->when($brand_default_status  != 1 &&  $brand_sort_by_general == 'latest', function ($query) {
    //             $query->latest();
    //         })
    //         ->when($brand_default_status  != 1 &&  $brand_sort_by_general == 'oldest', function ($query) {
    //             $query->oldest();
    //         })
    //         ->when($brand_default_status  != 1 &&  $brand_sort_by_general == 'a_to_z', function ($query) {
    //             $query->orderby('name');
    //         })
    //         ->when($brand_default_status  != 1 &&  $brand_sort_by_general == 'z_to_a', function ($query) {
    //             $query->orderby('name','desc');
    //         })
    //         ->get();

    //         if($brand_default_status  != 1 &&  $brand_sort_by_general == 'order_count'){
    //             foreach ($brands as $brand) {
    //                 $productCountQuery = Item::active()
    //                     ->whereHas('ecommerce_item_details',function($q)use($brand){
    //                         return $q->whereHas('brand',function($q)use($brand){
    //                             return $q->when(is_numeric($brand->id),function ($qurey) use($brand){
    //                                 return $qurey->whereId($brand->id);
    //                             })
    //                                 ->when(!is_numeric($brand->id),function ($qurey) use($brand){
    //                                     $qurey->where('slug', $brand->id);
    //                                 });
    //                         });
    //                     })
    //                     ->withCount('orders');

    //                 $orderCount = $productCountQuery->sum('order_count');

    //                 $brand['order_count'] = $orderCount;
    //             }

    //             $brands = $brands->sortByDesc('order_count')->values()->all();
    //         }
    //         return response()->json($brands, 200);
    //     } catch (\Exception $e) {
    //         return response()->json([], 200);
    //     }
    // }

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

    //     $brand_item_default_status = BusinessSetting::where('key', 'brand_item_default_status')->first()?->value ?? 1;
    //     $brand_item_sort_by_general = PriorityList::where('name', 'brand_item_sort_by_general')->where('type','general')->first()?->value ?? '';
    //     $brand_item_sort_by_unavailable = PriorityList::where('name', 'brand_item_sort_by_unavailable')->where('type','unavailable')->first()?->value ?? '';
    //     $brand_item_sort_by_temp_closed = PriorityList::where('name', 'brand_item_sort_by_temp_closed')->where('type','temp_closed')->first()?->value ?? '';

    //     $zone_id= $request->header('zoneId');

    //     $type = $request->query('type', 'all');
    //     $limit = $request['limit'];
    //     $offset = $request['offset'];

    //     $query = Item::
    //     whereHas('module.zones', function($query)use($zone_id){
    //         $query->whereIn('zones.id', json_decode($zone_id, true));
    //     })
    //     ->whereHas('store', function($query)use($zone_id){
    //         $query->whereIn('zone_id', json_decode($zone_id, true))->whereHas('zone.modules',function($query){
    //             $query->when(config('module.current_module_data'), function($query){
    //                 $query->where('modules.id', config('module.current_module_data')['id']);
    //             });
    //         });
    //     })
    //     ->whereHas('ecommerce_item_details',function($q)use($id){
    //         return $q->whereHas('brand',function($q)use($id){
    //             return $q->when(is_numeric($id),function ($qurey) use($id){
    //                 return $qurey->whereId($id);
    //             })
    //             ->when(!is_numeric($id),function ($qurey) use($id){
    //                 $qurey->where('slug', $id);
    //             });
    //         });
    //     })
    //     ->select(['items.*'])
    //     ->selectSub(function ($subQuery) {
    //         $subQuery->selectRaw('active as temp_available')
    //             ->from('stores')
    //             ->whereColumn('stores.id', 'items.store_id');
    //     }, 'temp_available')
    //     ->active()->type($type);

    //     if ($brand_item_default_status == '1'){
    //         $query = $query->latest();
    //     } else {
    //         if(config('module.current_module_data')['module_type']  !== 'food'){
    //             if($brand_item_sort_by_unavailable == 'remove'){
    //                 $query = $query->where('stock', '>', 0);
    //             }elseif($brand_item_sort_by_unavailable == 'last'){
    //                 $query = $query->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END');
    //             }
    //         }

    //         if($brand_item_sort_by_temp_closed == 'remove'){
    //             $query = $query->having('temp_available', '>', 0);
    //         }elseif($brand_item_sort_by_temp_closed == 'last'){
    //             $query = $query->orderByDesc('temp_available');
    //         }

    //         if ($brand_item_sort_by_general == 'rating') {
    //             $query = $query->orderByDesc('avg_rating');
    //         } elseif ($brand_item_sort_by_general == 'review_count') {
    //             $query = $query->withCount('reviews')->orderByDesc('reviews_count');

    //         } elseif ($brand_item_sort_by_general == 'a_to_z') {
    //             $query = $query->orderBy('name');
    //         } elseif ($brand_item_sort_by_general == 'z_to_a') {
    //             $query = $query->orderByDesc('name');
    //         } elseif ($brand_item_sort_by_general == 'order_count') {
    //             $query = $query->orderByDesc('order_count');
    //         }

    //     }

    //     $paginator = $query->paginate($limit, ['*'], 'page', $offset);
    //     $data=[
    //         'total_size' => $paginator->total(),
    //         'limit' => $limit,
    //         'offset' => $offset,
    //         'products' => $paginator->items()
    //     ];
    //     $data['products'] = Helpers::product_data_formatting($data['products'] , true, false, app()->getLocale());
    //     return response()->json($data, 200);
    // }
}
