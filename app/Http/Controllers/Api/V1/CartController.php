<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Cart;
use App\Models\Item;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\ItemCampaign;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class CartController extends Controller
{
    /**
     * aziz: Convert guest_id to integer user_id for database compatibility 🔥
     * user_id column is integer, so we hash guest_id string to integer
     */
    private function getUserIdFromRequest(Request $request): array
    {
        if ($request->user) {
            return ['user_id' => $request->user->id, 'is_guest' => 0];
        } else {
            $guest_id = $request['guest_id'];
            $user_id = is_numeric($guest_id) ? (int)$guest_id : abs(crc32($guest_id));
            return ['user_id' => $user_id, 'is_guest' => 1];
        }
    }

    /**
     * aziz: Generate variant field from variations array for Flutter compatibility 🔥
     * Flutter app expects variant field to never be null - it crashes otherwise
     * For ecommerce modules: returns "none" if empty, or variation string if exists
     * For food modules: returns "none" if empty, or JSON encoded variations
     */
    private function generateVariantField($variation, $moduleType = 'ecommerce')
    {
        if (empty($variation) || !is_array($variation)) {
            return 'none';
        }
        
        // For food modules, return "none" (they use food_variations instead)
        if ($moduleType === 'food') {
            return 'none';
        }
        
        // For ecommerce modules with old variation system
        // If variations is array of strings like ["Small", "Medium"], join with "-"
        if (is_array($variation) && count($variation) > 0) {
            // Check if it's simple array of strings
            if (isset($variation[0]) && is_string($variation[0])) {
                return implode('-', $variation);
            }
            // If it's array of objects with "type" field (old system)
            if (isset($variation[0]['type'])) {
                return $variation[0]['type'];
            }
        }
        
        return 'none';
    }

    /**
     * Format cart item to slim response (29 essential fields)
     * Matches V2 CartController@listSlim format for Flutter compliance
     * 
     * @param \App\Models\Cart $cart
     * @return array
     */
    protected function formatSlimCartItem($cart): array
    {
        if (!$cart->item) {
            throw new \RuntimeException("Cart item {$cart->id} has no associated item");
        }

        $cart->add_on_ids = json_decode($cart->add_on_ids, true) ?? [];
        $cart->add_on_qtys = json_decode($cart->add_on_qtys, true) ?? [];
        $cart->variation = json_decode($cart->variation, true) ?? [];
        
        // Calculate discount amount
        $original_price = $cart->item->price ?? 0;
        $cart_price = $cart->price;
        $discount_amount = $original_price - $cart_price;
        $discount_percentage = $original_price > 0 ? ($discount_amount / $original_price) * 100 : 0;
        
        // Set discount on item
        $cart->item->discount = $discount_percentage;
        $cart->item->discount_type = 'percent';
        
        // Format item using cart_product_data_formatting
        $formattedItem = Helpers::cart_product_data_formatting(
            $cart->item,
            $cart->variation,
            $cart->add_on_ids,
            $cart->add_on_qtys,
            false,
            app()->getLocale()
        );
        
        // Build slim cart item response (29 essential fields)
        return [
            // Cart item fields (11 fields)
            'id' => $cart->id,
            'quantity' => (int) $cart->quantity,
            'price' => (float) $cart->price,
            'stock' => (int) ($formattedItem['stock'] ?? $cart->item->stock ?? 0),
            'quantity_limit' => (int) ($formattedItem['quantity_limit'] ?? $cart->item->quantity_limit ?? 0),
            'discount_amount' => (float) $discount_amount,
            'is_campaign' => (bool) ($formattedItem['is_campaign'] ?? false),
            'variation' => $cart->variation,
            'food_variations' => $formattedItem['food_variations'] ?? [],
            'add_on_ids' => $cart->add_on_ids,
            'add_ons' => $formattedItem['addons'] ?? [],
            
            // Item object (18 essential fields only)
            'item' => [
                'id' => $formattedItem['id'] ?? $cart->item->id,
                'name' => $formattedItem['name'] ?? $cart->item->name,
                'image_full_url' => $formattedItem['image_full_url'] ?? $cart->item->image_full_url ?? null,
                'store_name' => $formattedItem['store_name'] ?? ($cart->item->store->name ?? null),
                'price' => (float) ($formattedItem['price'] ?? $cart->item->price ?? 0),
                'discount' => (float) ($formattedItem['discount'] ?? 0),
                'discount_type' => $formattedItem['discount_type'] ?? 'percent',
                'store_discount' => (float) ($formattedItem['store_discount'] ?? 0),
                'module_type' => $formattedItem['module_type'] ?? ($cart->item->module->module_type ?? 'ecommerce'),
                'module_id' => (int) ($formattedItem['module_id'] ?? ($cart->item->module_id ?? 0)),
                'stock' => (int) ($formattedItem['stock'] ?? $cart->item->stock ?? 0),
                'quantity_limit' => (int) ($formattedItem['quantity_limit'] ?? $cart->item->quantity_limit ?? 0),
                'food_variations' => $formattedItem['food_variations'] ?? [],
                'choice_options' => $formattedItem['choice_options'] ?? [],
                'variations' => $formattedItem['variations'] ?? [],
                'add_ons' => $formattedItem['addons'] ?? [],
                'available_time_starts' => $formattedItem['available_time_starts'] ?? null,
                'available_time_ends' => $formattedItem['available_time_ends'] ?? null,
            ],
        ];
    }

    public function get_carts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'guest_id' => $request->user ? 'nullable' : 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        // aziz: FIX - Convert guest_id string to integer hash for user_id column 🔥
        if ($request->user) {
            $user_id = $request->user->id;
            $is_guest = 0;
        } else {
            $guest_id = $request['guest_id'];
            $user_id = is_numeric($guest_id) ? (int)$guest_id : abs(crc32($guest_id));
            $is_guest = 1;
        }
        $carts = Cart::where('user_id', $user_id)->where('is_guest',$is_guest)->where('module_id',(int)($request->header('moduleId') ?? 3))->with('item')->get()
        ->map(function ($data) {
            $data->add_on_ids = json_decode($data->add_on_ids,true);
            $data->add_on_qtys = json_decode($data->add_on_qtys,true);
            $data->variation = json_decode($data->variation,true);
            
            // aziz: CRITICAL FIX - Set variant field to prevent Flutter null check errors 🔥
            $moduleType = ($data->item->module ?? null)?->module_type ?? 'ecommerce';
            $data->variant = $this->generateVariantField($data->variation, $moduleType);
            
            // Calculate discount amount from cart price vs item price
            $original_price = $data->item->price;
            $cart_price = $data->price;
            $discount_amount = $original_price - $cart_price;
            $discount_percentage = $original_price > 0 ? ($discount_amount / $original_price) * 100 : 0;
            
            // Set discount information on the item before formatting
            $data->item->discount = $discount_percentage;
            $data->item->discount_type = 'percent';
            
            // aziz: CRITICAL - Calculate tax amount on cart price (includes variations and discounts) 💰
            // Cart price already includes variations and discounts, so use it directly for tax calculation
            $tax_amount = Helpers::tax_calculate($data->item, $cart_price);
            
			$data->item = Helpers::cart_product_data_formatting($data->item, $data->variation,$data->add_on_ids,
            $data->add_on_qtys, false, app()->getLocale());
            
            // Add tax_amount to cart item response (after formatting to preserve it)
            $data->tax_amount = round($tax_amount, config('round_up_to_digit'));
            
			return $data;
		});
        return response()->json($carts, 200);
    }
    public function add_to_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'guest_id' => $request->user ? 'nullable' : 'required',
            'item_id' => 'required|integer',
            'model' => 'required|string|in:Item,ItemCampaign',
            'price' => 'required|numeric',
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $userData = $this->getUserIdFromRequest($request);
        $user_id = $userData['user_id'];
        $is_guest = $userData['is_guest'];
        $model = $request->model === 'Item' ? 'App\Models\Item' : 'App\Models\ItemCampaign';
        $item = $request->model === 'Item' ? Item::find($request->item_id) : ItemCampaign::find($request->item_id);
        $module_id = (int)($request->header('moduleId') ?? 3);
        
        // aziz: CRITICAL FIX - For module_id 3, if same item_id exists, increment quantity instead of creating duplicate 🔥
        // For module_id 3, we ignore variations and just check item_id
        if ($module_id == 3) {
            $cart = Cart::where('item_id', $request->item_id)
                ->where('item_type', $model)
                ->where('user_id', $user_id)
                ->where('is_guest', $is_guest)
                ->where('module_id', $module_id)
                ->first();
            
            if ($cart) {
                // Check maximum quantity limit before incrementing
                $newQuantity = $cart->quantity + $request->quantity;
                if ($item->maximum_cart_quantity && ($newQuantity > $item->maximum_cart_quantity)) {
                    return response()->json([
                        'errors' => [
                            ['code' => 'cart_item_limit', 'message' => translate('messages.maximum_cart_quantity_exceeded')]
                        ]
                    ], 403);
                }
                
                // Increment quantity instead of creating new entry
                $cart->quantity = $newQuantity;
                $cart->save();
                
                // Return updated cart list
                $carts = Cart::where('user_id', $user_id)->where('is_guest', $is_guest)->where('module_id', $module_id)->get()
                    ->map(function ($data) {
                        $data->add_on_ids = json_decode($data->add_on_ids, true);
                        $data->add_on_qtys = json_decode($data->add_on_qtys, true);
                        $data->variation = json_decode($data->variation, true);
                        
                        // aziz: CRITICAL FIX - Set variant field to prevent Flutter null check errors 🔥
                        $moduleType = ($data->item->module ?? null)?->module_type ?? 'ecommerce';
                        $data->variant = $this->generateVariantField($data->variation, $moduleType);
                        
                        // aziz: Calculate discount and tax for cart item
                        $original_price = $data->item->price ?? 0;
                        $cart_price = $data->price;
                        $discount_amount = $original_price - $cart_price;
                        $discount_percentage = $original_price > 0 ? ($discount_amount / $original_price) * 100 : 0;
                        $data->item->discount = $discount_percentage;
                        $data->item->discount_type = 'percent';
                        
                        // aziz: CRITICAL - Calculate tax amount on cart price (includes variations and discounts) 💰
                        $tax_amount = Helpers::tax_calculate($data->item, $cart_price);
                        
                        Helpers::cart_product_data_formatting($data->item, $data->variation, $data->add_on_ids,
                            $data->add_on_qtys, false, app()->getLocale());
                        
                        // Add tax_amount to cart item response
                        $data->tax_amount = round($tax_amount, config('round_up_to_digit'));
                        
                        return $data;
                    });
                return response()->json($carts, 200);
            }
        } else {
            // For other modules, check with variations (original behavior)
            $cart = Cart::where('item_id', $request->item_id)
                ->where('item_type', $model)
                ->where('variation', json_encode($request->variation))
                ->where('user_id', $user_id)
                ->where('is_guest', $is_guest)
                ->where('module_id', $module_id)
                ->first();
            
            if ($cart) {
                return response()->json([
                    'errors' => [
                        ['code' => 'cart_item', 'message' => translate('messages.Item_already_exists')]
                    ]
                ], 403);
            }
        }

        if($item->maximum_cart_quantity && ($request->quantity>$item->maximum_cart_quantity)){
            return response()->json([
                'errors' => [
                    ['code' => 'cart_item_limit', 'message' => translate('messages.maximum_cart_quantity_exceeded')]
                ]
            ], 403);
        }

        $carts = Cart::where('user_id', $user_id)->where('is_guest', $is_guest)->where('module_id', $module_id)->with('item')->get();

        //    foreach($carts as $cart){
        //            if($cart?->item?->store_id  && $cart?->item?->store_id != $item->store_id){
        //                return response()->json([
        //                    'errors' => [
        //                        ['code' => 'different_stores', 'message' => translate('messages.Please_select_items_from_the_same_store')]
        //                    ]
        //                ], 403);
        //            }
        //        }


        $cart = new Cart();
        $cart->user_id = $user_id;
        $cart->module_id = $module_id;
        $cart->item_id = $request->item_id;
        $cart->is_guest = $is_guest;
        $cart->add_on_ids = isset($request->add_on_ids)?json_encode($request->add_on_ids):json_encode([]);
        $cart->add_on_qtys = isset($request->add_on_qtys)?json_encode($request->add_on_qtys):json_encode([]);
        $cart->item_type = $request->model;
        $cart->price = $request->price;
        $cart->quantity = $request->quantity;
        $cart->variation = isset($request->variation)?json_encode($request->variation):json_encode([]);
        $cart->save();

        $item->carts()->save($cart);

        // Clear cart cache after adding item
        $cacheKey = 'carts_' . md5(serialize([$user_id, $is_guest, $module_id]));
        Cache::forget($cacheKey);

        // Retrieve carts with eager loading and format as slim response
        $carts = Cart::where('user_id', $user_id)
            ->where('is_guest', $is_guest)
            ->where('module_id', $module_id)
            ->with(['item.store', 'item.module'])
            ->get()
            ->map(function ($cart) {
                return $this->formatSlimCartItem($cart);
            });

        return response()->json($carts, 200, [], JSON_NUMERIC_CHECK)
            ->header('X-Response-Mode', 'slim');
    }

    public function update_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cart_id' => 'required',
            'guest_id' => $request->user ? 'nullable' : 'required',
            'price' => 'required|numeric',
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $userData = $this->getUserIdFromRequest($request);
        $user_id = $userData['user_id'];
        $is_guest = $userData['is_guest'];
        $cart = Cart::find($request->cart_id);
        $item = $cart->item_type === 'App\Models\Item' ? Item::find($cart->item_id) : ItemCampaign::find($cart->item_id);
        if($item->maximum_cart_quantity && ($request->quantity>$item->maximum_cart_quantity)){
            return response()->json([
                'errors' => [
                    ['code' => 'cart_item_limit', 'message' => translate('messages.maximum_cart_quantity_exceeded')]
                ]
            ], 403);
        }

        $cart->user_id = $user_id;
        $cart->module_id = (int)($request->header('moduleId') ?? 3);
        $cart->is_guest = $is_guest;
        $cart->add_on_ids = isset($request->add_on_ids)?json_encode($request->add_on_ids):$cart->add_on_ids;
        $cart->add_on_qtys = isset($request->add_on_qtys)?json_encode($request->add_on_qtys):$cart->add_on_qtys;
        $cart->price = $request->price;
        $cart->quantity = $request->quantity;
        $cart->variation = isset($request->variation)?json_encode($request->variation):$cart->variation;
        $cart->save();

        // Clear cart cache after updating item
        $cacheKey = 'carts_' . md5(serialize([$user_id, $is_guest, (int)($request->header('moduleId') ?? 3)]));
        Cache::forget($cacheKey);

        // Retrieve carts with eager loading and format as slim response
        $carts = Cart::where('user_id', $user_id)
            ->where('is_guest', $is_guest)
            ->where('module_id', (int)($request->header('moduleId') ?? 3))
            ->with(['item.store', 'item.module'])
            ->get()
            ->map(function ($cart) {
                return $this->formatSlimCartItem($cart);
            });

        return response()->json($carts, 200, [], JSON_NUMERIC_CHECK)
            ->header('X-Response-Mode', 'slim');
    }

    public function remove_cart_item(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cart_id' => 'required',
            'guest_id' => $request->user ? 'nullable' : 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $userData = $this->getUserIdFromRequest($request);
        $user_id = $userData['user_id'];
        $is_guest = $userData['is_guest'];

        $cart = Cart::find($request->cart_id);
        $cart->delete();

        $carts = Cart::where('user_id', $user_id)->where('is_guest',$is_guest)->where('module_id',(int)($request->header('moduleId') ?? 3))->get()
        ->map(function ($data) {
            $data->add_on_ids = json_decode($data->add_on_ids,true);
            $data->add_on_qtys = json_decode($data->add_on_qtys,true);
            $data->variation = json_decode($data->variation,true);
            
            // aziz: CRITICAL FIX - Set variant field to prevent Flutter null check errors 🔥
            $moduleType = ($data->item->module ?? null)?->module_type ?? 'ecommerce';
            $data->variant = $this->generateVariantField($data->variation, $moduleType);
            
			$data->item = Helpers::cart_product_data_formatting($data->item, $data->variation,$data->add_on_ids,
            $data->add_on_qtys, false, app()->getLocale());
            return $data;
		});
        return response()->json($carts, 200);
    }

    public function remove_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'guest_id' => $request->user ? 'nullable' : 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $userData = $this->getUserIdFromRequest($request);
        $user_id = $userData['user_id'];
        $is_guest = $userData['is_guest'];

           Cart::where('user_id', $user_id)
        ->where('is_guest', $is_guest)
        ->where('module_id', $request->header('moduleId'))
        ->delete();


        $carts = Cart::where('user_id', $user_id)->where('is_guest',$is_guest)->where('module_id',(int)($request->header('moduleId') ?? 3))->get()
        ->map(function ($data) {
            $data->add_on_ids = json_decode($data->add_on_ids,true);
            $data->add_on_qtys = json_decode($data->add_on_qtys,true);
            $data->variation = json_decode($data->variation,true);
            
            // aziz: CRITICAL FIX - Set variant field to prevent Flutter null check errors 🔥
            $moduleType = ($data->item->module ?? null)?->module_type ?? 'ecommerce';
            $data->variant = $this->generateVariantField($data->variation, $moduleType);
            
			$data->item = Helpers::cart_product_data_formatting($data->item, $data->variation,$data->add_on_ids,
            $data->add_on_qtys, false, app()->getLocale());
            return $data;
		});
        return response()->json($carts, 200);
    }

    public function new_add_to_cart(Request $request)
    {
        // Fix: Ensure JSON body is parsed - merge json() data if all() is empty
        $input = $request->all();
        if (empty($input) && $request->isJson() && $request->getContent()) {
            $jsonData = $request->json()->all();
            if (!empty($jsonData)) {
                $request->merge($jsonData);
                $input = $request->all();
            }
        }
        
        $validator = Validator::make($input, [
            'guest_id' => $request->user ? 'nullable' : 'required',
            'item_id' => 'required|integer',
            'model' => 'required|string|in:Item,ItemCampaign',
            'price' => 'required|numeric',
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $userData = $this->getUserIdFromRequest($request);
        $user_id = $userData['user_id'];
        $is_guest = $userData['is_guest'];
        $model = $request->model === 'Item' ? 'App\Models\Item' : 'App\Models\ItemCampaign';
        $item = $model::find($request->item_id);
        $module_id = (int)($request->header('moduleId') ?? 3);

        // aziz: CRITICAL FIX - For module_id 3, if same item_id exists, increment quantity instead of creating duplicate 🔥
        // For module_id 3, we ignore variations and just check item_id
        if ($module_id == 3) {
            $cart = Cart::where([
                'item_id' => $request->item_id,
                'item_type' => $model,
                'user_id' => $user_id,
                'is_guest' => $is_guest,
                'module_id' => $module_id
            ])->first();
            
            if ($cart) {
                // Check maximum quantity limit before incrementing
                $newQuantity = $cart->quantity + $request->quantity;
                if ($item->maximum_cart_quantity && $newQuantity > $item->maximum_cart_quantity) {
                    return response()->json([
                        'errors' => [
                            ['code' => 'cart_item_limit', 'message' => translate('messages.maximum_cart_quantity_exceeded')]
                        ]
                    ], 403);
                }
                
                // Increment quantity instead of creating new entry
                $cart->quantity = $newQuantity;
                $cart->save();
                
                // Clear cart cache after updating
                $cacheKey = 'carts_' . md5(serialize([$user_id, $is_guest, $module_id]));
                Cache::forget($cacheKey);
                
                // Return updated cart list
                $carts = Cart::where([
                    'user_id' => $user_id,
                    'is_guest' => $is_guest,
                    'module_id' => $module_id
                ])->get()->map(function ($data) {
                    $data->add_on_ids = json_decode($data->add_on_ids, true);
                    $data->add_on_qtys = json_decode($data->add_on_qtys, true);
                    $data->variation = json_decode($data->variation, true);
                    
                    // aziz: CRITICAL FIX - Set variant field to prevent Flutter null check errors 🔥
                    $moduleType = ($data->item->module ?? null)?->module_type ?? 'ecommerce';
                    $data->variant = $this->generateVariantField($data->variation, $moduleType);
                    
                    // Calculate discount amount from cart price vs item price
                    $original_price = $data->item->price;
                    $cart_price = $data->price;
                    $discount_amount = $original_price - $cart_price;
                    $discount_percentage = $original_price > 0 ? ($discount_amount / $original_price) * 100 : 0;
                    
                    // Set discount information on the item before formatting
                    $data->item->discount = $discount_percentage;
                    $data->item->discount_type = 'percent';
                    
                    // aziz: CRITICAL - Calculate tax amount on cart price (includes variations and discounts) 💰
                    // Cart price already includes variations and discounts, so use it directly for tax calculation
                    $tax_amount = Helpers::tax_calculate($data->item, $cart_price);
                    
                    $data->item = Helpers::cart_product_data_formatting(
                        $data->item,
                        $data->variation,
                        $data->add_on_ids,
                        $data->add_on_qtys,
                        false,
                        app()->getLocale()
                    );
                    
                    // Add tax_amount to cart item response (after formatting to preserve it)
                    $data->tax_amount = round($tax_amount, config('round_up_to_digit'));
                    
                    return $data;
                });
                
                return response()->json($carts, 200);
            }
        } else {
            // For other modules, check with variations (original behavior)
            $cart = Cart::where([
                'item_id' => $request->item_id,
                'item_type' => $model,
                'user_id' => $user_id,
                'is_guest' => $is_guest,
                'module_id' => $module_id
            ])->whereRaw('variation = ?', [json_encode($request->variation ?? [])])->first();
            
            if ($cart) {
                return response()->json([
                    'errors' => [
                        ['code' => 'cart_item', 'message' => translate('messages.Item_already_exists')]
                    ]
                ], 403);
            }
        }

        if ($item->maximum_cart_quantity && $request->quantity > $item->maximum_cart_quantity) {
            return response()->json([
                'errors' => [
                    ['code' => 'cart_item_limit', 'message' => translate('messages.maximum_cart_quantity_exceeded')]
                ]
            ], 403);
        }

        // Calculate pricing using item's discount data (NOT from request)
        $originalPrice = $item->price;
        $discountedPrice = $item->discounted_price;
        
        // aziz: CRITICAL FIX - Calculate variation price for food module items 🔥
        // This ensures preset variations and manual selections are priced correctly
        $variationPrice = 0;
        if ($item->module->module_type == 'food' && $item->food_variations && !empty($request->variation)) {
            $product_variations = json_decode($item->food_variations, true);
            if (is_array($product_variations) && count($product_variations) > 0) {
                // aziz: Debug - log what we're receiving from Flutter 🔥
                Log::info('Cart Add - Input Data Debug', [
                    'item_id' => $item->id,
                    'request_variation' => $request->variation,
                    'product_variations_count' => count($product_variations),
                    'first_request_variation' => $request->variation[0] ?? null
                ]);
                
                $variation_data = Helpers::get_varient($product_variations, $request->variation);
                $variationPrice = $variation_data['price'];
                
                Log::info('Cart Add - Variation Price Calculation', [
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'base_price' => $item->price,
                    'base_discounted_price' => $item->discounted_price,
                    'variation_price' => $variationPrice,
                    'variation_count' => count($request->variation),
                    'variation_data_variations' => $variation_data['variations'],
                    'module_id' => $module_id
                ]);
            }
        }
        
        // Add variation price to base prices
        $originalPrice = $item->price + $variationPrice;
        $discountedPrice = $item->discounted_price + $variationPrice;
        $discountAmount = $originalPrice - $discountedPrice;
        $discountPercentage = $item->discount;

        // Create new cart entry
        $cart = new Cart();
        $cart->user_id = $user_id;
        $cart->module_id = $module_id;
        $cart->item_id = $request->item_id;
        $cart->is_guest = $is_guest;
        $cart->add_on_ids = json_encode($request->add_on_ids ?? []);
        $cart->add_on_qtys = json_encode($request->add_on_qtys ?? []);
        $cart->item_type = $model;
        $cart->price = $discountedPrice; // Store discounted price (what customer pays)
        $cart->original_price = $originalPrice; // Store original price for reference
        $cart->discount_amount = $discountAmount; // Store discount amount
        $cart->discount_percentage = $discountPercentage; // Store discount percentage
        $cart->quantity = $request->quantity;
        $cart->variation = json_encode($request->variation ?? []);
        $cart->save();

        $item->carts()->save($cart);

        // Clear cart cache after adding item
        $cacheKey = 'carts_' . md5(serialize([$user_id, $is_guest, $module_id]));
        Cache::forget($cacheKey);

        // Retrieve carts with eager loading and format as slim response
        $carts = Cart::where([
            'user_id' => $user_id,
            'is_guest' => $is_guest,
            'module_id' => $module_id
        ])
        ->with(['item.store', 'item.module'])
        ->get()
        ->map(function ($cart) {
            return $this->formatSlimCartItem($cart);
        });

        return response()->json($carts, 200, [], JSON_NUMERIC_CHECK)
            ->header('X-Response-Mode', 'slim');
    }

    public function new_update_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cart_id' => 'required',
            'guest_id' => $request->user ? 'nullable' : 'required',
            'price' => 'required|numeric',
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $userData = $this->getUserIdFromRequest($request);
        $user_id = $userData['user_id'];
        $is_guest = $userData['is_guest'];

        // Use primary key index for fast lookup
        $cart = Cart::find($request->cart_id);
        if (!$cart) {
            return response()->json([
                'errors' => [
                    ['code' => 'cart_not_found', 'message' => translate('messages.Cart_not_found')]
                ]
            ], 404);
        }

        $item = $cart->item_type === 'App\Models\Item' ? Item::find($cart->item_id) : ItemCampaign::find($cart->item_id);
        if ($item->maximum_cart_quantity && $request->quantity > $item->maximum_cart_quantity) {
            return response()->json([
                'errors' => [
                    ['code' => 'cart_item_limit', 'message' => translate('messages.maximum_cart_quantity_exceeded')]
                ]
            ], 403);
        }

        // aziz: CRITICAL FIX - Calculate price from backend (don't trust frontend price) 🔥
        // Recalculate variation price to ensure correct pricing
        $originalPrice = $item->price;
        $discountedPrice = $item->discounted_price;
        
        // Get variations from request or keep existing cart variations
        $variations = isset($request->variation) ? $request->variation : json_decode($cart->variation, true);
        
        // Calculate variation price for food module items
        $variationPrice = 0;
        if ($item->module->module_type == 'food' && $item->food_variations && !empty($variations)) {
            $product_variations = json_decode($item->food_variations, true);
            if (is_array($product_variations) && count($product_variations) > 0) {
                $variation_data = Helpers::get_varient($product_variations, $variations);
                $variationPrice = $variation_data['price'];
                
                Log::info('Cart Update - Variation Price Calculation', [
                    'cart_id' => $cart->id,
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'base_price' => $item->price,
                    'base_discounted_price' => $item->discounted_price,
                    'variation_price' => $variationPrice,
                    'variation_count' => count($variations),
                    'quantity' => $request->quantity
                ]);
            }
        }
        
        // Add variation price to base prices
        $originalPrice = $item->price + $variationPrice;
        $discountedPrice = $item->discounted_price + $variationPrice;

        // Update cart with conditional assignments
        $cart->user_id = $user_id;
        $cart->module_id = (int)($request->header('moduleId') ?? 3);
        $cart->is_guest = $is_guest;
        $cart->add_on_ids = json_encode($request->add_on_ids ?? json_decode($cart->add_on_ids, true));
        $cart->add_on_qtys = json_encode($request->add_on_qtys ?? json_decode($cart->add_on_qtys, true));
        $cart->price = $discountedPrice; // Store discounted price instead of original
        $cart->quantity = $request->quantity;
        $cart->variation = json_encode($request->variation ?? json_decode($cart->variation, true));
        $cart->save();

        // Generate cache key
        $cacheKey = 'carts_' . md5(serialize([$user_id, $is_guest, $request->header('moduleId')]));

        // Clear cache on update
        Cache::forget($cacheKey);

        // Retrieve carts with eager loading and format as slim response
        $carts = Cart::where([
            'user_id' => $user_id,
            'is_guest' => $is_guest,
            'module_id' => (int)($request->header('moduleId') ?? 3)
        ])
        ->with(['item.store', 'item.module'])
        ->get()
        ->map(function ($cart) {
            return $this->formatSlimCartItem($cart);
        });

        return response()->json($carts, 200, [], JSON_NUMERIC_CHECK)
            ->header('X-Response-Mode', 'slim');
    }

    public function new_remove_cart_item(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cart_id' => 'required',
            'guest_id' => $request->user ? 'nullable' : 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $userData = $this->getUserIdFromRequest($request);
        $user_id = $userData['user_id'];
        $is_guest = $userData['is_guest'];
        $module_id = (int)($request->header('moduleId') ?? 3);

        // Use primary key index for fast lookup
        $cart = Cart::find($request->cart_id);
        if (!$cart) {
            return response()->json([
                'errors' => [
                    ['code' => 'cart_not_found', 'message' => translate('messages.Cart_not_found')]
                ]
            ], 404);
        }

        $cart->delete();

        // CRITICAL: Clear cache after deletion to prevent stale data
        $cacheKey = 'carts_' . md5(serialize([$user_id, $is_guest, $module_id]));
        Cache::forget($cacheKey);

        // Return minimal response - just success confirmation
        // Flutter doesn't need full cart list after removing an item
        return response()->json([
            'success' => true,
            'message' => translate('messages.Item_removed_from_cart'),
        ], 200)
            ->header('X-Response-Mode', 'minimal');
    }

    public function new_remove_cart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'guest_id' => $request->user ? 'nullable' : 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $userData = $this->getUserIdFromRequest($request);
        $user_id = $userData['user_id'];
        $is_guest = $userData['is_guest'];
        $module_id = (int)($request->header('moduleId') ?? 3);

        // Use indexed query for efficient deletion
        Cart::where([
            'user_id' => $user_id,
            'is_guest' => $is_guest,
            'module_id' => $module_id
        ])->delete();

        // CRITICAL: Clear cache after deletion to prevent stale data
        $cacheKey = 'carts_' . md5(serialize([$user_id, $is_guest, $module_id]));
        Cache::forget($cacheKey);

        // Return empty cart list (no need to query again since all carts are deleted)
        return response()->json([], 200);
    }

    public function new_get_carts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'guest_id' => $request->user ? 'nullable' : 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $userData = $this->getUserIdFromRequest($request);
        $user_id = $userData['user_id'];
        $is_guest = $userData['is_guest'];
        $module_id = (int)($request->header('moduleId') ?? 3);

        // Generate a unique cache key based on input parameters
        $cacheKey = 'carts_' . md5(serialize([$user_id, $is_guest, $module_id]));

        // Cache the cart data for 5 minutes with slim format
        // Titan Board Optimization: Eager load relationships to reduce N+1 queries
        $carts = Cache::remember($cacheKey, 300, function () use ($user_id, $is_guest, $module_id) {
            return Cart::where('user_id', $user_id)
                ->where('is_guest', $is_guest)
                ->where('module_id', $module_id)
                ->with([
                    'item.store:id,name',
                    'item.module:id,module_type'
                ])
                ->get()
                ->filter(function ($cart) {
                    return $cart->item !== null;
                })
                ->map(function ($cart) {
                    return $this->formatSlimCartItem($cart);
                })
                ->values();
        });

        return response()->json($carts, 200, [], JSON_NUMERIC_CHECK)
            ->header('X-Response-Mode', 'slim');
    }

}
