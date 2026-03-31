<?php

namespace App\Http\Controllers\Api\V1;

ini_set('memory_limit', '-1');

use App\Models\Order;
use App\Library\Payer;
use App\Traits\Payment;
use App\Library\Receiver;
use App\Models\DeliveryMan;
use App\Models\Notification;
use App\Models\OrderPayment;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Models\BusinessSetting;
use App\Models\DeliveryHistory;
use App\Models\ProvideDMEarning;
use App\Models\UserNotification;
use App\Models\WithdrawalMethod;
use App\CentralLogics\OrderLogic;
use App\Models\DeliveryManWallet;
use App\Models\AccountTransaction;
use Illuminate\Support\Facades\DB;
use App\Models\DisbursementDetails;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Config;
use App\Library\Payment as PaymentInfo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use App\Models\DisbursementWithdrawalMethod;
use App\Http\Controllers\Admin\TgaApi\TgaOrderController;



class DeliverymanController extends Controller
{

    public function get_profile(Request $request)
    {
        $dm = DeliveryMan::with(['rating'])->where(['auth_token' => $request['token']])->first();
        $min_amount_to_pay_dm = BusinessSetting::where('key' , 'min_amount_to_pay_dm')->first()->value ?? 0;
        $dm['avg_rating'] = (double)(!empty($dm->rating[0])?$dm->rating[0]->average:0);
        $dm['rating_count'] = (double)(!empty($dm->rating[0])?$dm->rating[0]->rating_count:0);
        $dm['order_count'] =(integer)$dm->orders->count();
        $dm['todays_order_count'] =(integer)$dm->todaysorders->count();
        $dm['this_week_order_count'] =(integer)$dm->this_week_orders->count();
        $dm['member_since_days'] =(integer)$dm->created_at->diffInDays();

        //Added DM TIPS
        $dm['todays_earning'] =(float)($dm->todays_earning()->sum('original_delivery_charge') + $dm->todays_earning()->sum('dm_tips'));
        $dm['this_week_earning'] =(float)($dm->this_week_earning()->sum('original_delivery_charge') + $dm->this_week_earning()->sum('dm_tips'));
        $dm['this_month_earning'] =(float)($dm->this_month_earning()->sum('original_delivery_charge') + $dm->this_month_earning()->sum('dm_tips'));

        $dm['cash_in_hands'] =$dm->wallet?$dm->wallet->collected_cash:0;
        $dm['balance'] = $dm->wallet?$dm->wallet->total_earning - ($dm->wallet->total_withdrawn +$dm?->wallet?->pending_withdraw) :0;
        $dm['total_withdrawn'] = (float) ($dm?->wallet?->total_withdrawn ?? 0);
        $dm['total_earning'] = (float) ($dm?->wallet?->total_earning ?? 0);
        $dm['withdraw_able_balance'] =(float)( $dm['balance'] - $dm?->wallet?->collected_cash > 0 ? abs($dm['balance'] - $dm?->wallet?->collected_cash ): 0 );
        $dm['Payable_Balance'] =(float)(  $dm?->wallet?->collected_cash ?? 0 );


        $over_flow_balance = $dm['balance'] - $dm?->wallet?->collected_cash ;

        $wallet_earning =  round($dm?->wallet?->total_earning - ($dm?->wallet?->total_withdrawn +$dm?->wallet?->pending_withdraw) ,8);
        if(isset($dm?->wallet) && (($over_flow_balance > 0 && $dm?->wallet?->collected_cash > 0 ) || ($dm?->wallet?->collected_cash != 0 && $dm['balance'] !=  0)) ){
            $dm['adjust_able'] = true;

        }  elseif( isset($dm?->wallet) &&  $over_flow_balance == $dm['balance']  ){
            $dm['adjust_able'] = false;
        }
        else{
            $dm['adjust_able'] = false;
        }

        if($dm?->wallet?->collected_cash == 0 ||  $wallet_earning == 0 ){
            $dm['adjust_able'] = false;
        }

        $dm['show_pay_now_button'] = false;

        $digital_payment = Helpers::get_business_settings('digital_payment');
        if ($min_amount_to_pay_dm <= $dm?->wallet?->collected_cash && $digital_payment['status'] == 1 ){
            $dm['show_pay_now_button'] = true;
        }


        $Payable_Balance =  $dm?->wallet?->collected_cash > 0 ? 1: 0;
        $cash_in_hand_overflow=  BusinessSetting::where('key' ,'cash_in_hand_overflow_delivery_man')->first()?->value;
        $cash_in_hand_overflow_delivery_man =  BusinessSetting::where('key' ,'dm_max_cash_in_hand')->first()?->value;
        $val=  $cash_in_hand_overflow_delivery_man - (($cash_in_hand_overflow_delivery_man * 10)/100);
        $dm['over_flow_warning'] = false;

        if($Payable_Balance == 1 &&  $cash_in_hand_overflow &&  $over_flow_balance < 0 &&  $val <=  abs($dm?->wallet?->collected_cash)){

            $dm['over_flow_warning'] = true;
        }

        $dm['over_flow_block_warning'] = false;
        if ($Payable_Balance == 1 &&  $cash_in_hand_overflow &&  $over_flow_balance < 0 &&  $cash_in_hand_overflow_delivery_man < abs($dm?->wallet?->collected_cash)){
            $dm['over_flow_block_warning'] = true;
        }

        unset($dm['orders']);
        unset($dm['rating']);
        unset($dm['todaysorders']);
        unset($dm['this_week_orders']);
        unset($dm['wallet']);
        return response()->json($dm, 200);
    }

