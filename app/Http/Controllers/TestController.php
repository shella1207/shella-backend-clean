<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Item;
use App\Models\Store;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    public function showVerificationItems()
    {
        // Get items from all stores with images
        $stores = Store::with(['items' => function($query) {
            $query->where('status', 1)
                  ->whereNotNull('image')
                  ->inRandomOrder()
                  ->limit(20);
        }])->get();

        // Get discounted items
        $discountedItems = Item::where('status', 1)
            ->where('discount', '>', 0)
            ->whereNotNull('image')
            ->inRandomOrder()
            ->limit(10)
            ->get();

        return view('aziz.tests', compact('stores', 'discountedItems'));
    }

    public function getVerificationData()
    {
        // Get items from all stores
        $stores = Store::with(['items' => function($query) {
            $query->where('status', 1)
                  ->inRandomOrder()
                  ->limit(20)
                  ->select('id', 'name', 'price', 'discount', 'discount_type', 'image', 'item_site_id', 'store_site_id', 'category_id', 'store_id');
        }])->get();

        // Get discounted items
        $discountedItems = Item::where('status', 1)
            ->where('discount', '>', 0)
            ->inRandomOrder()
            ->limit(10)
            ->select('id', 'name', 'price', 'discount', 'discount_type', 'image', 'item_site_id', 'store_site_id', 'category_id', 'store_id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'stores' => $stores,
                'discounted_items' => $discountedItems,
                'total_stores' => $stores->count(),
                'total_items' => $stores->sum(function($store) { return $store->items->count(); }),
                'total_discounted' => $discountedItems->count(),
                'generated_at' => now()->format('Y-m-d H:i:s')
            ]
        ]);
    }
}
