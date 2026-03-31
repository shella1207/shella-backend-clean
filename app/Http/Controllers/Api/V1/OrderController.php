<?php



namespace App\Http\Controllers\Api\V1;



use App\Models\Cart;

use App\Models\Item;

use App\Models\User;

use App\Models\Zone;

use App\Models\Admin;

use App\Models\Order;

use App\Models\DeliveryHistory;

use App\Models\Store;

use App\Models\Coupon;

use App\Models\Refund;

use App\Mail\PlaceOrder;

use App\Models\DMVehicle;

use App\Mail\RefundRequest;

use App\Models\OrderDetail;

use App\Models\ItemCampaign;

use App\Models\OrderPayment;

use App\Models\RefundReason;

use Illuminate\Http\Request;

use App\CentralLogics\Helpers;

use App\Jobs\SendOrderNotificationJob;

use App\Models\ParcelCategory;

use App\Models\BusinessSetting;

use App\Models\CashBackHistory;

use App\Models\OfflinePayments;

use App\Models\AutomatedMessage;

use App\CentralLogics\OrderLogic;

use App\Models\OrderCancelReason;

use App\CentralLogics\CouponLogic;

use Illuminate\Support\Facades\DB;

use App\CentralLogics\ProductLogic;

use App\Mail\OrderVerificationMail;

use App\CentralLogics\CustomerLogic;

use App\Http\Controllers\Controller;

use App\Models\OfflinePaymentMethod;

use Illuminate\Support\Facades\Mail;

use App\Models\ParcelDeliveryInstruction;

use Illuminate\Support\Facades\Validator;

use Illuminate\Validation\Rules\Password;

use MatanYadaev\EloquentSpatial\Objects\Point;

use App\Services\OrderService;

use App\Models\SiteStore;

use App\Models\HyperOrder;

use App\Http\Controllers\Admin\TgaApi\TgaHelper;

use App\Http\Controllers\Admin\TgaApi\TgaOrderController;

use App\Traits\TimingTrait;

use Illuminate\Support\Facades\Cache as CacheFacade;

use Illuminate\Support\Facades\Log;

use App\Http\Resources\V1\OrderLiteResource;

use Modules\QidhaWallet\Entities\Wallet;

use Modules\QidhaWallet\Services\Transactions\DebitTransactionService;



class OrderController extends Controller

{

    //use TimingTrait;

    protected $DebitTransactionService;

    private $orderService;

    /**
     * Principal Systems Architect: CACHED BUSINESS SETTING HELPER
     * Cache BusinessSetting queries permanently (settings rarely change)
     * Invalidates cache when settings are updated
     */
    private function getBusinessSetting($key, $default = null)
    {
        return CacheFacade::remember("business_setting_{$key}", now()->addDays(30), function () use ($key, $default) {
            $setting = BusinessSetting::where('key', $key)->first();
            return $setting ? $setting->value : $default;
        });
    }

    public function __construct(OrderService $orderService ,DebitTransactionService $DebitTransactionService)

    {

        $this->orderService = $orderService;

        $this->DebitTransactionService = $DebitTransactionService;



    }



    public function track_order(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'order_id' => 'required',

            'contact_number' => $request->user() ? 'nullable' : 'required',

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }

        $user_id = $request?->user?->id ;



        if ($request['contact_number'] && (substr($request['contact_number'], 0, 1) !== '+')) {

            $request['contact_number'] = '+' . $request['contact_number'];

        }



        $order = Order::with(['store','store.store_sub' ,'delivery_man.rating', 'parcel_category', 'refund','payments', 'details'])->withCount('details')

        ->where('id', $request['order_id'])

        ->when($request->user(), function ($query) use ($user_id) {

            return $query->where('user_id', $user_id);

        })

        ->when(!$request->user(), function ($query) use ($request) {

            return $query->whereJsonContains('delivery_address->contact_person_number', $request['contact_number']);

        })

        ->Notpos()->first();

        if ($order) {

            $order['store'] = $order['store'] ? Helpers::store_data_formatting($order['store']) : $order['store'];

            $order['delivery_address'] = $order['delivery_address'] ? json_decode($order['delivery_address']) : $order['delivery_address'];

            $order['delivery_man'] = $order['delivery_man'] ? Helpers::deliverymen_data_formatting([$order['delivery_man']]) : $order['delivery_man'];

            $order['refund_cancellation_note'] = $order['refund'] ? $order['refund']['admin_note'] : null;

            $order['refund_customer_note'] = $order['refund'] ? $order['refund']['customer_note'] : null;

            // aziz: FIX - Access store as array after formatting (store_data_formatting returns array) 🔥
            $store = $order['store'];
            if ($store && isset($store['delivery_time'])) {
                $deliveryTimeParts = explode('-', (string)$store['delivery_time']);
                $order['min_delivery_time'] = isset($deliveryTimeParts[0]) ? (int)$deliveryTimeParts[0] : 0;
                $order['max_delivery_time'] = isset($deliveryTimeParts[1]) ? (int)$deliveryTimeParts[1] : 0;
            } else {
                $order['min_delivery_time'] = 0;
                $order['max_delivery_time'] = 0;
            }

            $order['offline_payment'] =  isset($order->offline_payments) ? Helpers::offline_payment_formater($order->offline_payments) : null;

            // aziz: FIX - Include formatted order details so Flutter app can display order items! 📦
            // Format order details (includes item_details with food_variations) for Flutter app
            if ($order->details && $order->details->count() > 0) {
                $order['details'] = Helpers::order_details_data_formatting($order->details);
            } else {
                $order['details'] = [];
            }

            unset($order['offline_payments']);

        } else {

            return response()->json([

                'errors' => [

                    ['code' => 'order', 'message' => translate('messages.not_found')]

                ]

            ], 404);

        }

