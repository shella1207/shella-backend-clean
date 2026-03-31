<?php

namespace App\Services;

use App\CentralLogics\CouponLogic;
use App\CentralLogics\CustomerLogic;
use App\Mail\CustomerRegistration;
use App\Mail\OrderVerificationMail;
use App\Mail\PlaceOrder;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\DMVehicle;
use App\Models\Item;
use App\Models\ItemCampaign;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\ParcelCategory;
use App\Models\Store;
use App\Models\User;
use App\Models\Zone;
use App\CentralLogics\Helpers;
use App\CentralLogics\OrderLogic;
use App\CentralLogics\ProductLogic;
use Carbon\Carbon;
use MatanYadaev\EloquentSpatial\Objects\Point;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use App\Models\BusinessSetting;

class OrderService
{
    public function placeOrder(Request $request)
    {
        $round_up_to_digit = config('round_up_to_digit');

        // Step 1: Validate input
        $validator = $this->validateRequest($request);
        if ($validator->fails()) {
            return ['errors' => Helpers::error_processor($validator), 'status' => 403];
        }

        // Step 2: Handle new user creation
        if ($request->create_new_user) {
            $userResponse = $this->createNewUser($request);
            if (isset($userResponse['errors'])) {
                return $userResponse;
            }
            $request->is_guest = 0;
            $request->user = $userResponse['user'];
        }

        // Step 3: Validate guest checkout
        if ($request->is_guest && !Helpers::get_mail_status('guest_checkout_status')) {
            return [
                'errors' => [['code' => 'is_guest', 'message' => translate('messages.Guest_order_is_not_active')]],
                'status' => 403
            ];
        }

        // Step 4: Validate order type and payment method
        $settingsValidation = $this->validateSettings($request);
        if (isset($settingsValidation['errors'])) {
            return $settingsValidation;
        }

        // Step 5: Calculate delivery vehicle and extra charges
        $deliveryData = $this->calculateDeliveryVehicle($request->distance);
        $extra_charges = $deliveryData['extra_charges'];
        $vehicle_id = $deliveryData['vehicle_id'];

        // Step 6: Validate zone and store
        $schedule_at = $request->schedule_at ? Carbon::parse($request->schedule_at) : now();
        $zoneData = $this->validateZoneAndStore($request, $schedule_at);
        if (isset($zoneData['errors'])) {
            return $zoneData;
        }
        $zone = $zoneData['zone'];
        $store = $zoneData['store'];
        $increased = $zoneData['increased'];

        // Step 7: Validate non-parcel order specifics
        if ($request->order_type !== 'parcel') {
            $nonParcelValidation = $this->validateNonParcelOrder($request, $schedule_at, $store);
            if (isset($nonParcelValidation['errors'])) {
                return $nonParcelValidation;
            }
        }

        // Step 8: Handle coupon
        $couponData = $this->handleCoupon($request, $store);
        if (isset($couponData['errors'])) {
            return $couponData;
        }
        $coupon = $couponData['coupon'];
        $coupon_created_by = $couponData['coupon_created_by'];
        $delivery_charge = $couponData['delivery_charge'];
        $free_delivery_by = $couponData['free_delivery_by'];

        // Step 9: Calculate delivery charges
        if ($request->order_type !== 'parcel') {
            $deliveryChargeData = $this->calculateNonParcelDeliveryCharges($request, $store, $zone, $delivery_charge, $extra_charges, $increased);
            $delivery_charge = $deliveryChargeData['delivery_charge'];
            $original_delivery_charge = $deliveryChargeData['original_delivery_charge'];
        } else {
            $original_delivery_charge = $this->calculateParcelDeliveryCharges($request, $extra_charges);
            $delivery_charge = $original_delivery_charge;
        }

        // Step 10: Adjust delivery charges for increased fee
        if ($increased > 0) {
            if ($delivery_charge > 0) {
                $delivery_charge += ($delivery_charge * $increased) / 100;
            }
            if ($original_delivery_charge > 0) {
                $original_delivery_charge += ($original_delivery_charge * $increased) / 100;
            }
        }

        // Step 11: Prepare address
        $address = $this->prepareAddress($request);

        // Step 12-15: Process order
        return $this->processOrderDetails($request, $address, $coupon, $coupon_created_by, $delivery_charge, $original_delivery_charge, $schedule_at, $store, $zone, $vehicle_id, $free_delivery_by, $round_up_to_digit);
    }

    protected function validateRequest(Request $request)
    {
        // Build validation rules dynamically based on user authentication
        $validationRules = [
            'order_amount' => 'required',
            'payment_method' => 'required|in:cash_on_delivery,digital_payment,wallet,offline_payment',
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
            'guest_id' => $request->user() ? 'nullable' : 'required',
            'contact_person_name' => $request->user() ? 'nullable' : 'required',
            'contact_person_number' => $request->user() ? 'nullable' : 'required',
            'password' => $request->create_new_user ? ['required', Password::min(8)] : 'nullable',
        ];
        
        // Only add contact_person_email validation if user is not authenticated
        if (!$request->user()) {
            $validationRules['contact_person_email'] = 'required';
        }
        
        return Validator::make($request->all(), $validationRules);
    }

    protected function createNewUser(Request $request)
    {
        if (!$request->password) {
            return [
                'errors' => [['code' => 'password', 'message' => translate('messages.password_is_required')]],
                'status' => 403
            ];
        }

        // Combine phone and email check into a single query
        if (User::where('phone', $request->contact_person_number)->orWhere('email', $request->contact_person_email)->exists()) {
            $error = User::where('phone', $request->contact_person_number)->exists()
                ? ['code' => 'phone_person_email', 'message' => translate('messages.phone_already_taken')]
                : ['code' => 'contact_person_email', 'message' => translate('messages.email_already_taken')];
            return [
                'errors' => [$error],
                'status' => 403
            ];
        }

        $user = new User();
        $user->f_name = $request->contact_person_name;
        $user->email = $request->contact_person_email;
        $user->phone = $request->contact_person_number;
        $user->password = bcrypt($request->password);
        $user->ref_code = Helpers::generate_referer_code($user);
        $user->login_medium = 'manual';
        $user->save();

        if (config('mail.status') && $request->contact_person_email && Helpers::get_mail_status('registration_mail_status_user') == '1' && Helpers::getNotificationStatusData('customer', 'customer_registration', 'mail_status')) {
            Mail::to($request->contact_person_email)->queue(new CustomerRegistration($request->contact_person_name));
        }

        if ($request->guest_id && isset($user->id)) {
            $userStoreIds = Cart::where('user_id', $request->guest_id)
                ->join('items', 'carts.item_id', '=', 'items.id')
                ->pluck('items.store_id')
                ->toArray();

            Cart::where('user_id', $user->id)
                ->whereHas('item', function ($query) use ($userStoreIds) {
                    $query->whereNotIn('store_id', $userStoreIds);
                })
                ->delete();

            Cart::where('user_id', $request->guest_id)->update(['user_id' => $user->id, 'is_guest' => 0]);
        }

        return ['user' => $user];
    }

