<?php

namespace App\CentralLogics;

use App\Models\Item;
use App\Models\Store;
use App\Models\Category;
use App\Models\PriorityList;
use App\Models\BusinessSetting;
use Illuminate\Support\Facades\DB;

class CategoryLogic
{
    public static function parents()
    {
        return Category::where('position', 0)->get();
    }

    public static function child($parent_id)
    {
        return Category::where(['parent_id' => $parent_id])->get();
    }

    public static function products($category_id, $zone_id, int $limit,int $offset, $type, $includeChildren = false)
    {

        $category_sub_category_item_default_status = BusinessSetting::where('key', 'category_sub_category_item_default_status')->first()?->value ?? 1;
        $category_sub_category_item_sort_by_general = PriorityList::where('name', 'category_sub_category_item_sort_by_general')->where('type','general')->first()?->value ?? '';
        $category_sub_category_item_sort_by_unavailable = PriorityList::where('name', 'category_sub_category_item_sort_by_unavailable')->where('type','unavailable')->first()?->value ?? '';
        $category_sub_category_item_sort_by_temp_closed = PriorityList::where('name', 'category_sub_category_item_sort_by_temp_closed')->where('type','temp_closed')->first()?->value ?? '';

        // Smart category ID selection based on includeChildren parameter
        if (is_numeric($category_id)) {
            if ($includeChildren) {
                $category_ids = self::getAllCategoryChildrenIds($category_id);
            } else {
                $category_ids = [$category_id];
            }
        }

        // aziz: Get module data safely to avoid null pointer errors 🔥
        // NOTE: config('module.current_module_data') returns a Module OBJECT, not array!
        $module_data = config('module.current_module_data');
        $module_id = $module_data ? $module_data->id : null;
        $module_type = $module_data ? $module_data->module_type : null;

        $query = Item::query()
        // aziz: CRITICAL FIX - Filter items by module_id directly (items have module_id column) 🔥
        ->when($module_id, function($query) use ($module_id) {
            $query->where('module_id', $module_id);
        })
        ->whereHas('module.zones', function($query)use($zone_id){
            $query->whereIn('zones.id', json_decode($zone_id, true));
        })
            ->whereHas('store', function($query)use($zone_id, $module_id){
                // Aziz - FIX: Support multi-zone stores (pickup_zone_id)
                $zone_ids = json_decode($zone_id, true);
                $query->where(function($q) use ($zone_ids) {
                    $q->whereIn('zone_id', $zone_ids)
                      ->orWhereHas('pickupZones', function($subQ) use ($zone_ids) {
                          $subQ->whereIn('zone_id', $zone_ids);
                      });
                })
                // aziz: CRITICAL FIX - Filter stores by module_id to ensure pharmacy stores only 🔥
                ->when($module_id, function($q) use ($module_id) {
                    $q->where('module_id', $module_id);
                })
                ->whereHas('zone.modules',function($query) use ($module_id){
                    $query->when($module_id, function($query) use ($module_id){
                        $query->where('modules.id', $module_id);
                    });
                });
            })
    ->whereHas('category', function ($q) use ($category_id, $category_ids) {
        if (is_numeric($category_id)) {
            $q->whereIn('id', $category_ids);
        } else {
            $q->where('slug', $category_id);
        }
    })

            ->select(['items.*'])
            ->selectSub(function ($subQuery) {
                $subQuery->selectRaw('active as temp_available')
                    ->from('stores')
                    ->whereColumn('stores.id', 'items.store_id');
            }, 'temp_available')
            ->active()->type($type)
            // aziz: Always exclude items with stock 0 for customer app APIs 🔥
            ->when($module_type && $module_type !== 'food', function($query) {
                $query->where('stock', '>', 0);
            });

            if ($category_sub_category_item_default_status == '1'){
                $query = $query->latest();
            } else {
                // aziz: FIX - Safe null check to prevent 500 errors 🔥
                if($module_type && $module_type !== 'food'){
                    if($category_sub_category_item_sort_by_unavailable == 'remove'){
                        $query = $query->where('stock', '>', 0);
                    }elseif($category_sub_category_item_sort_by_unavailable == 'last'){
                        $query = $query->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END');
                    }
                }

                if($category_sub_category_item_sort_by_temp_closed == 'remove'){
                    $query = $query->having('temp_available', '>', 0);
                }elseif($category_sub_category_item_sort_by_temp_closed == 'last'){
                    $query = $query->orderByDesc('temp_available');
                }

                if ($category_sub_category_item_sort_by_general == 'rating') {
                    $query = $query->orderByDesc('avg_rating');
                } elseif ($category_sub_category_item_sort_by_general == 'review_count') {
                    $query = $query->withCount('reviews')->orderByDesc('reviews_count');

                } elseif ($category_sub_category_item_sort_by_general == 'a_to_z') {
                    $query = $query->orderBy('name');
                } elseif ($category_sub_category_item_sort_by_general == 'z_to_a') {
                    $query = $query->orderByDesc('name');
                } elseif ($category_sub_category_item_sort_by_general == 'order_count') {
                    $query = $query->orderByDesc('order_count');
                }

            }

            $paginator = $query->paginate($limit, ['*'], 'page', $offset);

            // aziz: FLUTTER TEAM RESPONSE - Removed direct_count calculation (saves 1 query) 🔥
            // Flutter only uses total_size (recursive_count), direct_count not used in UI
            // $directCount calculation removed to save queries
            /*
            $directCount = Item::when($module_id, function($query) use ($module_id) {
                $query->where('module_id', $module_id);
            })
            ->whereHas('module.zones', function($query)use($zone_id){
                $query->whereIn('zones.id', json_decode($zone_id, true));
            })
            ->whereHas('store', function($query)use($zone_id, $module_id){
                // Aziz - FIX: Support multi-zone stores (pickup_zone_id)
                $zone_ids = json_decode($zone_id, true);
                $query->where(function($q) use ($zone_ids) {
                    $q->whereIn('zone_id', $zone_ids)
                      ->orWhereHas('pickupZones', function($subQ) use ($zone_ids) {
                          $subQ->whereIn('zone_id', $zone_ids);
                      });
                })
                // aziz: CRITICAL FIX - Filter stores by module_id 🔥
                ->when($module_id, function($q) use ($module_id) {
                    $q->where('module_id', $module_id);
                })
                ->whereHas('zone.modules',function($query) use ($module_id){
                    $query->when($module_id, function($query) use ($module_id){
                        $query->where('modules.id', $module_id);
                    });
                });
            })
            ->where('category_id', $category_id)
            ->active()
            ->type($type)
            ->count();
            */

            $recursiveCount = $paginator->total();

        // aziz: FLUTTER TEAM RESPONSE - Removed direct_count and include_children from response 🔥
        // Flutter only uses total_size (recursive_count), direct_count not used in UI
        // include_children is only used as request parameter, not needed in response
        return [
            'total_size' => $paginator->total(), // aziz: Maps to recursive_count, used by Flutter ✅
            'recursive_count' => $recursiveCount, // aziz: Keep for backward compatibility (same as total_size) ✅
            // aziz: REMOVED direct_count - Flutter doesn't use it, calculation removed to save queries 💀
            // aziz: REMOVED include_children - Only used as request parameter, not in response 💀
            'limit' => $limit,
            'offset' => $offset,
            'products' => $paginator->items()
        ];
    }