    public function update_profile(Request $request)
    {
        $dm = DeliveryMan::with(['rating'])->where(['auth_token' => $request['token']])->first();
        $validator = Validator::make($request->all(), [
            'f_name' => 'required',
            'l_name' => 'required',
            'email' => 'required|unique:delivery_men,email,'.$dm->id,
            'password' => ['nullable', Password::min(8)->mixedCase()->letters()->numbers()->symbols()->uncompromised()],
        ], [
            'f_name.required' => 'First name is required!',
            'l_name.required' => 'Last name is required!',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $image = $request->file('image');

        if ($request->has('image')) {
            $imageName = Helpers::update('delivery-man/', $dm->image, 'png', $request->file('image'));
        } else {
            $imageName = $dm->image;
        }

        if ($request['password'] != null && strlen($request['password']) > 5) {
            $pass = bcrypt($request['password']);
        } else {
            $pass = $dm->password;
        }

        $dm->vehicle_id = $request->vehicle_id ??  $dm->vehicle_id ?? null;

        $dm->f_name = $request->f_name;
        $dm->l_name = $request->l_name;
        $dm->email = $request->email;
        $dm->image = $imageName;
        $dm->password = $pass;
        $dm->updated_at = now();
        $dm->save();

        if($dm->userinfo) {
            $userinfo = $dm->userinfo;
            $userinfo->f_name = $request->f_name;
            $userinfo->l_name = $request->l_name;
            $userinfo->email = $request->email;
            $userinfo->image = $imageName;
            $userinfo->save();
        }

        return response()->json(['message' => translate('successfully updated!')], 200);
    }

    public function activeStatus(Request $request)
    {
        $dm = DeliveryMan::with(['rating'])->where(['auth_token' => $request['token']])->first();
        $dm->active = $dm->active?0:1;
        $dm->save();
        return response()->json(['message' => translate('messages.active_status_updated')], 200);
    }

    public function get_current_orders(Request $request)
    {
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();
        
        // Aziz - FIX: Show BOTH assigned orders AND available orders to accept
        // Before: Only showed orders already assigned to this DM (delivery_man_id = $dm->id)
        // Now: Shows orders assigned to DM OR available orders (delivery_man_id = NULL in same zone)
        // Also supports stores with pickup_zone_id (multi-zone delivery like HyperShella)
        $orders = Order::with(['customer', 'store','parcel_category'])
        ->whereIn('order_status', ['accepted','confirmed','pending', 'processing', 'picked_up', 'handover'])
        ->where(function($query) use ($dm) {
            // Orders already assigned to this delivery man
            $query->where('delivery_man_id', $dm->id)
            // OR available orders in this DM's zone (not assigned yet)
            ->orWhere(function($q) use ($dm) {
                $q->whereNull('delivery_man_id')
                  ->where('zone_id', $dm->zone_id)
                  // Aziz (24): yo bro config-driven status filter - respects order_confirmation_model setting 🎯
                  ->where(function($statusQuery) use ($dm) {
                      // If deliveryman model: DMs can see pending orders (can confirm themselves)
                      if(config('order_confirmation_model') == 'deliveryman' && $dm->type == 'zone_wise') {
                          $statusQuery->whereIn('order_status', ['pending', 'confirmed', 'processing', 'handover']);
                      } 
                      // If store model: DMs only see vendor-confirmed orders
                      else {
                          $statusQuery->whereIn('order_status', ['confirmed', 'processing', 'handover']);
                      }
                  })
                  ->where('order_type', '!=', 'take_away')  // Take away orders don't need delivery
                  // Check if store delivers to this DM's zone (for multi-zone stores)
                  ->where(function($storeQuery) use ($dm) {
                      $storeQuery->whereHas('store', function($s) use ($dm) {
                          // Store's primary zone matches DM's zone
                          $s->where('zone_id', $dm->zone_id)
                          // OR store has pickup_zone_id that includes DM's zone
                          ->orWhereRaw('JSON_CONTAINS(pickup_zone_id, ?)', [json_encode($dm->zone_id)]);
                      })
                      // OR order has no store (parcel orders)
                      ->orWhereNull('store_id');
                  });
            });
        })
        ->orderBy('accepted')
        ->orderBy('schedule_at', 'desc')
        ->dmOrder()
        ->get();
        
        $orders= Helpers::order_data_formatting($orders, true);
        return response()->json($orders, 200);
    }

    public function get_latest_orders(Request $request)
    {
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        // aziz: Load 'details' relationship so details_count shows correctly in response (was showing 0 items) 🔧
        $orders = Order::with(['customer', 'store','parcel_category', 'details']);

        if($dm->type == 'zone_wise')
        {
            // Aziz (24) - FIX: Removed self_delivery_system filter that was blocking stores like HyperShella 🎯
            // Before: Only showed orders from stores with self_delivery_system = 0
            // Now: Shows all orders in DM's zone, matching get_current_orders logic
            // This allows zone-wise DMs to see orders from ANY store in their zone (like Store #1 هايبر شلة)
            $orders = $orders->where('zone_id', $dm->zone_id)
            ->where(function($query) use ($dm){
                $query->whereNull('store_id')
                    // Show orders from stores in this DM's zone (supports multi-zone delivery)
                    ->orWhere(function($query) use ($dm){
                        $query->whereHas('store', function($s) use ($dm) {
                            // Store's primary zone matches DM's zone
                            $s->where('zone_id', $dm->zone_id)
                            // OR store has pickup_zone_id that includes DM's zone
                            ->orWhereRaw('JSON_CONTAINS(pickup_zone_id, ?)', [json_encode($dm->zone_id)]);
                        });
                    });
            });
        }
        else
        {
            $orders = $orders->where('store_id', $dm->store_id);
        }

        // aziz: For modules 6/7/8/9, always show pending orders (DM replaces vendor, no vendor confirmation needed) 🚫
        $modules_dm_replaces_vendor = [6, 7, 8, 9];
        
        if(config('order_confirmation_model') == 'deliveryman' && $dm->type == 'zone_wise')
        {
            $orders = $orders->whereIn('order_status', ['pending', 'confirmed','processing','handover']);
        }
        else
        {
            $orders = $orders->where(function ($query) use ($modules_dm_replaces_vendor) {
                // Standard flow: show confirmed/processing/handover orders
                $query->whereIn('order_status', ['confirmed', 'processing', 'handover'])
                    // Parcel orders
                    ->orWhere(function ($subQuery) {
                        $subQuery->where('order_type', 'parcel')->whereIn('order_status', ['confirmed', 'processing', 'handover']);
                    })
                    // aziz: Modules 6/7/8/9 - show pending orders (no vendor confirmation needed) 📱
                    ->orWhere(function ($subQuery) use ($modules_dm_replaces_vendor) {
                        $subQuery->where('order_status', 'pending')
                                ->whereIn('module_id', $modules_dm_replaces_vendor);
                    });
            });
        }
        // if(isset($dm->vehicle_id )){
        //     $orders = $orders->where('dm_vehicle_id',$dm->vehicle_id);
        // }
        // Aziz (24) - Removed OrderScheduledIn(30) filter that blocks orders with NULL schedule_at 🎯
        // This was preventing immediate orders from appearing (orders with schedule_at = NULL)
        $orders = $orders->dmOrder()
        ->Notpos()
        ->NotDigitalOrder()
        ->whereNull('delivery_man_id')
        ->where('order_type', '!=', 'take_away')  // Take away orders don't need delivery
        ->orderBy('schedule_at', 'desc')
        ->get();
        $orders= Helpers::order_data_formatting($orders, true);
        foreach ($orders as &$order) {
            $order['websocket_channel'] = $dm->type === 'zone_wise'
                ? 'zone.' . $dm->zone_id
                : 'store.' . $dm->store_id;
        }
        return response()->json($orders, 200);
    }

    public function accept_order(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        
        // Aziz 24yo - CRITICAL FIX: Use database transaction with locking to prevent race conditions
        // Before this fix, multiple DMs could accept the same order simultaneously causing data corruption
        DB::beginTransaction();
        try {
            // Get delivery man and lock the row to prevent concurrent modifications
            $dm = DeliveryMan::where(['auth_token' => $request['token']])->lockForUpdate()->first();
            
            if (!$dm) {
                DB::rollBack();
                return response()->json([
                    'errors' => [
                        ['code' => 'auth', 'message' => translate('messages.unauthenticated')]
                    ]
                ], 401);
            }
            
            // Aziz 24yo - SECURITY FIX: Verify DM is active AND approved
            // Denied or pending DMs should NOT be able to accept orders bro
            if ($dm->active != 1) {
                DB::rollBack();
                return response()->json([
                    'errors' => [
                        ['code' => 'active_status', 'message' => translate('messages.You_can_not_accept_order_on_offline')]
                    ]
                ], 403);
            }
            
            if ($dm->application_status != 'approved') {
                DB::rollBack();
                return response()->json([
                    'errors' => [
                        ['code' => 'application_status', 'message' => translate('messages.Your_account_is_not_approved_yet.')]
                    ]
                ], 403);
            }
            
            if ($dm->status != 1) {
                DB::rollBack();
                return response()->json([
                    'errors' => [
                        ['code' => 'account_status', 'message' => translate('messages.your_account_has_been_suspended')]
                    ]
                ], 403);
            }
            
            // Check current orders limit
            if ($dm->current_orders >= config('dm_maximum_orders')) {
                DB::rollBack();
                return response()->json([
                    'errors' => [
                        ['code' => 'dm_maximum_order_exceed', 'message' => translate('messages.dm_maximum_order_exceed_warning')]
                    ]
                ], 405);
            }
            
            // Aziz 24yo - CRITICAL ACCESS CONTROL FIX: Lock order and verify zone!
            // This was the BIGGEST security hole - DMs could accept orders from ANY zone
            // Now we verify: 1) Order is in DM's zone, 2) Store serves DM's zone, 3) No race conditions
            $order = Order::where('id', $request['order_id'])
                ->whereNull('delivery_man_id')
                ->lockForUpdate()  // Prevent race condition - multiple DMs trying to accept same order
                ->dmOrder()
                ->first();
            
            if (!$order) {
                DB::rollBack();
                return response()->json([
                    'errors' => [
                        ['code' => 'order', 'message' => translate('messages.can_not_accept')]
                    ]
                ], 404);
            }
            
            // Aziz 24yo - ZONE VERIFICATION: This is the main security fix
            // Zone-wise DMs can ONLY accept orders from their assigned zone
            if ($dm->type == 'zone_wise') {
                // Verify order is in DM's zone
                if ($order->zone_id != $dm->zone_id) {
                    DB::rollBack();
                    \Log::warning('Zone access violation detected', [
                        'dm_id' => $dm->id,
                        'dm_zone' => $dm->zone_id,
                        'order_id' => $order->id,
                        'order_zone' => $order->zone_id,
                        'ip' => $request->ip(),
                        'timestamp' => now()
                    ]);
                    return response()->json([
                        'errors' => [
                            ['code' => 'zone_mismatch', 'message' => translate('messages.order_not_in_your_zone')]
                        ]
                    ], 403);
                }
                
                // Aziz 24yo - Additional check: Verify store actually serves this zone
                // Some stores might be multi-zone or have pickup_zone_id array
                if ($order->store_id && $order->store) {
                    $storeServesZone = false;
                    
                    // Check if store's primary zone matches
                    if ($order->store->zone_id == $dm->zone_id) {
                        $storeServesZone = true;
                    }
                    // Check if store has pickup_zone_id that includes DM's zone (for multi-zone stores like HyperShella)
                    elseif ($order->store->pickup_zone_id) {
                        $pickupZones = is_array($order->store->pickup_zone_id) 
                            ? $order->store->pickup_zone_id 
                            : json_decode($order->store->pickup_zone_id, true);
                        if (is_array($pickupZones) && in_array($dm->zone_id, $pickupZones)) {
                            $storeServesZone = true;
                        }
                    }
                    
                    if (!$storeServesZone) {
                        DB::rollBack();
                        \Log::warning('Store zone mismatch detected', [
                            'dm_id' => $dm->id,
                            'dm_zone' => $dm->zone_id,
                            'order_id' => $order->id,
                            'store_id' => $order->store_id,
                            'store_zone' => $order->store->zone_id,
                            'timestamp' => now()
                        ]);
                        return response()->json([
                            'errors' => [
                                ['code' => 'store_zone_mismatch', 'message' => translate('messages.store_not_in_your_zone')]
                            ]
                        ], 403);
                    }
                }
            }
            // Store-wise DMs can only accept orders from their assigned store
            elseif ($dm->type == 'restaurant_wise') {
                if ($order->store_id != $dm->store_id) {
                    DB::rollBack();
                    \Log::warning('Store access violation detected', [
                        'dm_id' => $dm->id,
                        'dm_store' => $dm->store_id,
                        'order_id' => $order->id,
                        'order_store' => $order->store_id,
                        'timestamp' => now()
                    ]);
                    return response()->json([
                        'errors' => [
                            ['code' => 'store_mismatch', 'message' => translate('messages.order_not_from_your_store')]
                        ]
                    ], 403);
                }
            }
            
            // Aziz 24yo - Check take_away orders can't be assigned to DM (customer picking up themselves)
            if ($order->order_type == 'take_away') {
                DB::rollBack();
                return response()->json([
                    'errors' => [
                        ['code' => 'invalid_order_type', 'message' => translate('messages.take_away_orders_no_delivery')]
                    ]
                ], 403);
            }
            
            // Cash in hand verification
            $payments = $order->payments()->where('payment_method', 'cash_on_delivery')->exists();
            $cash_in_hand = $dm?->wallet?->collected_cash ?? 0;
            $dm_max_cash = BusinessSetting::where('key', 'dm_max_cash_in_hand')->first() ?? 500;
            $value = $dm_max_cash?->value ?? 0;
            
            if (($order->payment_method == "cash_on_delivery" || $payments) && (($cash_in_hand + $order->order_amount) >= $value)) {
                DB::rollBack();
                return response()->json([
                    'errors' => [
                        ['code' => 'dm_maximum_hand_in_cash', 'message' => \App\CentralLogics\Helpers::format_currency($value) . " " . translate('max_cash_in_hand_exceeds')]
                    ]
                ], 405);
            }
            
            // aziz: For modules 6, 7, 8, 9 - DM replaces vendor role, so accept = confirm (no vendor in middle) 🔄
            $modules_dm_replaces_vendor = [6, 7, 8, 9];
            $is_dm_replacing_vendor = in_array($order->module_id, $modules_dm_replaces_vendor);
            
            // Update order status based on order type
            if ($order->order_type == 'parcel' && $order->order_status == 'confirmed') {
                $order->order_status = 'handover';
                $order->handover = now();
                $order->processing = now();
            } else {
                // For modules 6/7/8/9: DM accepting = vendor confirming (set to 'confirmed', not 'accepted')
                if ($is_dm_replacing_vendor && in_array($order->order_status, ['pending', 'confirmed'])) {
                    $order->order_status = 'confirmed';
                    $order->confirmed = now(); // Set confirmed timestamp (replaces vendor confirmation step)
                } else {
                    $order->order_status = in_array($order->order_status, ['pending', 'confirmed']) ? 'accepted' : $order->order_status;
                }
            }
            
            // Assign order to delivery man
            $order->delivery_man_id = $dm->id;
            $order->accepted = now();
            $order->save();
            
            // Increment DM's current orders count
            $dm->current_orders = $dm->current_orders + 1;
            $dm->save();
            
            // Commit transaction - everything succeeded
            DB::commit();
            
            // Aziz 24yo - These operations are non-critical and happen AFTER commit
            // If they fail, the order is still accepted (we don't want to rollback for notification failures)
            try {
                $tga = new TgaOrderController();
                $tga->assignOrderJob($order->id, $order->tga_reference, $dm->identity_number);
                $dm->increment('assigned_order_count');
            } catch (\Exception $e) {
                \Log::error('TGA assignment failed but order accepted', [
                    'order_id' => $order->id,
                    'dm_id' => $dm->id,
                    'error' => $e->getMessage()
                ]);
            }
            
            // Send notifications to customer
            try {
                $fcm_token = $order->is_guest == 0 ? $order?->customer?->cm_firebase_token : $order?->guest?->fcm_token;
                // aziz: For modules 6/7/8/9, DM accepting = order confirmed, so send "confirmed" message instead of "accepted" 📱
                $notification_status = $is_dm_replacing_vendor ? 'confirmed' : 'accepted';
                $value = Helpers::order_status_update_message($notification_status, $order->module->module_type);
                $value = Helpers::text_variable_data_format(
                    value: $value,
                    store_name: $order->store?->name,
                    order_id: $order->id,
                    user_name: "{$order?->customer?->f_name} {$order?->customer?->l_name}",
                    delivery_man_name: "{$order->delivery_man?->f_name} {$order->delivery_man?->l_name}"
                );
                
                if ($value && $fcm_token && Helpers::getNotificationStatusData('customer', 'customer_order_notification', 'push_notification_status')) {
                    $data = [
                        'title' => translate('Order_Notification'),
                        'description' => $value,
                        'order_id' => $order['id'],
                        'image' => '',
                        'type' => 'order_status'
                    ];
                    Helpers::send_push_notif_to_device($fcm_token, $data);
                }
            } catch (\Exception $e) {
                \Log::error('Customer notification failed', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage()
                ]);
            }
            
            // Send websocket notification
            try {
                $this->sendOrderNotfication($order);
            } catch (\Exception $e) {
                \Log::error('WebSocket notification failed', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage()
                ]);
            }
            
            // Aziz 24yo - Log successful order acceptance for audit trail
            \Log::info('Order accepted by delivery man', [
                'dm_id' => $dm->id,
                'dm_zone' => $dm->zone_id,
                'order_id' => $order->id,
                'order_zone' => $order->zone_id,
                'order_amount' => $order->order_amount,
                'ip' => $request->ip(),
                'timestamp' => now()
            ]);
            
            return response()->json(['message' => 'Order accepted successfully'], 200);
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Order acceptance failed', [
                'order_id' => $request['order_id'],
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'errors' => [
                    ['code' => 'error', 'message' => translate('messages.failed_to_accept_order')]
                ]
            ], 500);
        }
    }

    public function record_location_data(Request $request)
    {
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();
        DeliveryHistory::updateOrCreate(['delivery_man_id' => $dm['id']], [
            'longitude' => $request['longitude'],
            'latitude' => $request['latitude'],
            'time' => now(),
            'location' => $request['location'],
            'created_at' => now(),
            'updated_at' => now()
            ]);

        return response()->json(['message' => translate('location recorded')], 200);
    }

    public function get_order_history(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        $history = DeliveryHistory::where(['order_id' => $request['order_id'], 'delivery_man_id' => $dm['id']])->get();
        return response()->json($history, 200);
    }

    public function send_order_otp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();
        $order = Order::where(['id' => $request['order_id'], 'delivery_man_id' => $dm['id']]);
        if(config('order_confirmation_model') == 'deliveryman' && $dm->type == 'zone_wise')
        {
            $order = $order->whereIn('order_status', ['pending', 'confirmed','processing','handover','picked_up']);
        }
        else
        {
            $order = $order->where(function($query){
                $query->whereIn('order_status', ['confirmed','processing','handover','picked_up'])->orWhere('order_type','parcel');
            });
        }
        $order = $order->dmOrder()->first();
        if(!$order)
        {
            return response()->json([
                'errors' => [
                    ['code' => 'order', 'message' => translate('messages.not_found')]
                ]
            ], 404);
        }
        $value = translate('your_order_is_ready_to_be_delivered,_plesae_share_your_otp_with_delivery_man.').' '.translate('otp:').$order->otp.', '.translate('order_id:').$order->id;
        try {

            $fcm_token= $order->is_guest == 0 ? $order?->customer?->cm_firebase_token : $order?->guest?->fcm_token;
            if ($value && $fcm_token && Helpers::getNotificationStatusData('customer','customer_delivery_verification' ,'push_notification_status')) {
                $data = [
                    'title' => translate('messages.order_ready_to_be_delivered'),
                    'description' => $value,
                    'order_id' => $order->id,
                    'image' => '',
                    'type' => 'otp',
                ];

                Helpers::send_push_notif_to_device($fcm_token , $data);
                DB::table('user_notifications')->insert([
                    'data' => json_encode($data),
                    'user_id' => $order->user_id,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        } catch (\Exception $e) {
            info($e->getMessage());
            return response()->json(['message' => translate('messages.push_notification_faild')], 403);
        }
        return response()->json([], 200);
    }

    public function update_order_status(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required',
            'status' => 'required|in:confirmed,canceled,picked_up,delivered,handover',
            'reason' =>'required_if:status,canceled',
            'order_proof' =>'array|max:5',
        ]);

        $validator->sometimes('otp', 'required', function ($request) {
            return (Config::get('order_delivery_verification')==1 && $request['status']=='delivered');
        });

        // Aziz 24yo - CRITICAL FIX: Changed 'store_otp' to 'otp_store' to match the field name used in comparison (line 720)
        // This was causing pickup to fail because validation expected 'store_otp' but comparison checked 'otp_store'
        // aziz: Skip store OTP requirement for modules 6, 7, 8, 9 (Food, Grocery, Pharmacy, etc.) - no vendor intervention 🚫
        $validator->sometimes('otp_store', 'required', function ($request) {
            if ($request['status'] != 'picked_up') {
                return false;
            }
            // Get order to check module_id (don't require delivery_man_id in validator)
            $order = Order::where('id', $request['order_id'])->first();
            if (!$order) {
                return true; // Require OTP if order not found (safety check)
            }
            // Skip store OTP for modules 6, 7, 8, 9 (no vendor, no store OTP needed)
            $modules_without_store_otp = [6, 7, 8, 9];
            return !in_array($order->module_id, $modules_without_store_otp);
        });

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        $order = Order::where(['id' => $request['order_id'], 'delivery_man_id' => $dm['id']])->dmOrder()->first();

        if(!$order ||
        // (!$order->store && $order->order_type !='parcel')
        $order->delivery_man_id != $dm->id
        ){
            return response()->json([
                'errors' => [
                    ['code' => 'not_found', 'message' => translate('messages.you_can_not_change_the_status_of_this_order')]
                ]
            ], 403);
        }

        // aziz: Allow modules 6/7/8/9 to keep status as 'confirmed' when uploading order_proof photos 📸
        // For these modules, order is already confirmed (DM accepted = confirmed), they're just uploading photos
        $modules_dm_replaces_vendor = [6, 7, 8, 9];
        $is_dm_uploading_proof = in_array($order->module_id, $modules_dm_replaces_vendor) 
                                  && $request['status'] == 'confirmed' 
                                  && !empty($request->file('order_proof'));
        
        if($request['status'] =="confirmed" && config('order_confirmation_model') == 'store' && !$is_dm_uploading_proof)
        {
            return response()->json([
                'errors' => [
                    ['code' => 'order-confirmation-model', 'message' => translate('messages.order_confirmation_warning')]
                ]
            ], 403);
        }

        if($request['status'] == 'canceled' && !config('canceled_by_deliveryman'))
        {
            return response()->json([
                'errors' => [
                    ['code' => 'status', 'message' => translate('messages.you_can_not_cancel_a_order')]
                ]
            ], 403);
        }

        if($order->confirmed && $request['status'] == 'canceled')
        {
            return response()->json([
                'errors' => [
                    ['code' => 'delivery-man', 'message' => translate('messages.order_can_not_cancle_after_confirm')]
                ]
            ], 403);
        }

        // aziz: Skip store OTP verification for modules 6, 7, 8, 9 (Food, Grocery, Pharmacy, etc.) 🚫
        // These modules don't have vendor apps, so no store OTP needed
        $modules_without_store_otp = [6, 7, 8, 9];
        if($request['status']=='picked_up' && !in_array($order->module_id, $modules_without_store_otp) && $order->otp_store != $request['otp_store'])
        {
            return response()->json([
                'errors' => [
                    ['code' => 'store_otp', 'message' => translate('Not matched')]
                ]
            ], 406);
        }

        if(Config::get('order_delivery_verification')==1 &&  $request['status']=='delivered' && $order->otp != $request['otp'])
        {
            return response()->json([
                'errors' => [
                    ['code' => 'otp', 'message' => translate('Otp Not matched')]
                ]
            ], 406);
        }
        if ($request->status == 'delivered')
        {
            if($order->transaction == null)
            {
                $unpaid_payment = OrderPayment::where('payment_status','unpaid')->where('order_id',$order->id)->first();
                $pay_method = 'digital_payment';
                if($unpaid_payment && $unpaid_payment->payment_method == 'cash_on_delivery'){
                    $pay_method = 'cash_on_delivery';
                }
                $reveived_by = ($order->payment_method == 'cash_on_delivery' || $pay_method == 'cash_on_delivery')?($dm->type != 'zone_wise'?'store':'deliveryman'):'admin';

                if(OrderLogic::create_transaction($order,$reveived_by, null))
                {
                    $order->payment_status = 'paid';
                }
                else
                {
                    return response()->json([
                        'errors' => [
                            ['code' => 'error', 'message' => translate('messages.faield_to_create_order_transaction')]
                        ]
                    ], 406);
                }
            }
            if($order->transaction)
            {
                $order->transaction->update(['delivery_man_id'=>$dm->id]);
            }

            $order->details->each(function($item, $key){
                if($item->food)
                {
                    $item->food->increment('order_count');
                }
            });
            $order?->customer?->increment('order_count');

            $dm->current_orders = $dm->current_orders>1?$dm->current_orders-1:0;
            $dm->save();

            $dm->increment('order_count');
            if($order->store)
            {
                $order->store->increment('order_count');
            }
            if($order->parcel_category)
            {
                $order->parcel_category->increment('orders_count');
            }

            $img_names = [];
            $images = [];
            if (!empty($request->file('order_proof'))) {
                foreach ($request->order_proof as $img) {
                    $image_name = Helpers::upload('order/', 'png', $img);
                    array_push($img_names, ['img'=>$image_name, 'storage'=> Helpers::getDisk()]);
                }
                $images = $img_names;
            }
            if(count($images)>0){
                $order->order_proof = json_encode($images);
            }

            OrderLogic::update_unpaid_order_payment(order_id:$order->id, payment_method:$order->payment_method);

        }
        else if($request->status == 'canceled')
        {
            if($order->delivery_man)
            {
                $dm = $order->delivery_man;
                $dm->current_orders = $dm->current_orders>1?$dm->current_orders-1:0;
                $dm->save();
            }
            $order->cancellation_reason = $request->reason;
            $order->canceled_by = 'deliveryman';
        }
        else if($order->order_type == 'parcel' && $request->status == 'handover')
        {
            $order->confirmed = now();
            $order->processing = now();
        }

        // aziz: Allow uploading order_proof (menu/facture photos) for modules 6/7/8/9 before pickup 📸
        // These modules don't have vendor apps, so DM needs to upload proof of payment/order before picking up
        $modules_dm_replaces_vendor = [6, 7, 8, 9];
        $is_dm_replacing_vendor = in_array($order->module_id, $modules_dm_replaces_vendor);
        
        // Allow order_proof upload when status is 'confirmed' (for modules 6/7/8/9) or 'delivered' (all modules)
        if ($is_dm_replacing_vendor && $request['status'] == 'confirmed' && !empty($request->file('order_proof'))) {
            $img_names = [];
            $existing_proof = $order->order_proof ? json_decode($order->order_proof, true) : [];
            if (!is_array($existing_proof)) {
                $existing_proof = [];
            }
            foreach ($request->file('order_proof') as $img) {
                $image_name = Helpers::upload('order/', 'png', $img);
                array_push($img_names, ['img'=>$image_name, 'storage'=> Helpers::getDisk()]);
            }
            $all_images = array_merge($existing_proof, $img_names);
            // Limit to 5 images total
            if (count($all_images) > 5) {
                $all_images = array_slice($all_images, 0, 5);
            }
            $order->order_proof = json_encode($all_images);
        }

        $order->order_status = $request['status'];
        $order[$request['status']] = now();
        $order->save();
        if($order->hyperOrder){
            $order->hyperOrder->status = $order->status;
        }
        //Helpers::send_order_notification($order);
        $this->sendOrderNotfication($order);
        return response()->json(['message' =>  translate('Status updated')], 200);
    }

    public function get_order_details(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();
        $order = Order::with(['details'])->where('id',$request['order_id'])->where(function($query) use($dm){
            $query->WhereNull('delivery_man_id')
                ->orWhere('delivery_man_id', $dm['id']);
        })->Notpos()->first();
        if(!$order)
        {
            return response()->json([
                'errors' => [
                    ['code' => 'order', 'message' => translate('messages.not_found')]
                ]
            ], 404);
        }
        $details = isset($order->details)?$order->details:null;
        if ($details != null && $details->count() > 0) {
            $details[0]['vendor_id'] = $order?->store?->vendor_id;
            $details = $details = Helpers::order_details_data_formatting($details);
            $details[0]['is_guest'] = (int)$order->is_guest;
            return response()->json($details, 200);
        }
        else if ($order->order_type == 'parcel' ) {
            $order->delivery_address = $order->delivery_address?json_decode($order->delivery_address, true):[];
            return response()->json(($order), 200);
        }
        elseif($order->prescription_order == 1){
            return response()->json([], 200);
        }

        return response()->json([
            'errors' => [
                ['code' => 'order', 'message' => translate('messages.not_found')]
            ]
        ], 404);
    }

    public function get_order(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        // Aziz 24yo: bruh this needs to show orders that aren't assigned yet (NULL) or already assigned to us, otherwise how tf are we gonna see orders before accepting them lmao 🤦‍♂️
        $order = Order::with(['customer', 'store','details','parcel_category','payments'])
            ->where('id', $request['order_id'])
            ->where(function($query) use($dm){
                $query->whereNull('delivery_man_id')
                    ->orWhere('delivery_man_id', $dm['id']);
            })
            ->Notpos()
            ->first();
            
        if(!$order)
        {
            return response()->json([
                'errors' => [
                    ['code' => 'order', 'message' => translate('messages.not_found')]
                ]
            ], 404);
        }
       $response = Helpers::order_data_formatting($order);
        $response['websocket_channel'] = 'deliveryman.' . $dm->id;

        return response()->json($response, 200);
    }

    public function get_all_orders(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'limit' => 'required',
            'offset' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        $paginator = Order::with(['customer', 'store','parcel_category'])
        ->where(['delivery_man_id' => $dm['id']])
        ->whereIn('order_status', ['delivered','canceled','refund_requested','refunded','failed'])
        ->orderBy('schedule_at', 'desc')
        ->dmOrder()
        ->paginate($request['limit'], ['*'], 'page', $request['offset']);
        $orders= Helpers::order_data_formatting($paginator->items(), true);
        $data = [
            'total_size' => $paginator->total(),
            'limit' => $request['limit'],
            'offset' => $request['offset'],
            'orders' => $orders
        ];
        return response()->json($data, 200);
    }

    public function get_last_location(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $last_data = DeliveryHistory::whereHas('delivery_man.orders', function($query) use($request){
            return $query->where('id',$request->order_id);
        })->latest()->first();
        return response()->json($last_data, 200);
    }

    public function order_payment_status_update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required',
            'status' => 'required|in:paid'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        if ($order = Order::where(['delivery_man_id' => $dm['id'], 'id' => $request['order_id']])->dmOrder()->first()) {
            $order->payment_status = $request['status'];
            $order->save();
            /*Order::where(['delivery_man_id' => $dm['id'], 'id' => $request['order_id']])->update([
                'payment_status' => $request['status']
            ]);*/
            $this->sendOrderNotfication($order);
            return response()->json(['message' => translate('Payment status updated')], 200);
        }
        return response()->json([
            'errors' => [
                ['code' => 'order', 'message' => translate('not found!')]
            ]
        ], 404);
    }

    public function update_fcm_token(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fcm_token' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        DeliveryMan::where(['id' => $dm['id']])->update([
            'fcm_token' => $request['fcm_token']
        ]);

        return response()->json(['message'=> translate('successfully updated!')], 200);
    }

    public function get_notifications(Request $request){

        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        $notifications = Notification::active()->where(function($q) use($dm){
                $q->whereNull('zone_id')->orWhere('zone_id', $dm->zone_id);
            })->where('tergat', 'deliveryman')->where('created_at', '>=', \Carbon\Carbon::today()->subDays(7))->get();

        $user_notifications = UserNotification::where('delivery_man_id', $dm->id)->where('created_at', '>=', \Carbon\Carbon::today()->subDays(7))->get();

        $notifications->append('data');

        $notifications =  $notifications->merge($user_notifications);
        try {
            return response()->json($notifications, 200);
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    }

    public function remove_account(Request $request)
    {
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        if(Order::where('delivery_man_id', $dm->id)->whereIn('order_status', ['pending','accepted','confirmed','processing','handover','picked_up'])->count())
        {
            return response()->json(['errors'=>[['code'=>'on-going', 'message'=>translate('messages.Please_complete_your_ongoing_and_accepted_orders')]]],203);
        }

        if($dm->wallet && $dm->wallet->collected_cash > 0)
        {
            return response()->json(['errors'=>[['code'=>'on-going', 'message'=>translate('messages.You_have_cash_in_hand,_you_have_to_pay_the_due_to_delete_your_account.')]]],203);
        }


        Helpers::check_and_delete('delivery-man/' , $dm['image']);


        foreach (json_decode($dm['identity_image'], true) as $img) {
            Helpers::check_and_delete('delivery-man/' , $img);

        }
        if($dm->userinfo){

            $dm->userinfo->delete();
        }
        $dm->delete();
        return response()->json([]);
    }
    Public function make_payment(Request $request){
        $validator = Validator::make($request->all(), [
            'payment_gateway' => 'required',
            'amount' => 'required|numeric|min:.001',
            'callback' => 'required',
            'token' => 'required'
        ]);


        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->firstOrfail();

        $payer = new Payer(
            $dm->f_name ,
            $dm->email,
            $dm->phone,
            ''
        );

        $store_logo= BusinessSetting::where(['key' => 'logo'])->first();
        $additional_data = [
            'business_name' => BusinessSetting::where(['key'=>'business_name'])->first()?->value,
            'business_logo' => \App\CentralLogics\Helpers::get_full_url('business',$store_logo?->value,$store_logo?->storage[0]?->value ?? 'public' )
        ];
        $payment_info = new PaymentInfo(
            success_hook: 'collect_cash_success',
            failure_hook: 'collect_cash_fail',
            currency_code: Helpers::currency_code(),
            payment_method: $request->payment_gateway,
            payment_platform: 'app',
            payer_id: $dm->id,
            receiver_id: '100',
            additional_data:  $additional_data,
            payment_amount: $request->amount ,
            external_redirect_link: $request->has('callback')?$request['callback']:session('callback'),
            attribute: 'deliveryman_collect_cash_payments',
            attribute_id: $dm->id,
        );

        $receiver_info = new Receiver('Admin','example.png');
        $redirect_link = Payment::generate_link($payer, $payment_info, $receiver_info);

        $data = [
            'redirect_link' => $redirect_link,
        ];
        return response()->json($data, 200);

    }


    public function make_wallet_adjustment(Request $request){

        $dm = DeliveryMan::where(['auth_token' => $request['token']])->firstOrfail();
        $wallet = DeliveryManWallet::firstOrNew(
            ['delivery_man_id' =>$dm->id]
        );
        $wallet_earning =  round($wallet->total_earning -($wallet->total_withdrawn + $wallet->pending_withdraw) ,8);
        $adj_amount =  $wallet->collected_cash - $wallet_earning;

        if($wallet->collected_cash == 0 || $wallet_earning == 0 ){
            return response()->json(['message' => translate('messages.Already_Adjusted')], 201);
        }

        if($adj_amount > 0 ){
            $wallet->total_withdrawn =  $wallet->total_withdrawn + $wallet_earning ;
            $wallet->collected_cash =   $wallet->collected_cash - $wallet_earning ;

            $data = [
                'delivery_man_id' => $dm->id,
                'amount' => $wallet_earning,
                'ref' => "delivery_man_wallet_adjustment_partial",
                'method' => "adjustment",
                // 'approved' => 1,
                // 'type' => 'adjustment',
                'created_at' => now(),
                'updated_at' => now()
            ];

        } else{
            $data = [
                'delivery_man_id' => $dm->id,
                'amount' => $wallet->collected_cash ,
                'ref' => "delivery_man_wallet_adjustment_full",
                'method' => "adjustment",
                // 'approved' => 1,
                // 'type' => 'adjustment',
                'created_at' => now(),
                'updated_at' => now()
            ];
            $wallet->total_withdrawn =  $wallet->total_withdrawn + $wallet->collected_cash ;
            $wallet->collected_cash =   0;

        }

        $wallet->save();
        DB::table('provide_d_m_earnings')->insert($data);

        return response()->json(['message' => translate('messages.Delivery_man_wallet_adjustment_successfull')], 200);
    }
    public function wallet_payment_list(Request $request)
    {
        $limit= $request['limit'] ?? 25;
        $offset = $request['offset'] ?? 1;
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->firstOrFail();

        $key = isset($request['search']) ? explode(' ', $request['search']) : [];
        $paginator = AccountTransaction::
        when(isset($key), function ($query) use ($key) {
            return $query->where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('ref', 'like', "%{$value}%");
                }
            });
        })
            ->where('type', 'collected')
            ->where('created_by' , 'deliveryman')
            ->where('from_id',$dm->id)
            ->where('from_type', 'deliveryman')
            ->latest()

            ->paginate($limit, ['*'], 'page', $offset);

        $temp= [];

        foreach( $paginator->items() as $item)
        {
            $item['status'] = 'approved';
            $item['payment_time'] = \App\CentralLogics\Helpers::time_date_format($item->created_at);

            $temp[] = $item;
        }
        $data = [
            'total_size' => $paginator->total(),
            'limit' => $limit,
            'offset' => $offset,
            'transactions' => $temp,
        ];

        return response()->json($data, 200);
    }
    public function wallet_provided_earning_list(Request $request)
    {
        $limit= $request['limit'] ?? 25;
        $offset = $request['offset'] ?? 1;
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->firstOrFail();

        $key = isset($request['search']) ? explode(' ', $request['search']) : [];
        $paginator = ProvideDMEarning::
        when(isset($key), function ($query) use ($key) {
            return $query->where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('ref', 'like', "%{$value}%");
                }
            });
        })
            ->where('delivery_man_id',$dm->id)
            ->where('method', 'adjustment')
            ->whereIn('ref', ['delivery_man_wallet_adjustment_partial' , 'delivery_man_wallet_adjustment_full' ])
            ->latest()
            ->paginate($limit, ['*'], 'page', $offset);

        $temp= [];

        foreach( $paginator->items() as $item)
        {
            $item['amount'] = (float) $item['amount'];
            $item['status'] = 'Approved';
            $item['payment_time'] = \App\CentralLogics\Helpers::time_date_format($item->created_at);

            $temp[] = $item;
        }
        $data = [
            'total_size' => $paginator->total(),
            'limit' => $limit,
            'offset' => $offset,
            'transactions' => $temp,
        ];

        return response()->json($data, 200);
    }

    public function get_disbursement_withdrawal_methods(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'limit' => 'required',
            'offset' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        $key = explode(' ', $request['search']);
        $paginator = DisbursementWithdrawalMethod::where('delivery_man_id', $dm['id'])
            ->when( isset($key) , function($query) use($key){
                $query->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->orWhere('method_name', 'like', "%{$value}%");
                    }
                });
            }
            )
            ->latest()
            ->paginate($request['limit'], ['*'], 'page', $request['offset']);

        $datas =[];
        foreach ($paginator->items() as $k => $v) {
            $userInputs=[];
            foreach(json_decode($v->method_fields,true)as $key => $value){
                $userInput = [
                    'user_input' => $key,
                    'user_data' => $value,
                ];
                $userInputs[] = $userInput;
            }
            $v['method_fields'] = $userInputs;
            $datas[] = $v;
        }

        $data = [
            'total_size' => $paginator->total(),
            'limit' => $request['limit'],
            'offset' => $request['offset'],
            'methods' => $datas
        ];
        return response()->json($data, 200);
    }

    public function withdraw_method_list(){
        $wi=WithdrawalMethod::where('is_active',1)->get();
        return response()->json($wi,200);
    }

    public function disbursement_withdrawal_method_store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'withdraw_method_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        $method = WithdrawalMethod::find($request['withdraw_method_id']);
        $fields = array_column($method->method_fields, 'input_name');
        $values = $request->all();

        $method_data = [];
        foreach ($fields as $field) {
            if(key_exists($field, $values)) {
                $method_data[$field] = $values[$field];
            }
        }

        $data = [
            'delivery_man_id' => $dm['id'],
            'withdrawal_method_id' => $method['id'],
            'method_name' => $method['method_name'],
            'method_fields' => json_encode($method_data),
            'is_default' => 0,
            'created_at' => now(),
            'updated_at' => now()
        ];

        DB::table('disbursement_withdrawal_methods')->insert($data);

        return response()->json(['message'=>translate('successfully added!')], 200);
    }

    public function disbursement_withdrawal_method_default(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required',
            'is_default' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();
        $method = DisbursementWithdrawalMethod::find($request->id);
        $method->is_default = $request->is_default;
        $method->save();
        DisbursementWithdrawalMethod::whereNot('id', $request->id)->where('delivery_man_id',$dm['id'])->update(['is_default' => 0]);
        return response()->json(['message'=>translate('messages.method_updated_successfully')], 200);
    }

    public function disbursement_withdrawal_method_delete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $method = DisbursementWithdrawalMethod::find($request->id);
        $method->delete();
        return response()->json(['message'=>translate('messages.method_deleted_successfully')], 200);
    }

    public function disbursement_report(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'limit' => 'required',
            'offset' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $limit = $request['limit'] ?? 25;
        $offset = $request['offset'] ?? 1;

        $dm = DeliveryMan::where(['auth_token' => $request['token']])->first();

        $total_disbursements = DisbursementDetails::where('delivery_man_id', $dm['id'])->latest()->get();
        $paginator = DisbursementDetails::where('delivery_man_id', $dm['id'])->latest()->paginate($limit, ['*'], 'page', $offset);

        $paginator->each(function ($data) {
            $data->withdraw_method?->method_fields ? $data->withdraw_method->method_fields = json_decode($data->withdraw_method?->method_fields, true) : '';
        });

        $data = [
            'total_size' => $paginator->total(),
            'limit' => $limit,
            'offset' => $offset,
            'pending' => (float) $total_disbursements->where('status', 'pending')->sum('disbursement_amount'),
            'completed' => (float) $total_disbursements->where('status', 'completed')->sum('disbursement_amount'),
            'canceled' => (float) $total_disbursements->where('status', 'canceled')->sum('disbursement_amount'),
            'complete_day' => (int) BusinessSetting::where(['key' => 'dm_disbursement_waiting_time'])->first()?->value,
            'disbursements' => $paginator->items()
        ];
        return response()->json($data, 200);
    } 

    public function sendOrderNotfication($order)
    {
        try {
            \App\WebSockets\Handler\OrderSocketHandler::sendOrderUpdate($order);
        } catch (\Exception $e) {
            Log::error('WebSocket Error: ' . $e->getMessage());
        }
    }
}