    protected function validateSettings(Request $request)
    {
        if ($request['order_type'] == 'delivery' && !Helpers::get_business_settings('home_delivery_status')) {
            return [
                'errors' => [['code' => 'order_type', 'message' => translate('messages.home_delivery_is_not_active')]],
                'status' => 403
            ];
        }

        if ($request['order_type'] == 'take_away' && !Helpers::get_business_settings('takeaway_status')) {
            return [
                'errors' => [['code' => 'order_type', 'message' => translate('messages.take_away_is_not_active')]],
                'status' => 403
            ];
        }

        if ($request->partial_payment && !Helpers::get_business_settings('partial_payment_status')) {
            return [
                'errors' => [['code' => 'order_method', 'message' => translate('messages.partial_payment_is_not_active')]],
                'status' => 403
            ];
        }

        if ($request->payment_method == 'offline_payment' && Helpers::get_mail_status('offline_payment_status') == 0) {
            return [
                'errors' => [['code' => 'offline_payment_status', 'message' => translate('messages.offline_payment_for_the_order_not_available_at_this_time')]],
                'status' => 403
            ];
        }

        $digital_payment = Helpers::get_business_settings('digital_payment');
        if ($digital_payment['status'] == 0 && $request->payment_method == 'digital_payment') {
            return [
                'errors' => [['code' => 'digital_payment', 'message' => translate('messages.digital_payment_for_the_order_not_available_at_this_time')]],
                'status' => 403
            ];
        }

        return [];
    }

    protected function calculateDeliveryVehicle($distance)
    {
        $data = DMVehicle::active()->where(function ($query) use ($distance) {
            $query->where('starting_coverage_area', '<=', $distance)->where('maximum_coverage_area', '>=', $distance)
                ->orWhere('starting_coverage_area', '>=', $distance);
        })
            ->orderBy('starting_coverage_area')->first();

        return [
            'extra_charges' => (float) ($data ? $data->extra_charges : 0),
            'vehicle_id' => ($data ? $data->id : null)
        ];
    }

    protected function validateZoneAndStore(Request $request, $schedule_at)
    {
        $zone = null;
        $store = null;
        $increased = 0;

        if ($request->latitude && $request->longitude) {
            $point = new Point($request->latitude, $request->longitude);
            if ($request->order_type == 'parcel') {
                $zone_ids = $request->header('zoneId') ? json_decode($request->header('zoneId'), true) : [];
                $zone = Zone::whereIn('id', $zone_ids)->whereContains('coordinates', new Point($request->latitude, $request->longitude, POINT_SRID))->whereHas('modules', function ($q) {
                    $q->where('module_type', 'parcel');
                })->first();
            } else {
                $store = Store::with(['discount', 'store_sub'])->selectRaw('*, IF(((select count(*) from `store_schedule` where `stores`.`id` = `store_schedule`.`store_id` and `store_schedule`.`day` = ' . $schedule_at->format('w') . ' and `store_schedule`.`opening_time` < "' . $schedule_at->format('H:i:s') . '" and `store_schedule`.`closing_time` >"' . $schedule_at->format('H:i:s') . '") > 0), true, false) as open')->where('id', $request->store_id)->first();

                if (!$store) {
                    return [
                        'errors' => [['code' => 'order_time', 'message' => translate('messages.store_not_found')]],
                        'status' => 404
                    ];
                }

                // aziz: If store is part of a chain, find nearest location based on delivery address 🔥
                // This ensures orders go to the closest store even if customer selected a different location
                if ($request->latitude && $request->longitude) {
                    $chainStores = Store::where('name', $store->name)
                        ->where('vendor_id', $store->vendor_id)
                        ->where('module_id', $store->module_id)
                        ->selectRaw('*, ST_Distance_Sphere(
                            point(longitude, latitude),
                            point(?, ?)
                        ) as distance', [$request->longitude, $request->latitude])
                        ->orderBy('distance')
                        ->get();

                    if ($chainStores->count() > 1) {
                        // Multiple locations exist - use the closest one
                        $nearestStore = $chainStores->first();
                        $store = Store::with(['discount', 'store_sub'])
                            ->selectRaw('*, IF(((select count(*) from `store_schedule` where `stores`.`id` = `store_schedule`.`store_id` and `store_schedule`.`day` = ' . $schedule_at->format('w') . ' and `store_schedule`.`opening_time` < "' . $schedule_at->format('H:i:s') . '" and `store_schedule`.`closing_time` >"' . $schedule_at->format('H:i:s') . '") > 0), true, false) as open')
                            ->where('id', $nearestStore->id)
                            ->first();
                    }
                }

                $zone_id = $store ? [$store->zone_id] : json_decode($request->header('zoneId'), true);
                $zone = Zone::where('id', $zone_id)->whereContains('coordinates', new Point($request->latitude, $request->longitude, POINT_SRID))->first();
            }
        }

        if (!$zone) {
            return [
                'errors' => [['code' => 'coordinates', 'message' => translate('messages.out_of_coverage')]],
                'status' => 403
            ];
        }

        if ($zone->increased_delivery_fee_status == 1) {
            $increased = $zone->increased_delivery_fee ?? 0;
        }

        return ['zone' => $zone, 'store' => $store, 'increased' => $increased];
    }