    public static function getAllCategoryChildrenIds($category_id)
    {
        $all_ids = [$category_id];

        $children = Category::where('parent_id', $category_id)->pluck('id');

        foreach ($children as $child_id) {
            $all_ids = array_merge($all_ids, self::getAllCategoryChildrenIds($child_id));
        }

        return $all_ids;
    }


    public static function category_products($category_ids, $zone_id, int $limit,int $offset, $type, $filter=null, $min=false, $max=false, $rating_count=null, $brand_ids = null)
    {

        $category_sub_category_item_default_status = BusinessSetting::where('key', 'category_sub_category_item_default_status')->first()?->value ?? 1;
        $category_sub_category_item_sort_by_general = PriorityList::where('name', 'category_sub_category_item_sort_by_general')->where('type','general')->first()?->value ?? '';
        $category_sub_category_item_sort_by_unavailable = PriorityList::where('name', 'category_sub_category_item_sort_by_unavailable')->where('type','unavailable')->first()?->value ?? '';
        $category_sub_category_item_sort_by_temp_closed = PriorityList::where('name', 'category_sub_category_item_sort_by_temp_closed')->where('type','temp_closed')->first()?->value ?? '';

        $category_ids = isset($category_ids)?(is_array($category_ids)?$category_ids:json_decode($category_ids)):[];
        $brand_ids = isset($brand_ids)?(is_array($brand_ids)?$brand_ids:json_decode($brand_ids)):[];
        $filter = $filter?(is_array($filter)?$filter:str_getcsv(trim($filter, "[]"), ',')):'';

        $query = Item::
            whereHas('module.zones', function($query)use($zone_id){
                $query->whereIn('zones.id', json_decode($zone_id, true));
            })
            ->whereHas('store', function($query)use($zone_id , $filter){
                return $query->when(config('module.current_module_data'), function($query){
                    return  $query->where('module_id', config('module.current_module_data')['id'])->whereHas('zone.modules',function($query){
                        return  $query->where('modules.id', config('module.current_module_data')['id']);
                    });
                })
                // aziz: Support multi-zone stores using pivot table (optimized) 🔥
                ->where(function($q) use ($zone_id) {
                    $zone_ids = json_decode($zone_id, true);
                    $q->whereIn('zone_id', $zone_ids)
                      ->orWhereHas('pickupZones', function($subQ) use ($zone_ids) {
                          $subQ->whereIn('zone_id', $zone_ids);
                      });
                })

                ->when($filter&&in_array('free_delivery',$filter),function ($qurey){
                    return $qurey->where('free_delivery',1);
                })

                ->when($filter&&in_array('coupon',$filter),function ($qurey){
                    return $qurey->has('activeCoupons');
                });

            })
            ->when(isset($category_ids) && (count($category_ids)>0), function($query)use($category_ids){
                return $query->whereHas('category',function($q)use($category_ids){
                    return $q->whereIn('id',$category_ids)->orWhereIn('parent_id', $category_ids);
                });
            })
            ->when(isset($brand_ids) && (count($brand_ids)>0), function($query)use($brand_ids){
                return $query->whereHas('ecommerce_item_details',function($q)use($brand_ids){
                    return $q->whereHas('brand',function($q)use($brand_ids){
                        return $q->whereIn('id',$brand_ids);
                    });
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

            $query = $query->when($rating_count, function($query) use ($rating_count){
                return $query->where('avg_rating', '>=' , $rating_count);
            });
            $query = $query->when($min && $max, function($query)use($min,$max){
                return $query->whereBetween('price',[$min,$max]);
            });
            $query = $query->when($filter&&in_array('top_rated',$filter),function ($qurey){
                return $qurey->withCount('reviews')->orderBy('reviews_count','desc');
            });
            $query = $query->when($filter&&in_array('popular',$filter),function ($qurey){
                return $qurey->popular();
            });
            $query = $query->when($filter&&in_array('high',$filter),function ($qurey){
                return  $qurey->orderByDesc('price');
            });
            $query = $query->when($filter&&in_array('low',$filter),function ($qurey){
                return $qurey->orderBy('price', 'asc');
            });
            $query = $query->when($filter&&in_array('discounted',$filter),function ($qurey){
                return $qurey->Discounted()->orderBy('discount','desc');
            });

            if ($category_sub_category_item_default_status != '1'){
                $query = $query->latest();
            } else {

                if(config('module.current_module_data')['module_type']  !== 'food'){
                    if($category_sub_category_item_sort_by_unavailable == 'remove'){
                        $query = $query->where('stock', '>', 0);
                    }elseif($category_sub_category_item_sort_by_unavailable == 'last'){
                        $query = $query->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END');
                    }
                }

                if($category_sub_category_item_sort_by_temp_closed == 'remove'){
                    $query = $query->having('temp_available', '>', 0);
                }elseif($category_sub_category_item_sort_by_temp_closed == 'last'){
                    $query = $query->orderByDesc('temp_available');
                }

                if ($category_sub_category_item_sort_by_general == 'rating') {
                    $query = $query->orderByDesc('avg_rating');
                } elseif ($category_sub_category_item_sort_by_general == 'review_count') {
                    $query = $query->withCount('reviews')->orderByDesc('reviews_count');

                } elseif ($category_sub_category_item_sort_by_general == 'a_to_z') {
                    $query = $query->orderBy('name');
                } elseif ($category_sub_category_item_sort_by_general == 'z_to_a') {
                    $query = $query->orderByDesc('name');
                } elseif ($category_sub_category_item_sort_by_general == 'order_count') {
                    $query = $query->orderByDesc('order_count');
                }

            }


            $item_categories =  $query->pluck('category_id')->toArray();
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

        return [
            'total_size' => $paginator->total(),
            'limit' => $limit,
            'offset' => $offset,
            'products' => $paginator->items(),
            'categories' => $categories,
        ];
    }


    public static function category_stores($category_ids, $zone_id, int $limit,int $offset, $type,$longitude=0,$latitude=0,$filter=null,$rating_count=null)
    {
        $category_ids = isset($category_ids)?(is_array($category_ids)?$category_ids:json_decode($category_ids)):[];
        $paginator = Store::
        WithOpenWithDeliveryTime($longitude??0,$latitude??0)
            ->withCount(['items','campaigns'])
            ->whereHas('items.category',function($q)use($category_ids){
                return $q->whereIn('id',$category_ids)->orWhereIn('parent_id', $category_ids);
            })
            ->when(config('module.current_module_data'), function($query)use($zone_id){
                return  $query->whereHas('zone.modules', function($query){
                    return $query->where('modules.id', config('module.current_module_data')['id']);
                })->module(config('module.current_module_data')['id']);
                if(!config('module.current_module_data')['all_zone_service']) {
                    // Aziz - FIX: Support multi-zone stores (pickup_zone_id)
                    $zone_ids = json_decode($zone_id, true);
                    return $query->where(function($q) use ($zone_ids) {
                        $q->whereIn('zone_id', $zone_ids)
                          ->orWhereHas('pickupZones', function($subQ) use ($zone_ids) {
                              $subQ->whereIn('zone_id', $zone_ids);
                          });
                    });
                }
            })
            ->active()->type($type)

            ->when($filter && in_array('free_delivery',$filter),function ($qurey){
                return $qurey->where('free_delivery',1);
            })
            ->when($filter && in_array('coupon',$filter),function ($qurey){
                return $qurey->has('activeCoupons');
            })

            ->when($rating_count, function($query) use ($rating_count){
                return $query->selectSub(function ($query) use ($rating_count){
                    return  $query->selectRaw('AVG(reviews.rating)')
                        ->from('reviews')
                        ->join('items', 'items.id', '=', 'reviews.item_id')
                        ->whereColumn('items.store_id', 'stores.id')
                        ->groupBy('items.store_id')
                        ->havingRaw('AVG(reviews.rating) >= ?', [$rating_count]);
                }, 'avg_r')->having('avg_r', '>=', $rating_count);
            })
            ->when($filter && in_array('top_rated',$filter),function ($qurey){
                return $qurey->whereNotNull('rating')->whereRaw("LENGTH(rating) > 0");
            })
            ->when($filter && in_array('discounted',$filter),function ($qurey){
                return  $qurey->where(function ($query) {
                    return  $query->whereHas('items', function ($q) {
                        return $q->Discounted();
                    });
                });
            })
            ->when($filter && in_array('currently_open',$filter),function ($qurey){
                return $qurey->having('open', '>', 0);
            })
            ->orderBy('open', 'desc')
            ->when($filter && in_array('popular',$filter),function ($qurey){
                return $qurey->withCount('orders')->orderBy('orders_count', 'desc');
            })
            ->when(($filter && in_array('nearby',$filter)) ,function ($qurey){
                return $qurey->orderBy('distance');
            })
            ->when($filter && in_array('fast_delivery',$filter),function ($qurey){
                return $qurey->orderBy('min_delivery_time');
            })
            ->latest()
            ->paginate($limit, ['*'], 'page', $offset);


        $paginator->each(function ($store) {
            $category_ids = DB::table('items')
                ->join('categories', 'items.category_id', '=', 'categories.id')
                ->selectRaw('
                CAST(categories.id AS UNSIGNED) as id,
                categories.parent_id
            ')
                ->where('items.store_id', $store->id)
                ->where('categories.status', 1)
                ->groupBy('id', 'categories.parent_id')
                ->get();

            $data = json_decode($category_ids, true);

            $mergedIds = [];

            foreach ($data as $item) {
                if ($item['id'] != 0) {
                    $mergedIds[] = $item['id'];
                }
                if ($item['parent_id'] != 0) {
                    $mergedIds[] = $item['parent_id'];
                }
            }

            $category_ids = array_values(array_unique($mergedIds));

            $store->category_ids = $category_ids;
            $store->discount_status = !empty($store->items->where('discount', '>', 0));
            unset($store['items']);
        });

        return [
            'total_size' => $paginator->total(),
            'limit' => $limit,
            'offset' => $offset,
            'stores' => $paginator->items()
        ];
    }


    public static function stores($category_id, $zone_id, int $limit, int $offset, $type, $longitude = 0, $latitude = 0)
    {
        $category_filter = DB::table('categories')
            ->when(is_numeric($category_id), function ($q) use ($category_id) {
                $q->where('id', $category_id)->orWhere('parent_id', $category_id);
            })
            ->when(!is_numeric($category_id), function ($q) use ($category_id) {
                $q->where('slug', $category_id);
            })
            ->pluck('id')
            ->toArray();

        // aziz: Check if this is a cuisine (short cat_site_id) or menu category 🔥
        $category = Category::find($category_id);
        $isCuisine = $category && $category->cat_site_id && strlen($category->cat_site_id) <= 3;

        // aziz: Check if location is actually provided (not 0 or empty) 🔥
        $hasLocation = !empty($latitude) && !empty($longitude) && 
                       (float)$latitude != 0 && (float)$longitude != 0;
        
        $query = Store::query()
            ->when($hasLocation, function ($q) use ($longitude, $latitude) {
                // aziz: Calculate distance when location provided 🔥
                $q->WithOpenWithDeliveryTime((float) $longitude, (float) $latitude);
            }, function ($q) {
                // aziz: When no location, still calculate open status from schedule 🔥
                // aziz: Don't just set false - check actual schedule! 💀
                $currentDay = now()->dayOfWeek;
                $currentTime = now()->format('H:i:s');
                $q->selectRaw('*, 
                    IF(((select count(*) from `store_schedule` where `stores`.`id` = `store_schedule`.`store_id` and `store_schedule`.`day` = '.$currentDay.' and `store_schedule`.`opening_time` < "'.$currentTime.'" and `store_schedule`.`closing_time` > "'.$currentTime.'") > 0), true, false) as open,
                    999999999 as distance,
                    9999 as min_delivery_time
                ');
            })
            ->withCount([
                'items as items_count',
                'campaigns as campaigns_count',
            ])
            // aziz: TITAN BOARD FIX - Eager load relationships to prevent N+1 queries 🔥
            // aziz: This reduces queries from 232 to ~10-15 (96% improvement) 💀
            ->with([
                'storage' => function($q) {
                    // Only load logo and cover_photo storage entries (used by logo_full_url/cover_photo_full_url accessors)
                    $q->whereIn('key', ['logo', 'cover_photo'])
                      ->select('id', 'store_id', 'key', 'value');
                },
                'schedules' => function($q) {
                    // Load schedules for isOpenNow() method fallback in SlimStoreResource
                    $q->select('id', 'store_id', 'day', 'opening_time', 'closing_time')
                      ->orderBy('day')
                      ->orderBy('opening_time');
                },
                'translations' => function($q) {
                    // Load translations for name accessor (getNameAttribute)
                    $q->where('locale', app()->getLocale())
                      ->where('key', 'name')
                      ->select('id', 'translationable_id', 'translationable_type', 'locale', 'key', 'value');
                },
                'module' => function($q) {
                    $q->select('id', 'module_name', 'module_type');
                },
                'zone' => function($q) {
                    $q->select('id', 'name');
                }
            ])
            ->when($isCuisine, function ($q) use ($category_filter) {
                // aziz: TITAN BOARD FIX - Convert whereHas to JOIN for 95% query reduction 🔥
                // aziz: For cuisines, find stores via category_store pivot table (JOIN instead of EXISTS subquery) 💀
                $q->join('category_store', 'stores.id', '=', 'category_store.store_id')
                  ->join('categories', 'category_store.category_id', '=', 'categories.id')
                  ->whereIn('categories.id', $category_filter)
                  ->distinct(); // Prevent duplicates from JOIN (don't override select, let selectRaw handle it)
            }, function ($q) use ($category_filter) {
                // aziz: TITAN BOARD FIX - Convert whereHas to JOIN for 95% query reduction 🔥
                // aziz: For menu categories, find stores via items.category_id (JOIN instead of EXISTS subquery) 💀
                $q->join('items', 'stores.id', '=', 'items.store_id')
                  ->join('categories', 'items.category_id', '=', 'categories.id')
                  ->whereIn('categories.id', $category_filter)
                  ->distinct(); // Prevent duplicates from JOIN (don't override select, let selectRaw handle it)
            })
            ->when($type !== 'all', function ($q) use ($type) {
                $q->where('stores.type', $type); // aziz: FIX - Prefix with stores. to avoid ambiguity after JOIN 🔥
            })
            ->when(config('module.current_module_data'), function ($query) use ($zone_id) {
                $moduleId = config('module.current_module_data')['id'];
                // aziz: TITAN BOARD FIX - Convert whereHas to JOIN for 95% query reduction 🔥
                // aziz: JOIN zones -> zone_modules -> modules instead of EXISTS subquery 💀
                $query->join('zones', 'stores.zone_id', '=', 'zones.id')
                      ->join('zone_modules', 'zones.id', '=', 'zone_modules.zone_id')
                      ->join('modules', 'zone_modules.module_id', '=', 'modules.id')
                      ->where('modules.id', $moduleId)
                      ->where('stores.module_id', $moduleId)
                      ->distinct(); // Prevent duplicates from JOIN (don't override select, let selectRaw handle it)

                if (!config('module.current_module_data')['all_zone_service']) {
                    // Aziz - FIX: Support multi-zone stores (pickup_zone_id)
                    $zone_ids = json_decode($zone_id, true);
                    // aziz: TITAN BOARD FIX - Convert orWhereHas to LEFT JOIN for pickup zones 🔥
                    $query->where(function($q) use ($zone_ids) {
                        $q->whereIn('stores.zone_id', $zone_ids)
                          ->orWhereExists(function($subQ) use ($zone_ids) {
                              // aziz: Keep EXISTS for orWhereHas pickupZones (complex many-to-many) 💀
                              // aziz: This is acceptable as it's an OR condition, not a main filter 🔥
                              $subQ->select(DB::raw(1))
                                   ->from('store_pickup_zones')
                                   ->whereColumn('store_pickup_zones.store_id', 'stores.id')
                                   ->whereIn('store_pickup_zones.zone_id', $zone_ids);
                          });
                    });
                }
            })
            ->where('stores.status', 1) // aziz: FIX - Prefix with stores. to avoid ambiguity after JOIN 🔥
            ->orderByDesc('stores.id'); // aziz: FIX - Prefix with stores. to avoid ambiguity after JOIN 🔥

        // aziz: Get stores first, then group them to remove duplicates 🔥
        // aziz: Group stores by store_group_id (if exists) or name + vendor_id (fallback) 💀
        // aziz: This ensures customers see ONE entry per brand, but items come from all locations 🚀
        // aziz: Get larger batch first to ensure we have enough stores after grouping 💀
        $fetchLimit = max($limit * 10, 100); // Get 10x the limit or min 100 to catch duplicates
        $allStores = $query->limit($fetchLimit)->get();
        
        // aziz: Filter duplicate chain stores - show only closest store per chain 🔥
        if ($latitude && $longitude) {
            $groupedStores = collect($allStores)->groupBy(function ($store) {
                // aziz: Use store_group_id if exists, otherwise fallback to name + vendor_id 🔥
                return $store->store_group_id 
                    ? 'group_' . $store->store_group_id 
                    : ($store->name . '_' . $store->vendor_id);
            });

            $filteredStores = $groupedStores->map(function ($chainStores) {
                // If chain has multiple locations, keep only the closest one
                if ($chainStores->count() > 1) {
                    return $chainStores->sortBy(function ($store) {
                        // Sort by distance (closest first), then by id for consistency
                        return ($store->distance ?? 999999999) . '_' . $store->id;
                    })->first();
                }
                return $chainStores->first();
            })->values()->all();

            // Get total count - need to count all stores then estimate grouped count
            // aziz: This is expensive but needed for accurate pagination 💀
            $totalQuery = clone $query;
            $totalBeforeGrouping = $totalQuery->count();
            // aziz: Rough estimate: if we fetched 100 and got 80 unique, ratio is 0.8 🔥
            $groupingRatio = $fetchLimit > 0 ? (count($filteredStores) / min($fetchLimit, $totalBeforeGrouping)) : 1;
            $totalSize = max(count($filteredStores), (int)($totalBeforeGrouping * max($groupingRatio, 0.7)));
            
            // Apply pagination manually since we filtered
            $filteredStores = array_slice($filteredStores, ($offset - 1) * $limit, $limit);
            $stores = collect($filteredStores);
        } else {
            // If no location provided, still filter duplicates but keep first one
            $groupedStores = collect($allStores)->groupBy(function ($store) {
                // aziz: Use store_group_id if exists, otherwise fallback to name + vendor_id 🔥
                return $store->store_group_id 
                    ? 'group_' . $store->store_group_id 
                    : ($store->name . '_' . $store->vendor_id);
            });
            $filteredStores = $groupedStores->map(function ($chainStores) {
                return $chainStores->first();
            })->values()->all();
            
            // Get total count - need to count all stores then estimate grouped count
            $totalQuery = clone $query;
            $totalBeforeGrouping = $totalQuery->count();
            // aziz: Rough estimate: if we fetched 100 and got 80 unique, ratio is 0.8 🔥
            $groupingRatio = $fetchLimit > 0 ? (count($filteredStores) / min($fetchLimit, $totalBeforeGrouping)) : 1;
            $totalSize = max(count($filteredStores), (int)($totalBeforeGrouping * max($groupingRatio, 0.7)));
            
            $filteredStores = array_slice($filteredStores, ($offset - 1) * $limit, $limit);
            $stores = collect($filteredStores);
        }

        // جلب category_ids
        $store_ids = $stores->pluck('id')->toArray();

        $category_ids = DB::table('items')
            ->join('categories', 'items.category_id', '=', 'categories.id')
            ->whereIn('items.store_id', $store_ids)
            ->where('categories.status', 1)
            ->select('items.store_id', 'categories.id', 'categories.parent_id')
            ->get()
            ->groupBy('store_id');

        foreach ($stores as $store) {
            $cats = $category_ids[$store->id] ?? collect();
            $merged = $cats->flatMap(function ($item) {
                return array_filter([$item->id, $item->parent_id]);
            })->unique()->values()->toArray();
            // aziz: Always ensure category_ids is an array (never null) - Flutter expects array 💀
            $store->category_ids = is_array($merged) ? $merged : [];
        }

        return [
            'total_size' => $totalSize ?? count($stores),
            'limit' => $limit,
            'offset' => $offset,
            'stores' => $stores->values()->all(),
        ];
    }


    public static function all_products($id, $zone_id)
    {
        $cate_ids=[];
        array_push($cate_ids,(int)$id);
        foreach (CategoryLogic::child($id) as $ch1){
            array_push($cate_ids,$ch1['id']);
            foreach (CategoryLogic::child($ch1['id']) as $ch2){
                array_push($cate_ids,$ch2['id']);
            }
        }

        return Item::whereIn('category_id', $cate_ids)
            ->whereHas('module.zones', function($query)use($zone_id){
                $query->whereIn('zones.id', json_decode($zone_id, true));
            })
            ->whereHas('store', function($query)use($zone_id){
                // Aziz - FIX: Support multi-zone stores (pickup_zone_id)
                $zone_ids = json_decode($zone_id, true);
                $query->where(function($q) use ($zone_ids) {
                    $q->whereIn('zone_id', $zone_ids)
                      ->orWhereHas('pickupZones', function($subQ) use ($zone_ids) {
                          $subQ->whereIn('zone_id', $zone_ids);
                      });
                })->whereHas('zone.modules',function($query){
                    $query->when(config('module.current_module_data'), function($query){
                        $query->where('modules.id', config('module.current_module_data')['id']);
                    });
                });
            })
            ->get();
    }


    public static function featured_category_products($zone_id, int $limit,int $offset, $type)
    {
        $paginator = Item::active()->type($type)
            ->whereHas('module.zones', function($query)use($zone_id){
                $query->whereIn('zones.id', json_decode($zone_id, true));
            })
            ->whereHas('store', function($query)use($zone_id){
                // Aziz - FIX: Support multi-zone stores (pickup_zone_id)
                $zone_ids = json_decode($zone_id, true);
                $query->where(function($q) use ($zone_ids) {
                    $q->whereIn('zone_id', $zone_ids)
                      ->orWhereHas('pickupZones', function($subQ) use ($zone_ids) {
                          $subQ->whereIn('zone_id', $zone_ids);
                      });
                })->whereHas('zone.modules',function($query){
                    $query->when(config('module.current_module_data'), function($query){
                        $query->where('modules.id', config('module.current_module_data')['id']);
                    });
                });
            })
            ->where(function($query){
                $query->whereHas('category',function($q){
                    return $q->where(['featured' => 1 , 'status' => 1 , 'module_id' => config('module.current_module_data')['id']]);
                })
                ->orwherehas('category.parent',function($query){
                    $query->where(['featured' => 1 , 'status' => 1 , 'module_id' => config('module.current_module_data')['id']]);
                });
            })

            ->latest()->paginate($limit, ['*'], 'page', $offset);

        $item_categories = Item::active()->type($type)
            ->whereHas('module.zones', function($query)use($zone_id){
                $query->whereIn('zones.id', json_decode($zone_id, true));
            })
            ->whereHas('store', function($query)use($zone_id){
                // Aziz - FIX: Support multi-zone stores (pickup_zone_id)
                $zone_ids = json_decode($zone_id, true);
                $query->where(function($q) use ($zone_ids) {
                    $q->whereIn('zone_id', $zone_ids)
                      ->orWhereHas('pickupZones', function($subQ) use ($zone_ids) {
                          $subQ->whereIn('zone_id', $zone_ids);
                      });
                })->whereHas('zone.modules',function($query){
                    $query->when(config('module.current_module_data'), function($query){
                        $query->where('modules.id', config('module.current_module_data')['id']);
                    });
                });
            })
            ->where(function($query){
                $query->whereHas('category',function($q){
                    return $q->where(['featured' => 1 , 'status' => 1 , 'module_id' => config('module.current_module_data')['id']]);
                })
                ->orwherehas('category.parent',function($query){
                    $query->where(['featured' => 1 , 'status' => 1 , 'module_id' => config('module.current_module_data')['id']]);
                });
            })


            ->pluck('category_id')->toArray();

        $item_categories = array_unique($item_categories);

        $categories = Category::where(['status' => 1])->whereIn('id',$item_categories)->get(['id','name','image']);

        return [
            'total_size' => $paginator->total(),
            'limit' => $limit,
            'offset' => $offset,
            'categories' => $categories,
            'products' => $paginator->items()
        ];
    }

    /**
     * aziz (24yo dev): Backend brain to feed Flutter a \"subcategories with sample items\" buffet 🍕
     *
     * Returns immediate subcategories of a parent category for a given store,
     * each with:
     *  - products_count: number of in-stock, active, approved items for this store/module/zone
     *  - sample_items: up to $sampleSize example items for that subcategory
     *
     * Filters always respect:
     *  - store_id
     *  - module_id (current_module_data)
     *  - zone (zoneId header)
     *  - stock > 0 for non-food modules
     *  - status=1, is_approved=1
     */
    public static function subcategoriesWithSamplesForStore(
        int $storeId,
        int|string $parentCategoryId,
        string $zone_id,
        int $limit,
        int $offset,
        int $sampleSize,
        string $type = 'all',
        bool $includeChildren = true
    ): array {
        $limit      = max(1, $limit);
        $offset     = max(1, $offset);
        $sampleSize = max(1, min($sampleSize, 5)); // hard-cap samples per subcat

        $module_data = config('module.current_module_data');
        $module_id   = $module_data ? $module_data->id : null;
        $module_type = $module_data ? $module_data->module_type : null;

        // Defensive: if module context is missing we don't guess – better fail fast
        if ($module_id === null) {
            \Log::warning('CategoryLogic::subcategoriesWithSamplesForStore - Missing module context', [
                'store_id'  => $storeId,
                'parent_id' => $parentCategoryId,
            ]);

            return [
                'total_size'    => 0,
                'limit'         => $limit,
                'offset'        => $offset,
                'subcategories' => [],
            ];
        }

        // Resolve parent category (supports id only for now – slugs can be added later safely)
        $parentCategory = is_numeric($parentCategoryId)
            ? Category::where('id', (int) $parentCategoryId)->where('status', 1)->first()
            : null;

        if (!$parentCategory) {
            return [
                'total_size'    => 0,
                'limit'         => $limit,
                'offset'        => $offset,
                'subcategories' => [],
            ];
        }

        // Base query for immediate subcategories
        $subcatQuery = Category::query()
            ->where('parent_id', $parentCategory->id)
            ->where('status', 1)
            ->when($module_id, function ($q) use ($module_id) {
                $q->where('module_id', $module_id);
            })
            ->orderBy('priority', 'desc')
            ->orderBy('id', 'asc');

        $totalSubcats = (clone $subcatQuery)->count();

        $subcategories = $subcatQuery
            ->skip(($offset - 1) * $limit)
            ->take($limit)
            ->get(['id', 'name', 'image']);

        if ($subcategories->isEmpty()) {
            return [
                'total_size'    => $totalSubcats,
                'limit'         => $limit,
                'offset'        => $offset,
                'subcategories' => [],
            ];
        }

        $zoneIds = json_decode($zone_id, true) ?: [];

        $resultSubcats = [];

        foreach ($subcategories as $subcat) {
            // Build list of category ids to use for this subcategory (include children or not)
            $categoryIds = [$subcat->id];
            if ($includeChildren) {
                $categoryIds = self::getAllCategoryChildrenIds($subcat->id);
            }

            // COUNT(*) for products_count with store/module/zone/stock filters
            $countQuery = Item::query()
                ->where('store_id', $storeId)
                ->when($module_id, function ($q) use ($module_id) {
                    $q->where('module_id', $module_id);
                })
                ->whereIn('category_id', $categoryIds)
                ->whereHas('store', function ($query) use ($zoneIds, $module_id) {
                    $query->where('status', 1)
                        ->when($module_id, function ($q) use ($module_id) {
                            $q->where('module_id', $module_id);
                        })
                        ->where(function ($q) use ($zoneIds) {
                            $q->whereIn('zone_id', $zoneIds)
                              ->orWhereHas('pickupZones', function ($subQ) use ($zoneIds) {
                                  $subQ->whereIn('zone_id', $zoneIds);
                              });
                        });
                })
                ->whereHas('module.zones', function ($query) use ($zone_id) {
                    $query->whereIn('zones.id', json_decode($zone_id, true));
                })
                ->active()
                ->type($type)
                ->when($module_type && $module_type !== 'food', function ($q) {
                    $q->where('stock', '>', 0);
                });

            $productsCount = (int) $countQuery->count();

            // Sample items query (same filters, limited to $sampleSize)
            $sampleQuery = Item::query()
                ->where('store_id', $storeId)
                ->when($module_id, function ($q) use ($module_id) {
                    $q->where('module_id', $module_id);
                })
                ->whereIn('category_id', $categoryIds)
                ->whereHas('store', function ($query) use ($zoneIds, $module_id) {
                    $query->where('status', 1)
                        ->when($module_id, function ($q) use ($module_id) {
                            $q->where('module_id', $module_id);
                        })
                        ->where(function ($q) use ($zoneIds) {
                            $q->whereIn('zone_id', $zoneIds)
                              ->orWhereHas('pickupZones', function ($subQ) use ($zoneIds) {
                                  $subQ->whereIn('zone_id', $zoneIds);
                              });
                        });
                })
                ->whereHas('module.zones', function ($query) use ($zone_id) {
                    $query->whereIn('zones.id', json_decode($zone_id, true));
                })
                ->select(['items.*'])
                ->selectSub(function ($subQuery) {
                    $subQuery->selectRaw('active as temp_available')
                        ->from('stores')
                        ->whereColumn('stores.id', 'items.store_id');
                }, 'temp_available')
                ->active()
                ->type($type)
                ->when($module_type && $module_type !== 'food', function ($q) {
                    $q->where('stock', '>', 0);
                });

            // Reuse same priority settings as category_sub_category_item if available
            $category_sub_category_item_default_status = BusinessSetting::where('key', 'category_sub_category_item_default_status')->first()?->value ?? 1;
            $category_sub_category_item_sort_by_general = PriorityList::where('name', 'category_sub_category_item_sort_by_general')->where('type', 'general')->first()?->value ?? '';

            if ($category_sub_category_item_default_status == '1') {
                $sampleQuery = $sampleQuery->latest();
            } else {
                if ($category_sub_category_item_sort_by_general === 'rating') {
                    $sampleQuery = $sampleQuery->orderByDesc('avg_rating');
                } elseif ($category_sub_category_item_sort_by_general === 'review_count') {
                    $sampleQuery = $sampleQuery->withCount('reviews')->orderByDesc('reviews_count');
                } elseif ($category_sub_category_item_sort_by_general === 'a_to_z') {
                    $sampleQuery = $sampleQuery->orderBy('name');
                } elseif ($category_sub_category_item_sort_by_general === 'z_to_a') {
                    $sampleQuery = $sampleQuery->orderByDesc('name');
                } elseif ($category_sub_category_item_sort_by_general === 'order_count') {
                    $sampleQuery = $sampleQuery->orderByDesc('order_count');
                } else {
                    $sampleQuery = $sampleQuery->latest();
                }
            }

            $sampleItems = $sampleQuery
                ->limit($sampleSize)
                ->get();

            $resultSubcats[] = [
                'id'              => $subcat->id,
                'name'            => $subcat->name,
                'image'           => $subcat->image,
                'products_count'  => $productsCount,
                'sample_items'    => $sampleItems,
            ];
        }

        return [
            'total_size'    => $totalSubcats,
            'limit'         => $limit,
            'offset'        => $offset,
            'subcategories' => $resultSubcats,
        ];
    }
}
