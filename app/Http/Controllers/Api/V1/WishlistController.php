<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WishlistController extends Controller
{
    public function add_to_wishlist(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'item_id' => 'required_without:store_id',
            'store_id' => 'required_without:item_id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        if ($request->item_id && $request->store_id) {
            $errors = [];
            array_push($errors, ['code' => 'data', 'message' => translate('messages.can_not_add_both_food_and_restaurant_at_same_time')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $wishlist = Wishlist::where('user_id', $request->user()->id)->where('item_id', $request->item_id)->where('store_id', $request->store_id)->first();
        if (empty($wishlist)) {
            $wishlist = new Wishlist;
            $wishlist->user_id = $request->user()->id;
            $wishlist->item_id = $request->item_id;
            $wishlist->store_id = $request->store_id;
            $wishlist->save();
            return response()->json(['message' => translate('messages.added_successfully')], 200);
        }

        return response()->json(['message' => translate('messages.already_in_wishlist')], 409);
    }

    public function remove_from_wishlist(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'item_id' => 'required_without:store_id',
            'store_id' => 'required_without:item_id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $wishlist = Wishlist::when($request->item_id, function($query)use($request){
            return $query->where('item_id', $request->item_id);
        })
        ->when($request->store_id, function($query)use($request){
            return $query->where('store_id', $request->store_id);
        })
        ->where('user_id', $request->user()->id)->first();

        if ($wishlist) {
            $wishlist->delete();
            return response()->json(['message' => translate('messages.successfully_removed')], 200);

        }
        return response()->json(['message' => translate('messages.not_found')], 404);
    }

    public function wish_list(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => 'Zone id is required!']);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        
        $zone_id = $request->header('zoneId');
        $longitude = $request->header('longitude');
        $latitude = $request->header('latitude');
        $locale = $request->header('X-localization', app()->getLocale());
        
        // CRITICAL: Eager load all relationships to prevent N+1 queries
        // Must preserve existing filtering logic for zone/module validation
        $wishlists = Wishlist::where('user_id', $request->user()->id)
            ->with([
                'item' => function($q) use ($zone_id, $locale) {
                    // Preserve existing zone/module filtering
                    return $q->whereHas('store', function($query) use ($zone_id) {
                        $query->when(config('module.current_module_data'), function($query) {
                            $query->where('module_id', config('module.current_module_data')['id'])
                                  ->whereHas('zone.modules', function($query) {
                                      $query->where('modules.id', config('module.current_module_data')['id']);
                                  });
                        })->whereHas('module', function($query) {
                            $query->where('status', 1);
                        })->whereIn('zone_id', json_decode($zone_id, true));
                    })
                    // CRITICAL: Eager load relationships needed by WishlistItemResource
                    ->with([
                        'translations' => function($tq) use ($locale) {
                            // Only load translations for requested locale and 'name' key
                            $tq->where('locale', $locale)->where('key', 'name');
                        },
                        'unit:id,unit', // Only load id and unit field (minimal)
                        'store:id,name', // Only load id and name (for store_name)
                        'itemNutritionValue:id,item_id,calories', // Only load calories if needed
                        'storage' => function($sq) {
                            // Only load image storage metadata
                            $sq->where('key', 'image');
                        }
                    ]);
                },
                'store' => function($q) use ($zone_id, $longitude, $latitude) {
                    // Preserve existing zone/module filtering
                    return $q->when(config('module.current_module_data'), function($query) use ($zone_id) {
                        $query->whereHas('zone.modules', function($query) {
                            $query->where('modules.id', config('module.current_module_data')['id']);
                        })->module(config('module.current_module_data')['id']);
                    })
                    ->withOpen($longitude ?? 0, $latitude ?? 0)
                    ->whereHas('module', function($query) {
                        $query->where('status', 1);
                    })
                    ->whereIn('zone_id', json_decode($zone_id, true))
                    // CRITICAL: Eager load relationships needed by SlimStoreResource
                    ->with([
                        'storage' => function($sq) {
                            // Only load logo and cover_photo storage metadata
                            $sq->whereIn('key', ['logo', 'cover_photo']);
                        }
                    ]);
                }
            ])
            ->get();
        
        // Format using slim resources
        $items = [];
        $stores = [];
        
        foreach ($wishlists as $wishlist) {
            if ($wishlist->item) {
                $items[] = new \App\Http\Resources\WishlistItemResource($wishlist->item);
            }
            if ($wishlist->store) {
                $stores[] = new \App\Http\Resources\SlimStoreResource($wishlist->store);
            }
        }
        
        return response()->json([
            'item' => $items,
            'store' => $stores
        ], 200);
    }
}