    protected function validateNonParcelOrder(Request $request, $schedule_at, $store)
    {
        if ($request->schedule_at && $schedule_at < now()) {
            return [
                'errors' => [['code' => 'order_time', 'message' => translate('messages.you_can_not_schedule_a_order_in_past')]],
                'status' => 406
            ];
        }

        if ($request->schedule_at && !$store->schedule_order) {
            return [
                'errors' => [['code' => 'schedule_at', 'message' => translate('messages.schedule_order_not_available')]],
                'status' => 406
            ];
        }

        if ($store->open == false) {
            return [
                'errors' => [['code' => 'order_time', 'message' => translate('messages.store_is_closed_at_order_time')]],
                'status' => 406
            ];
        }

        $store_sub = $store->store_sub;
        if ($store->is_valid_subscription) {
            if ($store_sub->max_order != "unlimited" && $store_sub->max_order <= 0) {
                return [
                    'errors' => [['code' => 'order-confirmation-error', 'message' => translate('messages.Sorry_the_store_is_unable_to_take_any_order_!')]],
                    'status' => 403
                ];
            }
        } elseif ($store->store_business_model == 'unsubscribed') {
            return [
                'errors' => [['code' => 'order-confirmation-model', 'message' => translate('messages.Sorry_the_store_is_unable_to_take_any_order_!')]],
                'status' => 403
            ];
        }

        return [];
    }

    protected function handleCoupon(Request $request, $store)
    {
        $coupon = null;
        $coupon_created_by = null;
        $delivery_charge = null;
        $free_delivery_by = null;

        if ($request['coupon_code']) {
            $coupon = Coupon::active()->where(['code' => $request['coupon_code']])->first();
            if ($coupon) {
                $status = $request->is_guest ? CouponLogic::is_valid_for_guest($coupon, $request['store_id']) : CouponLogic::is_valide($coupon, $request->user->id, $request['store_id']);

                if ($status == 407) {
                    return [
                        'errors' => [['code' => 'coupon', 'message' => translate('messages.coupon_expire')]],
                        'status' => 407
                    ];
                } elseif ($status == 408) {
                    return [
                        'errors' => [['code' => 'coupon', 'message' => translate('messages.You_are_not_eligible_for_this_coupon')]],
                        'status' => 403
                    ];
                } elseif ($status == 406) {
                    return [
                        'errors' => [['code' => 'coupon', 'message' => translate('messages.coupon_usage_limit_over')]],
                        'status' => 406
                    ];
                } elseif ($status == 404) {
                    return [
                        'errors' => [['code' => 'coupon', 'message' => translate('messages.not_found')]],
                        'status' => 404
                    ];
                }

                $coupon_created_by = $coupon->created_by;
                if ($coupon->coupon_type == 'free_delivery') {
                    $delivery_charge = 0;
                    $free_delivery_by = $coupon_created_by;
                    $coupon_created_by = null;
                }
            } else {
                return [
                    'errors' => [['code' => 'coupon', 'message' => translate('messages.not_found')]],
                    'status' => 404
                ];
            }
        }

        return [
            'coupon' => $coupon,
            'coupon_created_by' => $coupon_created_by,
            'delivery_charge' => $delivery_charge,
            'free_delivery_by' => $free_delivery_by
        ];
    }

