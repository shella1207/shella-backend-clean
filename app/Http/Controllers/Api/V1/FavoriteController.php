<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserFavorite;
use App\Models\Item;
use App\Models\Store;
use App\CentralLogics\Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * FavoriteController
 * aziz: Handle user favorites for items and stores 🔥
 */
class FavoriteController extends Controller
{
    /**
     * Get user's favorite items
     */
    public function getFavoriteItems(Request $request)
    {
        $limit = $request['limit'] ?? 20;
        $offset = $request['offset'] ?? 1;

        $favorites = UserFavorite::where('user_id', $request->user()->id)
            ->where('favoritable_type', Item::class)
            ->with('favoritable')
            ->latest()
            ->paginate($limit, ['*'], 'page', $offset);

        $items = $favorites->map(function ($favorite) {
            if ($favorite->favoritable) {
                return Helpers::product_data_formatting($favorite->favoritable, false, false, app()->getLocale());
            }
            return null;
        })->filter();

        return response()->json([
            'items' => $items->values(),
            'total_size' => $favorites->total(),
        ], 200);
    }

    /**
     * Get user's favorite stores
     */
    public function getFavoriteStores(Request $request)
    {
        $limit = $request['limit'] ?? 20;
        $offset = $request['offset'] ?? 1;

        $favorites = UserFavorite::where('user_id', $request->user()->id)
            ->where('favoritable_type', Store::class)
            ->with('favoritable')
            ->latest()
            ->paginate($limit, ['*'], 'page', $offset);

        $stores = $favorites->map(function ($favorite) {
            if ($favorite->favoritable) {
                return Helpers::store_data_formatting($favorite->favoritable);
            }
            return null;
        })->filter();

        return response()->json([
            'stores' => $stores->values(),
            'total_size' => $favorites->total(),
        ], 200);
    }

    /**
     * Add item to favorites
     */
    public function addFavoriteItem(Request $request, $item_id)
    {
        $validator = Validator::make(['item_id' => $item_id], [
            'item_id' => 'required|exists:items,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $item = Item::findOrFail($item_id);

        // Check if already favorited
        $existing = UserFavorite::where('user_id', $request->user()->id)
            ->where('favoritable_type', Item::class)
            ->where('favoritable_id', $item_id)
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Item already in favorites',
            ], 200);
        }

        UserFavorite::create([
            'user_id' => $request->user()->id,
            'favoritable_type' => Item::class,
            'favoritable_id' => $item_id,
        ]);

        return response()->json([
            'message' => 'Item added to favorites',
        ], 200);
    }

    /**
     * Remove item from favorites
     */
    public function removeFavoriteItem(Request $request, $item_id)
    {
        $favorite = UserFavorite::where('user_id', $request->user()->id)
            ->where('favoritable_type', Item::class)
            ->where('favoritable_id', $item_id)
            ->first();

        if ($favorite) {
            $favorite->delete();
        }

        return response()->json([
            'message' => 'Item removed from favorites',
        ], 200);
    }

    /**
     * Add store to favorites
     */
    public function addFavoriteStore(Request $request, $store_id)
    {
        $validator = Validator::make(['store_id' => $store_id], [
            'store_id' => 'required|exists:stores,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $store = Store::findOrFail($store_id);

        // Check if already favorited
        $existing = UserFavorite::where('user_id', $request->user()->id)
            ->where('favoritable_type', Store::class)
            ->where('favoritable_id', $store_id)
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Store already in favorites',
            ], 200);
        }

        UserFavorite::create([
            'user_id' => $request->user()->id,
            'favoritable_type' => Store::class,
            'favoritable_id' => $store_id,
        ]);

        return response()->json([
            'message' => 'Store added to favorites',
        ], 200);
    }

    /**
     * Remove store from favorites
     */
    public function removeFavoriteStore(Request $request, $store_id)
    {
        $favorite = UserFavorite::where('user_id', $request->user()->id)
            ->where('favoritable_type', Store::class)
            ->where('favoritable_id', $store_id)
            ->first();

        if ($favorite) {
            $favorite->delete();
        }

        return response()->json([
            'message' => 'Store removed from favorites',
        ], 200);
    }
}