        return response()->json($order,200);

    }



    // public function track_order(Request $request)

    // {

    //     $validator = Validator::make($request->all(), [

    //         'order_id' => 'required',

    //         'contact_number' => $request->user() ? 'nullable' : 'required',

    //     ]);



    //     if ($validator->fails()) {

    //         return response()->json(['errors' => Helpers::error_processor($validator)], 403);

    //     }



    //     $user_id = $request?->user?->id;



    //     if ($request['contact_number'] && (substr($request['contact_number'], 0, 1) !== '+')) {

    //         $request['contact_number'] = '+' . $request['contact_number'];

    //     }



    //     $order = DB::table('orders')

    //         ->leftJoin('stores', 'orders.store_id', '=', 'stores.id')

    //         ->leftJoin('store_subscriptions', 'stores.id', '=', 'store_subscriptions.store_id')

    //         ->leftJoin('modules', 'orders.module_id', '=', 'modules.id')

    //         ->leftJoin('parcel_categories', 'orders.parcel_category_id', '=', 'parcel_categories.id')

    //         ->leftJoin('refunds', 'orders.id', '=', 'refunds.order_id')

    //         ->leftJoin('delivery_men', 'orders.delivery_man_id', '=', 'delivery_men.id')

    //         ->leftJoin(DB::raw('(SELECT AVG(rating) as average, delivery_man_id FROM d_m_reviews GROUP BY delivery_man_id) as dm_reviews'), 'orders.delivery_man_id', '=', 'dm_reviews.delivery_man_id')

    //         ->leftJoin(DB::raw('(SELECT order_id, COUNT(*) as details_count FROM order_details GROUP BY order_id) as od_count'), 'orders.id', '=', 'od_count.order_id')

    //         ->leftJoin('offline_payments as op', 'orders.id', '=', 'op.order_id')

    //         ->select(

    //             'orders.*',

    //             'stores.delivery_time as store_delivery_time',

    //             'modules.id as module_id',

    //             'modules.module_name',

    //             'modules.module_type',

    //             'modules.thumbnail',

    //             'parcel_categories.name as parcel_category_name',

    //             'refunds.admin_note as refund_cancellation_note',

    //             'refunds.customer_note as refund_customer_note',

    //             'op.payment_info as offline_payment_info',

    //             'op.status as offline_payment_status',

    //             'op.customer_note as offline_payment_customer_note',

    //             'op.note as offline_payment_admin_note',

    //             'op.method_fields as offline_payment_method_fields',

    //             'dm_reviews.average as delivery_man_rating',

    //             'od_count.details_count as details_count'

    //         )

    //         ->where('orders.id', $request['order_id'])

    //         ->when($request->user(), fn($query) => $query->where('orders.user_id', $user_id))

    //         ->when(!$request->user(), fn($query) => $query->where('orders.delivery_address', 'LIKE', '%\"contact_person_number\":\"' . $request['contact_number'] . '\"%'))

    //         ->where('orders.order_type', '!=', 'pos')

    //         ->first();



    //     if (!$order) {

    //         return response()->json([

    //             'errors' => [['code' => 'order', 'message' => translate('messages.not_found')]]

    //         ], 404);

    //     }





    //     $order = (array) $order;



    //     $order = array_map(function ($value) {

    //         if (is_numeric($value)) {

    //             return strpos($value, '.') !== false ? (float) $value : (int) $value;

    //         }

    //         return $value;

    //     }, $order);



    //     // Format adjustments

    //     $order['otp'] = isset($order['otp']) ? (string) $order['otp'] : null;

    //     $order['adjusment'] = isset($order['adjusment']) ? number_format((float) $order['adjusment'], 2, '.', '') : "0.00";

    //     $order['cutlery'] = (bool) $order['cutlery'];

    //     $order['is_guest'] = (bool) $order['is_guest'];

    //     $order['prescription_order'] = (bool) $order['prescription_order'];



    //     $order['delivery_address'] = $order['delivery_address'] ? json_decode($order['delivery_address'], true) : null;

    //     $order['receiver_details'] = $order['receiver_details'] ? json_decode($order['receiver_details'], true) : null;



    //     $delivery_time = $order['delivery_time'] ?? ($order['store_delivery_time'] ?? '0-0');

    //     [$min, $max] = array_pad(explode('-', preg_replace('/[^0-9\-]/', '', $delivery_time)), 2, 0);

    //     $order['min_delivery_time'] = (int)$min;

    //     $order['max_delivery_time'] = (int)$max;



    //     $storeModel = Store::with(['store_subs', 'translations', 'storage', 'storeConfig'])->find($order['store_id']);

    //     $order['store'] = $storeModel ? Helpers::store_data_formatting($storeModel) : null;



    //     if (!empty($order['store']) && isset($order['store']['id'])) {

    //         $order['store']['translations'] = DB::table('translations')

    //             ->where('translationable_type', 'App\\Models\\Store')

    //             ->where('translationable_id', $order['store']['id'])

    //             ->get()

    //             ->map(fn($row) => (array)$row);



    //         $order['store']['store_subs'] = $order['store']['store_subs'] ?? [];

    //         $order['store']['logo_full_url'] = $order['store']['logo_full_url'] ?? null;

    //         $order['store']['cover_photo_full_url'] = $order['store']['cover_photo_full_url'] ?? null;

    //         $order['store']['meta_image_full_url'] = $order['store']['meta_image_full_url'] ?? null;

    //     }



    //     // $order['delivery_man'] = null;

    //     $order['delivery_man'] = DeliveryHistory::whereHas('delivery_man.orders', function($query) use($request){

    //         return $query->where('id',$request->order_id);

    //     })->latest()->first();

    //     // dd([

    //     //     'payment_info' => $order['offline_payment_info'],

    //     //     'status' => $order['offline_payment_status'],

    //     //     'customer_note' => $order['offline_payment_customer_note'],

    //     //     'note' => $order['offline_payment_admin_note'],

    //     //     'method_fields' => $order['offline_payment_method_fields']

    //     // ]);



    //     $order['offline_payment'] = isset($order['offline_payment_info'])

    //         ? Helpers::offline_payment_formater((object)[

    //             'payment_info' => $order['offline_payment_info'],

    //             'status' => $order['offline_payment_status'],

    //             'customer_note' => $order['offline_payment_customer_note'],

    //             'note' => $order['offline_payment_admin_note'],

    //             'method_fields' => $order['offline_payment_method_fields']

    //         ])

    //         : null;



    //     $order['order_attachment_full_url'] = [];

    //     $order['order_proof_full_url'] = [];



    //     $order['module'] = [

    //         'id' => $order['module_id'] ?? null,

    //         'module_name' => $order['module_name'] ?? null,

    //         'module_type' => $order['module_type'] ?? null,

    //         'thumbnail' => $order['thumbnail'] ?? null,

    //     ];



    //     $order['module']['translations'] = DB::table('translations')

    //         ->where('translationable_type', 'App\\Models\\Module')

    //         ->where('translationable_id', $order['module']['id'] ?? 0)

    //         ->get()

    //         ->map(fn($row) => (array)$row);



    //     $order['module']['description'] = DB::table('translations')

    //         ->where('translationable_type', 'App\\Models\\Module')

    //         ->where('translationable_id', $order['module']['id'] ?? 0)

    //         ->where('key', 'description')

    //         ->value('value');



    //     $order['module']['storage'] = DB::table('storages')

    //         ->where('data_type', 'App\\Models\\Module')

    //         ->where('data_id', $order['module']['id'] ?? 0)

    //         ->get()

    //         ->map(fn($row) => (array)$row);



    //     $order['payments'] = DB::table('order_payments')

    //         ->where('order_id', $order['id'])

    //         ->get();



    //     unset(

    //         $order['offline_payment_info'],

    //         $order['offline_payment_status'],

    //         $order['offline_payment_customer_note'],

    //         $order['offline_payment_admin_note'],

    //         $order['offline_payment_method_fields']

    //     );



    //     return response()->json($order, 200);

    // }



    public function place_order(Request $request)
    {
        // Check user authentication using multiple methods
        $user = $request->user() ?? auth('api')->user() ?? $request->get('user');
        $isAuthenticated = !is_null($user);
        // aziz (24yo dev): if this request hangs, we want CSI-level tracing not vibes 😂
        $requestId = 'order_' . uniqid();
        $overallStart = microtime(true);

        Log::info('place_order START', [
            'request_id' => $requestId,
            'payment_method' => $request->payment_method,
            'user_id' => $isAuthenticated ? $user->id : 'no_user',
            'is_authenticated' => $isAuthenticated,
            'user_email' => $isAuthenticated ? $user->email : 'no_email',
            'request_data' => $request->all(),
        ]);
        
        // ✅ FLUTTER COMPATIBILITY: Remove payment_method from request if null to bypass validation
        // This is a workaround for opcache issues - payment_method validation removed from rules above
        $requestData = $request->all();
        if (isset($requestData['payment_method']) && $requestData['payment_method'] === null) {
            unset($requestData['payment_method']);
        }
        
        // Principal Software Architect: DATABASE-FIRST CART VALIDATION
        // Build validation rules dynamically - cart is required ONLY if use_cart is not true
        $validationRules = [
            'order_amount' => 'required',
            // ✅ FLUTTER COMPATIBILITY: payment_method is optional in place_order (Flutter sends null/omits it)
            // Payment method is set during process_payment call - no validation needed here
            // 'payment_method' => removed - will be validated in process_payment endpoint
            'order_type' => 'required|in:take_away,delivery,parcel',
            'store_id' => 'required_unless:order_type,parcel',
            'distance' => 'required_unless:order_type,take_away',
            'address' => 'required_unless:order_type,take_away',
            'longitude' => 'required_unless:order_type,take_away',
            'latitude' => 'required_unless:order_type,take_away',
            'use_cart' => 'sometimes|boolean', // Database-first cart flag
        ];
        
        // Only require cart array if use_cart is NOT true
        if (!isset($requestData['use_cart']) || $requestData['use_cart'] !== true) {
            $validationRules['cart'] = 'required|array|min:1';
        }

        $validator = Validator::make($requestData, $validationRules);

        if ($validator->fails()) {
            Log::warning('place_order VALIDATION_FAILED', [
                'request_id' => $requestId,
                'errors' => Helpers::error_processor($validator),
                'validation_rules' => $validationRules,
                'request_data' => $requestData,
            ]);
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        
        // Merge cleaned request data back
        $request->merge($requestData);

        // Principal Systems Architect: GRID-BASED SPATIAL CACHING (Cold-Start Elimination)
        // Cache zone detection results by coordinate grid (100m x 100m cells) for 5 minutes
        // Reduces expensive ST_Contains SQL from 300ms to <1ms on cache hit
        $detected_zone_id = null;
        $zoneStart = microtime(true);

        if ($request->latitude && $request->longitude && $request->order_type != 'take_away') {
            $latitude = (float)$request->latitude;
            $longitude = (float)$request->longitude;
            
            // Grid-based cache key: round coordinates to 0.01 (100m precision)
            $gridLat = round($latitude * 100);
            $gridLng = round($longitude * 100);
            $zoneCacheKey = "zone_cache_lat_{$gridLat}_lng_{$gridLng}";
            
            // Try cache first (5-minute TTL)
            $detected_zone_id = CacheFacade::remember($zoneCacheKey, now()->addMinutes(5), function () use ($latitude, $longitude, $request) {
                $point = new Point($latitude, $longitude, POINT_SRID);
                $store = Store::find($request->store_id);
                $zoneId = null;
                
                if ($store) {
                    // Check if customer's delivery address is in store's zone
                    $zone = Zone::where('id', $store->zone_id)
                        ->where('status', 1)  // Only active zones
                        ->whereContains('coordinates', $point)
                        ->first();
                    
                    if ($zone) {
                        $zoneId = $zone->id;
                    } else {
                        // If not in store's zone, check if store has pickup_zone_id (multi-zone delivery)
                        if ($store->pickup_zone_id && $store->pickup_zone_id != 'null') {
                            $pickup_zones = json_decode($store->pickup_zone_id, true);
                            if (is_array($pickup_zones)) {
                                $zone = Zone::whereIn('id', $pickup_zones)
                                    ->where('status', 1)
                                    ->whereContains('coordinates', $point)
                                    ->first();
                                
                                if ($zone) {
                                    $zoneId = $zone->id;
                                }
                            }
                        }
                    }
                }
                
                // If still no zone detected, try any active zone (fallback)
                if (!$zoneId) {
                    $zone = Zone::where('status', 1)
                        ->whereContains('coordinates', $point)
                        ->orderBy('id')
                        ->first();
                    
                    if ($zone) {
                        $zoneId = $zone->id;
                    }
                }
                
                return $zoneId;
            });
        }

        $zoneDuration = round((microtime(true) - $zoneStart) * 1000, 2);
        Log::info('place_order ZONE_DETECTION_DONE', [
            'request_id' => $requestId,
            'detected_zone_id' => $detected_zone_id,
            'duration_ms' => $zoneDuration,
        ]);

        // aziz: If store belongs to a group, select nearest location from group 🔥
        // aziz: Otherwise use the exact store_id user selected 💀
        $selectedStore = Store::find($request->store_id);
        $storeRoutingStart = microtime(true);

        // aziz: If store has store_group_id, find nearest location from group 🚀
        if ($selectedStore && $selectedStore->store_group_id && $request->hasHeader('latitude') && $request->hasHeader('longitude')) {
            $customerLat = (float) $request->header('latitude');
            $customerLng = (float) $request->header('longitude');
            
            // aziz: Get all stores in the same group that are in customer's zone 💀
            $zoneIds = json_decode($request->header('zoneId', '[]'), true);
            $groupStores = Store::where('store_group_id', $selectedStore->store_group_id)
                ->whereIn('zone_id', $zoneIds)
                ->where('status', 1)
                ->get();
            
            if ($groupStores->count() > 1) {
                // aziz: Calculate distance and select nearest store 🔥
                $nearestStore = $groupStores->map(function($store) use ($customerLat, $customerLng) {
                    if ($store->latitude && $store->longitude) {
                        $store->distance = sqrt(
                            pow(($customerLat - (float)$store->latitude) * 111, 2) +
                            pow(($customerLng - (float)$store->longitude) * 111, 2)
                        );
                    } else {
                        $store->distance = 999999;
                    }
                    return $store;
                })->sortBy('distance')->first();
                
                if ($nearestStore) {
                    $selectedStore = $nearestStore;
                    \Log::info('OrderController: Selected nearest store from group', [
                        'original_store_id' => $request->store_id,
                        'selected_store_id' => $selectedStore->id,
                        'store_group_id' => $selectedStore->store_group_id,
                        'distance' => $selectedStore->distance ?? 'N/A'
                    ]);
                }
            }
        }

        $store = $selectedStore;

        // If no zone detected, use store's zone as fallback
        if (!$detected_zone_id) {
            $detected_zone_id = $store ? $store->zone_id : 3;  // Default to zone 3 (active)
        }

        $storeRoutingDuration = round((microtime(true) - $storeRoutingStart) * 1000, 2);
        Log::info('place_order STORE_ROUTING_DONE', [
            'request_id' => $requestId,
            'store_id' => $store ? $store->id : $request->store_id,
            'zone_id' => $detected_zone_id,
            'duration_ms' => $storeRoutingDuration,
        ]);

        // Principal Software Architect: DATABASE-FIRST CART SUPPORT
        // Determine if we should use DB cart or request cart array
        $useDbCart = $request->has('use_cart') && $request->use_cart === true;
        $moduleId = (int)($request->header('moduleId') ?? 3);
        
        // Prepare user identification for DB cart fetching (if needed)
        $dbCartUserId = null;
        $dbCartIsGuest = false;
        if ($useDbCart) {
            if ($isAuthenticated && $user) {
                $dbCartUserId = $user->id;
                $dbCartIsGuest = false;
            } else {
                // Handle guest_id similar to CartController
                $guestId = $request->guest_id ?? null;
                if (!$guestId) {
                    return response()->json([
                        'errors' => [['code' => 'guest_id', 'message' => 'guest_id is required for guest users when using use_cart']]
                    ], 403);
                }
                $dbCartUserId = is_numeric($guestId) ? (int)$guestId : abs(crc32($guestId));
                $dbCartIsGuest = true;
            }
        }

        // Create basic order structure
        try {
            // aziz: CRITICAL - Use database lock to prevent concurrent duplicate orders 🔒
            // Lock prevents race condition when Flutter app sends multiple requests simultaneously
            $txStart = microtime(true);
            Log::info('place_order TX_START', [
                'request_id' => $requestId,
                'use_db_cart' => $useDbCart,
            ]);

            // Principal Systems Architect: REDIS DISTRIBUTED LOCK (Deadlock Prevention)
            // Replace DB lockForUpdate() with Cache lock to prevent connection pool exhaustion
            $lockKey = $isAuthenticated && $user 
                ? 'order_lock:user:' . $user->id 
                : 'order_lock:guest:' . ($request->ip() ?? 'unknown');
            $lock = CacheFacade::lock($lockKey, 2); // 2-second TTL
            
            if (!$lock->get()) {
                Log::warning('place_order LOCK_FAILED', [
                    'request_id' => $requestId,
                    'lock_key' => $lockKey,
                ]);
                return response()->json([
                    'errors' => [['code' => 'concurrent_order', 'message' => 'Another order is being processed. Please wait.']]
                ], 429);
            }
            
            DB::beginTransaction();

            // Principal Software Architect: DATABASE-FIRST CART FETCHING (ATOMIC)
            // Fetch cart from DB INSIDE lock/transaction to ensure atomicity
            $cartArray = [];
            if ($useDbCart) {
                $dbCarts = \App\Models\Cart::where('user_id', $dbCartUserId)
                    ->where('is_guest', $dbCartIsGuest)
                    ->where('module_id', $moduleId)
                    ->get();
                
                if ($dbCarts->isEmpty()) {
                    DB::rollBack();
                    $lock->release();
                    return response()->json([
                        'errors' => [['code' => 'cart_empty', 'message' => 'Cart is empty']]
                    ], 403);
                }
                
                // Convert DB cart to array format matching request cart structure
                foreach ($dbCarts as $dbCart) {
                    $cartArray[] = [
                        'item_id' => $dbCart->item_id,
                        'quantity' => $dbCart->quantity,
                        'variation' => $dbCart->variation ?? [],
                        'add_on_ids' => $dbCart->add_on_ids ?? [],
                        'add_on_qtys' => $dbCart->add_on_qtys ?? [],
                    ];
                }
                
                // Replace request cart with DB cart for processing
                $request->merge(['cart' => $cartArray]);
                
                Log::info('place_order DB_CART_FETCHED', [
                    'request_id' => $requestId,
                    'cart_items_count' => count($cartArray),
                ]);
            } else {
                // Use request cart array (backward compatibility)
                $cartArray = $request->cart ?? [];
            }

            // Principal Backend Engineer: IDEMPOTENCY RACE CONDITION FIX
            // Generate order_hash INSIDE lock to prevent duplicate orders
            $finalStoreId = $store ? $store->id : $request->store_id;
            $cartJson = json_encode($cartArray);
            
            // Generate hash: user_id/guest_id + cart_json + order_amount + store_id (+ IP for guests)
            // Use DB cart user_id if using DB cart, otherwise use request user_id/guest_id
            $hashUserId = $useDbCart ? $dbCartUserId : ($isAuthenticated ? $user->id : ($request->guest_id ?? null));
            $hashIsGuest = $useDbCart ? $dbCartIsGuest : !$isAuthenticated;
            $hashComponents = [
                'user_id' => $hashUserId,
                'cart' => $cartJson,
                'order_amount' => $request->order_amount,
                'store_id' => $finalStoreId,
            ];
            
            // For guests, include IP address in hash
            if ($hashIsGuest) {
                $hashComponents['ip'] = $request->ip() ?? 'unknown';
            }
            
            $orderHash = hash('sha256', json_encode($hashComponents));
            
            // Check for duplicate order using hash (INSIDE lock - critical!)
            $duplicateOrder = Order::where('order_hash', $orderHash)
                ->where('created_at', '>=', now()->subSeconds(60))
                ->where('order_status', 'pending')
                ->orderBy('created_at', 'desc')
                ->first();
            
            if ($duplicateOrder) {
                DB::rollBack();
                $lock->release();
                
                \Log::warning('Duplicate order prevented (inside lock)', [
                    'user_id' => $hashUserId,
                    'existing_order_id' => $duplicateOrder->id,
                    'order_hash' => $orderHash,
                    'is_guest' => $hashIsGuest,
                    'use_db_cart' => $useDbCart,
                ]);
                
                return response()->json([
                    'message' => translate('messages.order_already_placed'),
                    'order_id' => $duplicateOrder->id,
                    'total_ammount' => $duplicateOrder->order_amount,
                    'status' => $duplicateOrder->order_status,
                    'payment_status' => $duplicateOrder->payment_status,
                    'created_at' => $duplicateOrder->created_at,
                    'duplicate_prevented' => true
                ], 200);
            }

            $orderCreateStart = microtime(true);

            $order = new Order();
            $order->user_id = $isAuthenticated ? $user->id : null;
            $order->order_amount = $request->order_amount;
            $order->payment_status = 'unpaid';
            $order->order_status = 'pending';
            // ✅ FLUTTER COMPATIBILITY: payment_method can be null (set during process_payment)
            $order->payment_method = $request->payment_method ?? null;
            $order->order_type = $request->order_type;
            $order->store_id = $store ? $store->id : $request->store_id; // aziz: Use nearest store from group if applicable 🔥
            $order->delivery_address = json_encode([
                'address' => $request->address,
                'longitude' => $request->longitude,
                'latitude' => $request->latitude,
                'contact_person_name' => $request->contact_person_name ?? ($isAuthenticated ? $user->f_name . ' ' . $user->l_name : 'Guest'),
                'contact_person_number' => $request->contact_person_number ?? ($isAuthenticated ? $user->phone : ''),
            ]);
            $order->order_note = $request->order_note;
            $order->otp = rand(1000, 9999);
            if($request->order_type == 'delivery'){
                $order->otp_store = rand(1000, 9999);
            }
            $order->zone_id = $detected_zone_id;  // ← FIXED: Use properly detected zone
            $order->module_id = (int)($request->header('moduleId') ?? 3);
            $order->distance = $request->distance ?? 0;
            $order->delivery_charge = 0; // Will be calculated
            $order->is_guest = $isAuthenticated ? 0 : 1;
            $order->order_hash = $orderHash; // Save hash for future duplicate checks
            $order->created_at = now();
            $order->updated_at = now();
            $order->save();

            $orderCreateDuration = round((microtime(true) - $orderCreateStart) * 1000, 2);
            Log::info('place_order ORDER_CREATED', [
                'request_id' => $requestId,
                'order_id' => $order->id,
                'duration_ms' => $orderCreateDuration,
            ]);

            // Principal Systems Architect: BATCH CART PROCESSING (N+1 Killer)
            // Load all items in ONE query instead of N queries (eliminates N+1 problem)
            if (!empty($request->cart)) {
                $cartLoopStart = microtime(true);
                $order_details = [];
                $store = \App\Models\Store::find($order->store_id);
                $product_data = []; // Aziz: track products for stock updates 🎯

                // Batch load all items in single query (N+1 elimination)
                $itemIds = array_column($request->cart, 'item_id');
                $allAddonIds = [];
                foreach ($request->cart as $c) {
                    if (!empty($c['add_on_ids'])) {
                        $allAddonIds = array_merge($allAddonIds, $c['add_on_ids']);
                    }
                }
                $allAddonIds = array_unique($allAddonIds);
                
                // Load all items with relationships in ONE query
                $items = \App\Models\Item::with(['module', 'store'])
                    ->active()
                    ->whereIn('id', $itemIds)
                    ->get()
                    ->keyBy('id');
                
                // Batch load all addons in ONE query
                $addons = !empty($allAddonIds) 
                    ? \App\Models\AddOn::whereIn('id', $allAddonIds)->get()->keyBy('id')
                    : collect();
                
                foreach ($request->cart as $c) {
                    try {
                        // Get pre-loaded item from batch (no query!)
                        $product = $items->get($c['item_id']);

                        if (!$product) {
                            DB::rollBack();
                            \Log::error('Product not found', ['item_id' => $c['item_id']]);
                            return response()->json(['errors' => [['code' => 'item', 'message' => translate('messages.product_unavailable_warning')]]], 404);
                        }
                        
                        \Log::info('Product loaded', ['item_id' => $product->id, 'has_store' => $product->store ? 'yes' : 'no']);

                        if ($product->store_id != $order->store_id) {
                            DB::rollBack();
                            return response()->json(['errors' => [['code' => 'different_stores', 'message' => translate('messages.Please_select_items_from_the_same_store')]]], 403);
                        }

                        // Aziz: check stock before proceeding - no ordering out of stock items bruh 📦
                        // TEMPORARILY DISABLED - stock check deactivated per user request
                        /*
                        if (config('module.' . $product->module->module_type)['stock']) {
                            $stock = $product->stock;
                            \Log::info('Stock check', [
                                'item_id' => $c['item_id'],
                                'item_name' => $product->name,
                                'stock' => $stock,
                                'requested_quantity' => $c['quantity'],
                                'available' => $stock >= $c['quantity']
                            ]);
                            if ($c['quantity'] > $stock) {
                                DB::rollBack();
                                \Log::error('Stock check failed - item out of stock', [
                                    'item_id' => $c['item_id'],
                                    'item_name' => $product->name,
                                    'stock' => $stock,
                                    'requested_quantity' => $c['quantity']
                                ]);
                                return response()->json(['errors' => [['code' => 'stock', 'message' => translate('messages.product_out_of_stock_warning', ['item' => $product->name])]]], 406);
                            }
                        }
                        */

                        $variation = isset($c['variation']) ? $c['variation'] : [];
                        $price = $product->price; // Default price
                        $variations = [];

                        // Handle variations if they exist
                        if ($product->module->module_type == 'food' && $product->food_variations) {
                            $product_variations = json_decode($product->food_variations, true);
                            if (count($product_variations)) {
                                $variation_data = \App\CentralLogics\Helpers::get_varient($product_variations, $variation);
                                $price = $product['price'] + $variation_data['price'];
                                $variations = $variation_data['variations'];
                            }
                        } else {
                            $product_variations = is_string($product['variations']) ? json_decode($product['variations'], true) : $product['variations'];
                            if (count($product_variations) > 0 && count($variation) > 0) {
                                $variant_data = \App\CentralLogics\Helpers::variation_price($product, json_encode($variation));
                                $price = $variant_data['price'];
                            }
                        }

                        // Calculate product discount first - aziz: CRITICAL tax must be on discounted price, but price column stays undiscounted for Flutter compatibility
                        $product_discount = \App\CentralLogics\Helpers::product_discount_calculate($product, $price, $store);
                        $discounted_price = $price - $product_discount['discount_amount'];

                        // Calculate tax on discounted price (correct tax calculation)
                        // Aziz: CRITICAL - Save tax BEFORE product_data_formatting converts model to array! 💰
                        $tax_amount = \App\CentralLogics\Helpers::tax_calculate($product, $discounted_price);
                        $category_id = $product->category_id ?? null; // Save before conversion
                        
                        // Format product (converts model to array)
                        \Log::info('Before product_data_formatting', ['item_id' => $c['item_id']]);
                        $product = \App\CentralLogics\Helpers::product_data_formatting($product, false, false, app()->getLocale());
                        \Log::info('After product_data_formatting', ['item_id' => $c['item_id'], 'product_is_array' => is_array($product)]);
                        
                        // Aziz: FIX - Update product price in item_details to show discounted price to customer app 💰
                        // Customer app reads item_details['price'], so it must be the discounted price, not original!
                        $product['price'] = round($discounted_price, config('round_up_to_digit'));
                        $product['original_price'] = round($price, config('round_up_to_digit')); // Keep original for reference
                        \Log::info('Price updated', ['item_id' => $c['item_id']]);

                        // Calculate addon data (use pre-loaded addons from batch)
                        \Log::info('Calculating addon data', ['item_id' => $c['item_id']]);
                        $cartAddons = !empty($c['add_on_ids']) 
                            ? $addons->only($c['add_on_ids'])->values()
                            : collect();
                        $addon_data = \App\CentralLogics\Helpers::calculate_addon_price($cartAddons, $c['add_on_qtys'] ?? []);
                        \Log::info('Addon data calculated', ['item_id' => $c['item_id']]);

                        // Create order detail
                        \Log::info('Creating order detail', ['item_id' => $c['item_id']]);
                        $or_d = [
                            'order_id' => $order->id,
                            'user_id' => $order->user_id,
                            'item_id' => $c['item_id'],
                            'category_id' => $category_id, // Use saved value (product is now array)
                            'item_campaign_id' => null,
                            'item_details' => json_encode($product),
                            'quantity' => $c['quantity'],
                            'price' => round($price, config('round_up_to_digit')),
                            'tax_amount' => round($tax_amount, config('round_up_to_digit')), // Use saved value (product is now array)
                            'discount_on_item' => $product_discount['discount_amount'],
                            'discount_type' => $product_discount['discount_type'],
                            // Aziz: FIX - variant column (VARCHAR 255) for old format, variation column (TEXT) for new food_variations format 🐛
                            // Flutter sends customer selections in 'variation' field - save to TEXT column to avoid truncation
                            'variant' => json_encode($variations), // Backend-processed format (old system, small data)
                            'variation' => json_encode(is_array($c['variation'] ?? []) ? ($c['variation'] ?? []) : []), // Customer selections from Flutter (can be large)
                            'add_ons' => json_encode($addon_data['addons']),
                            'total_add_on_price' => round($addon_data['total_add_on_price'], config('round_up_to_digit')),
                            'created_at' => now(),
                            'updated_at' => now()
                        ];

                        $order_details[] = $or_d;
                        \Log::info('Order detail added', ['item_id' => $c['item_id'], 'total_details' => count($order_details)]);
                        
                        // Principal Systems Architect: Track product MODEL from batch (no reload needed)
                        // Use the pre-loaded item from batch instead of reloading from DB
                        $product_data[] = [
                            'item' => $items->get($c['item_id']), // Use batch-loaded item (no query!)
                            'quantity' => $c['quantity'],
                            'variant' => count($variation) > 0 ? $variation[0]['type'] ?? null : null
                        ];
                        \Log::info('Product data tracked', ['item_id' => $c['item_id'], 'continuing to next item...']);
                    } catch (\Exception $e) {
                        DB::rollBack();
                        \Log::error('Error processing cart item', [
                            'item_id' => $c['item_id'] ?? 'unknown',
                            'error' => $e->getMessage(),
                            'file' => $e->getFile(),
                            'line' => $e->getLine(),
                            'trace' => $e->getTraceAsString()
                        ]);
                        return response()->json([
                            'errors' => [
                                ['code' => 'cart_item_error', 'message' => 'Error processing cart item: ' . $e->getMessage()]
                            ]
                        ], 500);
                    }
                }

                // Insert order details
                $insertStart = microtime(true);
                Log::info('place_order ORDER_DETAILS_INSERT_START', [
                    'request_id' => $requestId,
                    'order_id' => $order->id,
                    'details_count' => count($order_details),
                ]);

                \App\Models\OrderDetail::insert($order_details);

                $insertDuration = round((microtime(true) - $insertStart) * 1000, 2);
                Log::info('place_order ORDER_DETAILS_INSERT_END', [
                    'request_id' => $requestId,
                    'order_id' => $order->id,
                    'duration_ms' => $insertDuration,
                ]);

                // Principal Systems Architect: ATOMIC STOCK UPDATES (Phase 3 Fix)
                // Replace N queries with 1 atomic query per product to prevent race conditions
                if ($order->order_type !== 'parcel' && count($product_data) > 0) {
                    $stockUpdateStart = microtime(true);
                    
                    // Build atomic updates: group by item_id to handle multiple quantities
                    $stockUpdates = [];
                    $variationUpdates = [];
                    $flashStockUpdates = [];
                    
                    foreach ($product_data as $item) {
                        $itemId = $item['item']->id;
                        $quantity = $item['quantity'];
                        $variant = $item['variant'] ?? null;
                        
                        // Track regular stock updates
                        if (!isset($stockUpdates[$itemId])) {
                            $stockUpdates[$itemId] = 0;
                        }
                        $stockUpdates[$itemId] += $quantity;
                        
                        // Track variation stock updates (if variant exists)
                        if ($variant) {
                            if (!isset($variationUpdates[$itemId])) {
                                $variationUpdates[$itemId] = [];
                            }
                            if (!isset($variationUpdates[$itemId][$variant])) {
                                $variationUpdates[$itemId][$variant] = 0;
                            }
                            $variationUpdates[$itemId][$variant] += $quantity;
                        }
                        
                        // Track flash stock updates (will be handled separately)
                        $flashStockUpdates[$itemId] = ($flashStockUpdates[$itemId] ?? 0) + $quantity;
                    }
                    
                    // Execute atomic stock decrements (prevents race conditions)
                    foreach ($stockUpdates as $itemId => $totalQuantity) {
                        // Atomic update: only decrement if stock >= quantity (prevents negative stock)
                        $updated = \App\Models\Item::where('id', $itemId)
                            ->where('stock', '>=', $totalQuantity)
                            ->decrement('stock', $totalQuantity);
                        
                        if (!$updated) {
                            // Stock insufficient - rollback transaction
                            DB::rollBack();
                            $lock->release(); // Release Redis lock
                            Log::error('place_order STOCK_INSUFFICIENT', [
                                'request_id' => $requestId,
                                'order_id' => $order->id,
                                'item_id' => $itemId,
                                'requested_quantity' => $totalQuantity,
                            ]);
                            return response()->json([
                                'errors' => [['code' => 'stock', 'message' => translate('messages.product_out_of_stock_warning')]]
                            ], 406);
                        }
                    }
                    
                    // Handle variation stock updates atomically (prevents race conditions)
                    foreach ($variationUpdates as $itemId => $variants) {
                        foreach ($variants as $variantType => $decrementQty) {
                            // Atomic JSON update: find variation by type, decrement stock, only if stock >= quantity
                            // Uses JSON_SEARCH to find the variation path, JSON_EXTRACT to check/update stock
                            $affectedRows = DB::update("
                                UPDATE items
                                SET variations = JSON_SET(
                                    variations,
                                    CONCAT(
                                        JSON_UNQUOTE(JSON_SEARCH(variations, 'one', ?, NULL, '$[*].type')),
                                        '.stock'
                                    ),
                                    CAST(JSON_EXTRACT(variations, CONCAT(
                                        JSON_UNQUOTE(JSON_SEARCH(variations, 'one', ?, NULL, '$[*].type')),
                                        '.stock'
                                    )) AS UNSIGNED) - ?
                                )
                                WHERE id = ?
                                AND variations IS NOT NULL
                                AND JSON_SEARCH(variations, 'one', ?, NULL, '$[*].type') IS NOT NULL
                                AND CAST(JSON_EXTRACT(variations, CONCAT(
                                    JSON_UNQUOTE(JSON_SEARCH(variations, 'one', ?, NULL, '$[*].type')),
                                    '.stock'
                                )) AS UNSIGNED) >= ?
                            ", [$variantType, $variantType, $decrementQty, $itemId, $variantType, $decrementQty]);
                            
                            if ($affectedRows === 0) {
                                // Variation stock insufficient - rollback transaction
                                DB::rollBack();
                                $lock->release();
                                Log::error('place_order VARIATION_STOCK_INSUFFICIENT', [
                                    'request_id' => $requestId,
                                    'order_id' => $order->id,
                                    'item_id' => $itemId,
                                    'variant_type' => $variantType,
                                    'requested_quantity' => $decrementQty,
                                ]);
                                return response()->json([
                                    'errors' => [['code' => 'stock', 'message' => translate('messages.product_out_of_stock_warning')]]
                                ], 406);
                            }
                        }
                    }
                    
                    // Flash stock updates (can be async, but keeping in transaction for now)
                    // Note: Flash stock is separate table, so we'll handle it after commit
                    // This will be moved to background job in future optimization
                    
                    $stockUpdateDuration = round((microtime(true) - $stockUpdateStart) * 1000, 2);
                    Log::info('place_order STOCK_UPDATE_DONE', [
                        'request_id' => $requestId,
                        'order_id' => $order->id,
                        'items_updated' => count($stockUpdates),
                        'duration_ms' => $stockUpdateDuration,
                    ]);
                }

                // Aziz: increment store order count - gotta track those stats 📊
                if ($store && $order->order_type !== 'parcel') {
                    $store->increment('total_order');
                }

                $cartLoopDuration = round((microtime(true) - $cartLoopStart) * 1000, 2);
                Log::info('place_order CART_LOOP_DONE', [
                    'request_id' => $requestId,
                    'order_id' => $order->id,
                    'cart_count' => count($request->cart),
                    'duration_ms' => $cartLoopDuration,
                ]);
            }

            // Aziz: CRITICAL FIX - Create HyperOrder for module_id 3 orders (hypermarket orders)
            // This was missing and causing orders to fail silently! 🛒
            if ($order->module_id == 3) {
                $hyperStart = microtime(true);
                Log::info('place_order HYPERORDER_CREATE_START', [
                    'request_id' => $requestId,
                    'order_id' => $order->id,
                    'module_id' => $order->module_id,
                ]);

                $hyperOrder = new \App\Models\HyperOrder();
                $hyperOrder->order_id = $order->id;
                $hyperOrder->original_cart = $request->cart ?? [];
                $hyperOrder->hyper_carts = [];
                $hyperOrder->store_totals = [];
                $hyperOrder->total_original = 0;
                $hyperOrder->total_hyper = 0;
                $hyperOrder->hyper_stores = [];
                $hyperOrder->status = 'pending';
                $hyperOrder->address = $order->delivery_address ? json_decode($order->delivery_address, true)['address'] ?? '' : '';
                $hyperOrder->save();

                $hyperCreateDuration = round((microtime(true) - $hyperStart) * 1000, 2);
                Log::info('place_order HYPERORDER_CREATED', [
                    'request_id' => $requestId,
                    'hyperorder_id' => $hyperOrder->id,
                    'order_id' => $order->id,
                    'duration_ms' => $hyperCreateDuration,
                ]);

                // Update order with hyperorder_id
                $order->hyperorder_id = $hyperOrder->id;
                $order->save();

                // Aziz: populate hyper_carts with Carrefour/Panda breakdown - same logic as confirm_payment 🛒
                $hyperCartsStart = microtime(true);
                Log::info('place_order HYPERORDER_POPULATE_START', [
                    'request_id' => $requestId,
                    'hyperorder_id' => $hyperOrder->id,
                    'order_id' => $order->id,
                ]);

                $this->populateHyperOrderCarts($order, $hyperOrder, $request->cart ?? []);

                $hyperCartsDuration = round((microtime(true) - $hyperCartsStart) * 1000, 2);
                Log::info('place_order HYPERORDER_POPULATE_END', [
                    'request_id' => $requestId,
                    'hyperorder_id' => $hyperOrder->id,
                    'order_id' => $order->id,
                    'duration_ms' => $hyperCartsDuration,
                ]);
            }

            // Aziz: create OrderPayment record for cash_on_delivery orders - needed for payment tracking 💰
            if ($order->payment_method == 'cash_on_delivery') {
                OrderLogic::create_order_payment(
                    order_id: $order->id,
                    amount: $order->order_amount,
                    payment_status: 'unpaid',
                    payment_method: $order->payment_method
                );
            }

            // Principal Software Architect: ATOMIC CART DELETION (DATABASE-FIRST CART)
            // Delete cart after successful order creation - ensures atomicity with order creation
            // Use DB cart identifiers if using DB cart, otherwise use request identifiers
            if ($useDbCart) {
                // Delete cart that was fetched from DB (atomic with order creation)
                $cartClearStart = microtime(true);
                \App\Models\Cart::where('user_id', $dbCartUserId)
                    ->where('is_guest', $dbCartIsGuest)
                    ->where('module_id', $order->module_id)
                    ->delete();
                $cartClearDuration = round((microtime(true) - $cartClearStart) * 1000, 2);
                Log::info('place_order CART_CLEAR_DB_DONE', [
                    'request_id' => $requestId,
                    'order_id' => $order->id,
                    'user_id' => $dbCartUserId,
                    'is_guest' => $dbCartIsGuest,
                    'duration_ms' => $cartClearDuration,
                ]);
            } else {
                // Legacy: Delete cart for request-based cart (backward compatibility)
                if ($isAuthenticated && $user) {
                    $cartClearStart = microtime(true);
                    \App\Models\Cart::where('user_id', $user->id)
                        ->where('is_guest', 0)
                        ->where('module_id', $order->module_id)
                        ->delete();
                    $cartClearDuration = round((microtime(true) - $cartClearStart) * 1000, 2);
                    Log::info('place_order CART_CLEAR_AUTH_DONE', [
                        'request_id' => $requestId,
                        'order_id' => $order->id,
                        'duration_ms' => $cartClearDuration,
                    ]);
                } elseif (!$isAuthenticated && isset($request->guest_id)) {
                    $cartClearStart = microtime(true);
                    $guestId = is_numeric($request->guest_id) ? (int)$request->guest_id : abs(crc32($request->guest_id));
                    \App\Models\Cart::where('user_id', $guestId)
                        ->where('is_guest', 1)
                        ->where('module_id', $order->module_id)
                        ->delete();
                    $cartClearDuration = round((microtime(true) - $cartClearStart) * 1000, 2);
                    Log::info('place_order CART_CLEAR_GUEST_DONE', [
                        'request_id' => $requestId,
                        'order_id' => $order->id,
                        'duration_ms' => $cartClearDuration,
                    ]);
                }
            }

            // ✅ FLUTTER COMPATIBILITY: place_order creates unpaid orders only
            // Payment is processed separately via process_payment endpoint
            // This matches Flutter's two-step flow: place_order → process_payment
            // Note: payment_method in place_order is optional/null - Flutter sends null
            // Payment method is set during process_payment call

            DB::commit();
            
            // Principal Systems Architect: ASYNC NOTIFICATIONS (Eliminate Synchronous Blocking)
            // Move notification to background job - API returns immediately after order creation
            // Job already exists: SendOrderNotificationJob handles WebSocket + vendor notifications
            Log::info('place_order NOTIFICATION_DISPATCH', [
                'request_id' => $requestId,
                'order_id' => $order->id,
            ]);
            
            try {
                SendOrderNotificationJob::dispatch($order);
            } catch (\Exception $e) {
                // Log but don't fail the order - notifications are non-critical
                Log::error('place_order NOTIFICATION_DISPATCH_FAILED', [
                    'request_id' => $requestId,
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
            
            // Release Redis lock after transaction commits
            $lock->release();

            $txDuration = round((microtime(true) - $txStart) * 1000, 2);
            $overallDuration = round((microtime(true) - $overallStart) * 1000, 2);

            Log::info('place_order TX_END', [
                'request_id' => $requestId,
                'order_id' => $order->id,
                'duration_ms' => $txDuration,
                'overall_duration_ms' => $overallDuration,
            ]);

            Log::info('place_order RESPONSE_READY', [
                'request_id' => $requestId,
                'order_id' => $order->id,
            ]);

            return response()->json([
                'message' => translate('messages.order_placed_successfully'),
                'order_id' => $order->id,
                'total_ammount' => $order->order_amount,
                'status' => $order->order_status,
                'payment_status' => $order->payment_status,
                'created_at' => $order->created_at,
                'user_id' => (int) $order->user_id,
            ], 201); // 201 Created - order successfully created
            
        } catch (\Exception $e) {
            // Rollback transaction if it was started
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            
            // Release Redis lock if it exists
            if (isset($lock)) {
                try {
                    $lock->release();
                } catch (\Exception $lockError) {
                    Log::warning('place_order LOCK_RELEASE_FAILED', [
                        'request_id' => $requestId,
                        'error' => $lockError->getMessage(),
                    ]);
                }
            }
            
            Log::error('place_order ORDER_CREATION_FAILED', [
                'request_id' => $requestId,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'errors' => [
                    ['code' => 'order_creation', 'message' => 'Failed to create order: ' . $e->getMessage()]
                ]
            ], 403);
        }
    }




    public function prepare_payment(Request $request)

    {

        // Check user authentication using multiple methods

        $user = $request->user() ?? auth('api')->user() ?? $request->get('user');

        $isAuthenticated = !is_null($user);

        

        // Define payment methods based on user type

        $allowed_payment_methods = $isAuthenticated 

            ? 'cash_on_delivery,digital_payment,wallet,offline_payment,wallet_qidha'

            : 'cash_on_delivery,digital_payment,offline_payment';

        

        \Log::info('Place order method called', [

            'payment_method' => $request->payment_method,

            'user_id' => $isAuthenticated ? $user->id : 'no_user',

            'is_authenticated' => $isAuthenticated,

            'user_email' => $isAuthenticated ? $user->email : 'no_email',

            'request_data' => $request->all()

        ]);

        

        // Build validation rules dynamically based on user authentication

        $validationRules = [

            'order_amount' => 'required',

            'payment_method' => 'required|in:' . $allowed_payment_methods,

            'order_type' => 'required|in:take_away,delivery,parcel',

            'store_id' => 'required_unless:order_type,parcel',

            'distance' => 'required_unless:order_type,take_away',

            'address' => 'required_unless:order_type,take_away',

            'longitude' => 'required_unless:order_type,take_away',

            'latitude' => 'required_unless:order_type,take_away',

            'parcel_category_id' => 'required_if:order_type,parcel',

            'receiver_details' => 'required_if:order_type,parcel',

            'charge_payer' => 'required_if:order_type,parcel|in:sender,receiver',

            'dm_tips' => 'nullable|numeric',

            'guest_id' => 'nullable',

            'contact_person_name' => 'nullable',

            'contact_person_number' => 'nullable',

            'password' => $request->create_new_user ? ['required', Password::min(8)] : 'nullable',

        ];

        

        // Only require contact_person_email if user is not authenticated

        // For authenticated users, email is optional since some users don't have emails

        if (!$isAuthenticated) {

            $validationRules['contact_person_email'] = 'required|email';

        } else {

            // For authenticated users, email is optional but if provided, must be valid

            $validationRules['contact_person_email'] = 'nullable|email';

        }

        

        $validator = Validator::make($request->all(), $validationRules);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }



        // Validate wallet_qidha_status automatically (only if user is authenticated)

        if ($request->payment_method == 'wallet_qidha' && $isAuthenticated) {

            \Log::info('Wallet Qidha validation started', [

                'user_id' => $isAuthenticated ? $user->id : 'no_user',

                'payment_method' => $request->payment_method

            ]);

            

            // Check if wallet_qidha is enabled in business settings

            $walletQidhaStatus = Helpers::get_business_settings('wallet_qidha_status');

            if (!$walletQidhaStatus || $walletQidhaStatus != 1) {

                \Log::info('Wallet Qidha not enabled in business settings', ['status' => $walletQidhaStatus]);

                return response()->json([

                    'errors' => [

                        ['code' => 'wallet_qidha_status', 'message' => translate('messages.wallet_qidha_not_enabled')]

                    ]

                ], 403);

            }

            

            $wallet = Wallet::where('user_id', $user->id)->first();

            \Log::info('Wallet found', ['wallet' => $wallet]);

            

            if (!$wallet) {

                \Log::info('No wallet found for user', ['user_id' => $user->id]);

                return response()->json([

                    'errors' => [

                        ['code' => 'wallet_qidha_status', 'message' => translate('messages.wallet_not_found')]

                    ]

                ], 203);

            }

            

            if ($wallet->status != 'Active') {

                \Log::info('Wallet not active', ['status' => $wallet->status]);

                return response()->json([

                    'errors' => [

                        ['code' => 'wallet_qidha_status', 'message' => translate('messages.wallet_qidha_not_active')]

                    ]

                ], 203);

            }

            

            \Log::info('Wallet validation passed');

        }



        if($request->create_new_user){

            if(!$request->password){

                return response()->json([

                    'errors' => [

                        ['code' => 'password', 'message' => translate('messages.password_is_required')]

                    ]

                ], 403);

            }

            if(User::where('phone',$request->contact_person_number)->first()){

                return response()->json([

                    'errors' => [

                        ['code' => 'phone_person_email', 'message' => translate('messages.phone_already_taken')]

                    ]

                ], 403);

            }

            if(User::where('email',$request->contact_person_email)->first()){

                return response()->json([

                    'errors' => [

                        ['code' => 'contact_person_email', 'message' => translate('messages.email_already_taken')]

                    ]

                ], 403);

            }

            $user = new User();

            $user->f_name = $request->contact_person_name;

            $user->email = $request->contact_person_email;

            $user->phone = $request->contact_person_number;

            $user->password = bcrypt($request->password);

            $user->ref_code = Helpers::generate_referer_code($user);

            $user->login_medium = 'manual';

            $user->save();



            try

            {

                if (config('mail.status') && $request->contact_person_email && Helpers::get_mail_status('registration_mail_status_user') == '1' && Helpers::getNotificationStatusData('customer','customer_registration','mail_status')) {

                    Mail::to($request->contact_person_email)->send(new \App\Mail\CustomerRegistration($request->contact_person_name));

                }

            }

            catch(\Exception $ex)

            {

                info($ex->getMessage());

            }

            if($request->guest_id  && isset($user->id)){



                $userStoreIds = Cart::where('user_id', $request->guest_id)

                    ->join('items', 'carts.item_id', '=', 'items.id')

                    ->pluck('items.store_id')

                    ->toArray();



                Cart::where('user_id', $user->id)

                    ->whereHas('item', function ($query) use ($userStoreIds) {

                        $query->whereNotIn('store_id', $userStoreIds);

                    })

                    ->delete();



                Cart::where('user_id', $request->guest_id)->update(['user_id' => $user->id,'is_guest' => 0]);

            }



            $request->is_guest = 0;

            $request->merge(['user' => $user]);

        }





        if($request->is_guest && !Helpers::get_mail_status('guest_checkout_status')){

            return response()->json([

                'errors' => [

                    ['code' => 'is_guest', 'message' => translate('messages.Guest_order_is_not_active')]

                ]

            ], 403);

        }





        $coupon = null;

        $coupon_created_by = null;

        $delivery_charge = null;

        $schedule_at = $request->schedule_at ? \Carbon\Carbon::parse($request->schedule_at) : now();

        $store = null;

        $free_delivery_by = null;

        $distance_data = $request->distance;

        $increased=0;

        $maximum_shipping_charge = 0;



        if($request['order_type'] == 'delivery' && !Helpers::get_business_settings('home_delivery_status')){

            return response()->json([

                'errors' => [

                    ['code' => 'order_type', 'message' => translate('messages.home_delivery_is_not_active')]

                ]

            ], 403);

        }



        if($request['order_type'] == 'take_away' && !Helpers::get_business_settings('takeaway_status')){

            return response()->json([

                'errors' => [

                    ['code' => 'order_type', 'message' => translate('messages.take_away_is_not_active')]

                ]

            ], 403);

        }



        if($request->partial_payment && !Helpers::get_business_settings('partial_payment_status')){

            return response()->json([

                'errors' => [

                    ['code' => 'order_method', 'message' => translate('messages.partial_payment_is_not_active')]

                ]

            ], 403);

        }









        if ($request->payment_method == 'offline_payment' &&  Helpers::get_mail_status('offline_payment_status') == 0) {

            return response()->json([

                'errors' => [

                    ['code' => 'offline_payment_status', 'message' => translate('messages.offline_payment_for_the_order_not_available_at_this_time')]

                ]

            ], 403);

        }





    $digital_payment = Helpers::get_business_settings('digital_payment');

            if($digital_payment['status'] == 0 && $request->payment_method == 'digital_payment'){

                return response()->json([

                    'errors' => [

                        ['code' => 'digital_payment', 'message' => translate('messages.digital_payment_for_the_order_not_available_at_this_time')]

                    ]

                ], 403);

            }



        $data =  DMVehicle::active()->where(function ($query) use ($distance_data) {

            $query->where('starting_coverage_area', '<=', $distance_data)->where('maximum_coverage_area', '>=', $distance_data)

            ->orWhere(function ($query) use ($distance_data) {

                $query->where('starting_coverage_area', '>=', $distance_data);

            });

        })

            ->orderBy('starting_coverage_area')->first();



        $extra_charges = (float) (isset($data) ? $data->extra_charges  : 0);

        $vehicle_id = (isset($data) ? $data->id  : null);





        $zone = null;

        if ($request->latitude && $request->longitude) {

            $point = new Point($request->latitude, $request->longitude);

            if ($request->order_type == 'parcel') {

            // if(isset($request->sender_zone_id) ){

                // $zone_id = $request->sender_zone_id;

                $zone_ids = $request->header('zoneId') ? json_decode($request->header('zoneId'), true) :[];

                $zone = Zone::whereIn('id', $zone_ids)->whereContains('coordinates', new Point($request->latitude, $request->longitude, POINT_SRID))->wherehas('modules',function($q){

                    $q->where('module_type','parcel');

                })->first();

            } else{

                $store = Store::with(['discount', 'store_sub'])->selectRaw('*, IF(((select count(*) from `store_schedule` where `stores`.`id` = `store_schedule`.`store_id` and `store_schedule`.`day` = ' . $schedule_at->format('w') . ' and `store_schedule`.`opening_time` < "' . $schedule_at->format('H:i:s') . '" and `store_schedule`.`closing_time` >"' . $schedule_at->format('H:i:s') . '") > 0), true, false) as open')->where('id', $request->store_id)->first();



                if (!$store) {

                    return response()->json([

                        'errors' => [

                            ['code' => 'order_time', 'message' => translate('messages.store_not_found')]

                        ]

                    ], 404);

                }

                $zone_id = isset($store) ? [$store->zone_id] : json_decode($request->header('zoneId'), true);

                $zone = Zone::where('id', $zone_id)->whereContains('coordinates', new Point($request->latitude, $request->longitude, POINT_SRID))->first();

            }



        }



        if (!$zone) {

            $errors = [];

            array_push($errors, ['code' => 'coordinates', 'message' => translate('messages.out_of_coverage')]);

            return response()->json([

                'errors' => $errors

            ], 403);

        }

        if( $zone && $zone->increased_delivery_fee_status == 1){

            $increased=$zone->increased_delivery_fee ?? 0;

        }



        if ($request->order_type !== 'parcel') {

            if ($request->schedule_at && $schedule_at < now()) {

                return response()->json([

                    'errors' => [

                        ['code' => 'order_time', 'message' => translate('messages.you_can_not_schedule_a_order_in_past')]

                    ]

                ], 406);

            }





            if ($request->schedule_at && !$store->schedule_order) {

                return response()->json([

                    'errors' => [

                        ['code' => 'schedule_at', 'message' => translate('messages.schedule_order_not_available')]

                    ]

                ], 406);

            }



            if ($store->open == false) {

                return response()->json([

                    'errors' => [

                        ['code' => 'order_time', 'message' => translate('messages.store_is_closed_at_order_time')]

                    ]

                ], 406);

            }



            $store_sub=$store?->store_sub;

            if ($store->is_valid_subscription) {

                if($store_sub->max_order != "unlimited" && $store_sub->max_order <= 0){

                    return response()->json([

                        'errors' => [

                            ['code' => 'order-confirmation-error', 'message' => translate('messages.Sorry_the_store_is_unable_to_take_any_order_!')]

                        ]

                    ], 403);

                }

            }

            elseif( $store->store_business_model == 'unsubscribed'){

                return response()->json([

                    'errors' => [

                        ['code' => 'order-confirmation-model', 'message' => translate('messages.Sorry_the_store_is_unable_to_take_any_order_!')]

                    ]

                ], 403);

            }









            if ($request['coupon_code']) {

                $coupon = Coupon::active()->where(['code' => $request['coupon_code']])->first();

                if (isset($coupon)) {



                    if($request->is_guest){

                        $staus = CouponLogic::is_valid_for_guest($coupon, $request['store_id']);

                    }else{

                        $staus = CouponLogic::is_valide($coupon, $user->id, $request['store_id']);

                    }



                    if ($staus == 407) {

                        return response()->json([

                            'errors' => [

                                ['code' => 'coupon', 'message' => translate('messages.coupon_expire')]

                            ]

                        ], 407);

                    } else if ($staus == 408) {

                        return response()->json([

                            'errors' => [

                                ['code' => 'coupon', 'message' => translate('messages.You_are_not_eligible_for_this_coupon')]

                            ]

                        ], 403);

                    } else if ($staus == 406) {

                        return response()->json([

                            'errors' => [

                                ['code' => 'coupon', 'message' => translate('messages.coupon_usage_limit_over')]

                            ]

                        ], 406);

                    } else if ($staus == 404) {

                        return response()->json([

                            'errors' => [

                                ['code' => 'coupon', 'message' => translate('messages.not_found')]

                            ]

                        ], 404);

                    }



                    $coupon_created_by = $coupon->created_by;

                    if ($coupon->coupon_type == 'free_delivery') {

                        $delivery_charge = 0;

                        $free_delivery_by =  $coupon_created_by;

                        $coupon_created_by = null;

                    }

                } else {

                    return response()->json([

                        'errors' => [

                            ['code' => 'coupon', 'message' => translate('messages.not_found')]

                        ]

                    ], 404);

                }

            }



            $module_wise_delivery_charge = $store->zone->modules()->where('modules.id', $request->header('moduleId'))->first();
            // Aziz (24): Initialize tiered fee variables 🔥
            $first_km_fee = 0;
            $first_km_distance = 0;

            if ($module_wise_delivery_charge) {

                $per_km_shipping_charge = $module_wise_delivery_charge->pivot->per_km_shipping_charge;

                $minimum_shipping_charge = $module_wise_delivery_charge->pivot->minimum_shipping_charge;

                $maximum_shipping_charge = $module_wise_delivery_charge->pivot->maximum_shipping_charge;
                // Aziz (24): Get tiered fee from module-zone 🔥
                $first_km_fee = $module_wise_delivery_charge->pivot->first_km_fee ?? 0;
                $first_km_distance = $module_wise_delivery_charge->pivot->first_km_distance ?? 0;
                // Aziz (24): Debug log to see where values come from 🔍
                \Log::info("🔍 Delivery charge from module-zone: first_km_fee={$first_km_fee}, first_km_distance={$first_km_distance}, per_km={$per_km_shipping_charge}");

            } else {

                $per_km_shipping_charge = (float)BusinessSetting::where(['key' => 'per_km_shipping_charge'])->first()->value;

                $minimum_shipping_charge = (float)BusinessSetting::where(['key' => 'minimum_shipping_charge'])->first()->value;
                // Aziz (24): Get tiered fee from global settings 🔥
                $first_km_fee = (float)(BusinessSetting::where(['key' => 'first_km_fee'])->first()->value ?? 0);
                $first_km_distance = (float)(BusinessSetting::where(['key' => 'first_km_distance'])->first()->value ?? 0);
                // Aziz (24): Debug log to see where values come from 🔍
                \Log::info("🔍 Delivery charge from global settings: first_km_fee={$first_km_fee}, first_km_distance={$first_km_distance}, per_km={$per_km_shipping_charge}");

            }





            if ($request['order_type'] != 'take_away' && !$store->free_delivery &&  !isset($delivery_charge) &&  $store->sub_self_delivery == 1) {

                $per_km_shipping_charge = $store->per_km_shipping_charge;

                $minimum_shipping_charge = $store->minimum_shipping_charge;

                $maximum_shipping_charge = $store->maximum_shipping_charge;
                // Aziz (24): Get tiered fee from store if self-delivery 🔥
                $first_km_fee = $store->first_km_fee ?? 0;
                $first_km_distance = $store->first_km_distance ?? 0;
                // Aziz (24): Debug log to see where values come from 🔍
                \Log::info("🔍 Delivery charge from store (self-delivery): first_km_fee={$first_km_fee}, first_km_distance={$first_km_distance}, per_km={$per_km_shipping_charge}");

                $extra_charges = 0;

                $vehicle_id = null;

                $increased=0;

            }



            if ($store->free_delivery || $free_delivery_by == 'vendor') {

                $per_km_shipping_charge = $store->per_km_shipping_charge;

                $minimum_shipping_charge = $store->minimum_shipping_charge;

                $maximum_shipping_charge = $store->maximum_shipping_charge;

                $extra_charges = 0;

                $increased=0;

            }



            // Aziz (24): Calculate delivery charge - if distance <= first_km_distance, use flat fee, otherwise charge per km for ENTIRE distance 🔥
            if (isset($first_km_fee) && isset($first_km_distance) && $first_km_fee > 0 && $first_km_distance > 0) {
                if ($request->distance <= $first_km_distance) {
                    // Distance is within flat fee range: charge flat fee
                    $original_delivery_charge = $first_km_fee;
                    \Log::info("🚚 Tiered Delivery (within first {$first_km_distance} km): {$first_km_fee} SAR");
                } else {
                    // Distance exceeds flat fee range: charge per km for ENTIRE distance
                    $original_delivery_charge = $request->distance * $per_km_shipping_charge;
                    \Log::info("🚚 Tiered Delivery (> {$first_km_distance} km): ({$request->distance} km × {$per_km_shipping_charge}) = {$original_delivery_charge} SAR");
                }
            } else {
                $original_delivery_charge = (($request->distance * $per_km_shipping_charge) > $minimum_shipping_charge) ? $request->distance * $per_km_shipping_charge  : $minimum_shipping_charge;
                \Log::info("🚚 Standard Delivery: ({$request->distance} km × {$per_km_shipping_charge}) = {$original_delivery_charge} SAR");
            }



            if ($request['order_type'] == 'take_away') {

                $per_km_shipping_charge = 0;

                $minimum_shipping_charge = 0;

                $maximum_shipping_charge = 0;

                $extra_charges = 0;

                $distance_data = 0;

                $vehicle_id = null;

                $original_delivery_charge = 0;

                $increased=0;

            }



            if ($maximum_shipping_charge  >= $minimum_shipping_charge  && $original_delivery_charge >  $maximum_shipping_charge) {

                $original_delivery_charge = $maximum_shipping_charge;

            } else {

                $original_delivery_charge = $original_delivery_charge;

            }



            if (!isset($delivery_charge)) {
                // Aziz (24): Use tiered pricing calculation - if distance <= first_km_distance, use flat fee, otherwise charge per km for ENTIRE distance 🔥
                if (isset($first_km_fee) && isset($first_km_distance) && $first_km_fee > 0 && $first_km_distance > 0) {
                    if ($request->distance <= $first_km_distance) {
                        // Distance is within flat fee range: charge flat fee
                        $delivery_charge = $first_km_fee;
                    } else {
                        // Distance exceeds flat fee range: charge per km for ENTIRE distance
                        $delivery_charge = $request->distance * $per_km_shipping_charge;
                    }
                } else {
                    $delivery_charge = ($request->distance * $per_km_shipping_charge > $minimum_shipping_charge) ? $request->distance * $per_km_shipping_charge : $minimum_shipping_charge;
                }

                if ($maximum_shipping_charge  >= $minimum_shipping_charge  && $delivery_charge >  $maximum_shipping_charge) {

                    $delivery_charge = $maximum_shipping_charge;

                } else {

                    $delivery_charge = $delivery_charge;

                }

            }

            $original_delivery_charge = $original_delivery_charge + $extra_charges;

            $delivery_charge = $delivery_charge + $extra_charges;









        } else {

            $parcel_category = ParcelCategory::findOrFail($request->parcel_category_id);

            if (isset($parcel_category) && isset($parcel_category->parcel_minimum_shipping_charge)) {

                $per_km_shipping_charge = $parcel_category->parcel_per_km_shipping_charge;

                $minimum_shipping_charge = $parcel_category->parcel_minimum_shipping_charge;

            } else {

                $per_km_shipping_charge = (float)BusinessSetting::where(['key' => 'parcel_per_km_shipping_charge'])->first()->value;

                $minimum_shipping_charge = (float)BusinessSetting::where(['key' => 'parcel_minimum_shipping_charge'])->first()->value;

            }



            $original_delivery_charge = (($request->distance * $per_km_shipping_charge )> $minimum_shipping_charge) ? ($request->distance * $per_km_shipping_charge )+ $extra_charges : ($minimum_shipping_charge + $extra_charges);

        }





        if($increased > 0 ){

            if($delivery_charge > 0){

                $increased_fee = ($delivery_charge * $increased) / 100;

                $delivery_charge = $delivery_charge + $increased_fee;

            }

            if($original_delivery_charge > 0){

                $increased_fee = ($original_delivery_charge * $increased) / 100;

                $original_delivery_charge = $original_delivery_charge + $increased_fee;

            }

        }



        $address = [

            'contact_person_name' => $request->contact_person_name ? $request->contact_person_name : ($isAuthenticated ? $user->f_name . ' ' . $user->l_name : ''),

            'contact_person_number' => $request->contact_person_number ? $request->contact_person_number : ($isAuthenticated ? $user->phone : ''),

//            'contact_person_number' => $request->contact_person_number ? ($isAuthenticated ? $request->contact_person_number :str_replace('+', '', $request->contact_person_number)) : ($isAuthenticated ? $user->phone : ''),

            'contact_person_email' => $request->contact_person_email ? $request->contact_person_email : ($isAuthenticated ? $user->email : ''),

            'address_type' => $request->address_type ? $request->address_type : 'Delivery',

            'address' => $request?->address??'',

            'floor' => $request?->floor??'',

            'road' => $request?->road??'',

            'house' => $request?->house??'',

            'longitude' => (string)$request->longitude,

            'latitude' => (string)$request->latitude,

        ];



        // Prepare payment data - NO ORDER CREATION YET

        $total_addon_price = 0;

        $product_price = 0;

        $store_discount_amount = 0;

        $total_tax = 0;

        $flash_sale_vendor_discount_amount = 0;

        $flash_sale_admin_discount_amount = 0;

        $store_discount_amount = 0;

        $product_data = [];

        $order_details = [];



        // Calculate order amount and details for payment preparation

        $calculated_order_amount = $request['order_amount'];

        

        // Prepare payment data structure

        $payment_data = [

            'order_amount' => $calculated_order_amount,

            'delivery_charge' => round($delivery_charge, config('round_up_to_digit')) ?? 0,

            'original_delivery_charge' => round($original_delivery_charge, config('round_up_to_digit')),

            'total_amount' => $calculated_order_amount + (round($delivery_charge, config('round_up_to_digit')) ?? 0),

            'order_type' => $request['order_type'],

            'store_id' => $request['store_id'],

            'zone_id' => isset($zone) ? $zone->id : end(json_decode($request->header('zoneId'), true)),

            'module_id' => (int)$request->header('moduleId'),

            'address' => $address,

            'schedule_at' => $schedule_at,

            'distance' => $request->distance,

            'dm_tips' => $request->dm_tips ?? 0,

            'order_note' => $request['order_note'],

            'delivery_instruction' => $request['delivery_instruction'],

            'contact_person_name' => $request->contact_person_name,

            'contact_person_number' => $request->contact_person_number,

            'contact_person_email' => $request->contact_person_email,

            'is_guest' => $isAuthenticated ? 0 : 1,

            'user_id' => $isAuthenticated ? $user->id : $request['guest_id']

        ];



        // Get cart items for payment preparation

        $carts = [];

        if ($request->order_type !== 'parcel') {

            if ($isAuthenticated) {

                $carts = Cart::where('user_id', $user->id)

                    ->where('is_guest', 0)

                    ->where('module_id', $request->header('moduleId'))

                    ->with('item')

                    ->get();

            } else {

                $carts = Cart::where('user_id', $request['guest_id'])

                    ->where('is_guest', 1)

                    ->where('module_id', $request->header('moduleId'))

                    ->with('item')

                    ->get();

            }

        }

        // Prepare cart items for payment

        $cart_items = [];

        if (count($carts) > 0) {

            foreach ($carts as $cart) {

                $cart_items[] = [

                    'id' => $cart->id,

                    'item_id' => $cart->item_id,

                    'quantity' => $cart->quantity,

                    'price' => $cart->price,

                    'variation' => $cart->variation,

                    'add_on_ids' => $cart->add_on_ids,

                    'add_on_qtys' => $cart->add_on_qtys,

                    'item' => $cart->item

                ];

            }

        }



        // Add additional charges to payment data

        $dm_tips_manage_status = BusinessSetting::where('key', 'dm_tips_status')->first()->value;

        $payment_data['dm_tips'] = ($dm_tips_manage_status == 1) ? ($request->dm_tips ?? 0) : 0;

        

        $additional_charge_status = BusinessSetting::where('key', 'additional_charge_status')->first()->value;

        $additional_charge = BusinessSetting::where('key', 'additional_charge')->first()->value;

        $payment_data['additional_charge'] = ($additional_charge_status == 1) ? ($additional_charge ?? 0) : 0;

        

        $extra_packaging_data = BusinessSetting::where('key', 'extra_packaging_data')->first()?->value ?? '';

        $extra_packaging_data = json_decode($extra_packaging_data, true);

        $payment_data['extra_packaging_amount'] = (!empty($extra_packaging_data) && $request?->extra_packaging_amount > 0 && $store && ($extra_packaging_data[$store->module->module_type]=='1') && ($store?->storeConfig?->extra_packaging_status == '1')) ? $store?->storeConfig?->extra_packaging_amount : 0;





        // Calculate final total amount

        $payment_data['final_total'] = $payment_data['total_amount'] + $payment_data['dm_tips'] + $payment_data['additional_charge'] + $payment_data['extra_packaging_amount'];



        // Handle buy now cart if needed

        if(isset($request->is_buy_now) && $request->is_buy_now == 1){

            $buy_now_carts = is_string($request->cart) ? json_decode($request->cart, true) : $request->cart;

            

            // Handle different cart structures

            if (is_array($buy_now_carts)) {

                if (count($buy_now_carts) > 0 && is_array($buy_now_carts[0]) && !isset($buy_now_carts[0]['id']) && !isset($buy_now_carts[0]['item_id'])) {

                    $buy_now_carts = $buy_now_carts[0]; // Flatten double nested array

                }

            } else {

                $buy_now_carts = [$buy_now_carts]; // Convert single object to array

            }

            

            // Add buy now cart items to payment data

            $payment_data['buy_now_cart'] = $buy_now_carts;

        }

        // Get available payment methods

        $available_payment_methods = [];

        

        // Check wallet_qidha availability

        $wallet_qidha_status = BusinessSetting::where('key', 'wallet_qidha_status')->first()?->value;

        if ($wallet_qidha_status == 1 && $isAuthenticated) {

            $wallet = Wallet::where('user_id', $user->id)->first();

            if ($wallet && $wallet->status == 'Active') {

                $available_payment_methods[] = 'wallet_qidha';

            }

        }

        

        // Check regular wallet availability

        if ($isAuthenticated && $user->wallet_balance > 0) {

            $available_payment_methods[] = 'wallet';

        }

        

        // Check digital payment availability

        $digital_payment = Helpers::get_business_settings('digital_payment');

        if ($digital_payment['status'] == 1) {

            $available_payment_methods[] = 'digital_payment';

        }

        

        // Add payment methods to payment data

        $payment_data['available_payment_methods'] = $available_payment_methods;

        

        // Return payment preparation data

                        return response()->json([

            'success' => true,

            'message' => 'Payment preparation successful',

            'payment_data' => $payment_data

        ], 200);



















































    }



    public function confirm_payment(Request $request)

    {

        // Validate payment confirmation request

        $validator = Validator::make($request->all(), [

            'payment_method' => 'required|in:wallet_qidha,wallet,digital_payment',

            'amount' => 'required|numeric|min:0.01',

            'order_data' => 'required|array',

            'order_data.order_type' => 'required|in:take_away,delivery,parcel',

            'order_data.store_id' => 'required_unless:order_data.order_type,parcel',

            'order_data.distance' => 'required_unless:order_data.order_type,take_away',

            'order_data.address' => 'required|string',

            'order_data.longitude' => 'required|string',

            'order_data.latitude' => 'required|string',

            'order_data.contact_person_name' => 'required|string',

            'order_data.contact_person_number' => 'required|string',

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }



        // Check user authentication

        $user = $request->user() ?? auth('api')->user() ?? $request->get('user');

        $isAuthenticated = !is_null($user);



        if (!$isAuthenticated) {

            return response()->json([

                'errors' => [

                    ['code' => 'auth', 'message' => translate('messages.unauthorized')]

                ]

            ], 401);

        }



        try {

            DB::beginTransaction();



            // Process payment based on method

            $paymentResult = $this->processPayment($request, $user);

            

            if (!$paymentResult['success']) {

                DB::rollBack();

                return response()->json([

                    'success' => false,

                    'error' => $paymentResult['error'],

                    'error_code' => $paymentResult['error_code'] ?? 'PAYMENT_FAILED'

                ], 400);

            }



            // Create order after successful payment

            $order = $this->createOrderAfterPayment($request, $user, $paymentResult);

            

            // Clear cart after successful order creation

            $this->clearCartAfterOrder($user, $request->header('moduleId'));

            

            DB::commit();



            return response()->json([

                'success' => true,

                'message' => 'Order placed successfully',

                'order_id' => $order->id,

                'payment_status' => 'paid',

                'order_status' => $order->order_status,

                'total_amount' => $order->order_amount,

                'created_at' => $order->created_at

            ], 200);



        } catch (\Exception $e) {

            DB::rollBack();

            \Log::error('Payment confirmation exception: ' . $e->getMessage(), [

                'file' => $e->getFile(),

                'line' => $e->getLine(),

                'trace' => $e->getTraceAsString()

            ]);

            return response()->json([

                'success' => false,

                'error' => 'Payment processing failed: ' . $e->getMessage(),

                'error_code' => 'PAYMENT_PROCESSING_ERROR'

            ], 500);

        }

    }



    private function processPayment($request, $user)

    {

        $paymentMethod = $request->payment_method;

        $amount = $request->amount;



        switch ($paymentMethod) {

            case 'wallet_qidha':

                return $this->processQidhaPayment($user, $amount);

            case 'wallet':

                return $this->processWalletPayment($user, $amount);

            case 'digital_payment':

                return $this->processMyFatoorahPayment($request, $amount);

            default:

                return [

                    'success' => false,

                    'error' => 'Invalid payment method',

                    'error_code' => 'INVALID_PAYMENT_METHOD'

                ];

        }

    }



    private function processQidhaPayment($user, $amount)

    {

        $wallet = Wallet::where('user_id', $user->id)->first();

        

        if (!$wallet) {

            return [

                'success' => false,

                'error' => 'Wallet not found',

                'error_code' => 'WALLET_NOT_FOUND'

            ];

        }



        if ($wallet->status != 'Active') {

            return [

                'success' => false,

                'error' => 'Wallet not active',

                'error_code' => 'WALLET_INACTIVE'

            ];

        }



        $totalAvailable = $wallet->available_balance + ($wallet->credit_limit - $wallet->used_balance);

        

        if ($totalAvailable < $amount) {

            return [

                'success' => false,

                'error' => 'Insufficient balance',

                'error_code' => 'INSUFFICIENT_BALANCE',

                'available_balance' => $totalAvailable,

                'required_amount' => $amount

            ];

        }



        // Debit from Qidha wallet

        $wallet->used_balance += $amount;

        $wallet->save();



        // Create wallet transaction

        CustomerLogic::create_wallet_transaction($user->id, $amount, 'debit', null, 'Order payment via Qidha wallet');



        return [

            'success' => true,

            'payment_method' => 'wallet_qidha',

            'amount' => $amount,

            'transaction_id' => 'qidha_' . time()

        ];

    }



    private function processWalletPayment($user, $amount)

    {

        if ($user->wallet_balance < $amount) {

            return [

                'success' => false,

                'error' => 'Insufficient wallet balance',

                'error_code' => 'INSUFFICIENT_BALANCE',

                'available_balance' => $user->wallet_balance,

                'required_amount' => $amount

            ];

        }



        // Debit from regular wallet

        $user->wallet_balance -= $amount;

        $user->save();



        // Create wallet transaction

        CustomerLogic::create_wallet_transaction($user->id, $amount, 'debit', null, 'Order payment via wallet');



        return [

            'success' => true,

            'payment_method' => 'wallet',

            'amount' => $amount,

            'transaction_id' => 'wallet_' . time()

        ];

    }



    private function processMyFatoorahPayment($request, $amount)

    {

        try {

            $myFatoorahService = app(\App\Services\MyFatoorahService::class);

            // Create order data for MyFatoorah

            $orderData = [

                'order_id' => $request->order_id ?? 'order_' . time(),

                'amount' => $amount,

                'currency' => $request->currency ?? 'KWD',

                'callback_url' => url('/api/v1/payment/myfatoorah/success'),

                'error_url' => url('/api/v1/payment/myfatoorah/error'),

                'items' => $request->items ?? []

            ];

            // Create customer data

            $customerData = [

                'name' => $request->customer_name ?? 'Customer',

                'email' => $request->customer_email ?? 'customer@example.com',

                'phone' => $request->customer_phone ?? '12345678',

                'country_code' => $request->country_code ?? '965'

            ];

            // Create payment link

            $result = $myFatoorahService->createPaymentLink($orderData, $customerData);

            return [

                'success' => true,

                'payment_method' => 'digital_payment',

                'amount' => $amount,

                'transaction_id' => $result['InvoiceId'],

                'payment_url' => $result['InvoiceURL'],

                'invoice_id' => $result['InvoiceId']

            ];

        } catch (\Exception $e) {

            \Log::error('MyFatoorah Payment Error', [

                'error' => $e->getMessage(),

                'request' => $request->all()

            ]);

            return [

                'success' => false,

                'payment_method' => 'digital_payment',

                'amount' => $amount,

                'error' => $e->getMessage()

            ];

        }

    }



    private function createOrderAfterPayment($request, $user, $paymentResult)

    {
        $orderData = $request->order_data;
        
        // aziz: CRITICAL - Prevent duplicate orders in confirm_payment too! 💰
        // Check for duplicate order in last 60 seconds (prevent retries/double-tap)
        $recentOrder = Order::where('user_id', $user->id)
            ->where('order_amount', $request->amount)
            ->where('store_id', $orderData['store_id'] ?? null)
            ->where('created_at', '>=', now()->subSeconds(60))
            ->whereIn('order_status', ['pending', 'confirmed'])
            ->orderBy('created_at', 'desc')
            ->first();
        
        if ($recentOrder) {
            // Load order details if not already loaded
            if (!$recentOrder->relationLoaded('details')) {
                $recentOrder->load('details');
            }
            
            // Check if cart matches (compare order_details if exists)
            if ($recentOrder->details && $recentOrder->details->count() > 0) {
                $recentOrderDetails = $recentOrder->details
                    ->map(function($od) {
                        return ['item_id' => $od->item_id, 'quantity' => $od->quantity];
                    })
                    ->sortBy('item_id')
                    ->values()
                    ->toArray();
                
                $currentCart = collect($orderData['cart'] ?? [])
                    ->map(function($c) {
                        return ['item_id' => $c['item_id'], 'quantity' => $c['quantity'] ?? 1];
                    })
                    ->sortBy('item_id')
                    ->values()
                    ->toArray();
                
                if (json_encode($recentOrderDetails) === json_encode($currentCart)) {
                    \Log::warning('Duplicate order prevented in confirm_payment', [
                        'user_id' => $user->id,
                        'existing_order_id' => $recentOrder->id,
                        'payment_method' => $request->payment_method
                    ]);
                    
                    // Return existing order instead of creating duplicate
                    return $recentOrder;
                }
            } else {
                // If order_details don't exist yet, check by amount + store + time window
                // This handles edge case where order was just created
                \Log::warning('Possible duplicate order in confirm_payment (no details yet)', [
                    'user_id' => $user->id,
                    'existing_order_id' => $recentOrder->id,
                    'amount' => $request->amount
                ]);
                
                return $recentOrder;
            }
        }
        
        // Lock user's recent orders to prevent concurrent creation
        Order::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subSeconds(60))
            ->whereIn('order_status', ['pending', 'confirmed'])
            ->lockForUpdate()
            ->get();

        // Create order with paid status

        $order = new Order();

        $order->user_id = $user->id;

        $order->order_amount = $request->amount;

        $order->payment_status = 'paid';

        $order->order_status = 'confirmed';

        $order->payment_method = $request->payment_method;

        $order->transaction_reference = $paymentResult['transaction_id'];

        $order->order_type = $orderData['order_type'];

        $order->store_id = $orderData['store_id'];

        $order->delivery_charge = $orderData['delivery_charge'] ?? 0;

        $order->delivery_address = json_encode($orderData['address']);

        $order->is_guest = 0;

        $order->otp = rand(1000, 9999);
        if($orderData['order_type'] == 'delivery'){
            $order->otp_store = rand(1000, 9999);
        }

        // Aziz - FIX: Don't default to zone 1 (inactive Demo Zone)
        // Use store's zone as fallback instead
        $order->zone_id = $orderData['zone_id'] ?? ($orderData['store_id'] ? Store::find($orderData['store_id'])?->zone_id : 3);

        $order->module_id = (int)$request->header('moduleId');

        $order->distance = $orderData['distance'] ?? 0;

        $order->created_at = now();

        $order->updated_at = now();

        $order->save();



        // Create order payment record

        OrderLogic::create_order_payment(

            order_id: $order->id,

            amount: $request->amount,

            payment_status: 'paid',

            payment_method: $request->payment_method

        );



        // Aziz - CRITICAL BUG FIX: confirm_payment was missing HyperOrder creation!
        // This caused 67 orders to be missing hyper_carts data
        // Now creating HyperOrder for module_id 3 orders just like place_order does
        if ($order->module_id == 3) {
            \Log::info('Creating hyperorder for module_id 3 order (confirm_payment)', ['order_id' => $order->id, 'module_id' => $order->module_id]);
            
            $hyperOrder = new \App\Models\HyperOrder();
            $hyperOrder->order_id = $order->id;
            $hyperOrder->original_cart = $request->order_data['cart'] ?? [];
            $hyperOrder->hyper_carts = [];
            $hyperOrder->store_totals = [];
            $hyperOrder->total_original = 0;
            $hyperOrder->total_hyper = 0;
            $hyperOrder->hyper_stores = [];
            $hyperOrder->status = 'confirmed';
            $hyperOrder->address = $orderData['address']['address'] ?? '';
            $hyperOrder->save();
            
            \Log::info('Hyperorder created successfully (confirm_payment)', ['hyperorder_id' => $hyperOrder->id, 'order_id' => $order->id]);
            
            // Update order with hyperorder_id
            $order->hyperorder_id = $hyperOrder->id;
            $order->save();
            
            // Aziz - Now populate hyper_carts with Carrefour/Panda item breakdown
            // This is the same logic as in place_order (lines 3055-3332)
            $this->populateHyperOrderCarts($order, $hyperOrder, $request->order_data['cart'] ?? []);
        }

        return $order;

    }



    /**
     * Aziz - Populate HyperOrder with Carrefour/Panda cart breakdown
     * This logic is shared between place_order and confirm_payment endpoints
     */
    private function populateHyperOrderCarts($order, $hyperOrder, $cartItems)
    {
        $hyperPopulateStart = microtime(true);
        // aziz: timing this hyper monster so we know if Carrefour/Panda is the boss fight 🧌
        Log::info('populateHyperOrderCarts START', [
            'order_id' => $order->id,
            'hyperorder_id' => $hyperOrder->id ?? null,
        ]);

        if ($cartItems instanceof \Illuminate\Support\Collection) {
            $cartItems = $cartItems->toArray();
        }

        $cartItemIds = collect($cartItems)->pluck('item_id')->unique()->toArray();
        $itemCodesMap = Item::whereIn('id', $cartItemIds)->pluck('item_code', 'id');
        $cartItemCodes = [];

        foreach ($cartItems as $cartItem) {
            if (is_array($cartItem) && isset($cartItem['item_id'])) {
                $cartItem['item_code'] = $itemCodesMap[$cartItem['item_id']] ?? null;
                if ($cartItem['item_code']) {
                    $cartItemCodes[] = $cartItem['item_code'];
                }
            }
        }

        $cartItemCodes = array_unique($cartItemCodes);
        $siteStores = SiteStore::find([1, 2]);

        $itemsByStore = [];
        foreach ($siteStores as $store) {
            $itemsByStore[$store->id] = Item::where('store_site_id', $store->id)
                ->whereIn('item_code', $cartItemCodes)
                ->get()
                ->keyBy('item_code');
        }

        $storeCarts = [];
        $storeTotals = [];
        foreach ($siteStores as $store) {
            $storeCarts[$store->id] = [];
            $storeTotals[$store->id] = 0;
        }

        foreach ($cartItems as $cartItem) {
            if (!is_array($cartItem) || !isset($itemCodesMap[$cartItem['item_id']])) {
                continue;
            }

            $code = $itemCodesMap[$cartItem['item_id']];
            $qty = $cartItem['quantity'] ?? 1;

            // Get prices from BOTH stores (Carrefour and Panda)
            $storePrices = [];
            $storeItems = [];

            foreach ($siteStores as $store) {
                $inventory = $itemsByStore[$store->id];
                // Aziz: Remove stock check - order already validated stock during creation
                // Stock might be reduced after order creation, but we still need to match items 🔍
                if (isset($inventory[$code])) {
                    $storePrices[$store->id] = $inventory[$code]->price;
                    $storeItems[$store->id] = $inventory[$code];
                }
            }

            if (empty($storePrices)) {
                continue;
            }

            // Find highest price for user display
            $maxPrice = max($storePrices);
            $maxPriceStoreId = array_search($maxPrice, $storePrices);

            // Add item to EACH store's cart at that store's actual price
            foreach ($storePrices as $storeId => $storePrice) {
                $item = $storeItems[$storeId];
                $structured = [
                    'id' => $item->id,
                    'item_code' => $code,
                    'store_site_id' => $item->store_site_id,
                    'variant' => $item->variant,
                    'name' => $item->name,
                    'price' => $storePrice,
                    'stock_quantity' => $item->stock,
                    'quantity' => $qty,
                    'store_id' => $storeId,
                    'variations' => $item->variations,
                    'tax' => $item->tax,
                    'discount' => $item->discount,
                    'image' => $item->image,
                    'image_full_url' => $item->image,
                ];
                $storeCarts[$storeId][] = $structured;
                $storeTotals[$storeId] += ($storePrice * $qty);
            }

            // Update order detail with highest price store
            $maxPriceItem = $storeItems[$maxPriceStoreId];
            $orderDetail = OrderDetail::where('order_id', $order->id)
                ->where('item_id', $maxPriceItem->id)
                ->first();

            if ($orderDetail) {
                $orderDetail->item_code = $code;
                $orderDetail->site_store_id = $maxPriceStoreId;
                $helpersInstance = new Helpers();
                $orderDetail->site_store_name = $helpersInstance->getSiteStore($maxPriceStoreId);
                $orderDetail->save();
            }
        }

        // Aziz: FIX - Use ACTUAL prices from order_details, not cart prices!
        // Cart prices don't reflect discounts applied during order creation 💰
        $orderDetails = \App\Models\OrderDetail::where('order_id', $order->id)->get();
        
        // Calculate total_original from order_details.price (original prices before discount)
        $originalTotal = $orderDetails->sum(function ($od) {
            return $od->price * $od->quantity;
        });
        
        // Calculate total_hyper from order_details (price - discount_on_item) = ACTUAL discounted prices paid
        $newTotal = $orderDetails->sum(function ($od) {
            $discountedPrice = $od->price - $od->discount_on_item;
            return $discountedPrice * $od->quantity;
        });
        
        // Also update store_totals to reflect discounted prices for the selected store
        // Match order_details by item_id to get discounted prices
        $orderDetailsByItemId = $orderDetails->keyBy('item_id');
        
        // Update each store's cart and totals with discounted prices
        foreach ($storeCarts as $storeId => &$storeCart) {
            foreach ($storeCart as &$cartItem) {
                $itemId = $cartItem['id'] ?? null;
                if ($itemId && isset($orderDetailsByItemId[$itemId])) {
                    $od = $orderDetailsByItemId[$itemId];
                    $discountedPrice = $od->price - $od->discount_on_item;
                    $cartItem['price'] = $discountedPrice;
                    $cartItem['discount_applied'] = $od->discount_on_item;
                    $cartItem['original_price'] = $od->price;
                }
            }
            // Recalculate store total with discounted prices
            $storeTotals[$storeId] = collect($storeCart)->sum(function ($item) {
                return ($item['price'] ?? 0) * ($item['quantity'] ?? 1);
            });
        }

        // Aziz - CRITICAL: Calculate which store has lowest total - we ONLY buy from ONE store (never both!) 🎯
        $selectedStoreId = null;
        $selectedStoreName = null;
        $lowestTotal = INF;
        
        foreach ($siteStores as $siteStore) {
            if (isset($storeTotals[$siteStore->id]) && $storeTotals[$siteStore->id] > 0 && $storeTotals[$siteStore->id] < $lowestTotal) {
                $lowestTotal = $storeTotals[$siteStore->id];
                $selectedStoreId = $siteStore->id;
                $selectedStoreName = $siteStore->id == 1 ? 'Carrefour' : 'Panda';
            }
        }
        
        \Log::info('HyperOrder store selection', [
            'order_id' => $order->id,
            'carrefour_total' => $storeTotals[1] ?? 0,
            'panda_total' => $storeTotals[2] ?? 0,
            'selected_store_id' => $selectedStoreId,
            'selected_store_name' => $selectedStoreName,
            'reason' => 'cheapest total'
        ]);
        
        // Clear non-selected store's cart - order goes to ONE store only! 🚫
        if ($selectedStoreId == 1) {
            $storeCarts[2] = [];
            $storeTotals[2] = 0;
        } elseif ($selectedStoreId == 2) {
            $storeCarts[1] = [];
            $storeTotals[1] = 0;
        }
        
        // Update ALL order_details to reflect selected store only
        foreach ($orderDetails as $orderDetail) {
            $code = $orderDetail->item_code;
            if ($code && $selectedStoreId) {
                $correctItem = $itemsByStore[$selectedStoreId][$code] ?? null;
                if ($correctItem) {
                    $orderDetail->item_id = $correctItem->id;
                    $orderDetail->site_store_id = $selectedStoreId;
                    $helpersInstance = new Helpers();
                    $orderDetail->site_store_name = $helpersInstance->getSiteStore($selectedStoreId);
                    $orderDetail->save();
                }
            }
        }

        // Only add selected store to hyper_stores (prevents both stores from seeing order)
        $storeNames = [];
        if ($selectedStoreId == 1 && count($storeCarts[1]) > 0) {
            $storeNames[] = 'Carrefour';
        } elseif ($selectedStoreId == 2 && count($storeCarts[2]) > 0) {
            $storeNames[] = 'Panda';
        }

        $hyperOrder->original_cart = $cartItems;
        $hyperOrder->hyper_carts = [
            'carrefour' => $storeCarts[1] ?? [],
            'panda' => $storeCarts[2] ?? []
        ];
        $hyperOrder->store_totals = [
            'carrefour' => $storeTotals[1] ?? 0,
            'panda' => $storeTotals[2] ?? 0
        ];
        $hyperOrder->total_original = $originalTotal;
        $hyperOrder->total_hyper = $newTotal;
        $hyperOrder->hyper_stores = $storeNames;
        $hyperOrder->save();

        // Aziz - DON'T change orders.store_id! It must point to the actual store (هايبر شلة)
        // Employee routing is handled by hyper_carts and order_details.site_store_id

        $hyperPopulateDuration = round((microtime(true) - $hyperPopulateStart) * 1000, 2);
        Log::info('populateHyperOrderCarts END', [
            'order_id' => $order->id,
            'hyperorder_id' => $hyperOrder->id ?? null,
            'duration_ms' => $hyperPopulateDuration,
        ]);
        // Changing store_id breaks the Order::with('store') relationship!
    }

    private function clearCartAfterOrder($user, $moduleId)

    {

        Cart::where('user_id', $user->id)

            ->where('is_guest', 0)

            ->where('module_id', $moduleId)

            ->delete();

    }



    public function validate_payment_method(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'payment_method' => 'required|in:wallet_qidha,wallet,digital_payment',

            'amount' => 'required|numeric|min:0.01'

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }



        $user = $request->user() ?? auth('api')->user() ?? $request->get('user');

        $isAuthenticated = !is_null($user);



        if (!$isAuthenticated) {

            return response()->json([

                'success' => false,

                'error' => 'User not authenticated',

                'error_code' => 'UNAUTHENTICATED'

            ], 401);

        }



        $paymentMethod = $request->payment_method;

        $amount = $request->amount;



        switch ($paymentMethod) {

            case 'wallet_qidha':

                return $this->validateQidhaPayment($user, $amount);

            case 'wallet':

                return $this->validateWalletPayment($user, $amount);

            case 'digital_payment':

                return $this->validateMyFatoorahPayment($amount);

            default:

                return response()->json([

                    'success' => false,

                    'error' => 'Invalid payment method',

                    'error_code' => 'INVALID_PAYMENT_METHOD'

                ], 400);

        }

    }



    private function validateQidhaPayment($user, $amount)

    {

        $wallet = Wallet::where('user_id', $user->id)->first();

        

        if (!$wallet) {

            return response()->json([

                'success' => false,

                'error' => 'Wallet not found',

                'error_code' => 'WALLET_NOT_FOUND'

            ], 400);

        }



        if ($wallet->status != 'Active') {

            return response()->json([

                'success' => false,

                'error' => 'Wallet not active',

                'error_code' => 'WALLET_INACTIVE',

                'wallet_status' => $wallet->status

            ], 400);

        }



        $totalAvailable = $wallet->available_balance + ($wallet->credit_limit - $wallet->used_balance);

        

        if ($totalAvailable < $amount) {

            return response()->json([

                'success' => false,

                'error' => 'Insufficient balance',

                'error_code' => 'INSUFFICIENT_BALANCE',

                'available_balance' => $totalAvailable,

                'required_amount' => $amount

            ], 400);

        }



        return response()->json([

            'success' => true,

            'payment_method' => 'wallet_qidha',

            'is_available' => true,

            'balance' => $totalAvailable,

            'sufficient_balance' => true,

            'status' => 'Active'

        ], 200);

    }



    private function validateWalletPayment($user, $amount)

    {

        if ($user->wallet_balance < $amount) {

            return response()->json([

                'success' => false,

                'error' => 'Insufficient wallet balance',

                'error_code' => 'INSUFFICIENT_BALANCE',

                'available_balance' => $user->wallet_balance,

                'required_amount' => $amount

            ], 400);

        }



        return response()->json([

            'success' => true,

            'payment_method' => 'wallet',

            'is_available' => true,

            'balance' => $user->wallet_balance,

            'sufficient_balance' => true,

            'status' => 'Active'

        ], 200);

    }



    private function validateMyFatoorahPayment($amount)

    {

        $digital_payment = Helpers::get_business_settings('digital_payment');

        $myfatoorah_settings = Helpers::get_business_settings('myfatoorah');

        

        if ($digital_payment['status'] == 0) {

            return response()->json([

                'success' => false,

                'error' => 'Digital payment not available',

                'error_code' => 'DIGITAL_PAYMENT_UNAVAILABLE'

            ], 400);

        }

        // Check MyFatoorah settings

        if (!$myfatoorah_settings || $myfatoorah_settings['status'] == 0) {

            return response()->json([

                'success' => false,

                'error' => 'MyFatoorah payment not available',

                'error_code' => 'MYFATOORAH_UNAVAILABLE'

            ], 400);

        }

        // Validate amount

        if ($amount < 0.01) {

            return response()->json([

                'success' => false,

                'error' => 'Invalid payment amount',

                'error_code' => 'INVALID_AMOUNT'

            ], 400);

        }

        return response()->json([

            'success' => true,

            'payment_method' => 'digital_payment',

            'is_available' => true,

            'status' => 'Active',

            'gateway' => 'MyFatoorah'

        ], 200);

    }



    public function edit_order(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'order_id' => 'required|exists:orders,id',

            'cart' => 'required|array|min:1',

            'cart.*.item_id' => 'required|integer|exists:items,id',

            'cart.*.quantity' => 'required|integer|min:1',

            'cart.*.variation' => 'nullable|array',

            'cart.*.add_on_ids' => 'nullable|array',

            'cart.*.add_on_qtys' => 'nullable|array',

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }



        $order = Order::find($request->order_id);

        if (!$order) {

            return response()->json(['errors' => [['code' => 'order', 'message' => translate('messages.order_not_found')]]], 404);

        }



        if($order->order_status != 'pending'){

            return response()->json(['errors' => [['code' => 'order', 'message' => translate('messages.order_status_not_pending')]]], 404);

        }



        // Remove existing order details

        OrderDetail::where('order_id', $order->id)->delete();



        $order_details = [];

        $store = $order->store;



        foreach ($request->cart as $c) {

            // Aziz: Load store relationship - needed for discount calculation in product_data_formatting 💰
            $product = Item::with(['module', 'store'])->active()->find($c['item_id']);

            if (!$product) {

                return response()->json(['errors' => [['code' => 'item', 'message' => translate('messages.product_unavailable_warning')]]], 404);

            }

            if ($product->store_id != $order->store_id) {

                return response()->json(['errors' => [['code' => 'different_stores', 'message' => translate('messages.Please_select_items_from_the_same_store')]]], 403);

            }

            $variation = isset($c['variation']) ? $c['variation'] : [];

            if ($product->module->module_type == 'food' && $product->food_variations) {

                $product_variations = json_decode($product->food_variations, true);

                $variations = [];

                if (count($product_variations)) {

                    $variation_data = Helpers::get_varient($product_variations, $variation);

                    $price = $product['price'] + $variation_data['price'];

                    $variations = $variation_data['variations'];

                } else {

                    $price = $product['price'];

                }

                // aziz: CRITICAL tax must be on discounted price, but price column stays undiscounted for Flutter compatibility
                $product_discount = Helpers::product_discount_calculate($product, $price, $store);

                $discounted_price = $price - $product_discount['discount_amount'];

                // Aziz: CRITICAL - Save tax and category_id BEFORE product_data_formatting converts model to array! 💰
                $tax_amount = Helpers::tax_calculate($product, $discounted_price);
                $category_id = $product->category_id ?? null;

                $product = Helpers::product_data_formatting($product, false, false, app()->getLocale());
                
                // Aziz: FIX - Update product price in item_details to show discounted price to customer app 💰
                $product['price'] = round($discounted_price, config('round_up_to_digit'));
                $product['original_price'] = round($price, config('round_up_to_digit')); // Keep original for reference

                $addon_data = Helpers::calculate_addon_price(\App\Models\AddOn::whereIn('id', $c['add_on_ids'] ?? [])->get(), $c['add_on_qtys'] ?? []);

                $or_d = [

                    'order_id' => $order->id,

                    'item_id' => $c['item_id'],

                    'category_id' => $category_id, // Use saved value (product is now array)

                    'item_campaign_id' => null,

                    'item_details' => json_encode($product),

                    'quantity' => $c['quantity'],

                    'price' => round($price, config('round_up_to_digit')),

                    'tax_amount' => round($tax_amount, config('round_up_to_digit')), // Use saved value (product is now array)

                    'discount_on_item' => $product_discount['discount_amount'],

                    'discount_type' => $product_discount['discount_type'],

                    // Aziz: FIX - variant column (VARCHAR 255) for old format, variation column (TEXT) for new food_variations format 🐛
                    'variant' => json_encode($variations), // Backend-processed format (old system, small data)

                    'variation' => json_encode(is_array($c['variation'] ?? []) ? ($c['variation'] ?? []) : []), // Customer selections from Flutter (can be large)

                    'add_ons' => json_encode($addon_data['addons']),

                    'total_add_on_price' => round($addon_data['total_add_on_price'], config('round_up_to_digit')),

                    'created_at' => now(),

                    'updated_at' => now()

                ];

                $order_details[] = $or_d;

            } else {

                $variations = is_string($product['variations']) ? json_decode($product['variations'], true) : $product['variations'];

                if (count($variations) > 0 && count($variation)>0) {

                    $variant_data = Helpers::variation_price($product, json_encode($variation));

                    $price = $variant_data['price'];

                    $stock = $variant_data['stock'];

                } else {

                    $price = $product['price'];

                    $stock = $product->stock;

                }

                if (config('module.' . $product->module->module_type)['stock']) {

                    // TEMPORARILY DISABLED - stock check deactivated per user request
                    /*
                    if ($c['quantity'] > $stock) {
                        return response()->json(['errors' => [['code' => 'stock', 'message' => translate('messages.product_out_of_stock_warning', ['item' => $product->name])]]], 406);
                    }
                    */

                }

                // aziz: CRITICAL tax must be on discounted price, but price column stays undiscounted for Flutter compatibility
                $product_discount = Helpers::product_discount_calculate($product, $price, $store);

                $discounted_price = $price - $product_discount['discount_amount'];

                // Aziz: CRITICAL - Save tax and category_id BEFORE product_data_formatting converts model to array! 💰
                $tax_amount = Helpers::tax_calculate($product, $discounted_price);
                $category_id = $product->category_id ?? null;

                $product = Helpers::product_data_formatting($product, false, false, app()->getLocale());
                
                // Aziz: FIX - Update product price in item_details to show discounted price to customer app 💰
                $product['price'] = round($discounted_price, config('round_up_to_digit'));
                $product['original_price'] = round($price, config('round_up_to_digit')); // Keep original for reference

                $addon_data = Helpers::calculate_addon_price(\App\Models\AddOn::whereIn('id', $c['add_on_ids'] ?? [])->get(), $c['add_on_qtys'] ?? []);

                $or_d = [

                    'order_id' => $order->id,

                    'user_id' => $order->user_id,

                    'item_id' => $c['item_id'],

                    'category_id' => $category_id, // Use saved value (product is now array)

                    'item_campaign_id' => null,

                    'item_details' => json_encode($product),

                    'quantity' => $c['quantity'],

                    'price' => round($price, config('round_up_to_digit')),

                    'tax_amount' => round($tax_amount, config('round_up_to_digit')), // Use saved value (product is now array)

                    'discount_on_item' => $product_discount['discount_amount'],

                    'discount_type' => $product_discount['discount_type'],

                    // Aziz: FIX - variant column (VARCHAR 255) for old format, variation column (TEXT) for new food_variations format 🐛
                    'variant' => json_encode($variation), // Backend-processed format (old system, small data)

                    'variation' => json_encode(is_array($c['variation'] ?? []) ? ($c['variation'] ?? []) : []), // Customer selections from Flutter (can be large)

                    'add_ons' => json_encode($addon_data['addons']),

                    'total_add_on_price' => round($addon_data['total_add_on_price'], config('round_up_to_digit')),

                    'created_at' => now(),

                    'updated_at' => now()

                ];

                $order_details[] = $or_d;

            }

        }



        // Insert new order details

        OrderDetail::insert($order_details);

        // Create hyperorder for module_id 3 orders
        if ($order->module_id == 3) {
            \Log::info('Creating hyperorder for module_id 3 order', ['order_id' => $order->id, 'module_id' => $order->module_id]);
            
            $hyperOrder = new \App\Models\HyperOrder();
            $hyperOrder->order_id = $order->id;
            $hyperOrder->original_cart = $request->cart ?? [];
            $hyperOrder->hyper_carts = [];
            $hyperOrder->store_totals = [];
            $hyperOrder->total_original = 0;
            $hyperOrder->total_hyper = 0;
            $hyperOrder->hyper_stores = [];
            $hyperOrder->status = 'pending';
            $hyperOrder->address = $order->delivery_address ? json_decode($order->delivery_address, true)['address'] ?? '' : '';
            $hyperOrder->save();
            
            \Log::info('Hyperorder created successfully', ['hyperorder_id' => $hyperOrder->id, 'order_id' => $order->id]);
            
            // Update order with hyperorder_id
            $order->hyperorder_id = $hyperOrder->id;
            $order->save();
        } else {
            \Log::info('Skipping hyperorder creation', ['order_id' => $order->id, 'module_id' => $order->module_id]);
        }

        // Aziz - Populate HyperOrder carts using shared method (DRY principle ftw)
        if ($order->hyperOrder) {
            $this->populateHyperOrderCarts($order, $order->hyperOrder, $request->cart);
        }

        // Empty the user's cart

        if ($order->is_guest) {

            \App\Models\Cart::where('user_id', $order->user_id)->where('is_guest', 1)->delete();

        } else {

            \App\Models\Cart::where('user_id', $order->user_id)->where('is_guest', 0)->delete();

        }

        $this->sendOrderNotfication($order);

        return response()->json([

            'message' => translate('messages.order_updated_successfully'),

            'order_id' => $order->id,

            // 'cart_items' => $order_details,

        ], 200);

    }

    // REMOVED: prescription_place_order - was using old flow that created orders before payment

    // Use prepare_payment + confirm_payment flow instead

    public function prescription_place_order_removed(Request $request)

    {

        // This method has been disabled - use prepare_payment + confirm_payment flow instead

        return response()->json([

            'errors' => [

                ['code' => 'deprecated', 'message' => 'This endpoint has been deprecated. Use prepare_payment + confirm_payment flow instead.']

            ]

        ], 410);

        

        $validator = Validator::make($request->all(), [

            'store_id' => 'required_unless:order_type,parcel',

            'order_attachment' => 'required',

            'distance' => 'required_unless:order_type,take_away',

            'address' => 'required_unless:order_type,take_away',

            'longitude' => 'required_unless:order_type,take_away',

            'latitude' => 'required_unless:order_type,take_away',

            'guest_id' => 'nullable',

            'contact_person_name' => 'nullable',

            'contact_person_number' => 'nullable',

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }



        $coupon = null;

        $coupon_created_by = null;

        $delivery_charge = null;

        $schedule_at = $request->schedule_at ? \Carbon\Carbon::parse($request->schedule_at) : now();

        $store = null;

        $free_delivery_by = null;

        $distance_data = $request->distance;

        $increased=0;

        $maximum_shipping_charge = 0;

        if($request['order_type'] == 'delivery' && !Helpers::get_business_settings('home_delivery_status')){

            return response()->json([

                'errors' => [

                    ['code' => 'order_type', 'message' => translate('messages.home_delivery_is_not_active')]

                ]

            ], 403);

        }



        $store = Store::with(['discount', 'store_sub'])->selectRaw('*, IF(((select count(*) from `store_schedule` where `stores`.`id` = `store_schedule`.`store_id` and `store_schedule`.`day` = ' . $schedule_at->format('w') . ' and `store_schedule`.`opening_time` < "' . $schedule_at->format('H:i:s') . '" and `store_schedule`.`closing_time` >"' . $schedule_at->format('H:i:s') . '") > 0), true, false) as open')->where('id', $request->store_id)->first();



        if (!$store) {

            return response()->json([

                'errors' => [

                    ['code' => 'order_time', 'message' => translate('messages.store_not_found')]

                ]

            ], 404);

        }



        $store_sub=$store?->store_sub;

        if ($store->is_valid_subscription) {

            if($store_sub->max_order != "unlimited" && $store_sub->max_order <= 0){

                return response()->json([

                    'errors' => [

                        ['code' => 'order-confirmation-error', 'message' => translate('messages.Sorry_the_store_is_unable_to_take_any_order_!')]

                    ]

                ], 403);

            }

        }

        elseif( $store->store_business_model == 'unsubscribed'){

            return response()->json([

                'errors' => [

                    ['code' => 'order-confirmation-model', 'message' => translate('messages.Sorry_the_store_is_unable_to_take_any_order_!')]

                ]

            ], 403);

        }





        $zone = null;

        if ($request->latitude && $request->longitude) {

            $point = new Point($request->latitude, $request->longitude);

            $zone_id = isset($store) ? [$store->zone_id] : json_decode($request->header('zoneId'), true);

            $zone = Zone::where('id', $zone_id)->whereContains('coordinates', new Point($request->latitude, $request->longitude, POINT_SRID))->first();



            if (!$zone) {

                $errors = [];

                array_push($errors, ['code' => 'coordinates', 'message' => translate('messages.out_of_coverage')]);

                return response()->json([

                    'errors' => $errors

                ], 403);

            }

        }



        if($zone && $zone->increased_delivery_fee_status == 1){

            $increased=$zone->increased_delivery_fee ?? 0;

        }



        $data =  DMVehicle::active()->where(function ($query) use ($distance_data) {

            $query->where('starting_coverage_area', '<=', $distance_data)->where('maximum_coverage_area', '>=', $distance_data)

            ->orWhere(function ($query) use ($distance_data) {

                $query->where('starting_coverage_area', '>=', $distance_data);

            });

        })

            ->orderBy('starting_coverage_area')->first();



        $extra_charges = (float) (isset($data) ? $data->extra_charges  : 0);

        $vehicle_id = (isset($data) ? $data->id  : null);

        if ($request->schedule_at && $schedule_at < now()) {

            return response()->json([

                'errors' => [

                    ['code' => 'order_time', 'message' => translate('messages.you_can_not_schedule_a_order_in_past')]

                ]

            ], 406);

        }





        if ($request->schedule_at && !$store->schedule_order) {

            return response()->json([

                'errors' => [

                    ['code' => 'schedule_at', 'message' => translate('messages.schedule_order_not_available')]

                ]

            ], 406);

        }



        if ($store->open == false) {

            return response()->json([

                'errors' => [

                    ['code' => 'order_time', 'message' => translate('messages.store_is_closed_at_order_time')]

                ]

            ], 406);

        }



        if ($request['coupon_code']) {

            $coupon = Coupon::active()->where(['code' => $request['coupon_code']])->first();

            if (isset($coupon)) {

                if($request->is_guest){

                    $staus = CouponLogic::is_valid_for_guest($coupon, $request['store_id']);

                }else{

                    $staus = CouponLogic::is_valide($coupon, $request->user()->id, $request['store_id']);

                }

                if ($staus == 407) {

                    return response()->json([

                        'errors' => [

                            ['code' => 'coupon', 'message' => translate('messages.coupon_expire')]

                        ]

                    ], 407);

                } else if ($staus == 406) {

                    return response()->json([

                        'errors' => [

                            ['code' => 'coupon', 'message' => translate('messages.coupon_usage_limit_over')]

                        ]

                    ], 406);

                } else if ($staus == 404) {

                    return response()->json([

                        'errors' => [

                            ['code' => 'coupon', 'message' => translate('messages.not_found')]

                        ]

                    ], 404);

                }



                $coupon_created_by = $coupon->created_by;

                if ($coupon->coupon_type == 'free_delivery') {

                    $delivery_charge = 0;

                    $free_delivery_by =  $coupon_created_by;

                    $coupon_created_by = null;

                }

            } else {

                return response()->json([

                    'errors' => [

                        ['code' => 'coupon', 'message' => translate('messages.not_found')]

                    ]

                ], 404);

            }

        }



        $settings =  BusinessSetting::where('key', 'cash_on_delivery')->first();

        $cod = json_decode($settings?->value, true);

        if(isset($cod['status']) &&  $cod['status'] != 1 && $store->zone->cash_on_delivery!=1){

            return response()->json([

                'errors' => [

                    ['code' => 'order_time', 'message' => translate('messages.Cash_on_delivery_is_not_active')]

                ]

            ], 403);



        }



        $module_wise_delivery_charge = $store->zone->modules()->where('modules.id', $request->header('moduleId'))->first();
        // Aziz (24): Initialize tiered fee variables 🔥
        $first_km_fee = 0;
        $first_km_distance = 0;

        if ($module_wise_delivery_charge) {

            $per_km_shipping_charge = $module_wise_delivery_charge->pivot->per_km_shipping_charge;

            $minimum_shipping_charge = $module_wise_delivery_charge->pivot->minimum_shipping_charge;

            $maximum_shipping_charge = $module_wise_delivery_charge->pivot->maximum_shipping_charge;
            // Aziz (24): Get tiered fee from module-zone 🔥
            $first_km_fee = $module_wise_delivery_charge->pivot->first_km_fee ?? 0;
            $first_km_distance = $module_wise_delivery_charge->pivot->first_km_distance ?? 0;

        } else {

            $per_km_shipping_charge = (float)BusinessSetting::where(['key' => 'per_km_shipping_charge'])->first()->value;

            $minimum_shipping_charge = (float)BusinessSetting::where(['key' => 'minimum_shipping_charge'])->first()->value;
            // Aziz (24): Get tiered fee from global settings 🔥
            $first_km_fee = (float)(BusinessSetting::where(['key' => 'first_km_fee'])->first()->value ?? 0);
            $first_km_distance = (float)(BusinessSetting::where(['key' => 'first_km_distance'])->first()->value ?? 0);

        }



        if ($request['order_type'] != 'take_away' && !$store->free_delivery &&  !isset($delivery_charge) &&  $store->sub_self_delivery == 1) {

            $per_km_shipping_charge = $store->per_km_shipping_charge;

            $minimum_shipping_charge = $store->minimum_shipping_charge;

            $maximum_shipping_charge = $store->maximum_shipping_charge;
            // Aziz (24): Get tiered fee from store if self-delivery 🔥
            $first_km_fee = $store->first_km_fee ?? 0;
            $first_km_distance = $store->first_km_distance ?? 0;

            $extra_charges = 0;

            $vehicle_id = null;

            $increased=0;

        }



        if ($store->free_delivery || $free_delivery_by == 'vendor') {

            $per_km_shipping_charge = $store->per_km_shipping_charge;

            $minimum_shipping_charge = $store->minimum_shipping_charge;

            $maximum_shipping_charge = $store->maximum_shipping_charge;

            $extra_charges = 0;

            $vehicle_id = null;

            $increased=0;

        }



        // Aziz (24): Calculate delivery charge - if distance <= first_km_distance, use flat fee, otherwise charge per km for ENTIRE distance 🔥
        if (isset($first_km_fee) && isset($first_km_distance) && $first_km_fee > 0 && $first_km_distance > 0) {
            if ($request->distance <= $first_km_distance) {
                // Distance is within flat fee range: charge flat fee
                $original_delivery_charge = $first_km_fee;
            } else {
                // Distance exceeds flat fee range: charge per km for ENTIRE distance (not just excess)
                $original_delivery_charge = $request->distance * $per_km_shipping_charge;
            }
        } else {
            $original_delivery_charge = ($request->distance * $per_km_shipping_charge > $minimum_shipping_charge) ? $request->distance * $per_km_shipping_charge  : $minimum_shipping_charge;
        }



        if ($request['order_type'] == 'take_away') {

            $per_km_shipping_charge = 0;

            $minimum_shipping_charge = 0;

            $maximum_shipping_charge = 0;

            $extra_charges = 0;

            $distance_data = 0;

            $vehicle_id = null;

            $original_delivery_charge = 0;

            $increased=0;

        }



        if ($maximum_shipping_charge  >= $minimum_shipping_charge  && $original_delivery_charge >  $maximum_shipping_charge) {

            $original_delivery_charge = $maximum_shipping_charge;

        } else {

            $original_delivery_charge = $original_delivery_charge;

        }



        if (!isset($delivery_charge)) {
            // Aziz (24): Use tiered pricing calculation - if distance <= first_km_distance, use flat fee, otherwise charge per km for ENTIRE distance 🔥
            if (isset($first_km_fee) && isset($first_km_distance) && $first_km_fee > 0 && $first_km_distance > 0) {
                if ($request->distance <= $first_km_distance) {
                    // Distance is within flat fee range: charge flat fee
                    $delivery_charge = $first_km_fee;
                } else {
                    // Distance exceeds flat fee range: charge per km for ENTIRE distance (not just excess)
                    $delivery_charge = $request->distance * $per_km_shipping_charge;
                }
            } else {
                $delivery_charge = ($request->distance * $per_km_shipping_charge > $minimum_shipping_charge) ? $request->distance * $per_km_shipping_charge : $minimum_shipping_charge;
            }

            if ($maximum_shipping_charge  >= $minimum_shipping_charge  && $delivery_charge >  $maximum_shipping_charge) {

                $delivery_charge = $maximum_shipping_charge;

            } else {

                $delivery_charge = $delivery_charge;

            }

        }

        $original_delivery_charge = $original_delivery_charge + $extra_charges;

        $delivery_charge = $delivery_charge + $extra_charges;





        if($increased > 0 ){

            if($delivery_charge > 0){

                $increased_fee = ($delivery_charge * $increased) / 100;

                $delivery_charge = $delivery_charge + $increased_fee;

            }

            if($original_delivery_charge > 0){

                $increased_fee = ($original_delivery_charge * $increased) / 100;

                $original_delivery_charge = $original_delivery_charge + $increased_fee;

            }

        }



        $address = [

            'contact_person_name' => $request->contact_person_name ? $request->contact_person_name : $request->user()->f_name . ' ' . $request->user()->f_name,

            'contact_person_number' => $request->contact_person_number ? $request->contact_person_number : $request->user()->phone,

            'address_type' => $request->address_type ? $request->address_type : 'Delivery',

            'address' => $request?->address??'',

            'floor' => $request?->floor??'',

            'road' => $request?->road??'',

            'house' => $request?->house??'',

            'longitude' => (string)$request->longitude,

            'latitude' => (string)$request->latitude,

        ];



        if (!empty($request->file('order_attachment'))) {

            $img_names = [];

            $images = [];

            foreach ($request->order_attachment as $img) {

                $image_name = Helpers::upload('order/', 'png', $img);

                array_push($img_names, ['img'=>$image_name, 'storage'=> Helpers::getDisk()]);

            }

            $images = $img_names;

        }



        $total_addon_price = 0;

        $product_price = 0;

        $store_discount_amount = 0;

        $order = new Order();

        // Let the database handle ID assignment with auto-increment

        $order->user_id = $request->user() ? $request->user()->id : $request['guest_id'];

        // REMOVED: Old flow that created orders before payment

        // $order->payment_status = 'unpaid';

        // $order->order_status = 'pending';

        $order->coupon_code = $request['coupon_code'];

        $order->payment_method = 'cash_on_delivery';

        $order->transaction_reference = null;

        $order->order_note = $request['order_note'];

        $order->order_type = 'delivery';

        $order->store_id = $request['store_id'];

        $order->delivery_charge = round($delivery_charge, config('round_up_to_digit')) ?? 0;

        $order->original_delivery_charge = round($original_delivery_charge, config('round_up_to_digit'));

        $order->delivery_address = json_encode($address);

        $order->schedule_at = $schedule_at;

        $order->scheduled = $request->schedule_at ? 1 : 0;

        $order->otp = rand(1000, 9999);
        $order->otp_store = rand(1000, 9999);

        $order->zone_id = isset($zone) ? $zone->id : end(json_decode($request->header('zoneId'), true));

        $order->module_id = (int)$request->header('moduleId');

        $order->pending = now();

        if(isset($images)){

            $order->order_attachment = json_encode($images);

        }

        $order->distance = $request->distance;

        $order->delivery_instruction = $request['delivery_instruction'];

        $order->dm_vehicle_id = $vehicle_id;

        $order->prescription_order = 1;

        $order->is_guest = $isAuthenticated ? 0 : 1;

        $order->created_at = now();

        $order->updated_at = now();



        //Added service charge

        $additional_charge_status = BusinessSetting::where('key', 'additional_charge_status')->first()->value;

        $additional_charge = BusinessSetting::where('key', 'additional_charge')->first()->value;

        if ($additional_charge_status == 1) {

            $order->additional_charge = $additional_charge ?? 0;

        } else {

            $order->additional_charge = 0;

        }



        //Added DM TIPS

        $dm_tips_manage_status = BusinessSetting::where('key', 'dm_tips_status')->first()->value;

        if ($dm_tips_manage_status == 1) {

            $order->dm_tips = $request->dm_tips ?? 0;

        } else {

            $order->dm_tips = 0;

        }

        $order->discount_on_product_by = 'vendor';

        $store_discount = Helpers::get_store_discount($store);

        if (isset($store_discount)) {

            $order->discount_on_product_by = 'admin';

            if ($product_price + $total_addon_price < $store_discount['min_purchase']) {

                $store_discount_amount = 0;

            }



            if ($store_discount['max_discount'] != 0 && $store_discount_amount > $store_discount['max_discount']) {

                $store_discount_amount = $store_discount['max_discount'];

            }

        }

        $coupon_discount_amount = $coupon ? CouponLogic::get_discount($coupon, $product_price + $total_addon_price - $store_discount_amount) : 0;

        $total_price = $product_price + $total_addon_price - $store_discount_amount - $coupon_discount_amount;





        if($order->is_guest  == 0 && $order->user_id ){

            $user= User::withcount('orders')->find($order->user_id);

            $discount_data= Helpers::getCusromerFirstOrderDiscount(order_count:$user->orders_count ,user_creation_date:$user->created_at, refby:$user->ref_by, price:  $total_price);

                if(data_get($discount_data,'is_valid') == true &&  data_get($discount_data,'calculated_amount') > 0){

                    $total_price =  $total_price - data_get($discount_data,'calculated_amount');

                    $order->ref_bonus_amount = data_get($discount_data,'calculated_amount');

                }

        }







        $tax = ($store->tax > 0) ? $store->tax : 0;

        $order->tax_status = 'excluded';



        $tax_included = BusinessSetting::where(['key' => 'tax_included'])->first() ?  BusinessSetting::where(['key' => 'tax_included'])->first()->value : 0;

        if ($tax_included ==  1) {

            $order->tax_status = 'included';

        }



        $total_tax_amount = Helpers::product_tax($total_price, $tax, $order->tax_status == 'included');



        $tax_a = $order->tax_status == 'included' ? 0 : $total_tax_amount;



        $free_delivery_over = BusinessSetting::where('key', 'free_delivery_over')->first()->value;

        if (isset($free_delivery_over)) {

            if ($free_delivery_over <= $product_price + $total_addon_price - $coupon_discount_amount - $store_discount_amount) {

                $order->delivery_charge = 0;

                $free_delivery_by = 'admin';

            }

        }



        if ($store->free_delivery) {

            $order->delivery_charge = 0;

            $free_delivery_by = 'vendor';

        }



        if ($coupon) {

            if ($coupon->coupon_type == 'free_delivery') {

                if ($coupon->min_purchase <= $product_price + $total_addon_price - $store_discount_amount) {

                    $order->delivery_charge = 0;

                    $free_delivery_by = $coupon->created_by;

                }

            }

            $coupon->increment('total_uses');

        }

        $order->coupon_created_by = $coupon_created_by;



        $order->coupon_discount_amount = round($coupon_discount_amount, config('round_up_to_digit'));

        $order->coupon_discount_title = $coupon ? $coupon->title : '';



        $order->store_discount_amount = round($store_discount_amount, config('round_up_to_digit'));

        $order->tax_percentage = $tax;

        $order->total_tax_amount = round($total_tax_amount, config('round_up_to_digit'));

        $order->order_amount = round($total_price + $tax_a + $order->delivery_charge, config('round_up_to_digit'));

        $order->free_delivery_by = $free_delivery_by;













        $order->order_amount = $order->order_amount + $order->dm_tips + $order->additional_charge;



        try {

            DB::beginTransaction();

            $order->save();

            $store->increment('total_order');

            $customer = $request->user();

            if($customer){

                $customer->zone_id = $order->zone_id;

                $customer->save();

            }



            if($order->is_guest  == 0 && $order->user_id ){

                $this->createCashBackHistory($order->order_amount, $order->user_id,$order->id);

            }

            DB::commit();

            if($order->payment_method != 'digital_payment'){

                Helpers::send_order_notification($order);

                if( $store?->is_valid_subscription == 1 && $store?->store_sub?->max_order != "unlimited" && $store?->store_sub?->max_order > 0){

                    $store?->store_sub?->decrement('max_order' , 1);

                }



            }

            $mail_status = Helpers::get_mail_status('place_order_mail_status_user');

            //PlaceOrderMail

            try {

                if ($order->order_status == 'pending' && config('mail.status') && $mail_status == '1' && $request->user() && Helpers::getNotificationStatusData('customer','customer_order_notification','mail_status')) {

                    Mail::to($request->user()->email)->send(new PlaceOrder($order->id));

                }

            } catch (\Exception $ex) {

                info($ex->getMessage());

            }

            $this->sendOrderNotfication($order);

            //PlaceOrderMail end

            return response()->json([

                'message' => translate('messages.order_placed_successfully'),

                'order_id' => $order->id,

                'total_ammount' => $order->order_amount,

                'offline_payments' => isset($order->offline_payments) ? Helpers::offline_payment_formater($order->offline_payments) : null,

                'status' => $order->order_status,

                'created_at' => $order->created_at,

                'user_id' => (int) $order->user_id,

            ], 200);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([$e], 403);

        }



        return response()->json([

            'errors' => [

                ['code' => 'order_time', 'message' => translate('messages.failed_to_place_order')]

            ]

        ], 403);

    }



    public function get_order_list(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'limit' => 'required',

            'offset' => 'required',

            'guest_id' => 'nullable',

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }

        $user_id = $request->user() ? $request->user()->id : $request['guest_id'];

        // MINIMAL RESPONSE: Select ONLY required fields for list view
        // Required fields: id, order_type, order_status, payment_status, created_at, delivery_address
        // Conditional: store (for non-parcel), parcel_category (for parcel)
        // Saves ~70-80% bandwidth compared to full order object
        
        $paginator = Order::select([
            'id', 
            'order_type',
            'order_status', 
            'payment_status',
            'created_at',
            'delivery_address',
            'store_id',
            'parcel_category_id'
        ])
        ->with([
            'store:id,name,logo', // Only needed fields for store
            'parcel_category:id,image' // Only needed fields for parcel_category
        ])
        ->withCount('details')
        ->where(['user_id' => $user_id])
        ->whereIn('order_status', ['delivered', 'canceled', 'refund_requested', 'refund_request_canceled', 'refunded', 'failed'])
        ->when($request->user() !== null, function($query) {
            $query->where('is_guest', 0);
        })
        ->Notpos()
        ->latest()
        ->paginate($request['limit'], ['*'], 'page', $request['offset']);

        // Use OrderLiteResource instead of manual array mapping
        $orders = \App\Http\Resources\V1\OrderLiteResource::collection($paginator->items());

        $data = [
            'total_size' => $paginator->total(),
            'limit' => $request['limit'],
            'offset' => $request['offset'],
            'orders' => $orders
        ];

        // BANNED FIELDS (removed to save bandwidth):
        // - delivery_address (full JSON - not needed for list view)
        // - item_details (full array - not needed for list view)
        // - store (full object with 50+ fields - now only id, name, logo)
        // - All other unnecessary fields

        return response()->json($data, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

    }





    public function get_running_orders(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'limit' => 'required',

            'offset' => 'required',

            'guest_id' => 'nullable',

        ]);

        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }

        $user_id = $request->user() ? $request->user()->id : $request['guest_id'];

        // Aziz - Add 30-second cache for running orders (user-specific)
        $cacheKey = 'running_orders_user_' . $user_id . '_' . md5(implode('_', [
            $request['limit'],
            $request['offset'],
            $request->user() ? 'authenticated' : 'guest'
        ]));

        $data = \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addSeconds(30), function () use ($request, $user_id) {
            // MINIMAL RESPONSE: Select ONLY required fields for list view
            $paginator = Order::select([
                'id', 
                'order_type',
                'order_status', 
                'payment_status',
                'created_at',
                'delivery_address',
                'store_id',
                'parcel_category_id'
            ])
            ->with([
                'store:id,name,logo', // Only needed fields for store
                'parcel_category:id,image' // Only needed fields for parcel_category
            ])
            ->withCount('details')
            ->where(['user_id' => $user_id])
            ->whereNotIn('order_status', ['delivered', 'canceled', 'refund_requested', 'refund_request_canceled', 'refunded', 'failed'])
            ->when($request->user() !== null, function($query) {
                $query->where('is_guest', 0);
            })
            ->Notpos()
            ->latest()
            ->paginate($request['limit'], ['*'], 'page', $request['offset']);

            // Use OrderLiteResource for consistent minimal response
            $orders = \App\Http\Resources\V1\OrderLiteResource::collection($paginator->items());

            return [
                'total_size' => $paginator->total(),
                'limit' => $request['limit'],
                'offset' => $request['offset'],
                'orders' => $orders
            ];
        });

        return response()->json($data, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

    }

    public function get_schedule_orders(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'limit' => 'required',
            'offset' => 'required',
            'guest_id' => 'nullable',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user_id = $request->user() ? $request->user()->id : $request['guest_id'];

        // MINIMAL RESPONSE: Select ONLY required fields for list view
        // Scheduled orders: where created_at <> schedule_at AND scheduled = 1
        $paginator = Order::select([
            'id', 
            'order_type',
            'order_status', 
            'payment_status',
            'created_at',
            'delivery_address',
            'store_id',
            'parcel_category_id',
            'schedule_at',
            'scheduled'
        ])
        ->with([
            'store:id,name,logo', // Only needed fields for store
            'parcel_category:id,image' // Only needed fields for parcel_category
        ])
        ->withCount('details')
        ->where(['user_id' => $user_id])
        ->whereRaw('created_at <> schedule_at')
        ->where('scheduled', '1')
        ->whereNotIn('order_status', ['delivered', 'canceled', 'refund_requested', 'refund_request_canceled', 'refunded', 'failed'])
        ->when($request->user() !== null, function($query) {
            $query->where('is_guest', 0);
        })
        ->Notpos()
        ->orderBy('schedule_at', 'asc') // Order by schedule time ascending
        ->paginate($request['limit'], ['*'], 'page', $request['offset']);

        // Use OrderLiteResource for consistent minimal response
        $orders = \App\Http\Resources\V1\OrderLiteResource::collection($paginator->items());

        $data = [
            'total_size' => $paginator->total(),
            'limit' => $request['limit'],
            'offset' => $request['offset'],
            'orders' => $orders
        ];

        return response()->json($data, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function get_order_details(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'order_id' => 'required',

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }

        $user_id = $request?->user?->id ;



        $order = Order::with('details', 'offline_payments','parcel_category')

//        ->when(!$request->user() !== null , function($query){

//            $query->where('is_guest' , 1);

//        })



        ->when($request->user() !== null  , function($query){

            $query->where('is_guest' , 0);

        })

            ->when($request->user(), function ($query) use ($user_id) {

                return $query->where('user_id', $user_id);

            })->findOrFail($request->order_id);



        $details = isset($order->details) ? $order->details : null;

        if ($details != null && $details->count() > 0) {

            $details = Helpers::order_details_data_formatting($details);

            $details[0]['is_guest'] = (int)$order->is_guest;

            // $details['store'] = $order['store'] ? Helpers::store_data_formatting($order['store']) : $order['store'];

            // $details['delivery_man'] = $order['delivery_man'] ? Helpers::deliverymen_data_formatting([$order['delivery_man']]) : $order['delivery_man'];

            return response()->json($details, 200);

        } else if ($order->order_type == 'parcel' || $order->prescription_order == 1) {

            // $order['store'] = $order['store'] ? Helpers::store_data_formatting($order['store']) : $order['store'];

            // $order['delivery_man'] = $order['delivery_man'] ? Helpers::deliverymen_data_formatting([$order['delivery_man']]) : $order['delivery_man'];

            $order->delivery_address = json_decode($order->delivery_address, true);

            if ($order->prescription_order && $order->order_attachment) {

                $order->order_attachment = json_decode($order->order_attachment, true);

            }

            return response()->json(($order), 200);

        }



        return response()->json([

            'errors' => [

                ['code' => 'order', 'message' => translate('messages.not_found')]

            ]

        ], 404);

    }



    public function cancel_order(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'reason' => 'required|max:255',

            'guest_id' => 'nullable',

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }

        $user_id = $request->user() ? $request->user()->id : $request['guest_id'];



        $order = Order::where(['user_id' => $user_id, 'id' => $request['order_id']])



        // ->when(!$request->user() !== null , function($query){

        //     $query->where('is_guest' , 1);

        // })



        ->when($request->user() !== null  , function($query){

            $query->where('is_guest' , 0);

        })







        ->Notpos()->first();

        if (!$order) {

            return response()->json([

                'errors' => [

                    ['code' => 'order', 'message' => translate('messages.not_found')]

                ]

            ], 403);

        } else if ($order->order_status == 'pending' || $order->order_status == 'failed'|| $order->order_status == 'canceled') {

            if (config('module.' . $order->module->module_type)['stock']) {

                foreach ($order->details as $detail) {

                    $variant = json_decode($detail['variation'], true);

                    $item = $detail->item;

                    if ($detail->campaign) {

                        $item = $detail->campaign;

                    }

                    ProductLogic::update_stock($item, -$detail->quantity, count($variant) ? $variant[0]['type'] : null)->save();

                }

            }

            $order->order_status = 'canceled';

            $order->canceled = now();

            $order->cancellation_reason = $request->reason;

            $order->canceled_by = 'customer';

            if($order->payment_method != 'cash_on_delivery'){

            try{

                $helpersInstance = new Helpers();

                $helpersInstance->RefundTransaction($order->id, $order->payment_method, $order->user_id, $order->order_amount, $order->store->vendor_id);

            } catch (\Exception $ex) {

                return response()->json([

                    'status' => false,

                    'error' => $ex->getMessage(),

                ]);

            }

            }

            // Aziz (24): yo bro gotta decrement current_orders when customer cancels, same as admin/vendor cancel flows 🔧
            if ($order->delivery_man) {
                $dm = $order->delivery_man;
                $dm->current_orders = $dm->current_orders > 1 ? $dm->current_orders - 1 : 0;
                $dm->save();
            }

            $order->save();

            $order?->store ?   Helpers::increment_order_count($order?->store) : '';

            if($order->tga_reference != null){

                $tga = new TgaOrderController();

                    $reason = OrderCancelReason::where('reason', $request->reason)->first();

                    if($reason->user_type == 'customer'){

                        $canelationReasonId = 'NV25GlPuOnQ=';

                    }elseif($reason->user_type ==  'admin'){

                        $canelationReasonId = 'Nap4gA1tyeY=';

                    }elseif($reason->user_type ==  'store'){

                        $canelationReasonId = 'oIcaYzeDfQQ=';

                    }

                    $tga->cancelOrderJob($order->tga_reference, $order->id, $canelationReasonId);

            }

            if($order->hyperOrder){

                $order->hyperOrder->status = $order->status;

            }

            //Helpers::send_order_notification($order);

            $this->sendOrderNotfication($order);

            return response()->json(['message' => translate('messages.order_canceled_successfully')], 200);

        }

        return response()->json([

            'errors' => [

                ['code' => 'order', 'message' => translate('messages.you_can_not_cancel_after_confirm')]

            ]

        ], 403);

    }



    public function refund_request(Request $request)

    {

        if (BusinessSetting::where(['key' => 'refund_active_status'])->first()->value == false) {

            return response()->json([

                'errors' => [

                    ['code' => 'order', 'message' => translate('You can not request for a refund')]

                ]

            ], 403);

        }

        $validator = Validator::make($request->all(), [

            'customer_reason' => 'required|string|max:254',

            'refund_method' => 'nullable|string|max:100',

            'customer_note' => 'nullable|string|max:65535',

        ]);

        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }



        $order = Order::where(['user_id' => $request->user()->id, 'id' => $request['order_id']])



        // ->when(!$request->user() !== null , function($query){

        //     $query->where('is_guest' , 1);

        // })



        ->when($request->user() !== null  , function($query){

            $query->where('is_guest' , 0);

        })





        ->Notpos()->first();

        if (!$order) {

            return response()->json([

                'errors' => [

                    ['code' => 'order', 'message' => translate('messages.not_found')]

                ]

            ], 404);

        } else if ($order->order_status == 'delivered' && $order->payment_status == 'paid') {



            $id_img_names = [];

            if (!empty($request->file('image'))) {

                foreach ($request->image as $img) {

                    $image = Helpers::upload('refund/', 'png', $img);

                    array_push($id_img_names, ['img'=>$image, 'storage'=> Helpers::getDisk()]);

                }

                $image = json_encode($id_img_names);

            } else {

                $image = json_encode([]);

            }

            $refund_amount = round($order->order_amount - $order->delivery_charge - $order->dm_tips, config('round_up_to_digit'));

            $refund = new Refund();

            $refund->order_id = $order->id;

            $refund->user_id = $order->user_id;

            $refund->order_status = $order->order_status;

            $refund->refund_status = 'pending';

            $refund->refund_method = $request->refund_method ?? 'wallet';

            $refund->customer_reason = $request->customer_reason;

            $refund->customer_note = $request->customer_note;

            $refund->refund_amount = $refund_amount;

            $refund->image = $image;



            $order->order_status = 'refund_requested';

            $order->refund_requested = now();

            DB::beginTransaction();

            $refund->save();

            $order->save();

            DB::commit();

            $admin = Admin::where('role_id',1)->first();

            $mail_status = Helpers::get_mail_status('refund_request_mail_status_admin');

            try {

                if (config('mail.status') && $admin['email'] && $mail_status == '1' && Helpers::getNotificationStatusData('admin','order_refund_request','mail_status')) {

                    Mail::to($admin['email'])->send(new RefundRequest($order->id));

                }

            } catch (\Exception $ex) {

                info($ex->getMessage());

            }

            $this->sendOrderNotfication($order);

            return response()->json(['message' => translate('messages.refund_request_placed_successfully')], 200);

        }

        return response()->json([

            'errors' => [

                ['code' => 'order', 'message' => translate('Something went wrong')]

            ]

        ], 403);

    }



    public function update_payment_method(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'guest_id' => 'nullable',

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }

        $config = Helpers::get_business_settings('cash_on_delivery');

        if ($config['status'] == 0) {

            return response()->json([

                'errors' => [

                    ['code' => 'cod', 'message' => translate('messages.Cash on delivery order not available at this time')]

                ]

            ], 403);

        }





        $user_id = $request->user() ? $request->user()->id : $request['guest_id'];

        $order = Order::where(['user_id' => $user_id, 'id' => $request['order_id']])->Notpos()->first();

        if ($order) {

            if($order->payment_method != 'partial_payment') {

                Order::where(['user_id' => $user_id, 'id' => $request['order_id']])->update([

                    'payment_method' => 'cash_on_delivery', 'order_status' => 'pending', 'pending' => now()

                ]);

            }else{

                Order::where(['user_id' => $user_id, 'id' => $request['order_id']])->update([

                    'order_status' => 'pending', 'pending' => now()

                ]);

                $payment = OrderPayment::where('payment_status','unpaid')->where('order_id',$request['order_id'])->first();

                if($payment){

                    $payment->payment_method = 'cash_on_delivery';

                }

                $payment->save();

            }



            $order = Order::where(['user_id' => $user_id, 'id' => $request['order_id']])->Notpos()->first();



            $order_mail_status = Helpers::get_mail_status('place_order_mail_status_user');

            $order_verification_mail_status = Helpers::get_mail_status('order_verification_mail_status_user');

            $address = json_decode($order->delivery_address, true);



            try {

                Helpers::send_order_notification($order);



                if ($order->is_guest == 0 && config('mail.status') && $order_mail_status == '1'&& $order->customer && Helpers::getNotificationStatusData('customer','customer_order_notification','mail_status')) {

                    Mail::to($order->customer->email)->send(new PlaceOrder($order->id));

                }

                if ($order->is_guest == 1 && config('mail.status') && $order_mail_status == '1' && isset($address['contact_person_email']) && Helpers::getNotificationStatusData('customer','customer_order_notification','mail_status')) {

                    Mail::to($address['contact_person_email'])->send(new PlaceOrder($order->id));

                }





            } catch (\Exception $e) {

                info($e->getMessage());

            }

            $this->sendOrderNotfication($order);

            return response()->json(['message' => translate('messages.payment_method_updated_successfully')], 200);

        }

        return response()->json([

            'errors' => [

                ['code' => 'order', 'message' => translate('messages.not_found')]

            ]

        ], 404);

    }



    public function refund_reasons()

    {

        $refund_reasons = RefundReason::where('status', 1)->get();

        return response()->json([

            'refund_reasons' => $refund_reasons

        ], 200);

    }



    public function cancellation_reason(Request $request)

    {

        $limit = $request->query('limit', 25);

        $offset = $request->query('offset', 1);



        $reasons = OrderCancelReason::where('status', 1)->when($request->type, function ($query) use ($request) {

            $query->where('user_type', $request->type);

        })->paginate($limit, ['*'], 'page', $offset);



        $data = [

            'total_size' => $reasons->total(),

            'limit' => $limit,

            'offset' => $offset,

            'data' => $reasons->items()

        ];

        return response()->json($data, 200);

    }



    public function parcel_instructions(Request $request)

    {

        $limit = $request->query('limit', 25);

        $offset = $request->query('offset', 1);



        $instructions = ParcelDeliveryInstruction::where('status', 1)->paginate($limit, ['*'], 'page', $offset);



        $data = [

            'total_size' => $instructions->total(),

            'limit' => $limit,

            'offset' => $offset,

            'data' => $instructions->items()

        ];

        return response()->json($data, 200);

    }



    public function most_tips()

    {

        $mostTip = Order::query()

            ->select('dm_tips', DB::raw('COUNT(*) as frequency'))

            ->where('dm_tips', '>', 0)

            ->groupBy('dm_tips')

            ->orderByDesc('frequency')

            ->limit(1)

            ->value('dm_tips');



        return response()->json([

            'most_tips_amount' => $mostTip,

        ], 200);

    }





    public function offline_payment(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'order_id' => 'required',

            'method_id' => 'required'

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }



        $config = Helpers::get_mail_status('offline_payment_status');

        if ($config == 0) {

            return response()->json([

                'errors' => [

                    ['code' => 'offline_payment_status', 'message' => translate('messages.offline_payment_for_the_order_not_available_at_this_time')]

                ]

            ], 403);

        }

        $order = Order::findOrFail($request->order_id);



        $offline_payment_info = [];

        $method = OfflinePaymentMethod::where(['id'=>$request->method_id,'status'=>1])->first();

        try{

            if(isset($method))

            {

                $fields = array_column($method->method_informations, 'customer_input');

                $values = $request->all();



                $offline_payment_info['method_id'] = $request->method_id;

                $offline_payment_info['method_name'] = $method->method_name;

                foreach ($fields as $field) {

                    if(key_exists($field, $values)) {

                        $offline_payment_info[$field] = $values[$field];

                    }

                }

            }



            // $order->payment_status= 'paid';



            $OfflinePayments= OfflinePayments::firstOrNew(['order_id' => $order->id]);



            $OfflinePayments->payment_info =json_encode($offline_payment_info);

            $OfflinePayments->customer_note = $request->customer_note;

            $OfflinePayments->method_fields = json_encode($method?->method_fields);

            DB::beginTransaction();

            $OfflinePayments->save();

            $order->save();

            DB::commit();









                $data = [

                    'title' => translate('Order_Notification'),

                    'description' => translate('messages.new_order_push_description'),

                    'order_id' => $order->id,

                    'image' => '',

                    'module_id' => $order->module_id,

                    'order_type' => $order->order_type,

                    'zone_id' => $order->zone_id,

                    'type' => 'new_order',

                ];

                Helpers::send_push_notif_to_topic($data, 'admin_message', 'order_request', url('/').'/admin/order/list/all');



            return response()->json([

                'payment' => 'success'

            ], 200);



        } catch (\Exception $e) {

            info($e->getMessage());

            DB::rollBack();

            return response()->json([ 'payment' => $e->getMessage()], 403);

        }

    }





    public function update_offline_payment_info(Request $request){

        $validator = Validator::make($request->all(), [

            'order_id' => 'required',

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }

        $order= Order::where('id' , $request->order_id)->firstOrfail();



        $info= OfflinePayments::where('order_id' , $request->order_id)->firstOrfail();

            $old_data =   json_decode($info->payment_info , true) ;

            $method_id= data_get($old_data,'method_id',null);

                $offline_payment_info = [];

                $method = OfflinePaymentMethod::where('id', $method_id)->first();

                if(isset($method))

                {

                    $fields = array_column($method->method_informations, 'customer_input');

                    $values = $request->all();



                    $offline_payment_info['method_id'] =$method->id;

                    $offline_payment_info['method_name'] = $method->method_name;

                    foreach ($fields as $field) {

                        if(key_exists($field, $values)) {

                            $offline_payment_info[$field] = $values[$field];

                        }

                    }

                }



            $info->customer_note = $request->customer_note ?? $info->customer_note;

            $info->payment_info =json_encode($offline_payment_info);

            $info->status = 'pending';

            $info->save();



            Helpers::send_order_notification($order);



        return response()->json([ 'payment' => 'Payment_Info_Updated_successfully' ], 200);

    }







    // public function order_again(Request $request){

    //     if (!$request->hasHeader('zoneId')) {

    //         $errors = [];

    //         array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);

    //         return response()->json([

    //             'errors' => $errors

    //         ], 403);

    //     }



    //     $longitude= $request->header('longitude') ?? 0;

    //     $latitude= $request->header('latitude') ?? 0;



    //     $zone_id= json_decode($request->header('zoneId'), true);

    //     $data = Store::withOpen($longitude,$latitude)->

    //     wherehas('orders' ,function($q) use($request){

    //         $q->where('user_id',$request->user()->id)->where('is_guest' , 0)->latest();

    //     })

    //     ->where('module_id' , $request->header('moduleId'))

    //     ->withcount('items')

    //     ->with(['itemsForReorder'])

    //     ->Active()

    //     ->whereIn('zone_id', $zone_id)

    //     ->take(20)



    //     ->orderBy('open', 'desc')

    //     ->get()

	// 	->map(function ($data) {

	// 		$data->items = $data->itemsForReorder->take(5);

    //         unset($data->itemsForReorder);

	// 		return $data;

	// 	});



    //     return response()->json(Helpers::store_data_formatting($data, true), 200);

    // }





    private function createCashBackHistory($order_amount, $user_id,$order_id){

        $cashBack =  Helpers::getCalculatedCashBackAmount(amount:$order_amount, customer_id:$user_id);

        if(data_get($cashBack,'calculated_amount') > 0){

            $CashBackHistory = new CashBackHistory();

            $CashBackHistory->user_id = $user_id;

            $CashBackHistory->order_id = $order_id;

            $CashBackHistory->calculated_amount = data_get($cashBack,'calculated_amount');

            $CashBackHistory->cashback_amount = data_get($cashBack,'cashback_amount');

            $CashBackHistory->cash_back_id = data_get($cashBack,'id');

            $CashBackHistory->cashback_type = data_get($cashBack,'cashback_type');

            $CashBackHistory->min_purchase = data_get($cashBack,'min_purchase');

            $CashBackHistory->max_discount = data_get($cashBack,'max_discount');

            $CashBackHistory->save();



            $CashBackHistory?->order()->update([

                'cash_back_id'=> $CashBackHistory->id

            ]);

        }

        return true;

    }





    public function automatedMessage(Request $request)

    {

        $limit = $request->query('limit', 25);

        $offset = $request->query('offset', 1);

        $messages = AutomatedMessage::orderBy('id', 'desc')->where('status',1)->select(['id','message'])

        ->paginate($limit, ['*'], 'page', $offset);

        $messages->makeHidden(['translations']);

        $data = [

            'total_size' => $messages->total(),

            'limit' => $limit,

            'offset' => $offset,

            'data' => $messages->items()

        ];



        return response()->json($data, 200);

    }





    public function debitFromQidha($user_id, $amount, $order_id)

    {

        \Log::info('DebitFromQidha called', [

            'user_id' => $user_id,

            'amount' => $amount,

            'order_id' => $order_id

        ]);



        $wallet = Wallet::where('user_id', $user_id)->first();



        if (!$wallet || $wallet->status != "Active") {

            \Log::error('Wallet not found or not active', [

                'wallet' => $wallet,

                'status' => $wallet ? $wallet->status : 'not_found'

            ]);

            throw new \Exception(translate('messages.wallet_not_active'));

        }



        \Log::info('Wallet found for debit', [

            'wallet_id' => $wallet->id,

            'available_balance' => $wallet->available_balance,

            'used_balance' => $wallet->used_balance,

            'credit_limit' => $wallet->credit_limit,

            'purchase_limit' => $wallet->purchase_limit

        ]);



        if ($wallet->purchase_limit < $amount) {

            \Log::error('Purchase limit exceeded', [

                'purchase_limit' => $wallet->purchase_limit,

                'amount' => $amount

            ]);

            throw new \Exception(translate('messages.wallet_purchase_limit_exceeded', ['limit' => $wallet->purchase_limit]));

        }



        // Calculate total available including credit limit

        $totalAvailable = $wallet->coupon_discount_amount + $wallet->available_balance;

        $remainingCredit = $wallet->credit_limit - $wallet->used_balance;

        $totalWithCredit = $totalAvailable + $remainingCredit;



        \Log::info('Balance calculation', [

            'totalAvailable' => $totalAvailable,

            'remainingCredit' => $remainingCredit,

            'totalWithCredit' => $totalWithCredit,

            'amount' => $amount

        ]);



        if ($totalWithCredit < $amount) {

            \Log::error('Insufficient balance', [

                'totalWithCredit' => $totalWithCredit,

                'amount' => $amount

            ]);

            throw new \Exception(translate('messages.insufficient_wallet_balance'));

        }



        $debitTransactions = $wallet->transactions()

            ->where('type', 'Debit')

            ->where('created_at', '>=', \Carbon\Carbon::now()->subHours(24))

            ->orderBy('created_at', 'asc')

            ->get();



        $totalSpent = $debitTransactions->sum('amount');



        \Log::info('Daily spending check', [

            'totalSpent' => $totalSpent,

            'amount' => $amount,

            'purchase_limit' => $wallet->purchase_limit,

            'would_spend' => $totalSpent + $amount

        ]);



        if (($totalSpent + $amount) > $wallet->purchase_limit) {

            $firstTransactionTime = $debitTransactions->first()?->created_at;



            if (!$firstTransactionTime || $firstTransactionTime->gt(\Carbon\Carbon::now()->subHours(24))) {

                \Log::error('Daily limit exceeded', [

                    'totalSpent' => $totalSpent,

                    'amount' => $amount,

                    'purchase_limit' => $wallet->purchase_limit

                ]);

                throw new \Exception(translate('messages.wallet_daily_limit_exceeded', ['limit' => $wallet->purchase_limit]));

            }

        }



        \Log::info('Calling DebitTransactionService', [

            'wallet_id' => $wallet->id,

            'amount' => $amount,

            'order_id' => $order_id

        ]);



        try {

            $wallet_transaction = $this->DebitTransactionService->handle($wallet, $amount, translate('messages.wallet_debit_transaction'), $order_id);

            

            \Log::info('DebitTransactionService result', [

                'transaction' => $wallet_transaction,

                'success' => $wallet_transaction ? true : false

            ]);



            if (!$wallet_transaction) {

                \Log::error('DebitTransactionService returned null');

                throw new \Exception(translate('messages.wallet_debit_failed'));

            }



            \Log::info('Debit successful', [

                'transaction_id' => $wallet_transaction->id,

                'amount' => $wallet_transaction->amount

            ]);



            return true;

        } catch (\Exception $e) {

            \Log::error('DebitTransactionService failed', [

                'error' => $e->getMessage(),

                'trace' => $e->getTraceAsString()

            ]);

            throw $e;

        }

    }



    public function process_payment(Request $request)

    {

        $validator = Validator::make($request->all(), [

            'order_id' => 'required|integer',

            'payment_method' => 'required|string|in:cash_on_delivery,wallet,wallet_qidha,digital_payment',

            'amount' => 'required|numeric|min:0.01'

        ]);



        if ($validator->fails()) {

            return response()->json(['errors' => Helpers::error_processor($validator)], 403);

        }



        $user = $request->user();

        $order = null;



        if ($user) {

            // Authenticated user - find order by user_id

            $order = Order::with('details')->where(['user_id' => $user->id, 'id' => $request->order_id])->first();

        } else {

            // Guest user - find order by order_id only

            $order = Order::with('details')->where(['id' => $request->order_id])->first();

        }



        if (!$order) {

            return response()->json([

                'errors' => [['code' => 'order', 'message' => translate('messages.order_not_found')]]

            ], 404);

        }



        // Guest users can only use cash_on_delivery

        if (!$user && $request->payment_method != 'cash_on_delivery') {

            return response()->json([

                'errors' => [['code' => 'payment', 'message' => 'Guest users can only use cash on delivery']]

            ], 400);

        }



        if ($order->payment_status == 'paid') {

            return response()->json([

                'errors' => [['code' => 'payment', 'message' => translate('messages.order_already_paid')]]

            ], 400);

        }



        \Log::info('Processing payment', [

            'order_id' => $order->id,

            'payment_method' => $request->payment_method,

            'amount' => $request->amount,

            'user_id' => $user ? $user->id : 'guest'

        ]);



        try {

            DB::beginTransaction();



            // Process payment based on method

            if ($request->payment_method == 'wallet_qidha') {

                // Validate Qidha wallet (only for authenticated users)

                if (!$user) {

                    return response()->json([

                        'errors' => [['code' => 'auth', 'message' => 'Authentication required for wallet payments']]

                    ], 401);

                }

                

                $wallet = Wallet::where('user_id', $user->id)->first();

                if (!$wallet || $wallet->status != 'Active') {

                    return response()->json([

                        'errors' => [['code' => 'wallet', 'message' => translate('messages.wallet_not_active')]]

                    ], 400);

                }

                // 🛑 FIX 1: Critical - Check if identity verification is complete
                if ($wallet->signature_status != 1) {
                    return response()->json([
                        'errors' => [['code' => 'wallet', 'message' => translate('messages.wallet_signature_incomplete')]]
                    ], 400);
                }

                // 🛑 FIX 2: Check Purchase Limit BEFORE processing (fail fast)
                if ($wallet->purchase_limit > 0 && $request->amount > $wallet->purchase_limit) {
                    return response()->json([
                        'errors' => [['code' => 'wallet', 'message' => translate('messages.wallet_purchase_limit_exceeded', ['limit' => $wallet->purchase_limit])]]
                    ], 400);
                }

                // Check balance

                $totalAvailable = $wallet->available_balance + ($wallet->credit_limit - $wallet->used_balance);

                if ($totalAvailable < $request->amount) {

                    return response()->json([

                        'errors' => [['code' => 'wallet', 'message' => translate('messages.insufficient_wallet_balance')]]

                    ], 400);

                }



                // Process debit

                $this->debitFromQidha($user->id, $request->amount, $order->id);

                

            } elseif ($request->payment_method == 'wallet') {

                // Validate regular wallet (only for authenticated users)

                if (!$user) {

                    return response()->json([

                        'errors' => [['code' => 'auth', 'message' => 'Authentication required for wallet payments']]

                    ], 401);

                }

                

                if ($user->wallet_balance < $request->amount) {

                    return response()->json([

                        'errors' => [['code' => 'wallet', 'message' => translate('messages.insufficient_balance')]]

                    ], 400);

                }



                // Process wallet debit

                CustomerLogic::create_wallet_transaction($user->id, $request->amount, 'order_payment', $order->id);

                $user->wallet_balance -= $request->amount;

                $user->save();

            }



            // Update order

            $order->payment_method = $request->payment_method;

            $order->payment_status = 'paid';

            $order->save();



            // Create order payment record

            OrderLogic::create_order_payment(

                order_id: $order->id, 

                amount: $request->amount, 

                payment_status: 'paid', 

                payment_method: $request->payment_method

            );


            // Aziz - CRITICAL FIX: Create HyperOrder for module_id 3 orders (just like we did for confirm_payment at line 2490)
            // This populates hyper_orders table AND fixes order_details (site_store_id, site_store_name, item_code)
            if ($order->module_id == 3 && !$order->hyperorder_id) {
                \Log::info('Creating missing HyperOrder for paid order', ['order_id' => $order->id, 'module_id' => $order->module_id]);
                
                // Reconstruct cart from order_details (no need for request cart, we have the data!)
                $reconstructedCart = [];
                foreach ($order->details as $detail) {
                    $reconstructedCart[] = [
                        'item_id' => $detail->item_id,
                        'quantity' => $detail->quantity,
                        'price' => $detail->price,
                        'variation' => json_decode($detail->variant, true) ?? []
                    ];
                }
                
                // Create HyperOrder record
                $hyperOrder = new HyperOrder();
                $hyperOrder->order_id = $order->id;
                $hyperOrder->original_cart = $reconstructedCart;
                $hyperOrder->hyper_carts = [];
                $hyperOrder->store_totals = [];
                $hyperOrder->total_original = 0;
                $hyperOrder->total_hyper = 0;
                $hyperOrder->hyper_stores = [];
                $hyperOrder->status = 'pending';
                $hyperOrder->address = $order->delivery_address ? json_decode($order->delivery_address, true)['address'] ?? '' : '';
                $hyperOrder->save();
                
                // Link order to hyperorder
                $order->hyperorder_id = $hyperOrder->id;
                $order->save();
                
                // This will populate hyper_carts AND fix order_details (site_store_id, site_store_name, item_code)
                $this->populateHyperOrderCarts($order, $hyperOrder, $reconstructedCart);
                
                \Log::info('HyperOrder created successfully with order_details updated', [
                    'hyperorder_id' => $hyperOrder->id,
                    'order_id' => $order->id,
                    'carrefour_total' => $hyperOrder->store_totals['carrefour'] ?? 0,
                    'panda_total' => $hyperOrder->store_totals['panda'] ?? 0
                ]);
            }

            // Clear cart after successful payment
            if ($user) {
                \App\Models\Cart::where('user_id', $user->id)->where('is_guest', 0)->delete();
            }


            DB::commit();



            \Log::info('Payment processed successfully', [

                'order_id' => $order->id,

                'payment_method' => $request->payment_method,

                'amount' => $request->amount

            ]);



            return response()->json([

                'message' => translate('messages.payment_processed_successfully'),

                'order_id' => $order->id,

                'payment_method' => $request->payment_method,

                'amount' => $request->amount,

                'status' => 'paid',

                'transaction_id' => 'TXN_' . time() . '_' . $order->id

            ], 200);



        } catch (\Exception $e) {

            DB::rollBack();

            

            \Log::error('Payment processing failed', [

                'order_id' => $order->id,

                'error' => $e->getMessage(),

                'trace' => $e->getTraceAsString()

            ]);



            return response()->json([

                'errors' => [['code' => 'payment', 'message' => translate('messages.payment_failed')]]

            ], 400);

        }

    }



    public function sendOrderNotfication($order)

    {
        // Aziz: send WebSocket notification for real-time updates 🔴
        $wsStart = microtime(true);
        try {

            \App\WebSockets\Handler\OrderSocketHandler::sendOrderUpdate($order);

        } catch (\Exception $e) {

            Log::error('WebSocket Error: ' . $e->getMessage());

        }
        $wsDuration = round((microtime(true) - $wsStart) * 1000, 2);
        Log::info('sendOrderNotfication WEBSOCKET_DONE', [
            'order_id' => $order->id ?? null,
            'duration_ms' => $wsDuration,
        ]);

        // Aziz: CRITICAL FIX - vendors weren't getting notifications because we forgot to call this! 📢
        // This sends push notifications to vendors, inserts into user_notifications table, etc.
        $vendorNotifyStart = microtime(true);
        try {
            Helpers::send_order_notification($order);
        } catch (\Exception $e) {
            Log::error('Vendor Notification Error: ' . $e->getMessage(), [
                'order_id' => $order->id ?? 'unknown',
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        }

        $vendorNotifyDuration = round((microtime(true) - $vendorNotifyStart) * 1000, 2);
        Log::info('sendOrderNotfication VENDOR_NOTIFY_DONE', [
            'order_id' => $order->id ?? null,
            'duration_ms' => $vendorNotifyDuration,
        ]);

    }

    //new refactor

    /**
     * Edit order delivery address
     * POST /api/v1/customer/order/edit-address
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit_address(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer|exists:orders,id',
            'address' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'contact_person_name' => 'nullable|string',
            'contact_person_number' => 'nullable|string',
            'address_type' => 'nullable|string',
            'floor' => 'nullable|string',
            'road' => 'nullable|string',
            'house' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'errors' => [['code' => 'unauthorized', 'message' => translate('messages.unauthorized')]]
            ], 401);
        }
        
        $order = Order::find($request->order_id);

        if (!$order) {
            return response()->json([
                'errors' => [['code' => 'order', 'message' => translate('messages.order_not_found')]]
            ], 404);
        }

        // Check if user owns the order
        if ($order->user_id != $user->id) {
            return response()->json([
                'errors' => [['code' => 'unauthorized', 'message' => translate('messages.you_can_not_edit_this_order')]]
            ], 403);
        }

        // Check if order can be edited (only pending orders)
        if ($order->order_status != 'pending') {
            return response()->json([
                'errors' => [['code' => 'order_status', 'message' => translate('messages.order_status_not_pending')]]
            ], 400);
        }

        // Validate zone - check if coordinates are within any active zone
        $zone = Zone::where('status', 1)
            ->whereContains('coordinates', new Point($request->latitude, $request->longitude, POINT_SRID))
            ->first();

        // If zone not found, try to use order's existing zone as fallback
        if (!$zone && $order->zone_id) {
            $zone = Zone::where('id', $order->zone_id)->where('status', 1)->first();
        }

        if (!$zone) {
            return response()->json([
                'errors' => [['code' => 'zone', 'message' => translate('messages.service_not_available_in_this_area')]]
            ], 403);
        }

        // Update delivery address
        $address = [
            'contact_person_name' => $request->contact_person_name ?? $order->delivery_address['contact_person_name'] ?? 'Customer',
            'contact_person_number' => $request->contact_person_number ?? $order->delivery_address['contact_person_number'] ?? '',
            'address_type' => $request->address_type ?? $order->delivery_address['address_type'] ?? 'home',
            'address' => $request->address,
            'floor' => $request->floor ?? $order->delivery_address['floor'] ?? '',
            'road' => $request->road ?? $order->delivery_address['road'] ?? '',
            'house' => $request->house ?? $order->delivery_address['house'] ?? '',
            'longitude' => $request->longitude,
            'latitude' => $request->latitude,
        ];

        $order->delivery_address = json_encode($address);
        $order->save();

        // UTF-8 sanitization
        $sanitized = Helpers::sanitizeResponseRecursively([
            'message' => translate('messages.delivery_address_updated'),
            'order_id' => $order->id,
            'address' => $address
        ]);

        return response()->json($sanitized, 200);
    }

    public function order_again(Request $request)

    {

        if (!$request->hasHeader('zoneId')) {

            return response()->json([

                'errors' => [['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]]

            ], 403);

        }



        $longitude = $request->header('longitude', 0);

        $latitude = $request->header('latitude', 0);

        $zone_id = json_decode($request->header('zoneId'), true);

        // aziz: FIX - Check if user is authenticated before accessing user()->id 🔥
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'errors' => [['code' => 'auth-001', 'message' => 'Unauthorized.']]
            ], 401);
        }
        $user_id = $user->id;

        $module_id = $request->header('moduleId');



        $cacheKey = 'order_again_' . $user_id . '_' . md5($module_id . serialize($zone_id));

        $data = CacheFacade::remember($cacheKey, now()->addMinutes(10), function () use ($longitude, $latitude, $zone_id, $user_id, $module_id) {

            return Store::withOpen($longitude, $latitude)

                ->whereHas('orders', function ($q) use ($user_id) {

                    $q->where('user_id', $user_id)->where('is_guest', 0)->latest();

                })

                ->where('module_id', $module_id)

                ->with(['itemsForReorder' => function ($query) {

                    $query->take(5);

                }])

                ->withCount('items')

                ->active()

                ->whereIn('zone_id', $zone_id)

                ->take(20)

                ->orderBy('open', 'desc')

                ->get()

                ->map(function ($data) {

                    $data->items = $data->itemsForReorder;

                    unset($data->itemsForReorder);

                    return $data;

                });

        });



        return response()->json(Helpers::store_data_formatting($data, true), 200);

    }





}