    protected function calculateNonParcelDeliveryCharges(Request $request, $store, $zone, $delivery_charge, $extra_charges, $increased)
    {
        $module_wise_delivery_charge = $store->zone->modules()->where('modules.id', $request->header('moduleId'))->first();
        $per_km_shipping_charge = $module_wise_delivery_charge ? $module_wise_delivery_charge->pivot->per_km_shipping_charge : (float)BusinessSetting::where(['key' => 'per_km_shipping_charge'])->first()->value;
        $minimum_shipping_charge = $module_wise_delivery_charge ? $module_wise_delivery_charge->pivot->minimum_shipping_charge : (float)BusinessSetting::where(['key' => 'minimum_shipping_charge'])->first()->value;
        $maximum_shipping_charge = $module_wise_delivery_charge ? $module_wise_delivery_charge->pivot->maximum_shipping_charge : 0;
        // Aziz (24): Adding tiered delivery fee support - first X km flat fee, then per km 🔥
        $first_km_fee = $module_wise_delivery_charge ? ($module_wise_delivery_charge->pivot->first_km_fee ?? 0) : (float)(BusinessSetting::where(['key' => 'first_km_fee'])->first()->value ?? 0);
        $first_km_distance = $module_wise_delivery_charge ? ($module_wise_delivery_charge->pivot->first_km_distance ?? 0) : (float)(BusinessSetting::where(['key' => 'first_km_distance'])->first()->value ?? 0);
        // Aziz (24): Debug log to see where values come from 🔍
        \Log::info("🔍 OrderService: first_km_fee={$first_km_fee}, first_km_distance={$first_km_distance}, from_module=" . ($module_wise_delivery_charge ? 'yes' : 'no'));

        if ($request['order_type'] != 'take_away' && !$store->free_delivery && !isset($delivery_charge) && $store->sub_self_delivery == 1) {
            $per_km_shipping_charge = $store->per_km_shipping_charge;
            $minimum_shipping_charge = $store->minimum_shipping_charge;
            $maximum_shipping_charge = $store->maximum_shipping_charge;
            // Aziz (24): Get tiered fee from store if self-delivery
            $first_km_fee = $store->first_km_fee ?? 0;
            $first_km_distance = $store->first_km_distance ?? 0;
            $extra_charges = 0;
            $increased = 0;
        }

        if ($store->free_delivery) {
            $per_km_shipping_charge = $store->per_km_shipping_charge;
            $minimum_shipping_charge = $store->minimum_shipping_charge;
            $maximum_shipping_charge = $store->maximum_shipping_charge;
            $first_km_fee = $store->first_km_fee ?? 0;
            $first_km_distance = $store->first_km_distance ?? 0;
            $extra_charges = 0;
            $increased = 0;
        }

        // Aziz (24): Calculate delivery charge - if distance <= first_km_distance, use flat fee, otherwise charge per km for ENTIRE distance 🔥
        if ($first_km_fee > 0 && $first_km_distance > 0) {
            // Tiered pricing: first X km = flat fee, if more than X km then charge per km for ENTIRE distance
            if ($request->distance <= $first_km_distance) {
                // Distance is within flat fee range: charge flat fee
                $original_delivery_charge = $first_km_fee;
            } else {
                // Distance exceeds flat fee range: charge per km for ENTIRE distance
                $original_delivery_charge = $request->distance * $per_km_shipping_charge;
            }
        } else {
            // Fallback to old calculation method
            $original_delivery_charge = ($request->distance * $per_km_shipping_charge > $minimum_shipping_charge) ? $request->distance * $per_km_shipping_charge : $minimum_shipping_charge;
        }

        if ($request['order_type'] == 'take_away') {
            $per_km_shipping_charge = 0;
            $minimum_shipping_charge = 0;
            $maximum_shipping_charge = 0;
            $first_km_fee = 0;
            $first_km_distance = 0;
            $extra_charges = 0;
            $original_delivery_charge = 0;
            $increased = 0;
        }

        if ($maximum_shipping_charge >= $minimum_shipping_charge && $original_delivery_charge > $maximum_shipping_charge) {
            $original_delivery_charge = $maximum_shipping_charge;
        }

        if (!isset($delivery_charge)) {
            // Aziz (24): Use same tiered calculation for delivery_charge - if distance <= first_km_distance, use flat fee, otherwise charge per km for ENTIRE distance 🔥
            if ($first_km_fee > 0 && $first_km_distance > 0) {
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
            if ($maximum_shipping_charge >= $minimum_shipping_charge && $delivery_charge > $maximum_shipping_charge) {
                $delivery_charge = $maximum_shipping_charge;
            }
        }

        $original_delivery_charge += $extra_charges;
        $delivery_charge += $extra_charges;

        return [
            'delivery_charge' => $delivery_charge,
            'original_delivery_charge' => $original_delivery_charge
        ];
    }

    protected function calculateParcelDeliveryCharges(Request $request, $extra_charges)
    {
        $parcel_category = ParcelCategory::findOrFail($request->parcel_category_id);
        $per_km_shipping_charge = ($parcel_category && isset($parcel_category->parcel_minimum_shipping_charge)) ? $parcel_category->parcel_per_km_shipping_charge : (float)BusinessSetting::where(['key' => 'parcel_per_km_shipping_charge'])->first()->value;
        $minimum_shipping_charge = ($parcel_category && isset($parcel_category->parcel_minimum_shipping_charge)) ? $parcel_category->parcel_minimum_shipping_charge : (float)BusinessSetting::where(['key' => 'parcel_minimum_shipping_charge'])->first()->value;

        return (($request->distance * $per_km_shipping_charge) > $minimum_shipping_charge) ? ($request->distance * $per_km_shipping_charge) + $extra_charges : ($minimum_shipping_charge + $extra_charges);
    }

    protected function prepareAddress(Request $request)
    {
        return [
            'contact_person_name' => $request->contact_person_name ?: ($request->user ? $request->user->f_name . ' ' . $request->user->l_name : ''),
            'contact_person_number' => $request->contact_person_number ?: ($request->user ? $request->user->phone : ''),
            'contact_person_email' => $request->contact_person_email ?: ($request->user ? $request->user->email : ''),
            'address_type' => $request->address_type ?: 'Delivery',
            'address' => $request->address ?? '',
            'floor' => $request->floor ?? '',
            'road' => $request->road ?? '',
            'house' => $request->house ?? '',
            'longitude' => (string)$request->longitude,
            'latitude' => (string)$request->latitude,
        ];
    }

    protected function processOrderDetails(Request $request, $address, $coupon, $coupon_created_by, $delivery_charge, $original_delivery_charge, $schedule_at, $store, $zone, $vehicle_id, $free_delivery_by, $round_up_to_digit)
    {
        $order = new Order();
        $order->id = 100000 + Order::count() + 1;
        if (Order::find($order->id)) {
            $order->id = Order::orderBy('id', 'desc')->first()->id + 1;
        }

        $order_status = 'pending';
        if (($request->partial_payment && $request->payment_method != 'offline_payment') || $request->payment_method == 'wallet') {
            $order_status = 'confirmed';
        }

        $order->user_id = $request->user ? $request->user->id : $request['guest_id'];
        $order->order_amount = $request['order_amount'];
        // Aziz (24): Yo bro don't mark wallet orders as 'paid' until we actually debit the wallet! 💸
        // Start as 'unpaid' and change to 'paid' only after successful wallet transaction
        $order->payment_status = ($request->partial_payment ? 'partially_paid' : 'unpaid');
        $order->order_status = $order_status;
        $order->coupon_code = $request['coupon_code'];
        $order->payment_method = $request->partial_payment ? 'partial_payment' : $request->payment_method;
        $order->transaction_reference = null;
        $order->order_note = $request['order_note'];
        $order->unavailable_item_note = $request['unavailable_item_note'];
        $order->delivery_instruction = $request['delivery_instruction'];
        $order->order_type = $request['order_type'];
        $order->store_id = $request['store_id'];
        $order->delivery_charge = round($delivery_charge, $round_up_to_digit) ?? 0;
        $order->original_delivery_charge = round($original_delivery_charge, $round_up_to_digit);
        $order->delivery_address = json_encode($address);
        $order->schedule_at = $schedule_at;
        $order->scheduled = $request->schedule_at ? 1 : 0;
        $order->cutlery = $request->cutlery ? 1 : 0;
        $order->is_guest = $request->user ? 0 : 1;
        $order->otp = rand(1000, 9999);
        if($request['order_type'] == 'delivery'){
            $order->otp_store = rand(1000, 9999);
        }
        $order->zone_id = $zone ? $zone->id : end(json_decode($request->header('zoneId'), true));
        $order->module_id = $request->header('moduleId');
        $order->parcel_category_id = $request->parcel_category_id;
        $order->receiver_details = json_decode($request->receiver_details);
        $order->dm_vehicle_id = $vehicle_id;
        $order->pending = now();
        $order->distance = $request->distance;
        $order->created_at = now();
        $order->updated_at = now();
        $order->charge_payer = $request->charge_payer;

        if ($order_status == 'confirmed') {
            $order->confirmed = now();
        }

        $images = $this->handleAttachments($request);
        if ($images) {
            $order->order_attachment = json_encode($images);
        }

        $dm_tips_manage_status = BusinessSetting::where('key', 'dm_tips_status')->first()->value;
        $order->dm_tips = $dm_tips_manage_status == 1 ? ($request->dm_tips ?? 0) : 0;

        $additional_charge_status = BusinessSetting::where('key', 'additional_charge_status')->first()->value;
        $additional_charge = BusinessSetting::where('key', 'additional_charge')->first()->value;
        $order->additional_charge = $additional_charge_status == 1 ? ($additional_charge ?? 0) : 0;

        $extra_packaging_data = BusinessSetting::where('key', 'extra_packaging_data')->first()?->value ?? '';
        $extra_packaging_data = json_decode($extra_packaging_data, true);
        $order->extra_packaging_amount = (!empty($extra_packaging_data) && $request?->extra_packaging_amount > 0 && $store && ($extra_packaging_data[$store->module->module_type] == '1') && ($store?->storeConfig?->extra_packaging_status == '1')) ? $store?->storeConfig?->extra_packaging_amount : 0;

        if ($request->order_type !== 'parcel') {
            $cartResult = $this->processCart($request, $order, $store, $coupon, $coupon_created_by, $free_delivery_by, $round_up_to_digit);
            if (isset($cartResult['errors'])) {
                return $cartResult;
            }
            $order_details = $cartResult['order_details'];
            $order->coupon_discount_amount = $cartResult['coupon_discount_amount'];
            $order->coupon_discount_title = $cartResult['coupon_discount_title'];
            $order->store_discount_amount = $cartResult['store_discount_amount'];
            $order->tax_percentage = $cartResult['tax_percentage'];
            $order->total_tax_amount = $cartResult['total_tax_amount'];
            $order->order_amount = $cartResult['order_amount'];
            $order->free_delivery_by = $cartResult['free_delivery_by'];
            $order->discount_on_product_by = $cartResult['discount_on_product_by'];
            $order->ref_bonus_amount = $cartResult['ref_bonus_amount'];
            $order->flash_admin_discount_amount = $cartResult['flash_admin_discount_amount'];
            $order->flash_store_discount_amount = $cartResult['flash_store_discount_amount'];
            $product_data = $cartResult['product_data'];
        } else {
            $parcelResult = $this->processParcel($request, $order, $round_up_to_digit);
            if (isset($parcelResult['errors'])) {
                return $parcelResult;
            }
            $order->order_amount = $parcelResult['order_amount'];
        }

        $paymentValidation = $this->validatePayment($request, $order, $store);
        if (isset($paymentValidation['errors'])) {
            return $paymentValidation;
        }

        return $this->finalizeOrder($request, $order, $order_details ?? [], $product_data ?? [], $store);
    }

    protected function handleAttachments(Request $request)
    {
        $img_names = [];
        if (!empty($request->file('order_attachment'))) {
            if (is_array($request->file('order_attachment'))) {
                foreach ($request->order_attachment as $img) {
                    $image_name = Helpers::upload('order/', 'png', $img);
                    $img_names[] = ['img' => $image_name, 'storage' => Helpers::getDisk()];
                }
            } else {
                $image_name = Helpers::upload('order/', 'png', $request->file('order_attachment'));
                $img_names[] = ['img' => $image_name, 'storage' => Helpers::getDisk()];
            }
        }
        return $img_names ?: null;
    }

    protected function processCart(Request $request, Order $order, $store, $coupon, $coupon_created_by, $free_delivery_by, $round_up_to_digit)
    {
        $total_addon_price = 0;
        $product_price = 0;
        $store_discount_amount = 0;
        $total_tax = 0;
        $flash_sale_vendor_discount_amount = 0;
        $flash_sale_admin_discount_amount = 0;
        $order_details = [];
        $product_data = [];

        $carts = Cart::where('user_id', $order->user_id)
            ->where('is_guest', $order->is_guest)
            ->where('module_id', $request->header('moduleId'))
            ->when(isset($request->is_buy_now) && $request->is_buy_now == 1 && $request->cart_id, function ($query) use ($request) {
                return $query->where('id', $request->cart_id);
            })->get();

        if (isset($request->is_buy_now) && $request->is_buy_now == 1) {
            $carts = collect(json_decode($request['cart'], true));
        }

        // Bulk fetch products and campaigns
        $item_ids = $carts->where('item_type', 'App\Models\Item')->pluck('item_id')->unique();
        $campaign_ids = $carts->whereIn('item_type', ['App\Models\ItemCampaign', 'AppModelsItemCampaign'])->pluck('item_id')->unique();
        $products = Item::with('module')->active()->whereIn('id', $item_ids)->get()->keyBy('id');
        $campaigns = ItemCampaign::with('module')->active()->whereIn('id', $campaign_ids)->get()->keyBy('id');

        // Bulk fetch add-ons
        $addon_ids = $carts->pluck('add_on_ids')->flatten()->unique();
        $addons = \App\Models\AddOn::whereIn('id', $addon_ids)->get()->keyBy('id');

        foreach ($carts as $c) {
            $product = $c['item_type'] === 'App\Models\Item' ? $products->get($c['item_id']) : $campaigns->get($c['item_id']);
            // dd($product);
            if (!$product) {
                return [
                    'errors' => [['code' => $c['item_type'] === 'App\Models\Item' ? 'item' : 'campaign', 'message' => translate('messages.product_unavailable_warning')]],
                    'status' => 404
                ];
            }

            if ($product->store_id != $order->store_id) {
                return [
                    'errors' => [['code' => 'different_stores', 'message' => translate('messages.Please_select_items_from_the_same_store')]],
                    'status' => 403
                ];
            }

            if ($c['item_type'] === 'App\Models\Item' && $product->pharmacy_item_details?->is_prescription_required == '1' && empty($request->file('order_attachment'))) {
                return [
                    'errors' => [['code' => 'prescription', 'message' => translate('messages.prescription_is_required_for_this_order')]],
                    'status' => 403
                ];
            }

            if ($c['item_type'] === 'App\Models\Item' && $product->maximum_cart_quantity && $c['quantity'] > $product->maximum_cart_quantity) {
                return [
                    'errors' => [['code' => 'quantity', 'message' => translate('messages.maximum_cart_quantity_limit_over')]],
                    'status' => 406
                ];
            }

            if ($product->module->module_type == 'food' && $product->food_variations) {
                $product_variations = json_decode($product->food_variations, true);
                $variations = count($product_variations) ? Helpers::get_varient($product_variations, $c['variation'])['variations'] : [];
                $price = count($product_variations) ? $product['price'] + Helpers::get_varient($product_variations, $c['variation'])['price'] : $product['price'];
                // aziz: CRITICAL tax must be on discounted price, but price column stays undiscounted for Flutter compatibility
                $product_discount = Helpers::product_discount_calculate($product, $price, $store);
                $discounted_price = $price - $product_discount['discount_amount'];
                $product->tax = Helpers::tax_calculate($product, $discounted_price);
                $product = Helpers::product_data_formatting($product, false, false, app()->getLocale());
                $addon_data = Helpers::calculate_addon_price($addons->whereIn('id', $c['add_on_ids'])->values(), $c['add_on_qtys']);
                $or_d = [
                    'item_id' => $c['item_type'] === 'App\Models\Item' ? $c['item_id'] : null,
                    'item_campaign_id' => $c['item_type'] !== 'App\Models\Item' ? $c['item_id'] : null,
                    'item_details' => json_encode($product),
                    'quantity' => $c['quantity'],
                    'price' => round($price, $round_up_to_digit),
                    'tax_amount' => round($product->tax, $round_up_to_digit),
                    'discount_on_item' => $product_discount['discount_amount'],
                    'discount_type' => $product_discount['discount_type'],
                    'variant' => json_encode($c['variation'] ?? []),
                    'variation' => json_encode($variations),
                    'add_ons' => json_encode($addon_data['addons']),
                    'total_add_on_price' => round($addon_data['total_add_on_price'], $round_up_to_digit),
                    'created_at' => now(),
                    'updated_at' => now()
                ];
                $total_addon_price += $or_d['total_add_on_price'];
                $product_price += $price * $or_d['quantity'];
                $store_discount_amount += $or_d['discount_type'] != 'flash_sale' ? $or_d['discount_on_item'] * $or_d['quantity'] : 0;
                $flash_sale_admin_discount_amount += $or_d['discount_type'] == 'flash_sale' ? $product_discount['admin_discount_amount'] * $or_d['quantity'] : 0;
                $flash_sale_vendor_discount_amount += $or_d['discount_type'] == 'flash_sale' ? $product_discount['vendor_discount_amount'] * $or_d['quantity'] : 0;
                $order_details[] = $or_d;
                $total_tax += $or_d['quantity'] * $or_d['tax_amount'];
            } else {
                $variant_data = count(json_decode($product['variations'], true)) > 0 && count($c['variation'] ?? []) > 0 ? Helpers::variation_price($product, json_encode($c['variation'] ?? [])) : ['price' => $product['price'], 'stock' => $product->stock];
                $price = $variant_data['price'];
                $stock = $variant_data['stock'];

                if (config('module.' . $product->module->module_type)['stock'] && $c['quantity'] > $stock) {
                    return [
                        'errors' => [['code' => $c['item_type'] === 'App\Models\Item' ? 'item' : 'campaign', 'message' => translate('messages.product_out_of_stock_warning', ['item' => $product->name ?? $product->title])]],
                        'status' => 406
                    ];
                }

                if (config('module.' . $product->module->module_type)['stock']) {
                    $product_data[] = [
                        'item' => clone $product,
                        'quantity' => $c['quantity'],
                        'variant' => count($c['variation'] ?? []) > 0 ? ($c['variation'] ?? [])[0]['type'] : null
                    ];
                }

                // aziz: CRITICAL tax must be on discounted price, but price column stays undiscounted for Flutter compatibility
                $product_discount = Helpers::product_discount_calculate($product, $price, $store);
                $discounted_price = $price - $product_discount['discount_amount'];
                $product->tax = Helpers::tax_calculate($product, $discounted_price);
                $product = Helpers::product_data_formatting($product, false, false, app()->getLocale());
                $addon_data = Helpers::calculate_addon_price($addons->whereIn('id', $c['add_on_ids'])->values(), $c['add_on_qtys']);
                $or_d = [
                    'item_id' => $c['item_type'] === 'App\Models\Item' ? $c['item_id'] : null,
                    'item_campaign_id' => $c['item_type'] !== 'App\Models\Item' ? $c['item_id'] : null,
                    'item_details' => json_encode($product),
                    'quantity' => $c['quantity'],
                    'price' => round($price, $round_up_to_digit),
                    'tax_amount' => round($product->tax, $round_up_to_digit),
                    'discount_on_item' => $product_discount['discount_amount'],
                    'discount_type' => $product_discount['discount_type'],
                    'variant' => json_encode($c['variation'] ?? []),
                    'variation' => json_encode($c['variation']),
                    'add_ons' => json_encode($addon_data['addons']),
                    'total_add_on_price' => round($addon_data['total_add_on_price'], $round_up_to_digit),
                    'created_at' => now(),
                    'updated_at' => now()
                ];
                $total_addon_price += $or_d['total_add_on_price'];
                $product_price += $price * $or_d['quantity'];
                $store_discount_amount += $or_d['discount_type'] != 'flash_sale' ? $or_d['discount_on_item'] * $or_d['quantity'] : 0;
                $flash_sale_admin_discount_amount += $or_d['discount_type'] == 'flash_sale' ? $product_discount['admin_discount_amount'] * $or_d['quantity'] : 0;
                $flash_sale_vendor_discount_amount += $or_d['discount_type'] == 'flash_sale' ? $product_discount['vendor_discount_amount'] * $or_d['quantity'] : 0;
                $order_details[] = $or_d;
                $total_tax += $or_d['quantity'] * $or_d['tax_amount'];
            }
        }

        $discount_on_product_by = 'vendor';
        $store_discount = Helpers::get_store_discount($store);
        if ($store_discount) {
            $discount_on_product_by = 'admin';
            if ($product_price + $total_addon_price < $store_discount['min_purchase']) {
                $store_discount_amount = 0;
            }
            if ($store_discount['max_discount'] != 0 && $store_discount_amount > $store_discount['max_discount']) {
                $store_discount_amount = $store_discount['max_discount'];
            }
        }

        $coupon_discount_amount = $coupon ? CouponLogic::get_discount($coupon, $product_price + $total_addon_price - $store_discount_amount - $flash_sale_admin_discount_amount - $flash_sale_vendor_discount_amount) : 0;

        $total_price = $product_price + $total_addon_price - $store_discount_amount - $flash_sale_admin_discount_amount - $flash_sale_vendor_discount_amount - $coupon_discount_amount;

        $ref_bonus_amount = 0;
        if ($order->is_guest == 0 && $order->user_id) {
            $user = User::withCount('orders')->find($order->user_id);
            $discount_data = Helpers::getCusromerFirstOrderDiscount(
                order_count: $user->orders_count,
                user_creation_date: $user->created_at,
                refby: $user->ref_by,
                price: $total_price
            );
            if (data_get($discount_data, 'is_valid') == true && data_get($discount_data, 'calculated_amount') > 0) {
                $total_price -= data_get($discount_data, 'calculated_amount');
                $ref_bonus_amount = data_get($discount_data, 'calculated_amount');
            }
        }

        $order->tax_status = BusinessSetting::where(['key' => 'tax_included'])->first()->value ? 'included' : 'excluded';
        $total_tax_amount = $total_tax;
        $tax_percentage = $total_price ? ($total_tax_amount * 100) / $total_price : 0;

        if ($store->minimum_order > $product_price + $total_addon_price) {
            return [
                'errors' => [['code' => 'order_time', 'message' => translate('messages.you_need_to_order_at_least') . $store->minimum_order . ' ' . Helpers::currency_code()]],
                'status' => 406
            ];
        }

        $free_delivery_over = BusinessSetting::where('key', 'free_delivery_over')->first()->value;
        if ($free_delivery_over && $free_delivery_over <= $product_price + $total_addon_price - $coupon_discount_amount - $store_discount_amount - $flash_sale_admin_discount_amount - $flash_sale_vendor_discount_amount) {
            $order->delivery_charge = 0;
            $free_delivery_by = 'admin';
        }

        if ($store->free_delivery) {
            $order->delivery_charge = 0;
            $free_delivery_by = 'vendor';
        }

        if ($coupon && $coupon->coupon_type == 'free_delivery' && $coupon->min_purchase <= $product_price + $total_addon_price - $store_discount_amount - $flash_sale_admin_discount_amount - $flash_sale_vendor_discount_amount) {
            $order->delivery_charge = 0;
            $free_delivery_by = $coupon->created_by;
        }

        if ($coupon) {
            $coupon->increment('total_uses');
        }

        $order_amount = round($total_price + $total_tax_amount + $order->delivery_charge + $order->dm_tips + $order->additional_charge + $order->extra_packaging_amount, $round_up_to_digit);

        return [
            'order_details' => $order_details,
            'product_data' => $product_data,
            'coupon_discount_amount' => round($coupon_discount_amount, $round_up_to_digit),
            'coupon_discount_title' => $coupon ? $coupon->title : '',
            'store_discount_amount' => round($store_discount_amount, $round_up_to_digit),
            'tax_percentage' => $tax_percentage,
            'total_tax_amount' => round($total_tax_amount, $round_up_to_digit),
            'order_amount' => $order_amount,
            'free_delivery_by' => $free_delivery_by,
            'discount_on_product_by' => $discount_on_product_by,
            'ref_bonus_amount' => $ref_bonus_amount,
            'flash_admin_discount_amount' => round($flash_sale_admin_discount_amount, $round_up_to_digit),
            'flash_store_discount_amount' => round($flash_sale_vendor_discount_amount, $round_up_to_digit)
        ];
    }

    protected function processParcel(Request $request, Order $order, $round_up_to_digit)
    {
        $point = new Point(json_decode($request->receiver_details, true)['latitude'], json_decode($request->receiver_details, true)['longitude']);
        $zone_id = json_decode($request->receiver_details, true)['zone_id'];
        $zone = Zone::where('id', $zone_id)->whereContains('coordinates', new Point(json_decode($request->receiver_details, true)['latitude'], json_decode($request->receiver_details, true)['longitude'], POINT_SRID))->first();
        if (!$zone) {
            return [
                'errors' => [['code' => 'receiver_details', 'message' => translate('messages.out_of_coverage')]],
                'status' => 403
            ];
        }

        $order->delivery_charge = round($order->original_delivery_charge, $round_up_to_digit) ?? 0;
        $order_amount = round($order->delivery_charge + $order->dm_tips + $order->additional_charge + $order->extra_packaging_amount, $round_up_to_digit);

        return ['order_amount' => $order_amount];
    }

    protected function validatePayment(Request $request, Order $order, $store)
    {
        if ($request->payment_method == 'wallet' && $request->user->wallet_balance < $order->order_amount) {
            return [
                'errors' => [['code' => 'order_amount', 'message' => translate('messages.insufficient_balance')]],
                'status' => 203
            ];
        }

        if ($request->partial_payment && $request->user->wallet_balance > $order->order_amount) {
            return [
                'errors' => [['code' => 'partial_payment', 'message' => translate('messages.order_amount_must_be_greater_than_wallet_amount')]],
                'status' => 203
            ];
        }

        $module_wise_delivery_charge = $store ? $store->zone->modules()->where('modules.id', $request->header('moduleId'))->first() : null;
        if ($module_wise_delivery_charge && $request->payment_method == 'cash_on_delivery' && $module_wise_delivery_charge->pivot->maximum_cod_order_amount && $order->order_amount > $module_wise_delivery_charge->pivot->maximum_cod_order_amount) {
            return [
                'errors' => [['code' => 'order_amount', 'message' => translate('messages.amount_crossed_maximum_cod_order_amount')]],
                'status' => 203
            ];
        }

        return [];
    }

    protected function finalizeOrder(Request $request, Order $order, array $order_details, array $product_data, $store)
    {
        try {
            DB::beginTransaction();

            $order->save();

            if ($request->order_type !== 'parcel') {
                if (empty($order_details)) {
                    DB::rollBack();
                    return [
                        'errors' => [['code' => 'order_details', 'message' => translate('messages.You_can_not_place_empty_orders')]],
                        'status' => 403
                    ];
                }

                foreach ($order_details as $key => $item) {
                    $order_details[$key]['order_id'] = $order->id;
                    $order_details[$key]['user_id'] = $order->user_id;
                    // Get category_id from the item_id in the order_details
                    if (isset($item['item_id'])) {
                        $product = \App\Models\Item::find($item['item_id']);
                        $order_details[$key]['category_id'] = $product ? $product->category_id : null;
                    }
                    if ($order->store_discount_amount <= 0) {
                        $order_details[$key]['discount_on_item'] = 0;
                    }
                }
                OrderDetail::insert($order_details);

                foreach ($product_data as $item) {
                    // Reload fresh item from database to avoid saving formatted attributes like 'store_name'
                    $dbItem = \App\Models\Item::find($item['item']->id);
                    if ($dbItem) {
                        ProductLogic::update_stock($dbItem, $item['quantity'], $item['variant'])->save();
                        ProductLogic::update_flash_stock($dbItem, $item['quantity'])?->save();
                    }
                }
                $store->increment('total_order');
            }

            if (!isset($request->is_buy_now) || (isset($request->is_buy_now) && $request->is_buy_now == 0)) {
                // Cart::where('user_id', $order->user_id)->where('is_guest', $order->is_guest)->where('module_id', $request->header('moduleId'))->delete();
            }

            if ($request->user) {
                $customer = $request->user;
                $customer->zone_id = $order->zone_id;
                $customer->save();

                if ($request->payment_method == 'wallet') {
                    // Aziz (24): CRITICAL - check if wallet transaction succeeds before marking order as paid! 🚨
                    // If transaction fails (insufficient balance, wallet disabled, DB error), rollback the entire order
                    $walletTransaction = CustomerLogic::create_wallet_transaction($order->user_id, $order->order_amount, 'order_place', $order->id);
                    
                    if ($walletTransaction === false) {
                        DB::rollBack();
                        return [
                            'errors' => [['code' => 'wallet', 'message' => translate('messages.wallet_transaction_failed')]],
                            'status' => 400
                        ];
                    }
                    
                    // Aziz (24): Transaction succeeded! Now mark order as paid 💰
                    $order->payment_status = 'paid';
                    $order->save();
                }

                if ($request->partial_payment) {
                    if ($request->user->wallet_balance <= 0) {
                        DB::rollBack();
                        return [
                            'errors' => [['code' => 'order_amount', 'message' => translate('messages.insufficient_balance_for_partial_amount')]],
                            'status' => 203
                        ];
                    }
                    $p_amount = min($request->user->wallet_balance, $order->order_amount);
                    $unpaid_amount = $order->order_amount - $p_amount;
                    $order->partially_paid_amount = $p_amount;
                    $order->save();
                    CustomerLogic::create_wallet_transaction($order->user_id, $p_amount, 'partial_payment', $order->id);
                    OrderLogic::create_order_payment(order_id: $order->id, amount: $p_amount, payment_status: 'paid', payment_method: 'wallet');
                    OrderLogic::create_order_payment(order_id: $order->id, amount: $unpaid_amount, payment_status: 'unpaid', payment_method: $request->payment_method);
                }
            }

            if ($order->is_guest == 0 && $order->user_id) {
                $this->createCashBackHistory($order->order_amount, $order->user_id, $order->id);
            }

            $payments = $order->payments()->where('payment_method', 'cash_on_delivery')->exists();
            $order_mail_status = Helpers::get_mail_status('place_order_mail_status_user');
            $order_verification_mail_status = Helpers::get_mail_status('order_verification_mail_status_user');

            if (!in_array($order->payment_method, ['digital_payment', 'partial_payment', 'offline_payment']) || $payments) {
                Helpers::send_order_notification($order);

                if ($store?->is_valid_subscription == 1 && $store?->store_sub?->max_order != "unlimited" && $store?->store_sub?->max_order > 0) {
                    $store?->store_sub?->decrement('max_order', 1);
                }

                if ($order->order_status == 'pending' && config('mail.status') && $order_mail_status == '1' && $request->user && Helpers::getNotificationStatusData('customer', 'customer_order_notification', 'mail_status')) {
                    Mail::to($request->user->email)->queue(new PlaceOrder($order->id));
                }
                if ($order->order_status == 'pending' && config('order_delivery_verification') == 1 && $order_verification_mail_status == '1' && $request->user && Helpers::getNotificationStatusData('customer', 'customer_delivery_verification', 'mail_status')) {
                    Mail::to($request->user->email)->queue(new OrderVerificationMail($order->otp, $request->user->f_name));
                }
                if ($order->is_guest == 1 && $order->order_status == 'pending' && config('mail.status') && $order_mail_status == '1' && isset($request->contact_person_email) && Helpers::getNotificationStatusData('customer', 'customer_order_notification', 'mail_status')) {
                    Mail::to($request->contact_person_email)->queue(new PlaceOrder($order->id));
                }
                if ($order->is_guest == 1 && $order->order_status == 'pending' && config('order_delivery_verification') == 1 && $order_verification_mail_status == '1' && isset($request->contact_person_email) && Helpers::getNotificationStatusData('customer', 'customer_delivery_verification', 'mail_status')) {
                    Mail::to($request->contact_person_email)->queue(new OrderVerificationMail($order->otp, $request->contact_person_name));
                }
            }

            DB::commit();

            return [
                'message' => translate('messages.order_placed_successfully'),
                'order_id' => $order->id,
                'total_ammount' => $order->order_amount,
                'status' => $order->order_status,
                'created_at' => $order->created_at,
                'user_id' => (int) $order->user_id,
                'status' => 200
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    protected function createCashBackHistory($order_amount, $user_id, $order_id)
    {
        // Implement cashback logic as per your application's requirements
    }
}
