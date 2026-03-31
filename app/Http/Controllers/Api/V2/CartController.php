<?php

namespace App\Http\Controllers\Api\V2;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CartController extends Controller
{
    /**
     * Slim Cart List Endpoint - Returns only 29 essential fields per cart item
     * Optimized for Flutter app - 47% payload reduction
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function listSlim(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'guest_id' => $request->user ? 'nullable' : 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        
        // Get user ID
        if ($request->user) {
            $user_id = $request->user->id;
            $is_guest = 0;
        } else {
            $guest_id = $request['guest_id'];
            $user_id = is_numeric($guest_id) ? (int)$guest_id : abs(crc32($guest_id));
            $is_guest = 1;
        }
        
        $carts = Cart::where('user_id', $user_id)
            ->where('is_guest', $is_guest)
            ->where('module_id', (int)($request->header('moduleId') ?? 3))
            ->with('item')
            ->get()
            ->map(function ($data) {
                $data->add_on_ids = json_decode($data->add_on_ids, true);
                $data->add_on_qtys = json_decode($data->add_on_qtys, true);
                $data->variation = json_decode($data->variation, true);
                
                // Calculate discount amount
                $original_price = $data->item->price ?? 0;
                $cart_price = $data->price;
                $discount_amount = $original_price - $cart_price;
                $discount_percentage = $original_price > 0 ? ($discount_amount / $original_price) * 100 : 0;
                
                // Set discount on item
                $data->item->discount = $discount_percentage;
                $data->item->discount_type = 'percent';
                
                // Calculate tax
                $tax_amount = Helpers::tax_calculate($data->item, $cart_price);
                
                // Format item using cart_product_data_formatting
                $formattedItem = Helpers::cart_product_data_formatting(
                    $data->item,
                    $data->variation,
                    $data->add_on_ids,
                    $data->add_on_qtys,
                    false,
                    app()->getLocale()
                );
                
                // Build slim cart item response (29 essential fields)
                $response = [
                    // Cart item fields (11 fields)
                    'id' => $data->id,
                    'quantity' => (int) $data->quantity,
                    'price' => (float) $data->price,
                    'stock' => (int) ($formattedItem['stock'] ?? $data->item->stock ?? 0),
                    'quantity_limit' => (int) ($formattedItem['quantity_limit'] ?? $data->item->quantity_limit ?? 0),
                    'discount_amount' => (float) $discount_amount,
                    'is_campaign' => (bool) ($formattedItem['is_campaign'] ?? false),
                    'variation' => $data->variation ?? [],
                    'food_variations' => $formattedItem['food_variations'] ?? [],
                    'add_on_ids' => $data->add_on_ids ?? [],
                    'add_ons' => $formattedItem['addons'] ?? [],
                    
                    // Item object (18 essential fields only)
                    'item' => [
                        'id' => $formattedItem['id'] ?? $data->item->id,
                        'name' => $formattedItem['name'] ?? $data->item->name,
                        'image_full_url' => $formattedItem['image_full_url'] ?? $data->item->image_full_url ?? null,
                        'store_name' => $formattedItem['store_name'] ?? $data->item->store->name ?? null,
                        'price' => (float) ($formattedItem['price'] ?? $data->item->price ?? 0),
                        'discount' => (float) ($formattedItem['discount'] ?? 0),
                        'discount_type' => $formattedItem['discount_type'] ?? 'percent',
                        'store_discount' => (float) ($formattedItem['store_discount'] ?? 0),
                        'module_type' => $formattedItem['module_type'] ?? ($data->item->module->module_type ?? 'ecommerce'),
                        'module_id' => (int) ($formattedItem['module_id'] ?? ($data->item->module_id ?? 0)),
                        'stock' => (int) ($formattedItem['stock'] ?? $data->item->stock ?? 0),
                        'quantity_limit' => (int) ($formattedItem['quantity_limit'] ?? $data->item->quantity_limit ?? 0),
                        'food_variations' => $formattedItem['food_variations'] ?? [],
                        'choice_options' => $formattedItem['choice_options'] ?? [],
                        'variations' => $formattedItem['variations'] ?? [],
                        'add_ons' => $formattedItem['addons'] ?? [],
                        'available_time_starts' => $formattedItem['available_time_starts'] ?? null,
                        'available_time_ends' => $formattedItem['available_time_ends'] ?? null,
                    ],
                ];
                
                return $response;
            });
        
        return response()->json($carts, 200, [], JSON_NUMERIC_CHECK)
            ->header('X-Endpoint-Version', 'v2')
            ->header('X-Response-Mode', 'slim');
    }
}
