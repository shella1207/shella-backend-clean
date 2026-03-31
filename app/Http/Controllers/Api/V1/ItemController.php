<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Item;
use App\Models\Order;
use App\Models\Store;
use App\Models\Review;
use App\Models\Allergy;
use App\Models\Category;
use App\Models\Nutrition;
use App\Models\GenericName;
use App\Models\PriorityList;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Models\BusinessSetting;
use App\CentralLogics\StoreLogic;
use Illuminate\Support\Facades\DB;
use App\CentralLogics\ProductLogic;
use App\CentralLogics\CategoryLogic;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use App\Services\HighestPriceItemService;

class ItemController extends Controller
{
    public function get_new_searched_products(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:255',
            'product_arrangement' => 'nullable|in:popular,ascending,descending',
            'id_category' => 'nullable|integer',
            'id_stores' => 'nullable|integer',
            'min_price' => 'nullable|numeric',
            'max_price' => 'nullable|numeric',
            'discount' => 'nullable|in:0,1',
            'rating' => 'nullable|numeric|min:0|max:5', // aziz: Add minimum rating filter 🔥
            'dietary' => 'nullable|string|in:veg,non_veg,halal,organic,gluten_free,dairy_free,nut_free', // aziz: Add dietary filter 🔥
            'available_now' => 'nullable|boolean', // aziz: Add available_now filter 🔥
            'in_stock' => 'nullable|boolean', // aziz: Add in_stock filter 🔥
            'sort_by' => 'nullable|string|in:popularity,price_low,price_high,rating,newest', // aziz: Add sort_by parameter 🔥
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $product_search_default_status = BusinessSetting::where('key', 'product_search_default_status')->first()?->value ?? 1;
        $product_search_sort_by_unavailable = PriorityList::where('name', 'product_search_sort_by_unavailable')->where('type', 'unavailable')->first()?->value ?? '';
        $product_search_sort_by_temp_closed = PriorityList::where('name', 'product_search_sort_by_temp_closed')->where('type', 'temp_closed')->first()?->value ?? '';

        $zone_id = $request->header('zoneId');

        $limit = $request->input('limit', 10);
        $offset = $request->input('offset', 1);
        $product_arrangement = $request->input('product_arrangement');
        $category_id = $request->input('id_category');
        $store_id = $request->input('id_stores');
        $min_price = $request->input('min_price');
        $max_price = $request->input('max_price');
        $discount = $request->input('discount');
        $name = $request->input('name');
        $rating = $request->input('rating'); // aziz: Get rating filter 🔥
        $dietary = $request->input('dietary'); // aziz: Get dietary filter 🔥
        $available_now = $request->input('available_now'); // aziz: Get available_now filter 🔥
        $in_stock = $request->input('in_stock'); // aziz: Get in_stock filter 🔥
        $sort_by = $request->input('sort_by', 'popularity'); // aziz: Get sort_by parameter 🔥

        // Track filters applied for response
        $filters_applied = []; // aziz: Track applied filters 🔥

        $query = Item::active()
            ->with('store', function ($query) {
                $query->withCount(['campaigns' => function ($query) {
                    $query->Running();
                }]);
            })
            ->select(['items.*'])
            ->selectSub(function ($subQuery) {
                $subQuery->selectRaw('active as temp_available')
                    ->from('stores')
                    ->whereColumn('stores.id', 'items.store_id');
            }, 'temp_available');

        if ($product_search_default_status != '1') {
            if (config('module.current_module_data')['module_type'] !== 'food') {
                if ($product_search_sort_by_unavailable == 'remove') {
                    $query = $query->where('stock', '>', 0);
                } elseif ($product_search_sort_by_unavailable == 'last') {
                    $query = $query->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END');
                }
            }

            if ($product_search_sort_by_temp_closed == 'remove') {
                $query = $query->having('temp_available', '>', 0);
            } elseif ($product_search_sort_by_temp_closed == 'last') {
                $query = $query->orderByDesc('temp_available');
            }
        }

        if ($category_id) {
            $query = $query->whereHas('category', function ($q) use ($category_id) {
                return $q->whereId($category_id)->orWhere('parent_id', $category_id);
            });
        }

        if ($store_id) {
            $query = $query->where('store_id', $store_id);
        }

        $query = $query->whereHas('module.zones', function ($query) use ($zone_id) {
                $query->whereIn('zones.id', json_decode($zone_id, true));
            })
            ->whereHas('store', function ($query) use ($zone_id) {
                $query->when(config('module.current_module_data'), function ($query) {
                    $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules', function ($query) {
                        $query->where('modules.id', config('module.current_module_data')['id']);
                    });
                })->whereIn('zone_id', json_decode($zone_id, true));
            });

        if ($min_price !== null && $max_price !== null) {
            $query = $query->whereBetween('price', [$min_price, $max_price]);
            $filters_applied['price_range'] = ['min' => $min_price, 'max' => $max_price]; // aziz: Track price filter 🔥
        }

        // aziz: Add rating filter 🔥
        if ($rating !== null) {
            $query = $query->where('avg_rating', '>=', $rating);
            $filters_applied['rating'] = $rating;
        }

        // aziz: Add dietary filter 🔥
        if ($dietary) {
            switch ($dietary) {
                case 'veg':
                    $query = $query->where('veg', 1);
                    $filters_applied['dietary'] = 'veg';
                    break;
                case 'non_veg':
                    $query = $query->where('veg', 0);
                    $filters_applied['dietary'] = 'non_veg';
                    break;
                case 'halal':
                    $query = $query->where('is_halal', 1);
                    $filters_applied['dietary'] = 'halal';
                    break;
                case 'organic':
                    $query = $query->where('organic', 1);
                    $filters_applied['dietary'] = 'organic';
                    break;
                case 'gluten_free':
                    // Filter by allergies - items without gluten
                    $query = $query->whereDoesntHave('allergies', function ($q) {
                        $q->where('allergy', 'like', '%gluten%')
                          ->orWhere('allergy', 'like', '%wheat%');
                    });
                    $filters_applied['dietary'] = 'gluten_free';
                    break;
                case 'dairy_free':
                    // Filter by allergies - items without dairy
                    $query = $query->whereDoesntHave('allergies', function ($q) {
                        $q->where('allergy', 'like', '%dairy%')
                          ->orWhere('allergy', 'like', '%milk%')
                          ->orWhere('allergy', 'like', '%lactose%');
                    });
                    $filters_applied['dietary'] = 'dairy_free';
                    break;
                case 'nut_free':
                    // Filter by allergies - items without nuts
                    $query = $query->whereDoesntHave('allergies', function ($q) {
                        $q->where('allergy', 'like', '%nut%')
                          ->orWhere('allergy', 'like', '%peanut%')
                          ->orWhere('allergy', 'like', '%almond%');
                    });
                    $filters_applied['dietary'] = 'nut_free';
                    break;
            }
        }

        // aziz: Add in_stock filter 🔥
        if ($in_stock === true || $in_stock === '1') {
            $query = $query->where('stock', '>', 0);
            $filters_applied['in_stock'] = true;
        }

        // aziz: Add available_now filter 🔥
        if ($available_now === true || $available_now === '1') {
            $now = now();
            $currentTime = $now->format('H:i:s');
            $currentDay = strtolower($now->format('l'));
            
            $query = $query->where(function ($q) use ($currentTime, $currentDay) {
                // Check time restrictions
                $q->where(function ($timeQ) use ($currentTime) {
                    $timeQ->whereNull('available_time_starts')
                          ->orWhere('available_time_starts', '<=', $currentTime);
                })->where(function ($timeQ) use ($currentTime) {
                    $timeQ->whereNull('available_time_ends')
                          ->orWhere('available_time_ends', '>=', $currentTime);
                });
                
                // Check available days if set
                $q->where(function ($dayQ) use ($currentDay) {
                    $dayQ->whereNull('available_days')
                         ->orWhereJsonContains('available_days', $currentDay);
                });
                
                // Check stock
                $q->where(function ($stockQ) {
                    $stockQ->whereNull('stock')
                           ->orWhere('stock', '>', 0);
                });
            });
            $filters_applied['available_now'] = true;
        }

        // Name search
        $key = explode(' ', trim($name));
        $query = $query->where(function ($q) use ($key) {
            foreach ($key as $value) {
                $q->orWhere('name', 'like', "{$value}%");
            }
            $q->orWhereHas('translations', function ($q) use ($key) {
                $q->where('key', 'name')->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->orWhere('value', 'like', "%{$value}%");
                    }
                });
            });
        });

        //uncomment  only if start with and include search is mixed:
        // if (!empty($name)) {
        //     $query = $query->where(function ($q) use ($name) {
                // First, names that start with the search term
        //         $q->where('name', 'like', "{$name}%")
        //         ->orWhereHas('translations', function ($q) use ($name) {
        //             $q->where('key', 'name')->where('value', 'like', "{$name}%");
        //         })
                // Then, names that include the search term but not starting
        //         ->orWhere(function ($q) use ($name) {
        //             $q->where('name', 'like', "%{$name}%")
        //                 ->where('name', 'not like', "{$name}%");
        //         })
        //         ->orWhereHas('translations', function ($q) use ($name) {
        //             $q->where('key', 'name')
        //                 ->where('value', 'like', "%{$name}%")
        //                 ->where('value', 'not like', "{$name}%");
        //         });
        //     });
        // }

        if ($discount == '1') {
            $query = $query->Discounted()->orderBy('discount', 'desc');
        }

        // aziz: Enhanced sorting with sort_by parameter 🔥
        if ($sort_by) {
            switch ($sort_by) {
                case 'popularity':
                    $query = $query->popular();
                    $filters_applied['sort_by'] = 'popularity';
                    break;
                case 'price_low':
                    $query = $query->orderBy('price', 'asc');
                    $filters_applied['sort_by'] = 'price_low';
                    break;
                case 'price_high':
                    $query = $query->orderBy('price', 'desc');
                    $filters_applied['sort_by'] = 'price_high';
                    break;
                case 'rating':
                    $query = $query->orderBy('avg_rating', 'desc')->orderBy('rating_count', 'desc');
                    $filters_applied['sort_by'] = 'rating';
                    break;
                case 'newest':
                    $query = $query->orderBy('created_at', 'desc');
                    $filters_applied['sort_by'] = 'newest';
                    break;
            }
        } elseif ($product_arrangement == 'popular') {
            $query = $query->popular();
            $filters_applied['sort_by'] = 'popularity';
        } elseif ($product_arrangement == 'ascending') {
            $query = $query->orderBy('name', 'asc');
            $filters_applied['sort_by'] = 'name_asc';
        } elseif ($product_arrangement == 'descending') {
            $query = $query->orderBy('name', 'desc');
            $filters_applied['sort_by'] = 'name_desc';
        }

        $item_categories = $query->pluck('category_id')->toArray();
        $items = $query->paginate($limit, ['*'], 'page', $offset);
        $item_categories = array_unique($item_categories);

        $categories = Category::withCount(['products', 'childes'])->with(['childes' => function ($query) {
                $query->withCount(['products', 'childes']);
            }])
            ->where(['position' => 0, 'status' => 1])
            ->when(config('module.current_module_data'), function ($query) {
                $query->module(config('module.current_module_data')['id']);
            })
            ->whereIn('id', $item_categories)
            ->orderBy('priority', 'desc')->get();

        // Process items to show only highest priced versions
        $highestPriceService = new HighestPriceItemService();
        $processedItems = $highestPriceService->processPaginatedItems($items);

        $data = [
            'total_size' => $processedItems->total(),
            'limit' => $limit,
            'offset' => $offset,
            'products' => $processedItems->items(),
            'categories' => $categories,
            'filters_applied' => $filters_applied, // aziz: Add filters_applied object 🔥
        ];

        $data['products'] = Helpers::product_data_formatting($data['products'], true, false, app()->getLocale());
        return response()->json($data, 200);
    }

    public function get_latest_products(Request $request)
    {
        // aziz (24yo dev): items/latest validator got trust issues so we merge query+body 💀
        // Sometimes $request->all() doesn't include query params, so merge them explicitly
        $allParams = array_merge($request->all(), $request->query());
        
        // HARDEN: Normalize category_id - treat string "null", empty, or missing as "All Categories"
        if (isset($allParams['category_id'])) {
            $catId = $allParams['category_id'];
            if ($catId === 'null' || $catId === '' || $catId === null) {
                $allParams['category_id'] = null;
                // Also set in request for consistency
                $request->merge(['category_id' => null]);
            }
        }
        
        // aziz: Debug logging to see what we're receiving 🔥
        \Log::info('ItemController::get_latest_products - Request parameters', [
            'query_params'  => $request->query(),
            'all_params'    => $request->all(),
            'merged_params' => $allParams,
            'store_id'      => $request->input('store_id'),
            'category_id'   => $request->input('category_id'),
            'limit'         => $request->input('limit'),
            'offset'        => $request->input('offset'),
        ]);
        
        // Set defaults for limit and offset before validation
        $allParams['limit'] = $allParams['limit'] ?? 20;
        $allParams['offset'] = $allParams['offset'] ?? 1;
        
        $validator = Validator::make($allParams, [
            'store_id'    => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'limit'       => 'required|integer|min:1',
            'offset'      => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            \Log::error('ItemController::get_latest_products - Validation failed', [
                'errors' => $validator->errors()->toArray(),
                'query_params' => $request->query(),
                'all_params' => $request->all(),
            ]);
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        
        // Aziz - FIX: Ensure module context is set from header if middleware didn't set it
        if ($request->hasHeader('moduleId') && !config('module.current_module_data')) {
            $module = \App\Models\Module::find($request->header('moduleId'));
            if ($module) {
                \Config::set('module.current_module_data', $module);
                \Log::info('ItemController::get_latest_products - Module context set from header', [
                    'module_id' => $module->id,
                    'module_name' => $module->module_name
                ]);
            }
        }
        
        $zone_id   = $request->header('zoneId');
        $type      = $request->input('type', 'all');
        $product_id = $request->input('product_id') ?? null;
        $min       = $request->input('min_price');
        $max       = $request->input('max_price');

        // aziz: FIX - Use input() consistently for all query parameters 🔥
        // aziz: Use ONLY the requested store_id, NOT grouped stores 🔥
        // aziz: Each store page shows ONLY its own items, grouping only affects store listings 💀
        $storeId     = $request->input('store_id');
        // HARDEN: Normalize category_id - treat string "null", empty, or missing as "All Categories"
        $category_id = $request->input('category_id');
        if ($category_id === 'null' || $category_id === '' || $category_id === null) {
            $category_id = null;
        } else {
            $category_id = (int) $category_id;
        }
        
        // aziz: DEBUG - Log store items query for troubleshooting 🔥
        if ($storeId) {
            \Log::info('ItemController::get_latest_products - Store items query', [
                'store_id' => $storeId,
                'category_id' => $category_id,
                'module_id' => $request->header('moduleId'),
                'zone_id' => $zone_id,
                'type' => $type,
            ]);
        }

        // aziz (24yo dev): hard-cap page size so Flutter doesn't yeet 200+ rows on 80k items store 🤦‍♂️
        $requestedLimit = (int) ($request->input('limit', 20));
        $minLimit       = 1;
        $maxLimit       = (int) config('items_latest.max_limit', 50);
        $limit          = max($minLimit, min($requestedLimit, $maxLimit));

        if ($requestedLimit !== $limit) {
            \Log::info('ItemController::get_latest_products - Limit clamped for performance', [
                'requested_limit' => $requestedLimit,
                'effective_limit' => $limit,
                'max_limit'       => $maxLimit,
                'store_id'        => $storeId,
                'category_id'     => $category_id,
            ]);
        }

        $offset = (int) $request->input('offset', 1);

        // aziz: PHASE 2 OPTIMIZATION - Extract mode and locale BEFORE calling ProductLogic 🔥
        $mode = $request->header('X-Response-Mode', 'standard');
        $locale = $request->header('X-localization', app()->getLocale());
        
        // PHASE 2 FIX: Pass locale and mode to ProductLogic so it can eager load filtered translations 🔥
        $items = ProductLogic::get_latest_products($zone_id, $limit, $offset, $storeId, $category_id, $type, $min, $max, $product_id, $locale, $mode);
        
        // PHASE 2 FIX: In minimal mode, skip heavy category loading (withCount adds many queries)
        if ($mode === 'minimal') {
            // Only return category IDs, not full category objects with counts
            $items['categories'] = [];
        } else {
            $items['categories'] = $items['categories'];
        }
        
        // GOD MODE FIX: Use ItemSummaryResource by default (no full variations/addons) 💀
        // Before: product_data_formatting() includes full variations/addons arrays (~40KB per item)
        // After: ItemSummaryResource returns only has_variations/has_add_ons flags (~2KB per item)
        // Saves ~95% bandwidth for list views 🚀
        
        if (!empty($items['products'])) {
            // Ensure categories are attached if needed (for backward compatibility)
            $products = collect($items['products']);
            $categoryIds = $products->pluck('category_id')->filter()->unique()->toArray();
            
            // Only batch load categories if not already loaded and not in minimal mode
            if (!empty($categoryIds) && $mode !== 'minimal') {
                $loadedCategoryIds = $products->filter(function($p) {
                    return $p->relationLoaded('category') && $p->category;
                })->pluck('category.id')->toArray();
                
                $missingCategoryIds = array_diff($categoryIds, $loadedCategoryIds);
                
                if (!empty($missingCategoryIds)) {
                    $categories = \App\Models\Category::whereIn('id', $missingCategoryIds)
                        ->select(['id', 'name'])
                        ->get()
                        ->keyBy('id');
                    
                    // Attach missing categories to products
                    foreach ($items['products'] as $product) {
                        if (!$product->relationLoaded('category') && isset($categories[$product->category_id])) {
                            $product->setRelation('category', $categories[$product->category_id]);
                        }
                    }
                }
            }
            
            // PHASE 2: THE ATOMIC ITEM RESOURCE - Use SlimItemResource for 95% payload reduction 🔥
            // Returns ONLY: id, name, image_full_url, price, discount, avg_rating
            $items['products'] = \App\Http\Resources\SlimItemResource::collection($items['products']);
        } else {
            $items['products'] = [];
        }
        
        return response()->json($items, 200);
    }

    public function get_new_products(Request $request)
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
        $product_id = $request->query('product_id')??null;
        $min = $request->query('min_price');
        $max = $request->query('max_price');
        $limit = isset($request['limit'])?$request['limit']:50;
        $offset = isset($request['offset'])?$request['offset']:1;

        $items = ProductLogic::get_new_products($zone_id, $type,$min,$max,$product_id,$limit,$offset);
        $items['categories'] = $items['categories'];
        $items['products'] = Helpers::product_data_formatting($items['products'], true, false, app()->getLocale());
        return response()->json($items, 200);
    }

    public function get_searched_products(Request $request)
    {
        // dd($request->all());
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $validator = Validator::make($request->all(), [
            'name' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }


        $product_search_default_status =BusinessSetting::where('key', 'product_search_default_status')->first()?->value ?? 1;
        $product_search_sort_by_general =PriorityList::where('name', 'product_search_sort_by_general')->where('type','general')->first()?->value ?? '';
        $product_search_sort_by_unavailable =PriorityList::where('name', 'product_search_sort_by_unavailable')->where('type','unavailable')->first()?->value ?? '';
        $product_search_sort_by_temp_closed =PriorityList::where('name', 'product_search_sort_by_temp_closed')->where('type','temp_closed')->first()?->value ?? '';


        $zone_id = $request->header('zoneId');

        $key = explode(' ', $request['name']);

        $limit = $request['limit']??10;
        $offset = $request['offset']??1;
        $category_ids = $request['category_ids']?(is_array($request['category_ids'])?$request['category_ids']:json_decode($request['category_ids'])):'';
        $filter = $request['filter']?(is_array($request['filter'])?$request['filter']:str_getcsv(trim($request['filter'], "[]"), ',')):'';
        $type = $request->query('type', 'all');
        $min = $request->query('min_price');
        $max = $request->query('max_price');
        $rating_count = $request->query('rating_count');

        $query = Item::active()->type($type)
        ->with('store', function($query){
            $query->withCount(['campaigns'=> function($query){
                $query->Running();
            }]);
        })
        ->select(['items.*'])
        ->selectSub(function ($subQuery) {
            $subQuery->selectRaw('active as temp_available')
                ->from('stores')
                ->whereColumn('stores.id', 'items.store_id');
        }, 'temp_available');


        if ($product_search_default_status != '1'){
            if(config('module.current_module_data')['module_type']  !== 'food'){
                if($product_search_sort_by_unavailable == 'remove'){
                    $query = $query->where('stock', '>', 0);
                }elseif($product_search_sort_by_unavailable == 'last'){
                    $query = $query->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END');
                }

            }

            if($product_search_sort_by_temp_closed == 'remove'){
                $query = $query->having('temp_available', '>', 0);
            }elseif($product_search_sort_by_temp_closed == 'last'){
                $query = $query->orderByDesc('temp_available');
            }
        }


        $query= $query->when($request->category_id, function($query)use($request){
            $query->whereHas('category',function($q)use($request){
                return $q->whereId($request->category_id)->orWhere('parent_id', $request->category_id);
            });
        })
        ->when($category_ids, function($query)use($category_ids){
            $query->whereHas('category',function($q)use($category_ids){
                return $q->whereIn('id',$category_ids)->orWhereIn('parent_id', $category_ids);
            });
        })
        ->when($request->store_id, function($query) use($request){
            return $query->where('store_id', $request->store_id);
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
        ->where(function ($q) use ($key) {
            foreach ($key as $value) {
                $q->orWhere('name', 'like', "%{$value}%");
            }

            $relationships = [
                'translations' => 'value',
                'tags' => 'tag',
                'nutritions' => 'nutrition',
                'allergies' => 'allergy',
                'category.parent' => 'name',
                'category' => 'name',
                'generic' => 'generic_name',
                'ecommerce_item_details.brand' => 'name',
                'pharmacy_item_details.common_condition' => 'name',
            ];
            $q->applyRelationShipSearch(relationships:$relationships ,searchParameter:$key);
        })
        ->when($rating_count, function($query) use ($rating_count){
            $query->where('avg_rating', '>=' , $rating_count);
        })
        ->when($min && $max, function($query)use($min,$max){
            $query->whereBetween('price',[$min,$max]);
        })
        ->orderByRaw("FIELD(name, ?) DESC", [$request['name']])

        ->when($filter&&in_array('top_rated',$filter),function ($qurey){
            $qurey->withCount('reviews')->orderBy('reviews_count','desc');
        })
        ->when($filter&&in_array('popular',$filter),function ($qurey){
            $qurey->popular();
        })
        ->when($filter&&in_array('discounted',$filter),function ($qurey){
            $qurey->Discounted()->orderBy('discount','desc');
        })
        ->when($filter&&in_array('high',$filter),function ($qurey){
            $qurey->orderBy('price', 'desc');
        })
        ->when($filter&&in_array('low',$filter),function ($qurey){
            $qurey->orderBy('price', 'asc');
        });


        $item_categories=  $query->pluck('category_id')->toArray();
        $items = $query->paginate($limit, ['*'], 'page', $offset);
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
        $processedItems = $highestPriceService->processPaginatedItems($items);

        $data =  [
            'total_size' => $processedItems->total(),
            'limit' => $limit,
            'offset' => $offset,
            'products' => $processedItems->items(),
            'categories'=>$categories
        ];

        $data['products'] = Helpers::product_data_formatting($data['products'], true, false, app()->getLocale());
        return response()->json($data, 200);
    }

    public function get_searched_products_suggestion(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $validator = Validator::make($request->all(), [
            'name' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $zone_id = $request->header('zoneId');

        $key = explode(' ', $request['name']);

        $limit = $request['limit']??10;
        $offset = $request['offset']??1;

        $type = $request->query('type', 'all');

        $items = Item::active()->type($type)

        ->when($request->category_id, function($query)use($request){
            $query->whereHas('category',function($q)use($request){
                return $q->whereId($request->category_id)->orWhere('parent_id', $request->category_id);
            });
        })
        ->when($request->store_id, function($query) use($request){
            return $query->where('store_id', $request->store_id);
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
        ->where(function ($q) use ($key) {
            foreach ($key as $value) {
                $q->orWhere('name', 'like', "%{$value}%");
            }
            $q->orWhereHas('translations',function($query)use($key){
                $query->where(function($q)use($key){
                    foreach ($key as $value) {
                        $q->where('value', 'like', "%{$value}%");
                    };
                });
            });
            $q->orWhereHas('tags',function($query)use($key){
                $query->where(function($q)use($key){
                    foreach ($key as $value) {
                        $q->where('tag', 'like', "%{$value}%");
                    };
                });
            });
            $q->orWhereHas('nutritions',function($query)use($key){
                $query->where(function($q)use($key){
                    foreach ($key as $value) {
                        $q->where('nutrition', 'like', "%{$value}%");
                    };
                });
            });
            $q->orWhereHas('allergies',function($query)use($key){
                $query->where(function($q)use($key){
                    foreach ($key as $value) {
                        $q->where('allergy', 'like', "%{$value}%");
                    };
                });
            });
            $q->orWhereHas('generic',function($query)use($key){
                $query->where(function($q)use($key){
                    foreach ($key as $value) {
                        $q->where('generic_name', 'like', "%{$value}%");
                    };
                });
            });
        })->select(['name','image'])

        ->paginate($limit, ['*'], 'page', $offset);

        $data =  [
            'total_size' => $items->total(),
            'limit' => $limit,
            'offset' => $offset,
            'products' => $items->items()
        ];

        return response()->json($data, 200);
    }

    // With Caching
    public function get_popular_products(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            return response()->json([
                'errors' => [['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]]
            ], 403);
        }

        $type = $request->query('type', 'all');
        $zone_id = $request->header('zoneId');
        $limit = $request->query('limit', 10);
        $offset = $request->query('offset', 0);
        $locale = app()->getLocale();

        // Unique Redis cache key
        $cacheKey = 'popular_products_' . md5($zone_id . '_' . $type . '_' . $limit . '_' . $offset . '_' . $locale);

        $items = Cache::remember($cacheKey, now()->addHours(5), function () use ($zone_id, $limit, $offset, $type, $locale) {
            // Preload settings
            $settings = \App\Models\BusinessSetting::whereIn('key', ['popular_item_default_status'])
                ->pluck('value', 'key');

            $priorityLists = \App\Models\PriorityList::whereIn('name', [
                'popular_item_sort_by_general',
                'popular_item_sort_by_unavailable',
                'popular_item_sort_by_temp_closed'
            ])->pluck('value', 'name');

            $data = ProductLogic::popular_products(
                $zone_id,
                $limit,
                $offset,
                $type,
                $settings,
                $priorityLists
            );

            // PHASE 2: THE ATOMIC ITEM RESOURCE - Use SlimItemResource for 95% payload reduction 🔥
            // Returns ONLY: id, name, image_full_url, price, discount, avg_rating
            if (isset($data['products']) && is_array($data['products'])) {
                $data['products'] = \App\Http\Resources\SlimItemResource::collection($data['products']);
            }
            return $data;
        });

        return response()->json($items, 200);
    }

    // Without Caching
    // public function get_popular_products(Request $request)
    // {
    //     if (!$request->hasHeader('zoneId')) {
    //         return response()->json([
    //             'errors' => [['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]]
    //         ], 403);
    //     }

    //     $type = $request->query('type', 'all');
    //     $zone_id = $request->header('zoneId');

    //     // Preload settings in one query
    //     $settings = \App\Models\BusinessSetting::whereIn('key', ['popular_item_default_status'])
    //         ->pluck('value', 'key');

    //     $priorityLists = \App\Models\PriorityList::whereIn('name', [
    //         'popular_item_sort_by_general',
    //         'popular_item_sort_by_unavailable',
    //         'popular_item_sort_by_temp_closed'
    //     ])->pluck('value', 'name');

    //     $items = ProductLogic::popular_products(
    //         $zone_id,
    //         $request['limit'],
    //         $request['offset'],
    //         $type,
    //         $settings,
    //         $priorityLists
    //     );

    //     $items['products'] = Helpers::product_data_formatting($items['products'], true, false, app()->getLocale());
    //     return response()->json($items, 200);
    // }

    // With Caching
    public function get_most_reviewed_products(Request $request)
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
        $limit = $request->query('limit', 10);
        $offset = $request->query('offset', 0);
        $locale = app()->getLocale();

        // Redis cache key based on zone, type, limit, offset, and locale
        $cacheKey = 'most_reviewed_products_' . md5($zone_id . '_' . $type . '_' . $limit . '_' . $offset . '_' . $locale);

        $items = Cache::remember($cacheKey, now()->addHours(5), function () use ($zone_id, $limit, $offset, $type, $locale) {
            $data = ProductLogic::most_reviewed_products($zone_id, $limit, $offset, $type);
            $data['categories'] = $data['categories'] ?? [];
            $data['products'] = Helpers::product_data_formatting($data['products'], true, false, $locale);
            return $data;
        });

        return response()->json($items, 200);
    }

    // Without Caching
    // public function get_most_reviewed_products(Request $request)
    // {
    //     if (!$request->hasHeader('zoneId')) {
    //         $errors = [];
    //         array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
    //         return response()->json([
    //             'errors' => $errors
    //         ], 403);
    //     }

    //     $type = $request->query('type', 'all');

    //     $zone_id= $request->header('zoneId');
    //     $items = ProductLogic::most_reviewed_products($zone_id, $request['limit'], $request['offset'], $type);
    //     $items['categories'] = $items['categories'] ?? [];
    //     $items['products'] = Helpers::product_data_formatting($items['products'], true, false, app()->getLocale());
    //     return response()->json($items, 200);
    // }

    public function get_discounted_products(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $type = $request->query('type', 'all');
        $category_ids = $request->query('category_ids', '');
        $store_id = $request->query('store_id');

        $zone_id= $request->header('zoneId');
        $items = ProductLogic::discounted_products($zone_id, $request['limit'], $request['offset'], $type, $category_ids, null, null, null, null, null, $store_id);
        $items['products'] = Helpers::product_data_formatting($items['products'], true, false, app()->getLocale());
        return response()->json($items, 200);
    }

    public function get_cart_suggest_products(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $zone_id = $request->header('zoneId');

        $type = $request->query('type', 'all');
        $recommended = $request->query('recommended');

        $items = ProductLogic::cart_suggest_products($zone_id, $request['store_id'], $request['limit'], $request['offset'], $type,$recommended);
        $items['items'] = Helpers::product_data_formatting($items['items'], true, false, app()->getLocale());
        return response()->json($items, 200);
    }

    // With Caching
    public function get_product($id)
    {
        try {
            $locale = app()->getLocale();
            $moduleData = config('module.current_module_data');
            $moduleId = is_object($moduleData) ? ($moduleData->id ?? 'default') : ($moduleData['id'] ?? 'default');

            // Generate a unique Redis cache key for this product (based on ID or slug, module, and locale)
            $cacheKey = 'product_' . md5($id . '_' . $moduleId . '_' . $locale);

            $item = Cache::remember($cacheKey, now()->addHours(2), function () use ($id, $locale, $moduleId) {
                // aziz: Load presets for food module items - needed for variations/presets/choices 🔥
                // aziz: FIX - Add store and module eager loading to prevent N+1 queries 🔥
                $item = Item::withCount('whislists')
                    ->with(['tags','nutritions','allergies','reviews','reviews.customer','presets','store','module'])
                    ->active()
                    ->when($moduleId && $moduleId !== 'default', function ($query) use ($moduleId) {
                        $query->module($moduleId);
                    })
                    ->when(is_numeric($id), function ($query) use ($id) {
                        $query->where('id', $id);
                    })
                    ->when(!is_numeric($id), function ($query) use ($id) {
                        $query->where('slug', $id);
                    })
                    ->first();

                if (!$item) {
                    throw new \Exception('Item not found');
                }

                // aziz: Return minimal store_details for item details - no need for full store object with campaigns/schedules/etc 🔥
                // aziz: This prevents bloating the response with 3000+ lines of unnecessary store data 💀
                $store = \App\Models\Store::select(['id', 'name', 'logo', 'slug', 'module_id', 'zone_id'])
                    ->where('id', $item->store_id)
                    ->first();
                
                $storeDetails = null;
                if ($store) {
                    // aziz: Use the model's logo_full_url accessor for proper URL generation 🔥
                    $storeDetails = [
                        'id' => $store->id,
                        'name' => $store->name,
                        'logo' => $store->logo,
                        'logo_full_url' => $store->logo_full_url,
                        'slug' => $store->slug,
                        'module_id' => $store->module_id,
                        'zone_id' => $store->zone_id,
                    ];
                }

                $formattedItem = Helpers::product_data_formatting($item, false, false, $locale);
                // aziz: Always return object, never null - Flutter expects object! Ensure it's always included 🛡️
                // aziz: But keep it minimal - just essential fields, not full store with all relationships 🔥
                $formattedItem['store_details'] = $storeDetails ?? ['id' => null, 'name' => null];
                
                // aziz: Ensure has_variations flag is included for smart-routing in Flutter UI 🔥
                // This flag helps Flutter decide whether to open Simple or Complex detail page
                if (!isset($formattedItem['has_variations'])) {
                    $formattedItem['has_variations'] = $item->has_variations;
                }
                
                // aziz: Add recommended items for this item 🔥
                // Get recommended item IDs from item_recommendations table
                $recommendedItemIds = DB::table('item_recommendations')
                    ->where('item_id', $item->id)
                    ->orderBy('position')
                    ->pluck('recommended_item_id')
                    ->toArray();
                
                if (!empty($recommendedItemIds)) {
                    // Load recommended items with all necessary relations
                    // aziz: FIX - Add store and module eager loading to prevent N+1 queries 🔥
                    $recommendedItems = Item::with(['tags', 'nutritions', 'allergies', 'presets', 'store', 'module'])
                        ->whereIn('id', $recommendedItemIds)
                        ->active()
                        ->get();
                    
                    // Format recommended items same way as main item
                    $formattedItem['recommended_items'] = Helpers::product_data_formatting($recommendedItems, true, false, $locale);
                } else {
                    $formattedItem['recommended_items'] = [];
                }

                return $formattedItem;
            });

            // aziz: Add debug header for item type classification (Simple vs Complex) 🔥
            $itemType = ($item['has_variations'] ?? false) ? 'Complex' : 'Simple';

            return response()->json($item, 200)
                ->header('X-Item-Type', $itemType);

        } catch (\Exception $e) {
            return response()->json([
                'errors' => ['code' => 'product-001', 'message' => translate('messages.not_found')]
            ], 404);
        }
    }

    // Without Caching
    // public function get_product($id)
    // {
    //     try {

    //         $item = Item::withCount('whislists')->with(['tags','nutritions','allergies','reviews','reviews.customer'])->active()
    //         ->when(config('module.current_module_data'), function($query){
    //             $query->module(config('module.current_module_data')['id']);
    //         })
    //         ->when(is_numeric($id),function ($qurey) use($id){
    //             $qurey-> where('id', $id);
    //         })
    //         ->when(!is_numeric($id),function ($qurey) use($id){
    //             $qurey-> where('slug', $id);
    //         })
    //         ->first();
    //         $store = StoreLogic::get_store_details($item->store_id);
    //         if($store)
    //         {
    //             $category_ids = DB::table('items')
    //             ->join('categories', 'items.category_id', '=', 'categories.id')
    //             ->selectRaw('categories.position as positions, IF((categories.position = "0"), categories.id, categories.parent_id) as categories')
    //             ->where('items.store_id', $item->store_id)
    //             ->where('categories.status',1)
    //             ->groupBy('categories','positions')
    //             ->get();

    //             $store = Helpers::store_data_formatting($store);
    //             $store['category_ids'] = array_map('intval', $category_ids->pluck('categories')->toArray());
    //             $store['category_details'] = Category::whereIn('id',$store['category_ids'])->get();
    //             $store['price_range']  = Item::withoutGlobalScopes()->where('store_id', $item->store_id)
    //             ->select(DB::raw('MIN(price) AS min_price, MAX(price) AS max_price'))
    //             ->get(['min_price','max_price'])->toArray();
    //         }
    //         $item = Helpers::product_data_formatting($item, false, false, app()->getLocale());
    //         $item['store_details'] = $store;
    //         return response()->json($item, 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'errors' => ['code' => 'product-001', 'message' => translate('messages.not_found')]
    //         ], 404);
    //     }
    // }

    public function get_related_products(Request $request,$id)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $zone_id= $request->header('zoneId');
        if (Item::find($id)) {
            $items = ProductLogic::get_related_products($zone_id,$id);
            $items = Helpers::product_data_formatting($items, true, false, app()->getLocale());
            return response()->json($items, 200);
        }
        return response()->json([
            'errors' => ['code' => 'product-001', 'message' => translate('messages.not_found')]
        ], 404);
    }
    public function get_related_store_products(Request $request,$id)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $zone_id= $request->header('zoneId');
        if (Item::find($id)) {
            $items = ProductLogic::get_related_store_products($zone_id,$id);
            $items = Helpers::product_data_formatting($items, true, false, app()->getLocale());
            return response()->json($items, 200);
        }
        return response()->json([
            'errors' => ['code' => 'product-001', 'message' => translate('messages.not_found')]
        ], 404);
    }

    public function get_recommended(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        try {
            $type = $request->query('type', 'all');
            $filter = $request->query('filter', 'all');

            $zone_id= $request->header('zoneId');
            $store_id = $request->input('store_id');
            
            // aziz: DEBUG - Log recommended items query for troubleshooting 🔥
            \Log::info('ItemController::get_recommended - Query params', [
                'store_id' => $store_id,
                'zone_id' => $zone_id,
                'module_id' => $request->header('moduleId'),
                'type' => $type,
                'filter' => $filter,
                'limit' => $request->input('limit'),
                'offset' => $request->input('offset'),
            ]);
            
            $items = ProductLogic::recommended_items($zone_id, $store_id, $request->input('limit'), $request->input('offset'), $type, $filter);
            
            // PHASE 2: THE ATOMIC ITEM RESOURCE - Use SlimItemResource for 95% payload reduction 🔥
            // Returns ONLY: id, name, image_full_url, price, discount, avg_rating
            // aziz: FIX - Flutter expects 'products' not 'items'! 🔥
            $products = collect($items['items'] ?? []);
            $items['products'] = \App\Http\Resources\SlimItemResource::collection($products);
            unset($items['items']); // Remove 'items' key to avoid confusion
            
            return response()->json($items, 200);
        } catch (\Exception $e) {
            \Log::error('ItemController::get_recommended - Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'store_id' => $request->input('store_id'),
                'zone_id' => $request->header('zoneId'),
            ]);
            
            // aziz: Return empty result instead of 500 error 🔥
            return response()->json([
                'total_size' => 0,
                'limit' => $request->input('limit', 50),
                'offset' => $request->input('offset', 1),
                'products' => []
            ], 200);
        }
    }

    public function get_set_menus()
    {
        try {
            $items = Helpers::product_data_formatting(Item::active()->with(['rating'])->where(['set_menu' => 1, 'status' => 1])->get(), true, false, app()->getLocale());
            return response()->json($items, 200);
        } catch (\Exception $e) {
            return response()->json([
                'errors' => ['code' => 'product-001', 'message' => 'Set menu not found!']
            ], 404);
        }
    }

    public function get_product_reviews(Request $request, $item_id)
    {
        // aziz: Enhanced reviews endpoint with sorting, filtering, and summary 🔥
        $validator = Validator::make($request->all(), [
            'limit' => 'nullable|integer|min:1|max:100',
            'offset' => 'nullable|integer|min:1',
            'sort_by' => 'nullable|string|in:recent,helpful,rating_high,rating_low',
            'filter_by_rating' => 'nullable|integer|in:1,2,3,4,5',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $limit = $request->input('limit', 10);
        $offset = $request->input('offset', 1);
        $sort_by = $request->input('sort_by', 'recent');
        $filter_by_rating = $request->input('filter_by_rating');
        $user_id = $request->user() ? $request->user()->id : null;

        // Get all reviews for this item (for summary calculation)
        $allReviews = Review::where('item_id', $item_id)->active()->get();

        // Build query with filters
        $query = Review::with(['customer', 'item'])
            ->where('item_id', $item_id)
            ->active();

        // Filter by rating
        if ($filter_by_rating !== null) {
            $query->where('rating', $filter_by_rating);
        }

        // Sort by
        switch ($sort_by) {
            case 'helpful':
                $query->orderBy('helpful_count', 'desc')->orderBy('created_at', 'desc');
                break;
            case 'rating_high':
                $query->orderBy('rating', 'desc')->orderBy('created_at', 'desc');
                break;
            case 'rating_low':
                $query->orderBy('rating', 'asc')->orderBy('created_at', 'desc');
                break;
            case 'recent':
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        // Paginate
        $reviews = $query->paginate($limit, ['*'], 'page', $offset);
        $total = $reviews->total();

        // Calculate review summary
        $summary = [
            'total_reviews' => $allReviews->count(),
            'average_rating' => $allReviews->count() > 0 
                ? round($allReviews->avg('rating'), 2) 
                : 0,
            'rating_distribution' => [
                '5' => $allReviews->where('rating', 5)->count(),
                '4' => $allReviews->where('rating', 4)->count(),
                '3' => $allReviews->where('rating', 3)->count(),
                '2' => $allReviews->where('rating', 2)->count(),
                '1' => $allReviews->where('rating', 1)->count(),
            ],
            'verified_purchases' => $allReviews->where('verified_purchase', true)->count(),
        ];

        // Format reviews
        $storage = [];
        foreach ($reviews as $temp) {
            $temp['attachment'] = json_decode($temp['attachment']);
            
            // Anonymize user name (show first name + first letter of last name)
            $userName = null;
            if ($temp->customer) {
                $fullName = $temp->customer->f_name . ' ' . $temp->customer->l_name;
                $nameParts = explode(' ', trim($fullName));
                if (count($nameParts) > 1) {
                    $firstName = $nameParts[0];
                    $lastInitial = substr($nameParts[count($nameParts) - 1], 0, 1);
                    $userName = $firstName . ' ' . strtoupper($lastInitial) . '.';
                } else {
                    $userName = $nameParts[0];
                }
            }
            $temp['user_name'] = $userName;
            $temp['user_name_anonymized'] = true;

            // Add item name
            $temp['item_name'] = null;
            if($temp->item)
            {
                $temp['item_name'] = $temp->item->name;
                if(count($temp->item->translations)>0)
                {
                    $translate = array_column($temp->item->translations->toArray(), 'value', 'key');
                    $temp['item_name'] = $translate['name'];
                }
            }

            // Add helpful flag (if user is logged in)
            $temp['is_helpful'] = $user_id ? $temp->isHelpfulBy($user_id) : false;

            // Ensure helpful_count and verified_purchase are included
            $temp['helpful_count'] = $temp->helpful_count ?? 0;
            $temp['verified_purchase'] = $temp->verified_purchase ?? false;

            // Hide customer details for privacy
            unset($temp['customer']);
            unset($temp['item']);
            array_push($storage, $temp);
        }

        $data =  [
            'total_size' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'summary' => $summary,
            'reviews' => $storage
        ];

        return response()->json($data, 200);
    }

    public function get_product_rating($id)
    {
        try {
            $item = Item::find($id);
            $overallRating = ProductLogic::get_overall_rating($item->reviews);
            return response()->json(floatval($overallRating[0]), 200);
        } catch (\Exception $e) {
            return response()->json(['errors' => $e], 403);
        }
    }

    public function submit_product_review(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'item_id' => 'required',
            'order_id' => 'required',
            'rating' => 'required|numeric|max:5',
        ]);

        $order = Order::find($request->order_id);
        if (isset($order) == false) {
            $validator->errors()->add('order_id', translate('messages.order_data_not_found'));
        }

        $item = Item::find($request->item_id);
        if (isset($order) == false) {
            $validator->errors()->add('item_id', translate('messages.item_not_found'));
        }

        $multi_review = Review::where(['item_id' => $request->item_id, 'user_id' => $request->user()->id, 'order_id'=>$request->order_id])->first();
        if (isset($multi_review)) {
            return response()->json([
                'errors' => [
                    ['code'=>'review','message'=> translate('messages.already_submitted')]
                ]
            ], 403);
        } else {
            $review = new Review;
        }

        if ($validator->errors()->count() > 0) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $image_array = [];
        if (!empty($request->file('attachment'))) {
            foreach ($request->file('attachment') as $image) {
                if ($image != null) {
                    if (!Storage::disk('public')->exists('review')) {
                        Storage::disk('public')->makeDirectory('review');
                    }
                    array_push($image_array, Storage::disk('public')->put('review', $image));
                }
            }
        }

        $order?->OrderReference?->update([
            'is_reviewed' => 1
        ]);

        $review->user_id = $request->user()->id;
        $review->item_id = $request->item_id;
        $review->order_id = $request->order_id;
        $review->module_id = $order->module_id;
        $review->comment = $request?->comment;
        $review->rating = $request->rating;
        $review->attachment = json_encode($image_array);
        
        // aziz: Set verified_purchase to true if order exists and belongs to user 🔥
        // This marks reviews from actual purchases as verified
        if ($order && $order->user_id == $request->user()->id) {
            $review->verified_purchase = true;
        }
        
        $review->save();

        if($item->store)
        {
            $store_rating = StoreLogic::update_store_rating($item->store->rating, (int)$request->rating);
            $item->store->rating = $store_rating;
            $item->store->save();
        }

        $item->rating = ProductLogic::update_rating($item->rating, (int)$request->rating);
        $item->avg_rating = ProductLogic::get_avg_rating(json_decode($item->rating, true));
        $item->save();
        $item->increment('rating_count');

        return response()->json(['message' => translate('messages.review_submited_successfully')], 200);
    }

    /**
     * Mark review as helpful
     * aziz: Allow users to vote helpful on reviews 🔥
     */
    public function mark_review_helpful(Request $request, $review_id)
    {
        $validator = Validator::make(['review_id' => $review_id], [
            'review_id' => 'required|exists:reviews,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $review = Review::findOrFail($review_id);
        $user_id = $request->user()->id;

        // Check if user already marked this review as helpful
        $existing = \DB::table('user_review_helpful')
            ->where('review_id', $review_id)
            ->where('user_id', $user_id)
            ->first();

        if ($existing) {
            // Remove helpful vote (toggle off)
            \DB::table('user_review_helpful')
                ->where('review_id', $review_id)
                ->where('user_id', $user_id)
                ->delete();

            // Decrement helpful_count
            $review->decrement('helpful_count');

            return response()->json([
                'message' => 'Review marked as not helpful',
                'helpful' => false,
                'helpful_count' => max(0, $review->helpful_count - 1),
            ], 200);
        } else {
            // Add helpful vote
            \DB::table('user_review_helpful')->insert([
                'review_id' => $review_id,
                'user_id' => $user_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Increment helpful_count
            $review->increment('helpful_count');

            return response()->json([
                'message' => 'Review marked as helpful',
                'helpful' => true,
                'helpful_count' => $review->helpful_count + 1,
            ], 200);
        }
    }

    public function item_or_store_search(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        if (!$request->hasHeader('longitude') || !$request->hasHeader('latitude')) {
            $errors = [];
            array_push($errors, ['code' => 'longitude-latitude', 'message' => translate('messages.longitude-latitude_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);

        $zone_id = $request->header('zoneId');
        $longitude = $request->header('longitude');
        $latitude = $request->header('latitude');

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $key = explode(' ', $request->name);
        $locale = $request->header('X-localization', app()->getLocale());

        // aziz: PHASE 2 OPTIMIZATION - Use SearchResultResource with proper eager loading 🔥
        $items = Item::active()
            ->with(['store:id,name']) // Eager load store for name
            ->whereHas('store', function ($query) use ($zone_id) {
                $query->when(config('module.current_module_data'), function ($query) {
                    $query->where('module_id', config('module.current_module_data')['id'])
                        ->whereHas('zone.modules', function ($query) {
                            $query->where('modules.id', config('module.current_module_data')['id']);
                        });
                })->whereIn('zone_id', json_decode($zone_id, true));
            })->where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('name', 'like', "{$value}%")
                    ->orWhere('description', 'like', "%{$value}%");
                }

                $relationships = [
                    'translations' => 'value',
                    'tags' => 'tag',
                    'nutritions' => 'nutrition',
                    'allergies' => 'allergy',
                    'category.parent' => 'name',
                    'category' => 'name',
                    'generic' => 'generic_name',
                    'ecommerce_item_details.brand' => 'name',
                    'pharmacy_item_details.common_condition' => 'name',
                ];
                $q->applyRelationShipSearch(relationships: $relationships, searchParameter: $key);
            })
            ->select(['id', 'name', 'image', 'price', 'store_id', 'avg_rating', 'rating_count'])
            ->limit(50)
            ->get();
        
        // Eager load translations for current locale
        if ($items->isNotEmpty()) {
            $itemIds = $items->pluck('id')->toArray();
            $translations = \App\Models\Translation::where('translationable_type', 'App\Models\Item')
                ->whereIn('translationable_id', $itemIds)
                ->where('locale', $locale)
                ->where('key', 'name')
                ->get()
                ->groupBy('translationable_id');
            
            foreach ($items as $item) {
                if (isset($translations[$item->id])) {
                    $item->setRelation('translations', $translations[$item->id]);
                }
            }
        }

        $stores = Store::whereHas('zone.modules', function ($query) {
            $query->where('modules.id', config('module.current_module_data')['id']);
        })->withOpen($longitude ?? 0, $latitude ?? 0)
        ->with(['discount' => function ($q) {
            return $q->validate();
        }])->weekday()
        ->where(function ($q) use ($key) {
            foreach ($key as $value) {
                $q->orWhere('name', 'like', "{$value}%");
            }

            $relationships = [
                'translations' => 'value',
                'items.nutritions' => 'nutrition',
                'items.allergies' => 'allergy',
                'items.generic' => 'generic_name',
                'items.ecommerce_item_details.brand' => 'name',
                'items.pharmacy_item_details.common_condition' => 'name'
            ];
            $q->applyRelationShipSearch(relationships: $relationships, searchParameter: $key);
        })
        ->when(config('module.current_module_data'), function ($query) use ($zone_id) {
            $query->module(config('module.current_module_data')['id']);
            if (!config('module.current_module_data')['all_zone_service']) {
                $query->whereIn('zone_id', json_decode($zone_id, true));
            }
        })->active()
        ->select(['id', 'name', 'logo', 'avg_rating', 'rating_count'])
        ->limit(50)
        ->get();
        
        // Eager load translations for stores
        if ($stores->isNotEmpty()) {
            $storeIds = $stores->pluck('id')->toArray();
            $storeTranslations = \App\Models\Translation::where('translationable_type', 'App\Models\Store')
                ->whereIn('translationable_id', $storeIds)
                ->where('locale', $locale)
                ->where('key', 'name')
                ->get()
                ->groupBy('translationable_id');
            
            foreach ($stores as $store) {
                if (isset($storeTranslations[$store->id])) {
                    $store->setRelation('translations', $storeTranslations[$store->id]);
                }
            }
        }

        return response()->json([
            'items' => \App\Http\Resources\V1\SearchResultResource::collection($items),
            'stores' => \App\Http\Resources\V1\SearchResultResource::collection($stores)
        ], 200);
    }


    public function get_store_condition_products(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $validator = Validator::make($request->all(), [
            'store_id' => 'required',
            'limit' => 'required',
            'offset' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $zone_id= $request->header('zoneId');

        $type = $request->query('type', 'all');
        $limit = $request['limit'];
        $offset = $request['offset'];

        $paginator = Item::
        whereHas('module.zones', function($query)use($zone_id){
            $query->whereIn('zones.id', json_decode($zone_id, true));
        })
        ->whereHas('store', function($query)use($zone_id){
            $query->whereIn('zone_id', json_decode($zone_id, true))->whereHas('zone.modules',function($query){
                $query->when(config('module.current_module_data'), function($query){
                    $query->where('modules.id', config('module.current_module_data')['id']);
                });
            });
        })
        ->whereHas('pharmacy_item_details',function($q){
            return $q->whereNotNull('common_condition_id');
        })
        ->whereHas('ecommerce_item_details',function($q){
            return $q->whereNotNull('brand_id');
        })
        ->when(is_numeric($request->store_id),function ($qurey) use($request){
            $qurey->where('store_id', $request->store_id);
        })
        ->when(!is_numeric($request->store_id), function ($query) use ($request) {
            $query->whereHas('store', function ($q) use ($request) {
                $q->where('slug', $request->store_id);
            });
        })
        ->active()->type($type)->latest()->paginate($limit, ['*'], 'page', $offset);
        $data=[
            'total_size' => $paginator->total(),
            'limit' => $limit,
            'offset' => $offset,
            'products' => $paginator->items()
        ];
        $data['products'] = Helpers::product_data_formatting($data['products'] , true, false, app()->getLocale());
        return response()->json($data, 200);
    }

    public function get_popular_basic_products(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'limit' => 'required',
            'offset' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $zone_id = $request->header('zoneId');
        $type = $request->query('type', 'all');
        $product_id = $request->query('product_id')??null;
        $min = $request->query('min_price');
        $max = $request->query('max_price');
        $limit = $request['limit']??25;
        $offset = $request['offset']??1;

        $items = ProductLogic::get_popular_basic_products($zone_id, $limit, $offset, $type, $request['store_id'], $request['category_id'], $min,$max,$product_id);
        $items['categories'] = $items['categories'];
        $items['products'] = Helpers::product_data_formatting($items['products'], true, false, app()->getLocale());
        return response()->json($items, 200);
    }

    public function get_products(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]];
            return response()->json(['errors' => $errors], 403);
        }

        $data_type = $request->query('data_type', 'all');

        $zone_id = $request->header('zoneId');
        $type = $request->query('type', 'all');
        $filter = $request->query('filter', '');
        $filter = $filter?(is_array($filter)?$filter:str_getcsv(trim($filter, "[]"), ',')):'';
        $category_ids = $request->query('category_ids', '');

        // Common parameters for all product types
        $limit = $request->query('limit', 10);
        $offset = $request->query('offset', 1);
        $min_price = $request->query('min_price');
        $max_price = $request->query('max_price');
        $rating_count = $request->query('rating_count');
        $product_id = $request->query('product_id');

        switch ($data_type) {
            case 'searched':
                return $this->get_searched_products($request);
            case 'discounted':
                $items = ProductLogic::discounted_products($zone_id, $limit, $offset, $type, $category_ids, $filter, $min_price, $max_price, $rating_count);
                break;
            case 'new':
                $items = ProductLogic::get_new_products($zone_id, $type, $min_price, $max_price, $product_id, $limit, $offset, $filter, $rating_count);
                break;
            case 'category':
                $validator = Validator::make($request->all(), [
                    'category_ids' => 'required',
                ]);

                if ($validator->fails()) {
                    return response()->json(['errors' => Helpers::error_processor($validator)], 403);
                }

                $items = CategoryLogic::category_products($category_ids, $zone_id, $limit, $offset, $type, $filter, $min_price, $max_price, $rating_count);
                break;
            default:
                $items =  [
                    'total_size' => 0,
                    'limit' => $limit,
                    'offset' => $offset,
                    'products' => [],
                    'categories' => [],
                ];
        }

        $items['products'] = Helpers::product_data_formatting($items['products'], true, false, app()->getLocale());
        return response()->json($items, 200);
    }

    /**
     * Get subcategories for a store's parent category, each with a few sample items.
     * aziz (24yo dev): Flutter wants thumbnails per subcat without DDoSing MySQL 😅
     */
    public function get_subcategories_with_samples(Request $request, int $store_id, int $category_id)
    {
        $validator = Validator::make(
            array_merge($request->all(), ['store_id' => $store_id, 'category_id' => $category_id]),
            [
                'store_id'         => 'required|integer',
                'category_id'      => 'required|integer',
                'limit'            => 'nullable|integer|min:1',
                'offset'           => 'nullable|integer|min:1',
                'sample_size'      => 'nullable|integer|min:1|max:5',
                'type'             => 'nullable|string|in:all,veg,non_veg',
                'include_children' => 'nullable|boolean',
            ]
        );

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            $errors[] = ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')];

            return response()->json([
                'errors' => $errors,
            ], 403);
        }

        // Ensure module context is set (same pattern as get_latest_products)
        if ($request->hasHeader('moduleId') && !config('module.current_module_data')) {
            $module = \App\Models\Module::find($request->header('moduleId'));
            if ($module) {
                \Config::set('module.current_module_data', $module);
                \Log::info('ItemController::get_subcategories_with_samples - Module context set from header', [
                    'module_id'   => $module->id,
                    'module_name' => $module->module_name,
                ]);
            }
        }

        $zone_id         = $request->header('zoneId');
        $type            = $request->input('type', 'all');
        $limit           = (int) $request->input('limit', 20);
        $offset          = (int) $request->input('offset', 1);
        $sampleSizeParam = (int) $request->input('sample_size', 3);
        $includeChildren = filter_var($request->input('include_children', true), FILTER_VALIDATE_BOOLEAN);

        $limit      = max(1, min($limit, 50));
        $offset     = max(1, $offset);
        $sampleSize = max(1, min($sampleSizeParam, 5));

        $data = CategoryLogic::subcategoriesWithSamplesForStore(
            $store_id,
            $category_id,
            $zone_id,
            $limit,
            $offset,
            $sampleSize,
            $type,
            $includeChildren
        );

        // Format sample_items for each subcategory
        $locale = app()->getLocale();
        if (!empty($data['subcategories']) && is_array($data['subcategories'])) {
            foreach ($data['subcategories'] as &$subcat) {
                $items = $subcat['sample_items'] ?? [];
                $subcat['sample_items'] = Helpers::product_data_formatting($items, true, false, $locale);
            }
            unset($subcat);
        }

        return response()->json($data, 200);
    }

    public function getGenericNameList(){
        $names= GenericName::select(['generic_name'])->pluck('generic_name');
        return response()->json($names, 200);
    }
    public function getAllergyNameList(){
        $names= Allergy::select(['allergy'])->pluck('allergy');
        return response()->json($names, 200);
    }
    public function getNutritionNameList(){
        $names= Nutrition::select(['nutrition'])->pluck('nutrition');
        return response()->json($names, 200);
    }

}
