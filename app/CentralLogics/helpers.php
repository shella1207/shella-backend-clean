<?php

namespace App\CentralLogics;

use DateTime;
use App\Models\Tag;
use App\Models\Item;
use App\Models\User;
use App\Models\Zone;
use App\Models\AddOn;
use App\Models\Order;
use App\Models\Store;
use App\Library\Payer;
use App\Models\Module;
use App\Models\Review;
use App\Models\Allergy;
use App\Models\Expense;
use App\Traits\Payment;
use App\Mail\PlaceOrder;
use App\Models\CashBack;
use App\Models\Category;
use App\Models\Currency;
use App\Models\DMReview;
use App\Library\Receiver;
use App\Models\Nutrition;
use App\Models\DataSetting;
use App\Models\GenericName;
use App\Models\StoreWallet;
use App\Models\Translation;
use Illuminate\Support\Str;
use PayPal\Api\Transaction;
use App\Models\ItemCampaign;
use App\Models\FlashSaleItem;
use Illuminate\Support\Carbon;
use App\Models\BusinessSetting;
use App\Models\UserNotification;
use App\CentralLogics\StoreLogic;
use App\Models\StoreSubscription;
use Illuminate\Support\Facades\DB;
use App\Mail\OrderVerificationMail;
use App\Models\NotificationMessage;
use App\Models\NotificationSetting;

use App\Models\SubscriptionPackage;
use App\Traits\PaymentGatewayTrait;
use Illuminate\Support\Facades\App;
use App\Mail\SubscriptionSuccessful;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use App\Models\ExternalConfiguration;
use Illuminate\Support\Facades\Cache;
use App\Mail\SubscriptionRenewOrShift;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use App\Library\Payment as PaymentInfo;
use App\Models\SubscriptionTransaction;
use Illuminate\Support\Facades\Storage;
use App\Models\StoreNotificationSetting;
use Modules\Rental\Traits\TripLogicTrait;
use App\Traits\NotificationDataSetUpTrait;
use Illuminate\Database\Eloquent\Collection;
use MatanYadaev\EloquentSpatial\Objects\Point;
use App\Models\SubscriptionBillingAndRefundHistory;
use Modules\Rental\Emails\ProviderSubscriptionSuccessful;
use Modules\Rental\Emails\ProviderSubscriptionRenewOrShift;
use Laravelpkg\Laravelchk\Http\Controllers\LaravelchkController;
use Modules\Rental\Entities\Vehicle;
use Modules\QidhaWallet\Services\Transactions\RefundTransactionService;
use Modules\QidhaWallet\Entities\Wallet;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use kornrunner\Blurhash\Blurhash;

class Helpers
{
    use PaymentGatewayTrait , NotificationDataSetUpTrait;



    public function RefundTransaction($order_id, $payment_method, $user_id, $amount,$vendor_id)
    {
            try {
                if ($payment_method === 'wallet_qidha') {
                    $wallet = Wallet::where('user_id', $user_id)->first();

                    if (!$wallet) {
                        return response()->json([
                            'status' => false,
                            'message' => 'محفظة قيدها غير موجودة للمستخدم.',
                        ], 404);
                    }

                    (new RefundTransactionService())->handle($wallet, $amount, $order_id);
                    $this->refund_from_vendor_wallet($vendor_id,$amount);
                    return response()->json([
                        'status' => true,
                        'message' => 'تمت عملية استرجاع المبلغ بنجاح.',
                    ]);

                } elseif ($payment_method === 'wallet') {
                    $wallet_transaction = CustomerLogic::create_wallet_transaction($user_id, $amount, 'order_refund', null);

                    if ($wallet_transaction) {
                        $this->refund_from_vendor_wallet($vendor_id,$amount);

                        try {
                            Helpers::add_fund_push_notification($user_id);
                            if (
                                config('mail.status') &&
                                Helpers::get_mail_status('order_refund_mail_status_user') == '1' &&
                                Helpers::getNotificationStatusData('customer', 'customer_order_refund_to_wallet', 'mail_status')
                            ) {
                                Mail::to($wallet_transaction->user->email)->send(
                                    new \App\Mail\AddFundToWallet($wallet_transaction)
                                );
                            }
                        } catch (\Exception $ex) {
                            // خيار: سجّل البريد فقط إن فشل
                            info($ex->getMessage());
                        }
                    }

                    return response()->json([
                        'status' => true,
                        'message' => 'تمت عملية استرجاع المبلغ إلى المحفظة بنجاح.',
                    ]);
                } else {
                    return response()->json([
                        'status' => false,
                        'message' => 'طريقة الدفع غير مدعومة.',
                    ], 400);
                }
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'حدث خطأ أثناء معالجة الاسترجاع.',
                    'error' => $e->getMessage(),
                ], 500);
            }
        }

    public function refund_from_vendor_wallet($vendor_id , $amount)
    {

        $wallet = StoreWallet::firstOrNew(['vendor_id' => $vendor_id]);

        $available_balance = $wallet->total_earning - ($wallet->total_withdrawn + $wallet->pending_withdraw);

        if ($available_balance < $amount) {
            return response()->json([
                'message' => translate('messages.insufficient_wallet_balance_for_refund'),
                'available_balance' => $available_balance,
            ], 400);
        }

        DB::transaction(function () use ($wallet, $vendor_id, $amount) {
            $wallet->total_earning -= $amount;
            $wallet->save();

            DB::table('withdraw_requests')->insert([
                'vendor_id' => $vendor_id,
                'amount' => $amount,
                'transaction_note' => "Refund from vendor wallet",
                'withdrawal_method_id' => null,
                'withdrawal_method_fields' => null,
                'approved' => 1,
                'type' => 'refund',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return true;
    }


    public static function getSiteStore(string $site_store_id)
    {
        switch ($site_store_id) {
            case 1:
                return 'carrefour';
            case 2:
                return 'panda';
            case 3:
                return 'tamimi';
            case 4:
                return 'danube';
            case 5:
                return 'lulu';
            case 6:
                return 'othaim';
            default:
                return '';
        }
    }
    public static function error_processor($validator)
    {
        $err_keeper = [];
        // Handle both validator object and MessageBag
        $errors = $validator instanceof \Illuminate\Support\MessageBag 
            ? $validator 
            : $validator->errors();
        
        foreach ($errors->getMessages() as $index => $error) {
            array_push($err_keeper, ['code' => $index, 'message' => translate($error[0])]);
        }
        return $err_keeper;
    }

    public static function schedule_order()
    {
        return (bool)BusinessSetting::where(['key' => 'schedule_order'])->first()->value;
    }


    public static function combinations($arrays)
    {
        $result = [[]];
        foreach ($arrays as $property => $property_values) {
            $tmp = [];
            foreach ($result as $result_item) {
                foreach ($property_values as $property_value) {
                    $tmp[] = array_merge($result_item, [$property => $property_value]);
                }
            }
            $result = $tmp;
        }
        return $result;
    }

    public static function variation_price($product, $variation)
    {
        $match = json_decode($variation, true)[0];
        $result = ['price' => 0, 'stock' => 0];
        foreach (json_decode($product['variations'], true) as $property => $value) {
            if ($value['type'] == $match['type']) {
                $result = ['price' => $value['price'], 'stock' => $value['stock'] ?? 0];
            }
        }
        return $result;
    }

    public static function address_data_formatting($data)
    {
        foreach ($data as $key=>$item) {
            $data[$key]['zone_ids'] = array_column(Zone::query()->whereContains('coordinates', new Point($item->latitude, $item->longitude, POINT_SRID))->latest()->get(['id'])->toArray(), 'id');
        }
        return $data;
    }

    public static function cart_product_data_formatting($data, $selected_variation, $selected_addons,
                                                        $selected_addon_quantity,$trans = false, $local = 'en')
    {
        $variations = [];
        $categories = [];
        // aziz: CRITICAL FIX - Handle null category_ids to prevent foreach errors 🔥
        $category_ids = gettype($data['category_ids']) == 'array' ? $data['category_ids'] : json_decode($data['category_ids'],true);
        $category_ids = $category_ids ?? []; // Ensure it's always an array, never null
        foreach ($category_ids as $value) {
            $category_name = Category::where('id',$value['id'])->pluck('name');
            $categories[] = ['id' => (string)$value['id'], 'position' => $value['position'], 'name'=>data_get($category_name,'0','NA')];
        }
        $data['category_ids'] = $categories;
        $attributes = gettype($data['attributes']) == 'array' ? $data['attributes'] : json_decode($data['attributes'],true);
        $data['attributes'] = $attributes;
        // aziz: CRITICAL FIX - Ensure choice_options is always array, never null (prevents Flutter null check crash) 💀
        $choice_options = gettype($data['choice_options']) == 'array' ? $data['choice_options'] : json_decode($data['choice_options'] ?? '[]', true);
        $data['choice_options'] = $choice_options ?? []; // Always array, never null
        // aziz: CRITICAL FIX - Handle null add_ons to prevent whereIn errors 🔥
        $add_ons = gettype($data['add_ons']) == 'array' ? $data['add_ons'] : json_decode($data['add_ons'],true);
        $add_ons = $add_ons ?? []; // Ensure it's always an array, never null
        $data_addons = self::addon_data_formatting(AddOn::whereIn('id', $add_ons)->active()->get(), true, $trans, $local);
        // aziz: CRITICAL FIX - Ensure arrays have same length before array_combine to prevent 500 error 🔥
        $selected_addons = is_array($selected_addons) ? $selected_addons : [];
        $selected_addon_quantity = is_array($selected_addon_quantity) ? $selected_addon_quantity : [];
        // aziz: Pad shorter array with empty values to match lengths 💀
        $maxLen = max(count($selected_addons), count($selected_addon_quantity));
        $selected_addons = array_pad($selected_addons, $maxLen, null);
        $selected_addon_quantity = array_pad($selected_addon_quantity, $maxLen, 0);
        $selected_data = array_combine($selected_addons, $selected_addon_quantity);
        foreach ($data_addons as $addon) {
            $addon_id = $addon['id'];
            if (in_array($addon_id, $selected_addons)) {
                $addon['isChecked'] = true;
                $addon['quantity'] = $selected_data[$addon_id];
            } else {
                $addon['isChecked'] = false;
                $addon['quantity'] = 0;
            }
        }
        $data['addons'] = $data_addons;
        // aziz: CRITICAL FIX - Handle null variations to prevent foreach errors 🔥
        $data_variations = gettype($data['variations']) == 'array' ? $data['variations'] : json_decode($data['variations'],true);
        $data_variations = $data_variations ?? []; // Ensure it's always an array, never null
        foreach ($data_variations as $var) {
            array_push($variations, [
                'type' => $var['type'],
                'price' => (float)$var['price'],
                'stock' => (int)($var['stock'] ?? 0)
            ]);
        }
        if ($data->title) {
            $data['name'] = $data->title;
            unset($data['title']);
        }
        if ($data->start_time) {
            $data['available_time_starts'] = $data->start_time->format('H:i');
            unset($data['start_time']);
        }
        if ($data->end_time) {
            $data['available_time_ends'] = $data->end_time->format('H:i');
            unset($data['end_time']);
        }
        if ($data->start_date) {
            $data['available_date_starts'] = $data->start_date->format('Y-m-d');
            unset($data['start_date']);
        }
        if ($data->end_date) {
            $data['available_date_ends'] = $data->end_date->format('Y-m-d');
            unset($data['end_date']);
        }
        $data['variations'] = $variations;
        $data_variation = $data['food_variations']?(gettype($data['food_variations']) == 'array' ? $data['food_variations'] : json_decode($data['food_variations'],true)):[];
        if($data->module->module_type == 'food'){
            foreach ($selected_variation as $selected_item) {
                // aziz: CRITICAL FIX - Handle both old and new variation data formats 🔥
                // Skip if selected_item doesn't have required structure
                if (!is_array($selected_item) || !isset($selected_item["name"]) || !isset($selected_item["values"])) {
                    continue;
                }
                
                foreach ($data_variation as &$all_item) {
                    // aziz: Skip if all_item doesn't have required structure 🔥
                    if (!is_array($all_item) || !isset($all_item["name"]) || !isset($all_item["values"])) {
                        continue;
                    }
                    
                    if ($selected_item["name"] === $all_item["name"]) {
                        // aziz: CRITICAL FIX - Extract labels from both formats 🔥
                        $selectedLabels = [];
                        
                        if (isset($selected_item['values'][0]) && is_array($selected_item['values'][0]) && isset($selected_item['values'][0]['label'])) {
                            // New format: array of objects with 'label' and 'optionPrice'
                            $selectedLabels = array_column($selected_item['values'], 'label');
                        } elseif (isset($selected_item['values']['label']) && is_array($selected_item['values']['label'])) {
                            // Old format: nested array with 'label' key containing array of labels
                            $selectedLabels = $selected_item['values']['label'];
                        } else {
                            // Fallback: treat values directly as array of labels
                            $selectedLabels = is_array($selected_item['values']) ? $selected_item['values'] : [];
                        }
                        
                        foreach ($all_item["values"] as &$value) {
                            if (isset($value["label"]) && in_array($value["label"], $selectedLabels)) {
                                $value["isSelected"] = true;
                            }else{
                                $value["isSelected"] = false;
                            }
                        }
                    }
                }
            }
        }
        $data['food_variations'] = $data_variation;
        // aziz: Fixed null checks - store/module might not exist 🛡️
        $data['store_name'] = $data->store?->name ?? '';
        $data['is_campaign'] = $data->store?->campaigns_count>0?1:0;
        $data['module_type'] = $data->module?->module_type ?? '';
        $data['zone_id'] = $data->store->zone_id;
        $running_flash_sale = FlashSaleItem::Active()->whereHas('flashSale', function ($query) {
            $query->Active()->Running();
        })
            ->where(['item_id' => $data['id']])->first();
        $data['flash_sale'] =(int) (($running_flash_sale) ? 1 :0);
        $data['stock'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->available_stock : $data['stock'];
        // Don't override discount if it's already set (from cart or other sources)
        if (!isset($data['discount']) || $data['discount'] == 0) {
            $data['discount'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->discount : $data['discount'];
            $data['discount_type'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->discount_type : $data['discount_type'];
        }
        $data['store_discount'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? 0 : (self::get_store_discount($data->store) ? $data->store?->discount->discount : 0);
        // aziz: CRITICAL FIX - Use getTax() method to get proper tax (checks item tax, tax class, store tax) 🔥
        $data['tax'] = (float)($data->getTax() ?? 0);
        // aziz: Fixed null check - store might not exist 🛡️
        $data['schedule_order'] = $data->store?->schedule_order ?? 0;
        $data['rating_count'] = (int)($data->rating ? array_sum(json_decode($data->rating, true)) : 0);
        $data['avg_rating'] = (float)($data->avg_rating ? $data->avg_rating : 0);
      $delivery_time_parts = explode('-', $data->store->delivery_time ?? '0-0');
$data['min_delivery_time'] = (int) ($delivery_time_parts[0] ?? 0);
$data['max_delivery_time'] = (int) ($delivery_time_parts[1] ?? 0);
        $data['common_condition_id'] =  (int) $data->pharmacy_item_details?->common_condition_id ?? 0;
        $data['brand_id'] =  (int) $data->ecommerce_item_details?->brand_id ?? 0;
        $data['is_basic'] =  (int) $data->pharmacy_item_details?->is_basic ?? 0;
        $data['is_prescription_required'] =  (int) $data->pharmacy_item_details?->is_prescription_required ?? 0;
        $data['halal_tag_status'] =  (int) $data->store->storeConfig?->halal_tag_status??0;

        // aziz: CRITICAL FIX - Calculate discount and ensure price field shows selling price 💰
        // Price field MUST always be selling price, discount happens separately
        // Note: Cart may have modified price, so use original item price if available
        $selling_price = $data->price ?? 0;
        // If price was modified in cart (stored as discounted), we need original price
        // But for cart display, we show the selling price before discount
        if (isset($data->price)) {
            $selling_price = $data->price;
        }
        $product_discount = self::product_discount_calculate($data, $selling_price, $data->store);
        $discounted_price = $selling_price - $product_discount['discount_amount'];
        
        // Keep price as selling price (customer-facing) - NEVER use discounted price or cost here!
        $data['price'] = round($selling_price, config('round_up_to_digit'));
        $data['discounted_price'] = round($discounted_price, config('round_up_to_digit'));
        
        // Add store information for delivery logic (highest price vs cheapest store)
        $data['highest_price_store_id'] = $data->highest_price_store_id ?? $data->store_id;
        $data['highest_price_store_name'] = $data->highest_price_store_name ?? $data->store?->name;
        $data['highest_price'] = $data->highest_price ?? $data->price;
        $data['cheapest_available_store_id'] = $data->cheapest_available_store_id ?? $data->store_id;
        $data['cheapest_available_store_name'] = $data->cheapest_available_store_name ?? $data->store?->name;
        // aziz: cheapest_available_price should also account for discounts if item has discount
        $cheapest_base_price = $data->cheapest_available_price ?? $data->price;
        if ($cheapest_base_price != $data->price && ($data->discount ?? 0) > 0) {
            // If cheapest price is different, calculate discount on cheapest price too
            $cheapest_discount = self::product_discount_calculate($data, $cheapest_base_price, $data->store);
            $data['cheapest_available_price'] = round($cheapest_base_price - $cheapest_discount['discount_amount'], config('round_up_to_digit'));
        } else {
            $data['cheapest_available_price'] = round($cheapest_base_price, config('round_up_to_digit'));
        }
        $data['delivery_store_id'] = $data->delivery_store_id ?? $data->store_id;
        $data['total_available_stores'] = $data->total_available_stores ?? 1;
        $data['has_multiple_stores'] = $data->has_multiple_stores ?? false;

        $data['nutritions_name']= $data?->nutritions ? Nutrition::whereIn('id',$data?->nutritions->pluck('id') )->pluck('nutrition') : null;
        $data['allergies_name']= $data?->allergies ?Allergy::whereIn('id',$data?->allergies->pluck('id') )->pluck('allergy') : null;
        $data['generic_name']= $data?->generic ? GenericName::whereIn('id',$data?->generic->pluck('id') )->pluck('generic_name'): null ;

        unset($data['nutritions']);
        unset($data['allergies']);
        unset($data['generic']);

        unset($data['pharmacy_item_details']);
        unset($data['store']);
        unset($data['rating']);
        // aziz: CRITICAL - Remove cost from cart API responses - customers should NEVER see wholesale costs!
        unset($data['cost']);


        return $data;
    }

    public static function product_data_formatting($data, $multi_data = false, $trans = false, $local = 'en' , $temp_product=false)
    {
        // PHASE 3 RESTORATION: Safety net - Check X-Response-Mode header for minimal mode 🔥
        // This ensures that even if controllers bypass Lite Resources, we still respect minimal mode
        $mode = request()->header('X-Response-Mode', 'standard');
        if ($mode === 'minimal' && $multi_data && is_iterable($data)) {
            // Return Lite Resource collection for minimal mode
            return \App\Http\Resources\V1\ItemSummaryResource::collection($data);
        }
        
        $storage = [];
        if ($multi_data == true) {
            foreach ($data as $item) {
                // aziz: FIX - Define $isObject to check if item is Eloquent model vs array 🔥
                $isObject = is_object($item);
                $variations = [];
                if ($item->title) {
                    $item['name'] = $item->title;
                    unset($item['title']);
                }
                if ($item->start_time) {
                    $item['available_time_starts'] = $item->start_time->format('H:i');
                    unset($item['start_time']);
                }
                if ($item->end_time) {
                    $item['available_time_ends'] = $item->end_time->format('H:i');
                    unset($item['end_time']);
                }

                if ($item->start_date) {
                    $item['available_date_starts'] = $item->start_date->format('Y-m-d');
                    unset($item['start_date']);
                }
                if ($item->end_date) {
                    $item['available_date_ends'] = $item->end_date->format('Y-m-d');
                    unset($item['end_date']);
                }
                $item['recommended'] =(int) $item->recommended;
                $categories = [];
                // aziz: Handle null category_ids gracefully (prevent crash when item has no categories) 💀
                $categoryIdsDecoded = json_decode($item['category_ids'] ?? '[]');
                if ($categoryIdsDecoded && (is_array($categoryIdsDecoded) || is_object($categoryIdsDecoded))) {
                    foreach ($categoryIdsDecoded as $value) {
                        $category_name = Category::where('id',$value->id)->pluck('name');
                        $categories[] = ['id' => (string)$value->id, 'position' => $value->position ?? 0, 'name'=>data_get($category_name,'0','NA')];
                    }
                }
                $item['category_ids'] = $categories;
                $item['attributes'] = json_decode($item['attributes']);
                // aziz: CRITICAL FIX - Ensure choice_options is always array, never null (prevents Flutter null check crash) 💀
                $item['choice_options'] = json_decode($item['choice_options'] ?? '[]', true) ?? [];
                // aziz: Fix null add_ons crash - whereIn can't handle null, needs array! 💀
                $addOnIds = json_decode($item['add_ons'] ?? '[]', true) ?? [];
                $item['add_ons'] = self::addon_data_formatting(AddOn::whereIn('id', $addOnIds)->active()->get(), true, $trans, $local);
                foreach (json_decode($item['variations'], true)?? [] as $var) {
                    array_push($variations, [
                        'type' => $var['type'],
                        'price' => (float)$var['price'],
                        'stock' => (int)($var['stock'] ?? 0)
                    ]);
                }
                $item['variations'] = $variations;
                // aziz: Always return array, never empty string - Flutter expects array! 🔥
                // aziz: FIX - Access model property correctly! 💀
                // aziz: Handle both JSON string and already-decoded array (prevent json_decode on array error) 🔥
                $foodVariationsRaw = $item->attributes['food_variations'] ?? $item->food_variations ?? null;
                if ($foodVariationsRaw) {
                    $foodVariationsDecoded = is_string($foodVariationsRaw) ? (json_decode($foodVariationsRaw, true) ?: []) : (is_array($foodVariationsRaw) ? $foodVariationsRaw : []);
                } else {
                    $foodVariationsDecoded = [];
                }
                // aziz: Transform food_variations to Flutter's expected format 🔥
                $item['food_variations'] = self::transform_food_variations_for_flutter($foodVariationsDecoded, $local);
                
                // aziz: Check if item requires customization (can't add directly to cart) 🔥
                // Item requires customization if:
                // 1. Has required food_variations (required=true OR min > 0)
                // 2. Has add-ons available
                // 3. Has choice_options (old system)
                // 4. Has variations (old system)
                $requiresCustomization = false;
                
                // Check food_variations for required variations
                if (!empty($item['food_variations']) && is_array($item['food_variations'])) {
                    foreach ($item['food_variations'] as $variation) {
                        if (isset($variation['required']) && $variation['required'] === true) {
                            $requiresCustomization = true;
                            break;
                        }
                        if (isset($variation['min']) && $variation['min'] > 0) {
                            $requiresCustomization = true;
                            break;
                        }
                    }
                }
                
                // Check add-ons
                if (!$requiresCustomization && !empty($item['add_ons']) && is_array($item['add_ons']) && count($item['add_ons']) > 0) {
                    $requiresCustomization = true;
                }
                
                // Check choice_options (old system)
                if (!$requiresCustomization && !empty($item['choice_options']) && is_array($item['choice_options']) && count($item['choice_options']) > 0) {
                    $requiresCustomization = true;
                }
                
                // Check variations (old system)
                if (!$requiresCustomization && !empty($item['variations']) && is_array($item['variations']) && count($item['variations']) > 0) {
                    $requiresCustomization = true;
                }
                
                $item['requires_customization'] = $requiresCustomization;
                $item['can_add_directly'] = !$requiresCustomization; // Helper field for Flutter convenience
                // aziz: Format presets for food module - popular combinations 🔥
                // aziz: FIX - Always load presets if not loaded, don't rely on relationLoaded check! 💀
                // BULLETPROOF FIX: Check if item is object before calling relationLoaded() 🔥
                // aziz: FIX - Define $isObject if not already defined (defensive check for opcache issues) 🔥
                if (!isset($isObject)) {
                    $isObject = is_object($item);
                }
                $presetsCollection = null;
                if ($isObject && $item instanceof \Illuminate\Database\Eloquent\Model) {
                    if (!$item->relationLoaded('presets')) {
                        $item->load('presets');
                    }
                    // aziz: CRITICAL - Get presets collection first, then unset relationship to prevent Laravel serialization! 💀
                    $presetsCollection = $item->presets;
                    $item->unsetRelation('presets');
                } else {
                    // If array, presets should already be in the data
                    $presetsCollection = data_get($item, 'presets');
                }
                // aziz: Filter only active presets (status = 1) 🔥
                if ($presetsCollection) {
                    $presetsCollection = $presetsCollection->filter(function($preset) {
                        return $preset->status == 1;
                    });
                }
                if ($presetsCollection && $presetsCollection->count() > 0) {
                    $item['presets'] = $presetsCollection->map(function($preset) use ($local, $item) {
                        // aziz: preset_data is cast as 'array' in model, so Laravel auto-decodes JSON 🔥
                        // But handle case where it might still be a string (backward compatibility)
                        $presetData = $preset->preset_data ?? [];
                        if (is_string($presetData)) {
                            $presetData = json_decode($presetData, true) ?? [];
                        }
                        
                        // aziz: Enrich preset_data choices with Arabic/English translations from food_variations 🔥
                        if (!empty($presetData['choice_groups']) && !empty($item['food_variations'])) {
                            $presetData['choice_groups'] = self::enrichPresetChoicesWithTranslations(
                                $presetData['choice_groups'],
                                $item['food_variations']
                            );
                        }
                        
                        return [
                            'id' => $preset->id,
                            'external_preset_id' => $preset->external_preset_id,
                            'name' => $local === 'ar' ? ($preset->name_ar ?: ($preset->name_en ?: 'Preset ' . $preset->id)) : ($preset->name_en ?: ($preset->name_ar ?: 'Preset ' . $preset->id)),
                            'name_ar' => $preset->name_ar ?: '',
                            'name_en' => $preset->name_en ?: ($preset->name_ar ?: ''),
                            'price' => (float)$preset->price,
                            'preset_data' => $presetData, // Enriched with translations
                            'status' => (int)$preset->status,
                        ];
                    })->toArray();
                } else {
                    $item['presets'] = [];
                }
                $item['module_type'] = $item->module->module_type;
                $item['store_name'] = $item->store?->name;
                $item['is_campaign'] = $item->store?->campaigns_count>0?1:0;
                $item['zone_id'] = $item->store?->zone_id;
                $running_flash_sale = FlashSaleItem::Active()->whereHas('flashSale', function ($query) {
                    $query->Active()->Running();
                })
                    ->where(['item_id' => $item['id']])->first();
                $item['flash_sale'] =(int) ((($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? 1 :0));
                $item['stock'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->available_stock : $item['stock'];
                $item['discount'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->discount : $item['discount'];
                $item['discount_type'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->discount_type : $item['discount_type'];
                $item['store_discount'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? 0 : (self::get_store_discount($item->store) ? $item->store?->discount->discount : 0);
                $item['schedule_order'] = $item->store?->schedule_order;
                $item['delivery_time'] = $item->store?->delivery_time;
                $item['free_delivery'] = $item->store?->free_delivery;
                // aziz: CRITICAL FIX - Use getTax() method to get proper tax (checks item tax, tax class, store tax) 🔥
                $item['tax'] = (float)($item->getTax() ?? 0);
                $item['unit'] = $item->unit;
                $item['rating_count'] = (int)($item->rating ? array_sum(json_decode($item->rating, true)) : 0);
                $item['avg_rating'] = (float)($item->avg_rating ? $item->avg_rating : 0);
                $item['recommended'] =(int) $item->recommended;
                // aziz (24yo) 🚀 safeguard delivery_time explode so it doesn't yeet on single values
                $deliveryTimeParts = explode('-', (string) $item?->store?->delivery_time);
                $item['min_delivery_time'] = isset($deliveryTimeParts[0]) ? (int) $deliveryTimeParts[0] : 0;
                $item['max_delivery_time'] = isset($deliveryTimeParts[1]) ? (int) $deliveryTimeParts[1] : 0;
                $item['common_condition_id'] =  (int) $item->pharmacy_item_details?->common_condition_id ?? 0;
                $item['brand_id'] =  (int) $item->ecommerce_item_details?->brand_id ?? 0;
                $item['is_basic'] =  (int) $item->pharmacy_item_details?->is_basic ?? 0;
                $item['is_prescription_required'] =  (int) $item->pharmacy_item_details?->is_prescription_required ?? 0;
                // Aziz: CRITICAL - Load store relationship if not already loaded (needed for discount calc) 💰
                // Some ProductLogic methods use whereHas but don't load the relationship, causing discount to be skipped
                // BULLETPROOF FIX: Check if item is object before calling relationLoaded() 🔥
                if ($isObject && $item instanceof \Illuminate\Database\Eloquent\Model) {
                    if (!$item->relationLoaded('store') && data_get($item, 'store_id')) {
                        $item->load('store');
                    }
                }
                
                $item['halal_tag_status'] = (int) data_get($item, 'store.storeConfig.halal_tag_status', 0);

                // Aziz: FIX - Calculate discounted price and update price field 💰
                // This ensures all APIs (brands, items, search) return discounted prices consistently
                // MUST calculate BEFORE unsetting store (line 511)!
                try {
                    $original_price = $item->price ?? 0;
                    if ($item->store && isset($item->store)) {
                        $product_discount = self::product_discount_calculate($item, $original_price, $item->store);
                        $discounted_price = $original_price - ($product_discount['discount_amount'] ?? 0);
                        $item['original_price'] = round($original_price, config('round_up_to_digit'));
                        $item['price'] = round($discounted_price, config('round_up_to_digit'));
                    } else {
                        // No store? Keep original price, no discount
                        $item['original_price'] = round($original_price, config('round_up_to_digit'));
                        $item['price'] = round($original_price, config('round_up_to_digit'));
                    }
                } catch (\Exception $e) {
                    // If discount calculation fails, keep original price to prevent order creation failure
                    \Log::warning('Discount calculation failed in product_data_formatting', [
                        'item_id' => $item->id ?? null,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    $item['original_price'] = round($item->price ?? 0, config('round_up_to_digit'));
                    $item['price'] = round($item->price ?? 0, config('round_up_to_digit'));
                }

                // Add store information for delivery logic (highest price vs cheapest store)
                $item['highest_price_store_id'] = $item->highest_price_store_id ?? $item->store_id;
                $item['highest_price_store_name'] = $item->highest_price_store_name ?? $item->store?->name;
                $item['highest_price'] = $item->highest_price ?? $item->price;
                $item['cheapest_available_store_id'] = $item->cheapest_available_store_id ?? $item->store_id;
                $item['cheapest_available_store_name'] = $item->cheapest_available_store_name ?? $item->store?->name;
                // aziz: cheapest_available_price should also account for discounts if item has discount
                $cheapest_base_price = $item->cheapest_available_price ?? $item->price;
                if ($cheapest_base_price != $item->price && $item->discount > 0) {
                    // If cheapest price is different, calculate discount on cheapest price too
                    $cheapest_discount = self::product_discount_calculate($item, $cheapest_base_price, $item->store);
                    $item['cheapest_available_price'] = round($cheapest_base_price - $cheapest_discount['discount_amount'], config('round_up_to_digit'));
                } else {
                    $item['cheapest_available_price'] = round($cheapest_base_price, config('round_up_to_digit'));
                }
                $item['delivery_store_id'] = $item->delivery_store_id ?? $item->store_id;
                $item['total_available_stores'] = $item->total_available_stores ?? 1;
                $item['has_multiple_stores'] = $item->has_multiple_stores ?? false;

                $item->store['self_delivery_system'] = (int) $item->store->sub_self_delivery;

                $item['nutritions_name']= $item?->nutritions ? Nutrition::whereIn('id',$item?->nutritions->pluck('id') )->pluck('nutrition') : null;
                $item['allergies_name']= $item?->allergies ?Allergy::whereIn('id',$item?->allergies->pluck('id') )->pluck('allergy') : null;
                $item['generic_name']= $item?->generic ? GenericName::whereIn('id',$item?->generic->pluck('id') )->pluck('generic_name'): null ;
                
                // Principal Backend Architect: Add item_code to payload (orphan field reclamation) 🔥
                $item['item_code'] = $item->item_code ?? null;

                // aziz: Add allergens information (structured) to item response 🔥
                // Load allergies relationship if not already loaded
                // BULLETPROOF FIX: Check if item is object before calling relationLoaded() 🔥
                if ($isObject && $item instanceof \Illuminate\Database\Eloquent\Model) {
                    if (!$item->relationLoaded('allergies')) {
                        $item->load('allergies');
                    }
                }
                $allergens = data_get($item, 'allergens', []);
                // Always include allergens array (even if empty) and helper flags
                $item['allergens'] = $allergens;
                $allergenFlags = $item->allergen_flags ?? [];
                $item['allergen_free'] = $allergenFlags['allergen_free'] ?? true;
                $item['contains_nuts'] = $allergenFlags['contains_nuts'] ?? false;
                $item['contains_gluten'] = $allergenFlags['contains_gluten'] ?? false;
                $item['contains_dairy'] = $allergenFlags['contains_dairy'] ?? false;
                $item['contains_eggs'] = $allergenFlags['contains_eggs'] ?? false;

                // aziz: Add nutrition information (structured) to item response 🔥
                // Load itemNutritionValue relationship if not already loaded
                // BULLETPROOF FIX: Check if item is object before calling relationLoaded() 🔥
                if ($isObject && $item instanceof \Illuminate\Database\Eloquent\Model) {
                    if (!$item->relationLoaded('itemNutritionValue')) {
                        $item->load('itemNutritionValue');
                    }
                }
                $nutrition = data_get($item, 'nutrition', []);
                // Only include nutrition object if it has data
                if (!empty($nutrition)) {
                    $item['nutrition'] = $nutrition;
                    $item['nutrition_per_100g'] = data_get($item, 'nutrition_per_100g', false);
                    $item['nutrition_source'] = data_get($item, 'nutrition_source', null);
                }

                // aziz: Add dietary information to item response 🔥
                // Load allergies relationship if not already loaded (needed for dietary calculation)
                // BULLETPROOF FIX: Check if item is object before calling relationLoaded() 🔥
                if ($isObject && $item instanceof \Illuminate\Database\Eloquent\Model) {
                    if (!$item->relationLoaded('allergies')) {
                        $item->load('allergies');
                    }
                }
                $item['dietary'] = data_get($item, 'dietary', []);

                // aziz: Add tags to item response 🔥
                // Load tags relationship if not already loaded
                // BULLETPROOF FIX: Check if item is object before calling relationLoaded() 🔥
                $tags = [];
                if ($isObject && $item instanceof \Illuminate\Database\Eloquent\Model) {
                    if (!$item->relationLoaded('tags')) {
                        $item->load('tags');
                    }
                    if ($item->tags) {
                        $tags = $item->tags->map(function($tag) {
                            return [
                                'id' => $tag->id,
                                'tag' => $tag->tag,
                            ];
                        })->toArray();
                    }
                } else {
                    // If array, tags should already be formatted
                    $tags = data_get($item, 'tags', []);
                }
                $item['tags'] = $tags;

                // aziz: Add availability information to item response 🔥
                $item['availability'] = $item->availability ?? [];

                unset($item['nutritions']);
                unset($item['allergies']);
                unset($item['generic']);
                unset($item['pharmacy_item_details']);
                unset($item['store']);
                unset($item['rating']);
                // aziz: CRITICAL - Remove cost from multi-item API responses - customers should NEVER see wholesale costs! 💰
                unset($item['cost']);
                array_push($storage, $item);
            }
            $data = $storage;
        } else {
            $variations = [];
            $categories = [];
            // aziz: Handle null category_ids gracefully (prevent crash when item has no categories) 💀
            $categoryIdsDecoded = json_decode($data['category_ids'] ?? '[]');
            if ($categoryIdsDecoded && (is_array($categoryIdsDecoded) || is_object($categoryIdsDecoded))) {
                foreach ($categoryIdsDecoded as $value) {
                    $category_name = Category::where('id',$value->id)->pluck('name');
                    $categories[] = ['id' => (string)$value->id, 'position' => $value->position ?? 0, 'name'=>data_get($category_name,'0','NA')];
                }
            }
            $data['category_ids'] = $categories;

            $data['attributes'] = json_decode($data['attributes'] ?? '[]');
            // aziz: CRITICAL FIX - Ensure choice_options is always array, never null (prevents Flutter null check crash) 💀
            $data['choice_options'] = json_decode($data['choice_options'] ?? '[]', true) ?? [];
            // aziz: Handle null add_ons gracefully 💀
            $addOnsIds = json_decode($data['add_ons'] ?? '[]', true);
            $data['add_ons'] = self::addon_data_formatting(AddOn::whereIn('id', is_array($addOnsIds) ? $addOnsIds : [])->active()->get(), true, $trans, $local);
            // aziz: Handle null variations gracefully 💀
            $variationsData = json_decode($data['variations'] ?? '[]', true);
            if (is_array($variationsData)) {
                foreach ($variationsData as $var) {
                    array_push($variations, [
                        'type' => $var['type'] ?? '',
                        'price' => (float)($var['price'] ?? 0),
                        'stock' => (int)($var['stock'] ?? 0)
                    ]);
                }
            }
            // BULLETPROOF FIX: Use data_get() for safe property access (works on both arrays and objects) 🔥
            // Ensure $isDataObject is defined for this section
            if (!isset($isDataObject)) {
                $isDataObject = is_object($data) && $data instanceof \Illuminate\Database\Eloquent\Model;
            }
            if (data_get($data, 'title')) {
                $data['name'] = data_get($data, 'title');
                if (is_array($data)) {
                    unset($data['title']);
                } elseif (is_object($data)) {
                    unset($data->title);
                }
            }
            if (data_get($data, 'start_time')) {
                $startTime = data_get($data, 'start_time');
                if (is_object($startTime) && method_exists($startTime, 'format')) {
                    $data['available_time_starts'] = $startTime->format('H:i');
                } elseif (is_string($startTime)) {
                    $data['available_time_starts'] = $startTime;
                }
                if (is_array($data)) {
                    unset($data['start_time']);
                } elseif (is_object($data)) {
                    unset($data->start_time);
                }
            }
            if (data_get($data, 'end_time')) {
                $endTime = data_get($data, 'end_time');
                if (is_object($endTime) && method_exists($endTime, 'format')) {
                    $data['available_time_ends'] = $endTime->format('H:i');
                } elseif (is_string($endTime)) {
                    $data['available_time_ends'] = $endTime;
                }
                if (is_array($data)) {
                    unset($data['end_time']);
                } elseif (is_object($data)) {
                    unset($data->end_time);
                }
            }
            if (data_get($data, 'start_date')) {
                $startDate = data_get($data, 'start_date');
                if (is_object($startDate) && method_exists($startDate, 'format')) {
                    $data['available_date_starts'] = $startDate->format('Y-m-d');
                } elseif (is_string($startDate)) {
                    $data['available_date_starts'] = $startDate;
                }
                if (is_array($data)) {
                    unset($data['start_date']);
                } elseif (is_object($data)) {
                    unset($data->start_date);
                }
            }
            if (data_get($data, 'end_date')) {
                $endDate = data_get($data, 'end_date');
                if (is_object($endDate) && method_exists($endDate, 'format')) {
                    $data['available_date_ends'] = $endDate->format('Y-m-d');
                } elseif (is_string($endDate)) {
                    $data['available_date_ends'] = $endDate;
                }
                if (is_array($data)) {
                    unset($data['end_date']);
                } elseif (is_object($data)) {
                    unset($data->end_date);
                }
            }
            $data['variations'] = $variations;
            // aziz: Always return array, never empty string - Flutter expects array! 🔥
            // aziz: FIX - Access model property correctly, not array key! 💀
            // BULLETPROOF FIX: Use data_get() for safe property access 🔥
            $foodVariationsRaw = data_get($data, 'food_variations');
            $foodVariationsDecoded = $foodVariationsRaw ? (json_decode($foodVariationsRaw, true) ?: []) : [];
            // aziz: Transform food_variations to Flutter's expected format 🔥
            $data['food_variations'] = self::transform_food_variations_for_flutter($foodVariationsDecoded, $local);
            
            // aziz: Check if item requires customization (can't add directly to cart) 🔥
            // Item requires customization if:
            // 1. Has required food_variations (required=true OR min > 0)
            // 2. Has add-ons available
            // 3. Has choice_options (old system)
            // 4. Has variations (old system)
            $requiresCustomization = false;
            
            // Check food_variations for required variations
            if (!empty($data['food_variations']) && is_array($data['food_variations'])) {
                foreach ($data['food_variations'] as $variation) {
                    if (isset($variation['required']) && $variation['required'] === true) {
                        $requiresCustomization = true;
                        break;
                    }
                    if (isset($variation['min']) && $variation['min'] > 0) {
                        $requiresCustomization = true;
                        break;
                    }
                }
            }
            
            // Check add-ons
            if (!$requiresCustomization && !empty($data['add_ons']) && is_array($data['add_ons']) && count($data['add_ons']) > 0) {
                $requiresCustomization = true;
            }
            
            // Check choice_options (old system)
            if (!$requiresCustomization && !empty($data['choice_options']) && is_array($data['choice_options']) && count($data['choice_options']) > 0) {
                $requiresCustomization = true;
            }
            
            // Check variations (old system)
            if (!$requiresCustomization && !empty($data['variations']) && is_array($data['variations']) && count($data['variations']) > 0) {
                $requiresCustomization = true;
            }
            
            $data['requires_customization'] = $requiresCustomization;
            $data['can_add_directly'] = !$requiresCustomization; // Helper field for Flutter convenience
            
            // aziz: Format presets for food module - popular combinations 🔥
            // aziz: FIX - Always load presets if not loaded, don't rely on relationLoaded check! 💀
            // BULLETPROOF FIX: Check if data is object before calling relationLoaded() 🔥
            $presetsCollection = null;
            $isDataObject = is_object($data) && $data instanceof \Illuminate\Database\Eloquent\Model;
            if ($isDataObject) {
                if (!$data->relationLoaded('presets')) {
                    $data->load('presets');
                }
                // aziz: CRITICAL - Get presets collection first, then unset relationship to prevent Laravel serialization! 💀
                $presetsCollection = $data->presets;
                $data->unsetRelation('presets');
            } else {
                // If array, presets should already be in the data
                $presetsCollection = data_get($data, 'presets');
            }
            // aziz: Filter only active presets (status = 1) 🔥
            // BULLETPROOF FIX: Handle both collections and arrays 🔥
            if ($presetsCollection) {
                if (is_object($presetsCollection) && method_exists($presetsCollection, 'filter')) {
                    $presetsCollection = $presetsCollection->filter(function($preset) {
                        return (is_object($preset) ? ($preset->status ?? 0) : ($preset['status'] ?? 0)) == 1;
                    });
                } elseif (is_array($presetsCollection)) {
                    $presetsCollection = array_filter($presetsCollection, function($preset) {
                        return (is_object($preset) ? ($preset->status ?? 0) : ($preset['status'] ?? 0)) == 1;
                    });
                }
            }
            $presetsCount = is_object($presetsCollection) && method_exists($presetsCollection, 'count') 
                ? $presetsCollection->count() 
                : (is_array($presetsCollection) ? count($presetsCollection) : 0);
            if ($presetsCollection && $presetsCount > 0) {
                $data['presets'] = $presetsCollection->map(function($preset) use ($local, $data) {
                    // aziz: preset_data is cast as 'array' in model, so Laravel auto-decodes JSON 🔥
                    // But handle case where it might still be a string (backward compatibility)
                    $presetData = $preset->preset_data ?? [];
                    if (is_string($presetData)) {
                        $presetData = json_decode($presetData, true) ?? [];
                    }
                    
                    // aziz: Enrich preset_data choices with Arabic/English translations from food_variations 🔥
                    if (!empty($presetData['choice_groups']) && !empty($data['food_variations'])) {
                        $presetData['choice_groups'] = self::enrichPresetChoicesWithTranslations(
                            $presetData['choice_groups'],
                            $data['food_variations']
                        );
                    }
                    
                    return [
                        'id' => $preset->id,
                        'external_preset_id' => $preset->external_preset_id,
                        'name' => $local === 'ar' ? ($preset->name_ar ?: ($preset->name_en ?: 'Preset ' . $preset->id)) : ($preset->name_en ?: ($preset->name_ar ?: 'Preset ' . $preset->id)),
                        'name_ar' => $preset->name_ar ?: '',
                        'name_en' => $preset->name_en ?: ($preset->name_ar ?: ''),
                        'price' => (float)$preset->price,
                        'preset_data' => $presetData, // Enriched with translations
                        'status' => (int)$preset->status,
                    ];
                })->toArray();
            } else {
                $data['presets'] = [];
            }
            // aziz: Fixed null checks - store/module might not exist 🛡️
            // BULLETPROOF FIX: Use data_get() for all property access 🔥
            $data['store_name'] = data_get($data, 'store.name', '');
            $data['is_campaign'] = (int)(data_get($data, 'store.campaigns_count', 0) > 0);
            $data['module_type'] = data_get($data, 'module.module_type', '');
            $data['zone_id'] = data_get($data, 'store.zone_id');
            $itemId = data_get($data, 'id');
            $running_flash_sale = null;
            if ($itemId) {
                $running_flash_sale = FlashSaleItem::Active()->whereHas('flashSale', function ($query) {
                    $query->Active()->Running();
                })
                    ->where(['item_id' => $itemId])->first();
            }
            $data['flash_sale'] = (int) (($running_flash_sale) ? 1 : 0);
            $data['stock'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->available_stock : data_get($data, 'stock', 0);
            $data['discount'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->discount : data_get($data, 'discount', 0);
            $data['discount_type'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->discount_type : data_get($data, 'discount_type', 'percent');
            $storeForDiscount = $isDataObject ? $data->store : data_get($data, 'store');
            $data['store_discount'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? 0 : (self::get_store_discount($storeForDiscount) ? data_get($storeForDiscount, 'discount.discount', 0) : 0);
            // aziz: Fixed null check - store might not exist 🛡️
            $data['schedule_order'] = data_get($data, 'store.schedule_order', 0);
            $ratingData = data_get($data, 'rating');
            $data['rating_count'] = (int)($ratingData ? array_sum(json_decode($ratingData, true) ?: []) : 0);
            $data['avg_rating'] = (float)(data_get($data, 'avg_rating', 0));
            // BULLETPROOF FIX: Safe explode() with null check 🔥
            $deliveryTime = data_get($data, 'store.delivery_time', '');
            if ($deliveryTime) {
                $deliveryTimeParts = explode('-', (string)$deliveryTime);
                $data['min_delivery_time'] = isset($deliveryTimeParts[0]) ? (int)$deliveryTimeParts[0] : 0;
                $data['max_delivery_time'] = isset($deliveryTimeParts[1]) ? (int)$deliveryTimeParts[1] : 0;
            } else {
                $data['min_delivery_time'] = 0;
                $data['max_delivery_time'] = 0;
            }
            $data['common_condition_id'] = (int) data_get($data, 'pharmacy_item_details.common_condition_id', 0);
            $data['brand_id'] = (int) data_get($data, 'ecommerce_item_details.brand_id', 0);
            $data['is_basic'] = (int) data_get($data, 'pharmacy_item_details.is_basic', 0);
            $data['is_prescription_required'] = (int) data_get($data, 'pharmacy_item_details.is_prescription_required', 0);
            // Aziz: CRITICAL - Load store relationship if not already loaded (needed for discount calc) 💰
            // Some ProductLogic methods use whereHas but don't load the relationship, causing discount to be skipped
            // BULLETPROOF FIX: Check if data is object before calling relationLoaded() 🔥
            if ($isDataObject) {
                if (!$data->relationLoaded('store') && data_get($data, 'store_id')) {
                    $data->load('store');
                }
            }
            
            $data['halal_tag_status'] = (int) data_get($data, 'store.storeConfig.halal_tag_status', 0);

            // Aziz: FIX - Calculate discounted price and update price field 💰
            // This ensures all APIs (brands, items, search) return discounted prices consistently
            // MUST calculate BEFORE unsetting store!
            // BULLETPROOF FIX: Use data_get() for all property access 🔥
            try {
                $original_price = (float) data_get($data, 'price', 0);
                $storeForDiscount = $isDataObject ? $data->store : data_get($data, 'store');
                if ($storeForDiscount) {
                    $product_discount = self::product_discount_calculate($data, $original_price, $storeForDiscount);
                    $discounted_price = $original_price - ($product_discount['discount_amount'] ?? 0);
                    $data['original_price'] = round($original_price, config('round_up_to_digit'));
                    $data['price'] = round($discounted_price, config('round_up_to_digit'));
                } else {
                    // No store? Keep original price, no discount
                    $data['original_price'] = round($original_price, config('round_up_to_digit'));
                    $data['price'] = round($original_price, config('round_up_to_digit'));
                }
            } catch (\Exception $e) {
                // If discount calculation fails, keep original price to prevent order creation failure
                \Log::warning('Discount calculation failed in product_data_formatting (single)', [
                    'item_id' => data_get($data, 'id'),
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                $price = (float) data_get($data, 'price', 0);
                $data['original_price'] = round($price, config('round_up_to_digit'));
                $data['price'] = round($price, config('round_up_to_digit'));
            }

            // Add store information for delivery logic (highest price vs cheapest store)
            // BULLETPROOF FIX: Use data_get() for all property access 🔥
            $data['highest_price_store_id'] = data_get($data, 'highest_price_store_id', data_get($data, 'store_id'));
            $data['highest_price_store_name'] = data_get($data, 'highest_price_store_name', data_get($data, 'store.name'));
            $data['highest_price'] = data_get($data, 'highest_price', data_get($data, 'price', 0));
            $data['cheapest_available_store_id'] = data_get($data, 'cheapest_available_store_id', data_get($data, 'store_id'));
            $data['cheapest_available_store_name'] = data_get($data, 'cheapest_available_store_name', data_get($data, 'store.name'));
            $data['cheapest_available_price'] = data_get($data, 'cheapest_available_price', data_get($data, 'price', 0));
            $data['delivery_store_id'] = data_get($data, 'delivery_store_id', data_get($data, 'store_id'));
            $data['total_available_stores'] = data_get($data, 'total_available_stores', 1);
            $data['has_multiple_stores'] = data_get($data, 'has_multiple_stores', false);

            // BULLETPROOF FIX: Safe access to relationships (works for both objects and arrays) 🔥
            $nutritions = $isDataObject ? $data->nutritions : data_get($data, 'nutritions');
            $data['nutritions_name'] = ($nutritions && is_object($nutritions) && method_exists($nutritions, 'pluck')) 
                ? Nutrition::whereIn('id', $nutritions->pluck('id'))->pluck('nutrition') 
                : null;
            
            $allergies = $isDataObject ? $data->allergies : data_get($data, 'allergies');
            $data['allergies_name'] = ($allergies && is_object($allergies) && method_exists($allergies, 'pluck'))
                ? Allergy::whereIn('id', $allergies->pluck('id'))->pluck('allergy')
                : null;
            
            $generic = $isDataObject ? $data->generic : data_get($data, 'generic');
            $data['generic_name'] = ($generic && is_object($generic) && method_exists($generic, 'pluck'))
                ? GenericName::whereIn('id', $generic->pluck('id'))->pluck('generic_name')
                : null;

            // aziz: Add allergens information (structured) to item response 🔥
            // Load allergies relationship if not already loaded
            // BULLETPROOF FIX: Check if data is object before calling relationLoaded() 🔥
            if ($isDataObject) {
                if (!$data->relationLoaded('allergies')) {
                    $data->load('allergies');
                }
            }
            $allergens = data_get($data, 'allergens', []);
            // Always include allergens array (even if empty) and helper flags
            $data['allergens'] = $allergens;
            $allergenFlags = data_get($data, 'allergen_flags', []);
            $data['allergen_free'] = $allergenFlags['allergen_free'] ?? true;
            $data['contains_nuts'] = $allergenFlags['contains_nuts'] ?? false;
            $data['contains_gluten'] = $allergenFlags['contains_gluten'] ?? false;
            $data['contains_dairy'] = $allergenFlags['contains_dairy'] ?? false;
            $data['contains_eggs'] = $allergenFlags['contains_eggs'] ?? false;

            // aziz: Add nutrition information (structured) to item response 🔥
            // Load itemNutritionValue relationship if not already loaded
            // BULLETPROOF FIX: Check if data is object before calling relationLoaded() 🔥
            if ($isDataObject) {
                if (!$data->relationLoaded('itemNutritionValue')) {
                    $data->load('itemNutritionValue');
                }
            }
            $nutrition = data_get($data, 'nutrition', []);
            // Only include nutrition object if it has data
            if (!empty($nutrition)) {
                $data['nutrition'] = $nutrition;
                $data['nutrition_per_100g'] = data_get($data, 'nutrition_per_100g', false);
                $data['nutrition_source'] = data_get($data, 'nutrition_source', null);
            }

            // aziz: Add dietary information to item response 🔥
            // Load allergies relationship if not already loaded (needed for dietary calculation)
            // BULLETPROOF FIX: Check if data is object before calling relationLoaded() 🔥
            if ($isDataObject) {
                if (!$data->relationLoaded('allergies')) {
                    $data->load('allergies');
                }
            }
            $data['dietary'] = data_get($data, 'dietary', []);

            // aziz: Add tags to item response 🔥
            // Load tags relationship if not already loaded
            // BULLETPROOF FIX: Check if data is object before calling relationLoaded() 🔥
            $tags = [];
            if ($isDataObject) {
                if (!$data->relationLoaded('tags')) {
                    $data->load('tags');
                }
                if ($data->tags) {
                    $tags = $data->tags->map(function($tag) {
                        return [
                            'id' => $tag->id,
                            'tag' => $tag->tag,
                        ];
                    })->toArray();
                }
            } else {
                // If array, tags should already be formatted
                $tags = data_get($data, 'tags', []);
            }
            $data['tags'] = $tags;

            // aziz: Add availability information to item response 🔥
            // BULLETPROOF FIX: Use data_get() for safe property access 🔥
            $data['availability'] = data_get($data, 'availability', []);

            if($temp_product == true){
                // BULLETPROOF FIX: Use data_get() for safe property access 🔥
                $tagIds = json_decode(data_get($data, 'tag_ids', '[]'), true) ?: [];
                $data['tags'] = !empty($tagIds) ? Tag::whereIn('id', $tagIds)->get(['tag','id']) : [];
                $nutritionIds = json_decode(data_get($data, 'nutrition_ids', '[]'), true) ?: [];
                $data['nutritions_data'] = !empty($nutritionIds) ? Nutrition::whereIn('id', $nutritionIds)->get(['nutrition','id']) : [];
                $allergyIds = json_decode(data_get($data, 'allergy_ids', '[]'), true) ?: [];
                $data['allergies_data'] = !empty($allergyIds) ? Allergy::whereIn('id', $allergyIds)->get(['allergy','id']) : [];
                $data['generic_name_data']=GenericName::whereIn('id',json_decode($data?->generic_ids) )->get(['generic_name','id']);
            }

            // BULLETPROOF FIX: Safe access to store property 🔥
            $storeForSelfDelivery = $isDataObject ? $data->store : data_get($data, 'store');
            if ($storeForSelfDelivery) {
                if (is_array($data)) {
                    $data['store']['self_delivery_system'] = (int) data_get($storeForSelfDelivery, 'sub_self_delivery', 0);
                } elseif (is_object($data)) {
                    if (!isset($data->store)) {
                        $data->store = [];
                    }
                    if (is_array($data->store)) {
                        $data->store['self_delivery_system'] = (int) data_get($storeForSelfDelivery, 'sub_self_delivery', 0);
                    } elseif (is_object($data->store)) {
                        $data->store->self_delivery_system = (int) data_get($storeForSelfDelivery, 'sub_self_delivery', 0);
                    }
                }
            }

            // aziz: Add dietary information to item response 🔥
            // Load allergies relationship if not already loaded (needed for dietary calculation)
            // BULLETPROOF FIX: Check if data is object before calling relationLoaded() 🔥
            if ($isDataObject) {
                if (!$data->relationLoaded('allergies')) {
                    $data->load('allergies');
                }
            }
            $data['dietary'] = data_get($data, 'dietary', []);

            // aziz: Add availability information to item response 🔥
            $data['availability'] = data_get($data, 'availability', []);

            unset($data['pharmacy_item_details']);
            unset($data['store']);
            unset($data['rating']);
            unset($data['nutritions']);
            unset($data['allergies']);
            unset($data['generic']);
            // aziz: CRITICAL - Remove cost from single-item API responses - customers should NEVER see wholesale costs! 💰
            // This prevents Flutter app from calculating fake discounts as (price-cost)/price
            unset($data['cost']);

        }

        return $data;
    }

    public static function product_data_formatting_translate($data, $multi_data = false, $trans = false, $local = 'en')
    {
        $storage = [];
        if ($multi_data == true) {
            foreach ($data as $item) {
                $variations = [];
                if ($item->title) {
                    $item['name'] = $item->title;
                    unset($item['title']);
                }
                if ($item->start_time) {
                    $item['available_time_starts'] = $item->start_time->format('H:i');
                    unset($item['start_time']);
                }
                if ($item->end_time) {
                    $item['available_time_ends'] = $item->end_time->format('H:i');
                    unset($item['end_time']);
                }

                if ($item->start_date) {
                    $item['available_date_starts'] = $item->start_date->format('Y-m-d');
                    unset($item['start_date']);
                }
                if ($item->end_date) {
                    $item['available_date_ends'] = $item->end_date->format('Y-m-d');
                    unset($item['end_date']);
                }
                $item['recommended'] =(int) $item->recommended;
                $categories = [];
                foreach (json_decode($item['category_ids']) as $value) {
                    $categories[] = ['id' => (string)$value->id, 'position' => $value->position];
                }
                $item['category_ids'] = $categories;
                $item['attributes'] = json_decode($item['attributes']);
                // aziz: CRITICAL FIX - Ensure choice_options is always array, never null (prevents Flutter null check crash) 💀
                $item['choice_options'] = json_decode($item['choice_options'] ?? '[]', true) ?? [];
                // aziz: Fix null add_ons crash - whereIn can't handle null, needs array! 💀
                $addOnIds = json_decode($item['add_ons'] ?? '[]', true) ?? [];
                $item['add_ons'] = self::addon_data_formatting(AddOn::withoutGlobalScope('translate')->whereIn('id', $addOnIds)->active()->get(), true, $trans, $local);
                foreach (json_decode($item['variations'], true) as $var) {
                    array_push($variations, [
                        'type' => $var['type'],
                        'price' => (float)$var['price'],
                        'stock' => (int)($var['stock'] ?? 0)
                    ]);
                }
                $item['variations'] = $variations;
                // aziz: Always return array, never empty string - Flutter expects array! 🔥
                $item['food_variations'] = $item['food_variations'] ? (json_decode($item['food_variations'], true) ?: []) : [];
                // aziz: Fixed null checks - store/module might not exist 🛡️
                $item['module_type'] = $item->module?->module_type ?? '';
                $item['store_name'] = $item->store?->name ?? '';
                $item['zone_id'] = $item->store?->zone_id ?? null;
                $running_flash_sale = FlashSaleItem::Active()->whereHas('flashSale', function ($query) {
                    $query->Active()->Running();
                })
                    ->where(['item_id' => $item['id']])->first();
                $item['flash_sale'] =(int) (($running_flash_sale) ? 1 :0);
                $item['stock'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->available_stock : $item['stock'];
                $item['discount'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->discount : $item['discount'];
                $item['discount_type'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->discount_type : $item['discount_type'];
                $item['store_discount'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? 0 : (self::get_store_discount($item->store) ? $item->store?->discount->discount : 0);
                // aziz: Fixed null check - store might not exist 🛡️
                $item['schedule_order'] = $item->store?->schedule_order ?? 0;
                // aziz: CRITICAL FIX - Use getTax() method to get proper tax (checks item tax, tax class, store tax) 🔥
                $item['tax'] = (float)($item->getTax() ?? 0);
                $item['rating_count'] = (int)($item->rating ? array_sum(json_decode($item->rating, true)) : 0);
                $item['avg_rating'] = (float)($item->avg_rating ? $item->avg_rating : 0);
                $item['recommended'] =(int) $item->recommended;

                $item['common_condition_id'] =  (int) $item->pharmacy_item_details?->common_condition_id ?? 0;
                $item['brand_id'] =  (int) $item->ecommerce_item_details?->brand_id ?? 0;
                $item['is_basic'] =  (int) $item->pharmacy_item_details?->is_basic ?? 0;
                $item['is_prescription_required'] =  (int) $item->pharmacy_item_details?->is_prescription_required ?? 0;
                
                // Aziz: CRITICAL - Load store relationship if not already loaded (needed for discount calc) 💰
                if (!$item->relationLoaded('store') && $item->store_id) {
                    $item->load('store');
                }
                
                // aziz: Fixed null check - store might not exist, use null-safe operator 🛡️
                $item['halal_tag_status'] =  (int) ($item->store?->storeConfig?->halal_tag_status ?? 0);

                // Aziz: FIX - Calculate discounted price and update price field 💰
                // This ensures product_data_formatting_translate also returns discounted prices consistently
                // MUST calculate BEFORE unsetting store!
                try {
                    $original_price = $item->price ?? 0;
                    if ($item->store && isset($item->store)) {
                        $product_discount = self::product_discount_calculate($item, $original_price, $item->store);
                        $discounted_price = $original_price - ($product_discount['discount_amount'] ?? 0);
                        $item['original_price'] = round($original_price, config('round_up_to_digit'));
                        $item['price'] = round($discounted_price, config('round_up_to_digit'));
                    } else {
                        // No store? Keep original price, no discount
                        $item['original_price'] = round($original_price, config('round_up_to_digit'));
                        $item['price'] = round($original_price, config('round_up_to_digit'));
                    }
                } catch (\Exception $e) {
                    // If discount calculation fails, keep original price to prevent order creation failure
                    \Log::warning('Discount calculation failed in product_data_formatting_translate', [
                        'item_id' => $item->id ?? null,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    $item['original_price'] = round($item->price ?? 0, config('round_up_to_digit'));
                    $item['price'] = round($item->price ?? 0, config('round_up_to_digit'));
                }

                if ($trans) {
                    $item['translations'][] = [
                        'translationable_type' => 'App\Models\Item',
                        'translationable_id' => $item->id,
                        'locale' => 'en',
                        'key' => 'name',
                        'value' => $item->name
                    ];

                    $item['translations'][] = [
                        'translationable_type' => 'App\Models\Item',
                        'translationable_id' => $item->id,
                        'locale' => 'en',
                        'key' => 'description',
                        'value' => $item->description
                    ];
                }

                if (count($item['translations']) > 0) {
                    foreach ($item['translations'] as $translation) {
                        if ($translation['locale'] == $local) {
                            if ($translation['key'] == 'name') {
                                $item['name'] = $translation['value'];
                            }

                            if ($translation['key'] == 'title') {
                                $item['name'] = $translation['value'];
                            }

                            if ($translation['key'] == 'description') {
                                $item['description'] = $translation['value'];
                            }
                        }
                    }
                }
                if (!$trans) {
                    unset($item['translations']);
                }

                $item['nutritions_name']= $item?->nutritions ? Nutrition::whereIn('id',$item?->nutritions->pluck('id') )->pluck('nutrition') : null;
                $item['allergies_name']= $item?->allergies ?Allergy::whereIn('id',$item?->allergies->pluck('id') )->pluck('allergy') : null;
                $item['generic_name']= $item?->generic ? GenericName::whereIn('id',$item?->generic->pluck('id') )->pluck('generic_name'): null ;

                unset($item['nutritions']);
                unset($item['allergies']);
                unset($item['generic']);
                unset($item['ecommerce_item_details']);
                unset($item['pharmacy_item_details']);
                unset($item['store']);
                unset($item['rating']);
                array_push($storage, $item);
            }
            $data = $storage;
        } else {
            $variations = [];
            $categories = [];
            foreach (json_decode($data['category_ids']) as $value) {
                $categories[] = ['id' => (string)$value->id, 'position' => $value->position];
            }
            $data['category_ids'] = $categories;

            $data['attributes'] = json_decode($data['attributes']);
            // aziz: CRITICAL FIX - Ensure choice_options is always array, never null (prevents Flutter null check crash) 💀
            $data['choice_options'] = json_decode($data['choice_options'] ?? '[]', true) ?? [];
            $data['add_ons'] = self::addon_data_formatting(AddOn::whereIn('id', json_decode($data['add_ons']))->active()->get(), true, $trans, $local);
            foreach (json_decode($data['variations'], true) as $var) {
                array_push($variations, [
                    'type' => $var['type'],
                    'price' => (float)$var['price'],
                    'stock' => (int)($var['stock'] ?? 0)
                ]);
            }
            if ($data->title) {
                $data['name'] = $data->title;
                unset($data['title']);
            }
            if ($data->start_time) {
                $data['available_time_starts'] = $data->start_time->format('H:i');
                unset($data['start_time']);
            }
            if ($data->end_time) {
                $data['available_time_ends'] = $data->end_time->format('H:i');
                unset($data['end_time']);
            }
            if ($data->start_date) {
                $data['available_date_starts'] = $data->start_date->format('Y-m-d');
                unset($data['start_date']);
            }
            if ($data->end_date) {
                $data['available_date_ends'] = $data->end_date->format('Y-m-d');
                unset($data['end_date']);
            }
            $data['variations'] = $variations;
            // aziz: Always return array, never empty string - Flutter expects array! 🔥
            // aziz: FIX - Access model property correctly, not array key! 💀
            $foodVariationsRaw = $data->food_variations ?? null;
            $foodVariationsDecoded = $foodVariationsRaw ? (json_decode($foodVariationsRaw, true) ?: []) : [];
            // aziz: Transform food_variations to Flutter's expected format 🔥
            $data['food_variations'] = self::transform_food_variations_for_flutter($foodVariationsDecoded, $local);
            // aziz: Fixed null checks - store/module might not exist 🛡️
            $data['store_name'] = $data->store?->name ?? '';
            $data['module_type'] = $data->module?->module_type ?? '';
            $data['zone_id'] = $data->store?->zone_id ?? null;
            $running_flash_sale = FlashSaleItem::Active()->whereHas('flashSale', function ($query) {
                $query->Active()->Running();
            })
                ->where(['item_id' => $data['id']])->first();
            $data['flash_sale'] =(int) (($running_flash_sale) ? 1 :0);
            $data['stock'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->available_stock : $data['stock'];
            $data['discount'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->discount : $data['discount'];
            $data['discount_type'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? $running_flash_sale->discount_type : $data['discount_type'];
            $data['store_discount'] = ($running_flash_sale && ($running_flash_sale->available_stock > 0)) ? 0 : (self::get_store_discount($data->store) ? $data->store?->discount->discount : 0);
            // aziz: Fixed null check - store might not exist 🛡️
            $data['schedule_order'] = $data->store?->schedule_order ?? 0;
            $data['rating_count'] = (int)($data->rating ? array_sum(json_decode($data->rating, true)) : 0);
            $data['avg_rating'] = (float)($data->avg_rating ? $data->avg_rating : 0);

            $data['common_condition_id'] =  (int) $data->pharmacy_item_details?->common_condition_id ?? 0;
            $data['brand_id'] =  (int) $data->ecommerce_item_details?->brand_id ?? 0;
            $data['is_basic'] =  (int) $data->pharmacy_item_details?->is_basic ?? 0;
            $data['is_prescription_required'] =  (int) $data->pharmacy_item_details?->is_prescription_required ?? 0;
            
            // Aziz: CRITICAL - Load store relationship if not already loaded (needed for discount calc) 💰
            if (!$data->relationLoaded('store') && $data->store_id) {
                $data->load('store');
            }
            
            // aziz: Fixed null check - store might not exist, use null-safe operator 🛡️
            $data['halal_tag_status'] =  (int) ($data->store?->storeConfig?->halal_tag_status ?? 0);

            // Aziz: FIX - Calculate discounted price and update price field 💰
            // This ensures product_data_formatting_translate also returns discounted prices consistently
            // MUST calculate BEFORE unsetting store!
            try {
                $original_price = $data->price ?? 0;
                if ($data->store && isset($data->store)) {
                    $product_discount = self::product_discount_calculate($data, $original_price, $data->store);
                    $discounted_price = $original_price - ($product_discount['discount_amount'] ?? 0);
                    $data['original_price'] = round($original_price, config('round_up_to_digit'));
                    $data['price'] = round($discounted_price, config('round_up_to_digit'));
                } else {
                    // No store? Keep original price, no discount
                    $data['original_price'] = round($original_price, config('round_up_to_digit'));
                    $data['price'] = round($original_price, config('round_up_to_digit'));
                }
            } catch (\Exception $e) {
                // If discount calculation fails, keep original price to prevent order creation failure
                \Log::warning('Discount calculation failed in product_data_formatting_translate (single)', [
                    'item_id' => $data->id ?? null,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                $data['original_price'] = round($data->price ?? 0, config('round_up_to_digit'));
                $data['price'] = round($data->price ?? 0, config('round_up_to_digit'));
            }

            if ($trans) {
                $data['translations'][] = [
                    'translationable_type' => 'App\Models\Item',
                    'translationable_id' => $data->id,
                    'locale' => 'en',
                    'key' => 'name',
                    'value' => $data->name
                ];

                $data['translations'][] = [
                    'translationable_type' => 'App\Models\Item',
                    'translationable_id' => $data->id,
                    'locale' => 'en',
                    'key' => 'description',
                    'value' => $data->description
                ];
            }

            if (count($data['translations']) > 0) {
                foreach ($data['translations'] as $translation) {
                    if ($translation['locale'] == $local) {
                        if ($translation['key'] == 'name') {
                            $data['name'] = $translation['value'];
                        }

                        if ($translation['key'] == 'title') {
                            $item['name'] = $translation['value'];
                        }

                        if ($translation['key'] == 'description') {
                            $data['description'] = $translation['value'];
                        }
                    }
                }
            }

            $data['nutritions_name']= $data?->nutritions ? Nutrition::whereIn('id',$data?->nutritions->pluck('id') )->pluck('nutrition') : null;
            $data['allergies_name']= $data?->allergies ?Allergy::whereIn('id',$data?->allergies->pluck('id') )->pluck('allergy') : null;
            $data['generic_name']= $data?->generic ? GenericName::whereIn('id',$data?->generic->pluck('id') )->pluck('generic_name'): null ;


            if (!$trans) {
                unset($data['translations']);
            }
            unset($data['nutritions']);
            unset($data['allergies']);
            unset($data['generic']);
            unset($data['ecommerce_item_details']);
            unset($data['pharmacy_item_details']);
            unset($data['store']);
            unset($data['rating']);
        }

        return $data;
    }

    public static function addon_data_formatting($data, $multi_data = false, $trans = false, $local = 'en')
    {
        $storage = [];
        if ($multi_data == true) {
            foreach ($data as $item) {
                // if ($trans) {
                //     $item['translations'][] = [
                //         'translationable_type' => 'App\Models\AddOn',
                //         'translationable_id' => $item->id,
                //         'locale' => 'en',
                //         'key' => 'name',
                //         'value' => $item->name
                //     ];
                // }
                // if (count($item->translations) > 0) {
                //     foreach ($item['translations'] as $translation) {
                //         if ($translation['locale'] == $local && $translation['key'] == 'name') {
                //             $item['name'] = $translation['value'];
                //         }
                //     }
                // }

                // if (!$trans) {
                //     unset($item['translations']);
                // }

                $storage[] = $item;
            }
            $data = $storage;
        } else if (isset($data)) {
            // if ($trans) {
            //     $data['translations'][] = [
            //         'translationable_type' => 'App\Models\AddOn',
            //         'translationable_id' => $data->id,
            //         'locale' => 'en',
            //         'key' => 'name',
            //         'value' => $data->name
            //     ];
            // }

            // if (count($data->translations) > 0) {
            //     foreach ($data['translations'] as $translation) {
            //         if ($translation['locale'] == $local && $translation['key'] == 'name') {
            //             $data['name'] = $translation['value'];
            //         }
            //     }
            // }

            // if (!$trans) {
            //     unset($data['translations']);
            // }
        }
        return $data;
    }

    public static function category_data_formatting($data, $multi_data = false, $trans = false)
    {
        $storage = [];
        if ($multi_data == true) {
            foreach ($data as $item) {
                if (count($item->translations) > 0) {
                    $item->name = $item->translations[0]['value'];
                }

                if (!$trans) {
                    unset($item['translations']);
                }

                $storage[] = $item;
            }
            $data = $storage;
        } else if (isset($data)) {
            if (count($data->translations) > 0) {
                $data->name = $data->translations[0]['value'];
            }

            if (!$trans) {
                unset($data['translations']);
            }
        }
        return $data;
    }

    public static function parcel_category_data_formatting($data, $multi_data = false)
    {
        $storage = [];
        if ($multi_data == true) {
            foreach ($data as $item) {
                // if (count($item['translations']) > 0) {
                //     $translate = array_column($item['translations']->toArray(), 'value', 'key');
                //     $item['name'] = $translate['name'];
                //     $item['description'] = $translate['description'];
                //     unset($item['translations']);
                // }
                array_push($storage, $item);
            }
            $data = $storage;
        } else {
            // if (count($data['translations']) > 0) {
            //     $translate = array_column($data['translations']->toArray(), 'value', 'key');
            //     $data['title'] = $translate['title'];
            //     $data['description'] = $translate['description'];
            //     unset($data['translations']);
            // }
        }
        return $data;
    }

    public static function basic_campaign_data_formatting($data, $multi_data = false)
    {
        $storage = [];
        if ($multi_data == true) {
            foreach ($data as $item) {
                $variations = [];

                if ($item->start_date) {
                    $item['available_date_starts'] = $item->start_date->format('Y-m-d');
                    unset($item['start_date']);
                }
                if ($item->end_date) {
                    $item['available_date_ends'] = $item->end_date->format('Y-m-d');
                    unset($item['end_date']);
                }

                array_push($storage, $item);
            }
            $data = $storage;
        } else {
            if ($data->start_date) {
                $data['available_date_starts'] = $data->start_date->format('Y-m-d');
                unset($data['start_date']);
            }
            if ($data->end_date) {
                $data['available_date_ends'] = $data->end_date->format('Y-m-d');
                unset($data['end_date']);
            }
        }

        return $data;
    }

    public static function store_data_formatting($data, $multi_data = false)
    {
        // PHASE 3 RESTORATION: Safety net - Check X-Response-Mode header for minimal mode 🔥
        // This ensures that even if controllers bypass Lite Resources, we still respect minimal mode
        $mode = request()->header('X-Response-Mode', 'standard');
        if ($mode === 'minimal' && $multi_data && is_iterable($data)) {
            // Return Lite Resource collection for minimal mode
            return \App\Http\Resources\V1\StoreLiteResource::collection($data);
        }
        
        $locale = app()->getLocale();
        $isArabic = $locale === 'ar';
        
        // aziz: OPTIMIZATION - Batch load orders count and categories for all stores to avoid N+1 🔥
        $storeIds = [];
        if ($multi_data == true && is_iterable($data)) {
            foreach ($data as $item) {
                if ($item instanceof \Illuminate\Database\Eloquent\Model) {
                    $storeIds[] = $item->id;
                } elseif (is_array($item) && isset($item['id'])) {
                    $storeIds[] = $item['id'];
                } elseif (is_object($item) && isset($item->id)) {
                    $storeIds[] = $item->id;
                }
            }
        }
        
        // Batch load orders count for today (only if we have store IDs)
        $ordersTodayCounts = [];
        if (!empty($storeIds)) {
            $ordersToday = \App\Models\Order::whereIn('store_id', $storeIds)
                ->whereDate('created_at', \Carbon\Carbon::today())
                ->selectRaw('store_id, COUNT(*) as count')
                ->groupBy('store_id')
                ->pluck('count', 'store_id')
                ->toArray();
            
            foreach ($storeIds as $storeId) {
                $ordersTodayCounts[$storeId] = $ordersToday[$storeId] ?? 0;
            }
        }
        
        $storage = [];
        if ($multi_data == true) {
            // aziz: Batch load categories for all stores to avoid N+1 🔥
            if (!empty($storeIds) && is_iterable($data)) {
                foreach ($data as $item) {
                    if ($item instanceof \Illuminate\Database\Eloquent\Model && !$item->relationLoaded('categories')) {
                        $item->load(['categories.translations' => function($query) {
                            $query->whereIn('locale', ['ar', 'en'])->where('key', 'name');
                        }]);
                    }
                }
            }
            
            foreach ($data as $item) {

                $item->load('storeConfig');
                $ratings = StoreLogic::calculate_store_rating($item['rating']);
                $item['ratings'] = $item?->rating ?? [];
                unset($item['rating']);
                // aziz: Use rating_count from DB if distribution is empty (synced from API) 🔥
                $distributionTotal = $ratings['total'];
                if ($distributionTotal == 0 && isset($item['rating_count']) && $item['rating_count'] > 0) {
                    // Distribution not available, but we have synced rating_count from API
                    // Keep avg_rating as 0 (can't calculate without distribution) but use synced count
                    $item['avg_rating'] = 0.00; // Will be updated when distribution is available
                    $item['rating_count'] = (int) $item['rating_count'];
                } else {
                    $item['avg_rating'] = $ratings['rating'];
                    $item['rating_count'] = $ratings['total'];
                }
                $item['positive_rating'] = $ratings['positive_rating'];
                $item['total_items'] = $item['items_count'];
                $item['total_campaigns'] = $item['campaigns_count'];
                $item['is_recommended'] = false;
                $item['halal_tag_status'] =   (bool) $item?->storeConfig?->halal_tag_status;
                $extra_packaging_data = \App\Models\BusinessSetting::where('key', 'extra_packaging_data')->first()?->value ?? '';
                $extra_packaging_data =json_decode($extra_packaging_data , true);
                $item['extra_packaging_status'] =   (bool) (!empty($extra_packaging_data) && data_get($extra_packaging_data,$item->module->module_type)=='1')?$item?->storeConfig?->extra_packaging_status:false;
                $item['extra_packaging_amount'] =   (float) (!empty($extra_packaging_data) && (data_get($extra_packaging_data,$item->module->module_type)=='1') && ($item?->storeConfig?->extra_packaging_status == '1'))?$item?->storeConfig?->extra_packaging_amount:0;
                if($item->storeConfig && $item->storeConfig->is_recommended_deleted == 0 ){
                    $item['is_recommended'] = $item->storeConfig->is_recommended;
                }
                $item['self_delivery_system'] = (int) $item->sub_self_delivery;
                // Aziz (24): Explicitly include tiered delivery fee fields for Flutter app 🔥
                $item['first_km_fee'] = (float)($item->first_km_fee ?? 0);
                $item['first_km_distance'] = (float)($item->first_km_distance ?? 0);
                $item['current_opening_time'] = self::getNextOpeningTime($item['schedules']) ?? 'closed';
                
                // aziz: Add detailed schedule information to store response (multi_data) 🔥
                // Load schedules relationship if not already loaded
                if (!$item->relationLoaded('schedules')) {
                    $item->load('schedules');
                }
                
                // Get formatted schedule
                $schedule = $item->schedule ?? [];
                $item['schedule'] = $schedule;
                $item['is_open_now'] = $item->isOpenNow() ?? false;
                $item['next_opening_time'] = $item->getNextOpeningTime() ?? null;
                $item['next_closing_time'] = $item->getNextClosingTime() ?? null;
                $item['timezone'] = 'Asia/Riyadh'; // Default timezone

                // aziz: STRICT DATA CONTRACT - Skip ALL expensive accessors 🔥
                // aziz: delivery accessor calls getEstimatedWaitTime() which queries orders table 💀
                // aziz: badges accessor runs generateBadges() with multiple checks 💀
                // aziz: tags accessor is lightweight but skip for consistency 💀
                // $item['delivery'] = $item->delivery ?? [];
                // $item['status'] = $item->status ?? [];
                // $item['badges'] = $item->badges ?? [];
                // $item['tags'] = $item->tags ?? [];

                unset($item['items_count']);
                unset($item['campaigns_count']);
                unset($item['storeConfig']);
                unset($item['campaigns']);
                unset($item['pivot']);
                
                // aziz: CRITICAL FIX - Convert Eloquent model to array for JSON encoding 🔥
                // aziz: Eloquent models don't serialize properly, causing null values in Flutter 💀
                $itemArray = $item instanceof \Illuminate\Database\Eloquent\Model 
                    ? $item->toArray() 
                    : (array) $item;
                
                // Principal Backend Architect: ENFORCE TYPE-SAFETY - Explicit casting to prevent Flutter type mismatches 🔥
                // These fields MUST be correctly typed before JSON encoding to prevent NoSuchMethodError crashes
                $itemArray['active'] = (bool)($itemArray['active'] ?? false);
                $itemArray['free_delivery'] = (bool)($itemArray['free_delivery'] ?? false);
                $itemArray['status'] = (int)($itemArray['status'] ?? 0);
                $itemArray['minimum_order'] = (float)($itemArray['minimum_order'] ?? 0.0);
                $itemArray['minimum_shipping_charge'] = (float)($itemArray['minimum_shipping_charge'] ?? 0.0);
                $itemArray['maximum_shipping_charge'] = isset($itemArray['maximum_shipping_charge']) ? (float)$itemArray['maximum_shipping_charge'] : null;
                $itemArray['per_km_shipping_charge'] = (float)($itemArray['per_km_shipping_charge'] ?? 0.0);
                
                // aziz: FRONTEND REQUEST - Add missing fields for Popular Stores UI 🔥
                $storeId = $itemArray['id'] ?? null;
                
                // 1. Orders today count and formatted display
                $ordersToday = $storeId ? ($ordersTodayCounts[$storeId] ?? 0) : 0;
                $itemArray['orders_today'] = (int)$ordersToday;
                $itemArray['order_count_display'] = self::formatOrderCount($ordersToday);
                $itemArray['order_count_display_ar'] = self::formatOrderCount($ordersToday, true);
                
                // 2. Trending status (based on featured field)
                $itemArray['is_trending'] = (bool)($itemArray['featured'] ?? 0);
                
                // 3. Categories with translations
                // aziz: Use loaded categories from model (batch loaded above) 🔥
                $categories = [];
                if ($item instanceof \Illuminate\Database\Eloquent\Model && $item->relationLoaded('categories')) {
                    $categories = $item->categories ?? [];
                }
                $itemArray['categories'] = self::formatStoreCategories($categories, $locale);
                $categoryDisplay = self::formatCategoryDisplay($categories, $locale);
                $itemArray['category_display'] = $categoryDisplay['en'];
                $itemArray['category_display_ar'] = $categoryDisplay['ar'];
                
                // 4. Delivery fee display strings (distance-based calculation)
                $freeDelivery = (bool)($itemArray['free_delivery'] ?? false);
                // aziz: Calculate delivery fee based on distance (distance is in meters from ST_Distance_Sphere) 🔥
                // aziz: Get distance from model attributes if not in array (calculated fields might not be in toArray()) 💀
                $distanceInMeters = null;
                if (isset($itemArray['distance'])) {
                    $distanceInMeters = (float)$itemArray['distance'];
                } elseif ($item instanceof \Illuminate\Database\Eloquent\Model) {
                    $distanceInMeters = (float)($item->distance ?? 0);
                }
                $calculatedDeliveryFee = self::calculateDeliveryFeeByDistance($distanceInMeters, $freeDelivery);
                $deliveryFeeDisplay = self::formatDeliveryFee($freeDelivery, $calculatedDeliveryFee, $locale);
                $itemArray['delivery_fee'] = $calculatedDeliveryFee;
                $itemArray['delivery_fee_display'] = $deliveryFeeDisplay['en'];
                $itemArray['delivery_fee_display_ar'] = $deliveryFeeDisplay['ar'];
                $itemArray['minimum_order_for_free_delivery'] = $freeDelivery ? ($itemArray['minimum_order'] ?? 0.0) : null;
                // aziz: Add distance display for frontend (preserve original distance in meters, add km version) 🔥
                if ($distanceInMeters !== null && $distanceInMeters > 0) {
                    $distanceInKm = round($distanceInMeters / 1000, 2);
                    $itemArray['distance_meters'] = round($distanceInMeters, 2); // Preserve original in meters
                    $itemArray['distance'] = $distanceInKm; // Convert to km for display
                    $itemArray['distance_display'] = number_format($distanceInKm, 2) . ' km';
                    $itemArray['distance_display_ar'] = number_format($distanceInKm, 2) . ' كم';
                } else {
                    // If distance not available, set to null
                    $itemArray['distance'] = null;
                    $itemArray['distance_meters'] = null;
                    $itemArray['distance_display'] = null;
                    $itemArray['distance_display_ar'] = null;
                }
                
                array_push($storage, $itemArray);
            }
            $data = $storage;
        } else {
            $data->load('storeConfig');
            $data['is_recommended'] = false;
            $data['minimum_stock_for_warning'] =   (int) $data?->storeConfig?->minimum_stock_for_warning ?? 0;
            $data['halal_tag_status'] =   (bool) $data?->storeConfig?->halal_tag_status;
            $extra_packaging_data = \App\Models\BusinessSetting::where('key', 'extra_packaging_data')->first()?->value ?? '';
            $extra_packaging_data =json_decode($extra_packaging_data , true);
            $data['extra_packaging_status'] =   (bool) (!empty($extra_packaging_data) && data_get($extra_packaging_data ,$data?->module?->module_type))?$data?->storeConfig?->extra_packaging_status:false;
            $data['extra_packaging_amount'] =   (float) (!empty($extra_packaging_data) && (data_get($extra_packaging_data ,$data?->module?->module_type)) && ($data?->storeConfig?->extra_packaging_status == '1'))?$data?->storeConfig?->extra_packaging_amount:0;
            if($data->storeConfig && $data->storeConfig->is_recommended_deleted == 0 ){
                $data['is_recommended'] = $data->storeConfig->is_recommended;
            }
            $data['self_delivery_system'] = (int) $data->sub_self_delivery;
            // Aziz (24): Explicitly include tiered delivery fee fields for Flutter app 🔥
            $data['first_km_fee'] = (float)($data->first_km_fee ?? 0);
            $data['first_km_distance'] = (float)($data->first_km_distance ?? 0);
            $ratings = StoreLogic::calculate_store_rating($data['rating']);
            $data['ratings'] = $data?->rating ?? [];
            unset($data['rating']);
            // aziz: Use rating_count from DB if distribution is empty (synced from API) 🔥
            $distributionTotal = $ratings['total'];
            if ($distributionTotal == 0 && isset($data['rating_count']) && $data['rating_count'] > 0) {
                // Distribution not available, but we have synced rating_count from API
                // Keep avg_rating as 0 (can't calculate without distribution) but use synced count
                $data['avg_rating'] = 0.00; // Will be updated when distribution is available
                $data['rating_count'] = (int) $data['rating_count'];
            } else {
                $data['avg_rating'] = $ratings['rating'];
                $data['rating_count'] = $ratings['total'];
            }
            $data['positive_rating'] = $ratings['positive_rating'];
            $data['total_items'] = $data['items_count'];
            $data['total_campaigns'] = $data['campaigns_count'];
            $data['current_opening_time'] = self::getNextOpeningTime($data['schedules']) ?? 'closed';
            
            // aziz: Add detailed schedule information to store response 🔥
            // Load schedules relationship if not already loaded
            if (!$data->relationLoaded('schedules')) {
                $data->load('schedules');
            }
            
            // Get formatted schedule
            $schedule = $data->schedule ?? [];
            $data['schedule'] = $schedule;
            $data['is_open_now'] = $data->isOpenNow() ?? false;
            $data['next_opening_time'] = $data->getNextOpeningTime() ?? null;
            $data['next_closing_time'] = $data->getNextClosingTime() ?? null;
            $data['timezone'] = 'Asia/Riyadh'; // Default timezone

            // aziz: STRICT DATA CONTRACT - Skip ALL expensive accessors (single store) 🔥
            // aziz: delivery accessor calls getEstimatedWaitTime() which queries orders table 💀
            // aziz: badges accessor runs generateBadges() with multiple checks 💀
            // aziz: tags accessor is lightweight but skip for consistency 💀
            // $data['delivery'] = $data->delivery ?? [];
            // $data['status'] = $data->status ?? [];
            // $data['badges'] = $data->badges ?? [];
            // $data['tags'] = $data->tags ?? [];

            unset($data['items_count']);
            unset($data['campaigns_count']);
            unset($data['campaigns']);
            unset($data['storeConfig']);
            unset($data['pivot']);
            
            // aziz: CRITICAL FIX - Convert Eloquent model to array WITHOUT triggering expensive accessors 🔥
            // aziz: toArray() calls ALL accessors (delivery, status, badges, tags) which query DB 💀
            // aziz: Instead, get raw attributes + relations only 🚀
            if ($data instanceof \Illuminate\Database\Eloquent\Model) {
                // Get only raw attributes (no accessors triggered)
                $dataArray = $data->getAttributes();
                
                // Manually add loaded relations (they're already loaded, so no N+1)
                foreach ($data->getRelations() as $key => $relation) {
                    if ($relation instanceof \Illuminate\Database\Eloquent\Model) {
                        $dataArray[$key] = $relation->getAttributes();
                    } elseif ($relation instanceof \Illuminate\Support\Collection) {
                        $dataArray[$key] = $relation->map(function($item) {
                            return $item instanceof \Illuminate\Database\Eloquent\Model 
                                ? $item->getAttributes() 
                                : $item;
                        })->toArray();
                    } else {
                        $dataArray[$key] = $relation;
                    }
                }
            } else {
                $dataArray = (array) $data;
            }
            
            // aziz: Sanitize UTF-8 strings recursively to fix malformed characters 🔥
            $dataArray = self::sanitizeUtf8($dataArray);
            
            // Principal Backend Architect: ENFORCE TYPE-SAFETY for single store path
            // These fields MUST be correctly typed before JSON encoding to prevent Flutter type mismatch crashes
            $dataArray['active'] = (bool)($dataArray['active'] ?? false);
            $dataArray['free_delivery'] = (bool)($dataArray['free_delivery'] ?? false);
            $dataArray['status'] = (int)($dataArray['status'] ?? 0);
            $dataArray['minimum_order'] = (float)($dataArray['minimum_order'] ?? 0.0);
            $dataArray['minimum_shipping_charge'] = (float)($dataArray['minimum_shipping_charge'] ?? 0.0);
            $dataArray['maximum_shipping_charge'] = isset($dataArray['maximum_shipping_charge']) ? (float)$dataArray['maximum_shipping_charge'] : null;
            $dataArray['per_km_shipping_charge'] = (float)($dataArray['per_km_shipping_charge'] ?? 0.0);
            $dataArray['first_km_fee'] = (float)($dataArray['first_km_fee'] ?? 0.0);
            $dataArray['first_km_distance'] = (float)($dataArray['first_km_distance'] ?? 0.0);
            $dataArray['module_id'] = (int)($dataArray['module_id'] ?? 0);
            $dataArray['zone_id'] = (int)($dataArray['zone_id'] ?? 0);
            $dataArray['latitude'] = isset($dataArray['latitude']) && $dataArray['latitude'] !== null ? (float)$dataArray['latitude'] : null;
            $dataArray['longitude'] = isset($dataArray['longitude']) && $dataArray['longitude'] !== null ? (float)$dataArray['longitude'] : null;
            
            // aziz: FRONTEND REQUEST - Add missing fields for Popular Stores UI (single store) 🔥
            $storeId = $dataArray['id'] ?? null;
            
            // 1. Orders today count and formatted display
            $ordersToday = 0;
            if ($storeId) {
                $ordersToday = \App\Models\Order::where('store_id', $storeId)
                    ->whereDate('created_at', \Carbon\Carbon::today())
                    ->count();
            }
            $dataArray['orders_today'] = (int)$ordersToday;
            $dataArray['order_count_display'] = self::formatOrderCount($ordersToday);
            $dataArray['order_count_display_ar'] = self::formatOrderCount($ordersToday, true);
            
            // 2. Trending status (based on featured field)
            $dataArray['is_trending'] = (bool)($dataArray['featured'] ?? 0);
            
            // 3. Categories with translations
            $categories = [];
            if ($storeId && $data instanceof \Illuminate\Database\Eloquent\Model) {
                if (!$data->relationLoaded('categories')) {
                    $data->load(['categories.translations' => function($query) {
                        $query->whereIn('locale', ['ar', 'en'])->where('key', 'name');
                    }]);
                }
                $categories = $data->categories ?? [];
            }
            $dataArray['categories'] = self::formatStoreCategories($categories, $locale);
            $categoryDisplay = self::formatCategoryDisplay($categories, $locale);
            $dataArray['category_display'] = $categoryDisplay['en'];
            $dataArray['category_display_ar'] = $categoryDisplay['ar'];
            
            // 4. Delivery fee display strings (distance-based calculation)
            $freeDelivery = (bool)($dataArray['free_delivery'] ?? false);
            // aziz: Calculate delivery fee based on distance (distance is in meters from ST_Distance_Sphere) 🔥
            $distanceInMeters = isset($dataArray['distance']) ? (float)$dataArray['distance'] : null;
            $calculatedDeliveryFee = self::calculateDeliveryFeeByDistance($distanceInMeters, $freeDelivery);
            $deliveryFeeDisplay = self::formatDeliveryFee($freeDelivery, $calculatedDeliveryFee, $locale);
            $dataArray['delivery_fee'] = $calculatedDeliveryFee;
            $dataArray['delivery_fee_display'] = $deliveryFeeDisplay['en'];
            $dataArray['delivery_fee_display_ar'] = $deliveryFeeDisplay['ar'];
            $dataArray['minimum_order_for_free_delivery'] = $freeDelivery ? ($dataArray['minimum_order'] ?? 0.0) : null;
            // aziz: Add distance display for frontend (preserve original distance in meters, add km version) 🔥
            if ($distanceInMeters !== null && $distanceInMeters > 0) {
                $distanceInKm = round($distanceInMeters / 1000, 2);
                $dataArray['distance_meters'] = round($distanceInMeters, 2); // Preserve original in meters
                $dataArray['distance'] = $distanceInKm; // Convert to km for display
                $dataArray['distance_display'] = number_format($distanceInKm, 2) . ' km';
                $dataArray['distance_display_ar'] = number_format($distanceInKm, 2) . ' كم';
            } else {
                // If distance not available, set to null
                $dataArray['distance'] = null;
                $dataArray['distance_meters'] = null;
                $dataArray['distance_display'] = null;
                $dataArray['distance_display_ar'] = null;
            }
            
            $data = $dataArray;
        }

        return $data;
    }

    /**
     * aziz: Format order count for display (e.g., "1000+", "500+", "50+") 🔥
     * 
     * @param int $count
     * @param bool $isArabic
     * @return string
     */
    private static function formatOrderCount(int $count, bool $isArabic = false): string
    {
        if ($count >= 1000) {
            return $count . '+';
        } elseif ($count >= 500) {
            return '500+';
        } elseif ($count >= 100) {
            return '100+';
        } elseif ($count >= 50) {
            return '50+';
        } elseif ($count > 0) {
            return (string)$count;
        }
        return '';
    }

    /**
     * aziz: Format store categories with translations for API response 🔥
     * 
     * @param array|\Illuminate\Support\Collection $categories
     * @param string $locale
     * @return array
     */
    private static function formatStoreCategories($categories, string $locale): array
    {
        $formatted = [];
        
        if (empty($categories)) {
            return $formatted;
        }
        
        foreach ($categories as $category) {
            $categoryId = is_object($category) ? $category->id : ($category['id'] ?? null);
            if (!$categoryId) {
                continue;
            }
            
            // Get English name
            $nameEn = is_object($category) ? $category->getRawOriginal('name') : ($category['name'] ?? '');
            if (is_object($category) && $category->relationLoaded('translations')) {
                $enTranslation = $category->translations->where('locale', 'en')->where('key', 'name')->first();
                if ($enTranslation && $enTranslation->value) {
                    $nameEn = $enTranslation->value;
                }
            }
            
            // Get Arabic name
            $nameAr = $nameEn; // Fallback to English
            if (is_object($category) && $category->relationLoaded('translations')) {
                $arTranslation = $category->translations->where('locale', 'ar')->where('key', 'name')->first();
                if ($arTranslation && $arTranslation->value) {
                    $nameAr = $arTranslation->value;
                } elseif (preg_match('/[\x{0600}-\x{06FF}]/u', $nameEn)) {
                    // Name field contains Arabic characters
                    $nameAr = $nameEn;
                }
            }
            
            $slug = is_object($category) ? ($category->slug ?? '') : ($category['slug'] ?? '');
            $type = is_object($category) ? ($category->type ?? '') : ($category['type'] ?? '');
            
            $formatted[] = [
                'id' => (int)$categoryId,
                'name' => $nameEn,
                'name_ar' => $nameAr,
                'slug' => $slug,
                'type' => $type,
            ];
        }
        
        return $formatted;
    }

    /**
     * aziz: Format category display string (e.g., "Restaurant • Fast Food") 🔥
     * 
     * @param array|\Illuminate\Support\Collection $categories
     * @param string $locale
     * @return array ['en' => string, 'ar' => string]
     */
    private static function formatCategoryDisplay($categories, string $locale): array
    {
        if (empty($categories)) {
            return [
                'en' => 'Restaurant • Fast Food',
                'ar' => 'مطعم • وجبات سريعة'
            ];
        }
        
        $namesEn = [];
        $namesAr = [];
        
        foreach ($categories as $category) {
            $categoryId = is_object($category) ? $category->id : ($category['id'] ?? null);
            if (!$categoryId) {
                continue;
            }
            
            // Get English name
            $nameEn = is_object($category) ? $category->getRawOriginal('name') : ($category['name'] ?? '');
            if (is_object($category) && $category->relationLoaded('translations')) {
                $enTranslation = $category->translations->where('locale', 'en')->where('key', 'name')->first();
                if ($enTranslation && $enTranslation->value) {
                    $nameEn = $enTranslation->value;
                }
            }
            
            // Get Arabic name
            $nameAr = $nameEn; // Fallback to English
            if (is_object($category) && $category->relationLoaded('translations')) {
                $arTranslation = $category->translations->where('locale', 'ar')->where('key', 'name')->first();
                if ($arTranslation && $arTranslation->value) {
                    $nameAr = $arTranslation->value;
                } elseif (preg_match('/[\x{0600}-\x{06FF}]/u', $nameEn)) {
                    // Name field contains Arabic characters
                    $nameAr = $nameEn;
                }
            }
            
            if ($nameEn) {
                $namesEn[] = $nameEn;
            }
            if ($nameAr) {
                $namesAr[] = $nameAr;
            }
        }
        
        return [
            'en' => !empty($namesEn) ? implode(' • ', array_slice($namesEn, 0, 2)) : 'Restaurant • Fast Food',
            'ar' => !empty($namesAr) ? implode(' • ', array_slice($namesAr, 0, 2)) : 'مطعم • وجبات سريعة'
        ];
    }

    /**
     * aziz: Calculate delivery fee based on distance (distance-based pricing) 🔥
     * Rules:
     * - If distance <= 3km: 5 riyals
     * - If distance > 3km: distance_in_km * 1.45 riyals
     * 
     * @param float|null $distanceInMeters Distance in meters (from ST_Distance_Sphere)
     * @param bool $freeDelivery Whether delivery is free for this store
     * @return float Calculated delivery fee
     */
    private static function calculateDeliveryFeeByDistance(?float $distanceInMeters, bool $freeDelivery): float
    {
        // If free delivery is enabled, return 0
        if ($freeDelivery) {
            return 0.0;
        }
        
        // If distance is not available, return 0 (fallback)
        if ($distanceInMeters === null || $distanceInMeters <= 0) {
            return 0.0;
        }
        
        // Convert meters to kilometers
        $distanceInKm = $distanceInMeters / 1000;
        
        // Calculate delivery fee based on distance
        if ($distanceInKm <= 3) {
            // Distance <= 3km: 5 riyals
            return 5.0;
        } else {
            // Distance > 3km: distance_in_km * 1.45 riyals
            return round($distanceInKm * 1.45, 2);
        }
    }

    /**
     * aziz: Format delivery fee display string (e.g., "Free" or "5 SAR") 🔥
     * 
     * @param bool $freeDelivery
     * @param float $deliveryFee
     * @param string $locale
     * @return array ['en' => string, 'ar' => string]
     */
    private static function formatDeliveryFee(bool $freeDelivery, float $deliveryFee, string $locale): array
    {
        if ($freeDelivery || $deliveryFee == 0) {
            return [
                'en' => 'Free',
                'ar' => 'مجاني'
            ];
        }
        
        return [
            'en' => number_format($deliveryFee, 2) . ' SAR',
            'ar' => number_format($deliveryFee, 2) . ' ريال'
        ];
    }

    /**
     * Calculate delivery fee based on store's pricing rules (tiered pricing, caps, free delivery)
     * Extracted from OrderService::calculateNonParcelDeliveryCharges() for reuse
     * 
     * @param \App\Models\Store $store
     * @param float|null $distanceInKm Distance in kilometers (null if not available)
     * @param int|null $moduleId Optional module ID for module-wise pricing
     * @param \App\Models\Zone|null $zone Optional zone for zone-based pricing
     * @return array ['delivery_fee' => float, 'delivery_fee_display' => string, 'delivery_fee_display_ar' => string]
     */
    public static function calculateStoreDeliveryFee($store, ?float $distanceInKm = null, ?int $moduleId = null, $zone = null): array
    {
        // If free delivery is enabled, return 0
        if ($store->free_delivery) {
            return [
                'delivery_fee' => 0.0,
                'delivery_fee_display' => 'Free',
                'delivery_fee_display_ar' => 'مجاني'
            ];
        }
        
        // Get pricing parameters
        $perKmCharge = $store->per_km_shipping_charge ?? 0.0;
        $minimumCharge = $store->minimum_shipping_charge ?? 0.0;
        $maximumCharge = $store->maximum_shipping_charge ?? null;
        $firstKmFee = $store->first_km_fee ?? 0.0;
        $firstKmDistance = $store->first_km_distance ?? 0.0;
        
        // Check for module-wise pricing if moduleId provided
        if ($moduleId && $zone) {
            $moduleWiseDelivery = $zone->modules()->where('modules.id', $moduleId)->first();
            if ($moduleWiseDelivery) {
                $perKmCharge = $moduleWiseDelivery->pivot->per_km_shipping_charge ?? $perKmCharge;
                $minimumCharge = $moduleWiseDelivery->pivot->minimum_shipping_charge ?? $minimumCharge;
                $maximumCharge = $moduleWiseDelivery->pivot->maximum_shipping_charge ?? $maximumCharge;
                $firstKmFee = $moduleWiseDelivery->pivot->first_km_fee ?? $firstKmFee;
                $firstKmDistance = $moduleWiseDelivery->pivot->first_km_distance ?? $firstKmDistance;
            }
        }
        
        // If self-delivery, use store's own pricing
        if ($store->sub_self_delivery == 1) {
            $perKmCharge = $store->per_km_shipping_charge ?? 0.0;
            $minimumCharge = $store->minimum_shipping_charge ?? 0.0;
            $maximumCharge = $store->maximum_shipping_charge ?? null;
            $firstKmFee = $store->first_km_fee ?? 0.0;
            $firstKmDistance = $store->first_km_distance ?? 0.0;
        }
        
        // If no distance, return minimum charge or 0
        if ($distanceInKm === null || $distanceInKm <= 0) {
            $fee = $minimumCharge;
            return [
                'delivery_fee' => $fee,
                'delivery_fee_display' => $fee > 0 ? number_format($fee, 2) . ' SAR' : 'Free',
                'delivery_fee_display_ar' => $fee > 0 ? number_format($fee, 2) . ' ريال' : 'مجاني'
            ];
        }
        
        // Calculate delivery fee based on tiered pricing
        $deliveryFee = 0.0;
        
        if ($firstKmFee > 0 && $firstKmDistance > 0) {
            // Tiered pricing: first X km = flat fee, if more than X km then charge per km for ENTIRE distance
            if ($distanceInKm <= $firstKmDistance) {
                // Distance is within flat fee range: charge flat fee
                $deliveryFee = $firstKmFee;
            } else {
                // Distance exceeds flat fee range: charge per km for ENTIRE distance
                $deliveryFee = $distanceInKm * $perKmCharge;
            }
        } else {
            // Standard pricing: per km or minimum, whichever is higher
            $deliveryFee = ($distanceInKm * $perKmCharge > $minimumCharge) 
                ? $distanceInKm * $perKmCharge 
                : $minimumCharge;
        }
        
        // Apply maximum cap
        if ($maximumCharge !== null && $maximumCharge >= $minimumCharge && $deliveryFee > $maximumCharge) {
            $deliveryFee = $maximumCharge;
        }
        
        // Format display strings
        $display = self::formatDeliveryFee(false, $deliveryFee, app()->getLocale());
        
        return [
            'delivery_fee' => round($deliveryFee, 2),
            'delivery_fee_display' => $display['en'],
            'delivery_fee_display_ar' => $display['ar']
        ];
    }

    /**
     * aziz: Sanitize UTF-8 strings recursively to fix malformed characters 🔥
     * aziz: Prevents "Malformed UTF-8 characters" JSON encoding errors 💀
     * 
     * @param mixed $data
     * @return mixed
     */
    public static function sanitizeUtf8($data)
    {
        if (is_string($data)) {
            // aziz: Remove or replace invalid UTF-8 sequences 🔥
            // aziz: Use iconv with IGNORE flag to remove invalid sequences silently 💀
            $sanitized = @iconv('UTF-8', 'UTF-8//IGNORE', $data);
            if ($sanitized === false) {
                // aziz: Fallback if iconv fails - use mb_convert_encoding 🚀
                $sanitized = mb_convert_encoding($data, 'UTF-8', 'UTF-8');
            }
            // aziz: Remove any remaining control characters that might cause issues 🔥
            return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $sanitized);
        } elseif (is_array($data)) {
            // aziz: Recursively sanitize array values 🔥
            return array_map([self::class, 'sanitizeUtf8'], $data);
        } elseif (is_object($data)) {
            // aziz: Handle objects by converting to array first 💀
            // aziz: For Eloquent models, use toArray() if available 🚀
            if (method_exists($data, 'toArray')) {
                $array = $data->toArray();
            } else {
                $array = (array) $data;
            }
            return self::sanitizeUtf8($array);
        }
        
        return $data;
    }

    /**
     * aziz: Recursive UTF-8 sanitization for API responses 🔥
     * aziz: Prevents "Malformed UTF-8 characters" JSON encoding errors 💀
     * aziz: Handles strings, arrays, and objects recursively 🚀
     * 
     * @param mixed $data
     * @return mixed
     */
    public static function sanitizeResponseRecursively($data)
    {
        if (is_string($data)) {
            // aziz: Clean UTF-8 - remove invalid sequences 🔥
            $sanitized = @iconv('UTF-8', 'UTF-8//IGNORE', $data);
            if ($sanitized === false) {
                $sanitized = mb_convert_encoding($data, 'UTF-8', 'UTF-8');
            }
            // aziz: Remove control characters that might break JSON encoding 💀
            return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $sanitized);
        } elseif (is_array($data)) {
            return array_map([self::class, 'sanitizeResponseRecursively'], $data);
        } elseif (is_object($data)) {
            $array = (array) $data;
            return (object) self::sanitizeResponseRecursively($array);
        }
        
        return $data;
    }

    public static function wishlist_data_formatting($data, $multi_data = false)
    {
        $items = [];
        $stores = [];
        if ($multi_data == true) {

            foreach ($data as $temp) {
                if ($temp->item) {
                    $items[] = self::product_data_formatting($temp->item, false, false, app()->getLocale());
                }
                if ($temp->store) {
                    $stores[] = self::store_data_formatting($temp->store);
                }
            }
        } else {
            if ($data->item) {
                $items[] = self::product_data_formatting($data->item, false, false, app()->getLocale());
            }
            if ($data->store) {
                $stores[] = self::store_data_formatting($data->store);
            }
        }

        return ['item' => $items, 'store' => $stores];
    }

    // public static function order_data_formatting($data, $multi_data = false)
    // {
    //     $storage = [];
    //     if ($multi_data) {
    //         foreach ($data as $item) {
    //             if (isset($item['store'])) {
    //                 $item['store_name'] = $item['store']['name'];
    //                 $item['store_address'] = $item['store']['address'];
    //                 $item['store_phone'] = $item['store']['phone'];
    //                 $item['store_lat'] = $item['store']['latitude'];
    //                 $item['store_lng'] = $item['store']['longitude'];
    //                 $item['store_logo'] = $item['store']['logo'];
    //                 $item['store_logo_full_url'] = $item['store']['logo_full_url'];
    //                 $item['min_delivery_time'] =  (int) explode('-',$item['store']['delivery_time'])[0] ?? 0;
    //                 $item['max_delivery_time'] =  (int) explode('-',$item['store']['delivery_time'])[1] ?? 0;

    //                 $item['vendor_id'] = $item['store']['vendor_id'];
    //                 $item['chat_permission'] = $item['store']['chat_permission']?? 0;
    //                 $item['review_permission'] = $item['store']['review_permission'] ?? 0;
    //                 $item['store_business_model'] = $item['store']['store_business_model'];

    //                 unset($item['store']);
    //             } else {
    //                 $item['store_name'] = null;
    //                 $item['store_address'] = null;
    //                 $item['store_phone'] = null;
    //                 $item['store_lat'] = null;
    //                 $item['store_lng'] = null;
    //                 $item['store_logo'] = null;
    //                 $item['store_logo_full_url'] = null;
    //                 $item['min_delivery_time'] = null;
    //                 $item['max_delivery_time'] = null;
    //                 $item['vendor_id'] = null;
    //                 $item['chat_permission'] = null;
    //                 $item['review_permission'] = null;
    //                 $item['store_business_model'] = null;
    //             }
    //             $item['item_campaign'] = 0;
    //             foreach ($item->details as $d) {
    //                 if ($d->item_campaign_id != null) {
    //                     $item['item_campaign'] = 1;
    //                 }
    //             }

    //             $item['delivery_address'] = $item->delivery_address ? json_decode($item->delivery_address, true) : null;
    //             $item['details_count'] = (int)$item->details->count();
    //             $item['min_delivery_time'] =  $item->store ? (int)explode('-',$item->store?->delivery_time)[0] ?? 0:0;
    //             $item['max_delivery_time'] =  $item->store ? (int)explode('-',$item->store?->delivery_time)[1] ?? 0:0;

    //             unset($item['details']);
    //             array_push($storage, $item);
    //         }
    //         $data = $storage;
    //     } else {
    //         if (isset($data['store'])) {
    //             $data['store_name'] = $data['store']['name'];
    //             $data['store_address'] = $data['store']['address'];
    //             $data['store_phone'] = $data['store']['phone'];
    //             $data['store_lat'] = $data['store']['latitude'];
    //             $data['store_lng'] = $data['store']['longitude'];
    //             $data['store_logo'] = $data['store']['logo'];
    //             $data['store_logo_full_url'] = $data['store']['logo_full_url'];
    //             $data['min_delivery_time'] =  $data['store']?(int) explode('-',$data['store']['delivery_time'])[0] ?? 0:0;
    //             $data['max_delivery_time'] =  $data['store']?(int) explode('-',$data['store']['delivery_time'])[1] ?? 0:0;
    //             $data['vendor_id'] = $data['store']['vendor_id'];
    //             $data['chat_permission'] = $data['store']['chat_permission']?? 0;
    //             $data['review_permission'] = $data['store']['review_permission'] ?? 0;
    //             $data['store_business_model'] = $data['store']['store_business_model'];

    //             unset($data['store']);
    //         } else {
    //             $data['store_name'] = null;
    //             $data['store_address'] = null;
    //             $data['store_phone'] = null;
    //             $data['store_lat'] = null;
    //             $data['store_lng'] = null;
    //             $data['store_logo'] = null;
    //             $data['store_logo_full_url'] = null;
    //             $data['min_delivery_time'] = null;
    //             $data['max_delivery_time'] = null;
    //             $item['vendor_id'] = null;
    //             $item['chat_permission'] = null;
    //             $item['review_permission'] = null;
    //             $item['store_business_model'] = null;
    //         }

    //         $data['item_campaign'] = 0;
    //         foreach ($data->details as $d) {
    //             if ($d->item_campaign_id != null) {
    //                 $data['item_campaign'] = 1;
    //             }
    //         }
    //         $data['delivery_address'] = $data->delivery_address ? json_decode($data->delivery_address, true) : null;
    //         $data['details_count'] = (int)$data->details->count();

    //         unset($data['details']);
    //     }
    //     return $data;
    // }


    //============================================
public static function order_data_formatting($data, $multi_data = false)
{
    // Convert object to array if needed
    if (is_object($data) && method_exists($data, 'toArray')) {
        $data = $data->toArray();
    }

    // Handle empty data case
    if (empty($data)) {
        return $multi_data ? [] : $this->getDefaultOrderStructure();
    }

    $storage = [];
    
    if ($multi_data) {
        foreach ($data as $item) {
            $storage[] = self::formatSingleOrder($item);
        }
        return $storage;
    }
    
    return self::formatSingleOrder($data);
}

protected static function formatSingleOrder($item)
{
    // Ensure we're working with an array
    if (is_object($item) && method_exists($item, 'toArray')) {
        $item = $item->toArray();
    } elseif (!is_array($item)) {
        return ['original' => $item]; // Fallback for unexpected types
    }

    // Initialize default values
    $formatted = [
        'store_name' => null,
        'store_address' => null,
        'store_phone' => null,
        'store_lat' => null,
        'store_lng' => null,
        'store_logo' => null,
        'store_logo_full_url' => null,
        'min_delivery_time' => 0,
        'max_delivery_time' => 0,
        'vendor_id' => null,
        'chat_permission' => 0,
        'review_permission' => 0,
        'store_business_model' => null,
        'item_campaign' => 0,
        'delivery_address' => null,
        'details_count' => 0
    ];

    // Merge with existing item data
    $formatted = array_merge($formatted, $item);

    // Process store data if exists
    if (isset($item['store']) && is_array($item['store'])) {
        $store = $item['store'];
        
        $formatted['store_name'] = $store['name'] ?? null;
        $formatted['store_address'] = $store['address'] ?? null;
        $formatted['store_phone'] = $store['phone'] ?? null;
        $formatted['store_lat'] = $store['latitude'] ?? null;
        $formatted['store_lng'] = $store['longitude'] ?? null;
        $formatted['store_logo'] = $store['logo'] ?? null;
        $formatted['store_logo_full_url'] = $store['logo_full_url'] ?? null;
        
        // Process delivery time safely
        if (isset($store['delivery_time'])) {
            $deliveryTimes = explode('-', $store['delivery_time']);
            $formatted['min_delivery_time'] = (int)($deliveryTimes[0] ?? 0);
            $formatted['max_delivery_time'] = (int)($deliveryTimes[1] ?? 0);
        }
        
        $formatted['vendor_id'] = $store['vendor_id'] ?? null;
        $formatted['chat_permission'] = $store['chat_permission'] ?? 0;
        $formatted['review_permission'] = $store['review_permission'] ?? 0;
        $formatted['store_business_model'] = $store['store_business_model'] ?? null;
    }

    // Process details if exists (object case)
    if (isset($item->details)) {
        foreach ($item->details as $d) {
            if ($d->item_campaign_id != null) {
                $formatted['item_campaign'] = 1;
                break;
            }
        }
        $formatted['details_count'] = (int)$item->details->count();
    }
    // Process details if exists (array case)
    elseif (isset($item['details'])) {
        foreach ($item['details'] as $d) {
            if (($d['item_campaign_id'] ?? null) != null) {
                $formatted['item_campaign'] = 1;
                break;
            }
        }
        $formatted['details_count'] = is_countable($item['details']) ? count($item['details']) : 0;
    }

    // Process delivery address
    if (isset($item->delivery_address)) {
        $formatted['delivery_address'] = json_decode($item->delivery_address, true);
    } elseif (isset($item['delivery_address'])) {
        $formatted['delivery_address'] = is_string($item['delivery_address']) 
            ? json_decode($item['delivery_address'], true) 
            : $item['delivery_address'];
    }

    return $formatted;
}

protected static function getDefaultOrderStructure()
{
    return [
        'store_name' => null,
        'store_address' => null,
        'store_phone' => null,
        'store_lat' => null,
        'store_lng' => null,
        'store_logo' => null,
        'store_logo_full_url' => null,
        'min_delivery_time' => 0,
        'max_delivery_time' => 0,
        'vendor_id' => null,
        'chat_permission' => 0,
        'review_permission' => 0,
        'store_business_model' => null,
        'item_campaign' => 0,
        'delivery_address' => null,
        'details_count' => 0
    ];
}
    //=======================================

    public static function order_details_data_formatting($data)
    {
        $storage = [];
        foreach ($data as $item) {
            $item['add_ons'] = json_decode($item['add_ons']);
            $item['variation'] = json_decode($item['variation'], true);
            $item['item_details'] = json_decode($item['item_details'], true);
            if ($item['item_id']){
                $product = \App\Models\Item::where(['id' => $item['item_details']['id']])->first();
                $item['image_full_url'] = $product?->image_full_url;
                $item['images_full_url'] = $product->images_full_url ?? [];
            }else{
               $product = \App\Models\ItemCampaign::where(['id' => $item['item_details']['id']])->first();
                $item['image_full_url'] = $product?->image_full_url;
                $item['images_full_url'] = [];
            }
            array_push($storage, $item);
        }
        $data = $storage;

        return $data;
    }

    public static function deliverymen_list_formatting($data)
    {
        $storage = [];
        foreach ($data as $item) {
            $storage_type = 'public';
            if ($item->storage && count($item->storage) > 0) {
                foreach ($item->storage as $value) {
                    if ($value['key'] == 'image') {
                        $storage_type = $value['value'];
                    }
                }
            }
            $storage[] = [
                'id' => $item['id'],
                'name' => $item['f_name'] . ' ' . $item['l_name'],
                'image' => $item['image'],
                'assigned_order_count' => $item['assigned_order_count'],
                'lat' => $item->last_location ? $item->last_location->latitude : false,
                'lng' => $item->last_location ? $item->last_location->longitude : false,
                'location' => $item->last_location ? $item->last_location->location : '',
                'storage' => $storage_type,
                'image_link' => $item['image_full_url'],
                'image_full_url' => $item['image_full_url'],
            ];
        }
        $data = $storage;

        return $data;
    }

    public static function deliverymen_data_formatting($data)
    {
        $storage = [];
        foreach ($data as $item) {
            $item['avg_rating'] = (float)(count($item->rating) ? (float)$item->rating[0]->average : 0);
            $item['rating_count'] = (int)(count($item->rating) ? $item->rating[0]->rating_count : 0);
            $item['lat'] = $item->last_location ? $item->last_location->latitude : null;
            $item['lng'] = $item->last_location ? $item->last_location->longitude : null;
            $item['location'] = $item->last_location ? $item->last_location->location : null;
            if ($item['rating']) {
                unset($item['rating']);
            }
            if ($item['last_location']) {
                unset($item['last_location']);
            }
            $storage[] = $item;
        }
        $data = $storage;

        return $data;
    }

    public static function get_business_settings($name)
    {
        // return Cache::rememberForever("business_settings_{$name}", function () use ($name) {
        //     $config = BusinessSetting::where('key', $name)->first();
        //     return $config ? json_decode($config->value, true) : null;
        // });
        $config = null;
        $settings = Cache::rememberForever("business_settings_all_data", function () {
            return BusinessSetting::all();
        });

        $data = $settings?->firstWhere('key', $name);
        if (isset($data)) {
            $config = json_decode($data['value'], true);
            if (is_null($config)) {
                $config = $data['value'];
            }
        }
        return $config;
    }

    public static function get_business_data($name)
    {
        $config = null;

        $businessData = BusinessSetting::where('key', $name)->first();

        if ($businessData) {
            $config = $businessData->value;
        }

        return $config;
    }
    public static function get_external_data($name)
    {
        $config = null;

        $paymentmethod = ExternalConfiguration::where('key', $name)->first();

        if ($paymentmethod) {
            $config = $paymentmethod?->value;
        }

        return $config;
    }

    public static function currency_code()
    {
        if (!config('currency') ){
            $currency = BusinessSetting::where(['key' => 'currency'])->first()?->value;
            Config::set('currency', $currency );
        }
        else{
            $currency = config('currency');
        }

        return $currency;
    }


    // public static function currency_symbol()
    // {
    //     if (!config('currency_symbol') ){
    //         $currency_symbol = Currency::where(['currency_code' => Helpers::currency_code()])->first()?->currency_symbol;
    //         Config::set('currency_symbol', $currency_symbol );
    //     }
    //     else{
    //         $currency_symbol =config('currency_symbol');
    //     }
    //     return $currency_symbol ;
    // }

    public static function currency_symbol($asSvg = false, $color = null)
    {
        if ($asSvg) {
            $svgPath = public_path('assets/saudi_riyal.svg');
            $svg = file_get_contents($svgPath);
            $style = 'vertical-align:middle;width:1em;height:1em;';
            if ($color) {
                $style .= 'color: ' . $color . ';';
            }

            if (preg_match('/<svg[^>]*style="([^"]*)"/i', $svg)) {
                $svg = preg_replace('/<svg([^>]*)style="([^"]*)"/i', '<svg$1style="$2 ' . $style . '"', $svg, 1);
            } else {
                $svg = preg_replace('/<svg([^>]*)>/i', '<svg$1 style="' . $style . '">', $svg, 1);
            }
            return $svg;
        }
        if (!config('currency_symbol') ){
            $currency_symbol = Currency::where(['currency_code' => Helpers::currency_code()])->first()?->currency_symbol;
            Config::set('currency_symbol', $currency_symbol );
        }
        else{
            $currency_symbol =config('currency_symbol');
        }
        return $currency_symbol ;
    }

    protected static function cssColorFilter($color)
    {
        // Only support hex colors like #RRGGBB
        if (preg_match('/^#([a-fA-F0-9]{6})$/', $color, $matches)) {
            $hex = $matches[1];
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));

            return "brightness(0) saturate(100%) invert(0%) sepia(0%) saturate(10000%) hue-rotate(0deg) drop-shadow(0 0 0 rgb($r, $g, $b))";
        }
        return '';
    }

    public static function format_currency($value, $useSvg = false, $color = null)
    {
        if (!config('currency_symbol_position')) {
            $currency_symbol_position = BusinessSetting::where(['key' => 'currency_symbol_position'])->first()?->value;
            Config::set('currency_symbol_position', $currency_symbol_position);
        } else {
            $currency_symbol_position = config('currency_symbol_position');
        }

        $raw_digit = config('round_up_to_digit');
        $decimals = (is_numeric($raw_digit) && (int)$raw_digit > 0) ? (int)$raw_digit : 2;

        $formatted_value = number_format($value, $decimals);
        $symbol = self::currency_symbol($useSvg, $color);

        return $currency_symbol_position == 'right'
            ? $formatted_value . ' ' . $symbol
            : $symbol . ' ' . $formatted_value;
    }

    // public static function format_currency($value)
    // {
    //     if (!config('currency_symbol_position')) {
    //         $currency_symbol_position = BusinessSetting::where(['key' => 'currency_symbol_position'])->first()?->value;
    //         Config::set('currency_symbol_position', $currency_symbol_position);
    //     } else {
    //         $currency_symbol_position = config('currency_symbol_position');
    //     }

    //     $raw_digit = config('round_up_to_digit');
    //     $decimals = (is_numeric($raw_digit) && (int)$raw_digit > 0) ? (int)$raw_digit : 2;

    //     $formatted_value = number_format($value, $decimals);

    //     return $currency_symbol_position == 'right'
    //         ? $formatted_value . ' ' . self::currency_symbol()
    //         : self::currency_symbol() . ' ' . $formatted_value;
    // }


    public static function sendNotificationToHttp(array|null $data)
    {
        $config = self::get_business_settings('push_notification_service_file_content');
        
        // Debug logging
        \Log::info('Firebase config type: ' . gettype($config));
        \Log::info('Firebase config content: ' . json_encode($config));
        
        // Handle both array and JSON string formats
        if (is_array($config)) {
            $key = $config;
            \Log::info('Using config as array');
        } else {
            $key = json_decode($config, true);
            \Log::info('Decoded config from JSON string');
        }
        
        if($key && isset($key['project_id'])){
            \Log::info('Firebase config valid, project_id: ' . $key['project_id']);
            $url = 'https://fcm.googleapis.com/v1/projects/'.$key['project_id'].'/messages:send';
            $headers = [
                'Authorization' => 'Bearer ' . self::getAccessToken($key),
                'Content-Type' => 'application/json',
            ];
            try {
                $response = Http::withHeaders($headers)->post($url, $data);
                return $response->successful();
            }catch (\Exception $exception){
                \Log::error('Firebase notification error: ' . $exception->getMessage());
                return false;
            }
        }
        return false;
    }

    public static function getAccessToken($key)
    {
        $jwtToken = [
            'iss' => $key['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => time() + 3600,
            'iat' => time(),
        ];
        $jwtHeader = base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $jwtPayload = base64_encode(json_encode($jwtToken));
        $unsignedJwt = $jwtHeader . '.' . $jwtPayload;
        openssl_sign($unsignedJwt, $signature, $key['private_key'], OPENSSL_ALGO_SHA256);
        $jwt = $unsignedJwt . '.' . base64_encode($signature);

        $response = Http::asForm()->withOptions([
            'verify' => false
        ])->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);
        return $response->json('access_token');
    }

    public static function send_push_notif_to_device($fcm_token, $data, $web_push_link = null)
    {
        $conversation_id = $data['conversation_id'] ?? '';
        $sender_type = $data['sender_type'] ?? '';
        $module_id = $data['module_id'] ?? '';
        $order_id = $data['order_id'] ?? '';
        $trip_id = $data['trip_id'] ?? '';
        $order_type = $data['order_type'] ?? '';
        $data_id = $data['data_id'] ?? '';
        $image = $data['image'] ?? '';
        $type = $data['type'] ?? '';
        $title = $data['title'] ?? '';
        $description = $data['description'] ?? '';
        $status = $data['status'] ?? '';
        $advertisement_id = $data['advertisement_id'] ?? '';

        $postData = [
            'message' => [
                "token" => $fcm_token,
                "data" => [
                    "title" => (string)$title,
                    "body" => (string)$description,
                    "image" => (string)$image,
                    "order_id" => (string)$order_id,
                    "trip_id" => (string)$trip_id,
                    "status" => (string)$status,
                    "type" => (string)$type,
                    "data_id" => (string)$data_id,
                    "advertisement_id" => (string)$advertisement_id,
                    "conversation_id" => (string)$conversation_id,
                    "module_id" => (string)$module_id,
                    "sender_type" => (string)$sender_type,
                    "order_type" => (string)$order_type,
                    "click_action" => $web_push_link?(string)$web_push_link:'',
                    "sound" => "notification.wav",
                ],
                "notification" => [
                    'title' => (string)$title,
                    'body' => (string)$description,
                    "image" => (string)$image,
                ],
                "android" => [
                    "notification" => [
                        "channelId" => '6ammart',
                    ]
                ],
                "apns" => [
                    "payload" => [
                        "aps" => [
                            "sound" => "notification.wav"
                        ]
                    ]
                ]
            ]
        ];

        return self::sendNotificationToHttp($postData);
    }

    public static function send_push_notif_to_topic($data, $topic, $type,$web_push_link = null)
    {
        if(isset($data['module_id'])){
            $module_id = $data['module_id'];
        }else{
            $module_id = '';
        }
        if(isset($data['order_type'])){
            $order_type = $data['order_type'];
        }else{
            $order_type = '';
        }
        if(isset($data['zone_id'])){
            $zone_id = $data['zone_id'];
        }else{
            $zone_id = '';
        }

//        $click_action = "";
//        if($web_push_link){
//            $click_action = ',
//            "click_action": "'.$web_push_link.'"';
//        }

        if (isset($data['order_id'])) {
            $postData = [
                'message' => [
                    "topic" => $topic,
                    "data" => [
                        "title" => (string)$data['title'],
                        "body" => (string)$data['description'],
                        "order_id" => (string)$data['order_id'],
                        "order_type" => (string)$order_type,
                        "type" => (string)$type,
                        "image" => (string)$data['image'],
                        "module_id" => (string)$module_id,
                        "zone_id" => (string)$zone_id,
                        "title_loc_key" => (string)$data['order_id'],
                        "body_loc_key" => (string)$type,
                        "click_action" => $web_push_link?(string)$web_push_link:'',
                        "sound" => "notification.wav",
                    ],
                    "notification" => [
                        "title" => (string)$data['title'],
                        "body" => (string)$data['description'],
                        "image" => (string)$data['image'],
                    ],
                    "android" => [
                        "notification" => [
                            "channelId" => '6ammart',
                        ]
                    ],
                    "apns" => [
                        "payload" => [
                            "aps" => [
                                "sound" => "notification.wav"
                            ]
                        ]
                    ]
                ]
            ];
        } else {
            $postData = [
                'message' => [
                    "topic" => $topic,
                    "data" => [
                        "title" => (string)$data['title'],
                        "body" => (string)$data['description'],
                        "type" => (string)$type,
                        "image" => (string)$data['image'],
                        "body_loc_key" => (string)$type,
                        "click_action" => $web_push_link?(string)$web_push_link:'',
                        "sound" => "notification.wav",
                    ],
                    "notification" => [
                        "title" => (string)$data['title'],
                        "body" => (string)$data['description'],
                        "image" => (string)$data['image'],
                    ],
                    "android" => [
                        "notification" => [
                            "channelId" => '6ammart',
                        ]
                    ],
                    "apns" => [
                        "payload" => [
                            "aps" => [
                                "sound" => "notification.wav"
                            ]
                        ]
                    ]
                ]
            ];
        }
        return self::sendNotificationToHttp($postData);
    }

    /**
     * Send push notifications to all active employees of a store
     * 
     * Aziz - This is the GOAT function for employee notifications 📱
     * When a new order comes in, we send push notifications to ALL employees
     * who have valid firebase tokens. No token? No problem, they still get topic notifications.
     * This ensures employees always get notified on their phones when orders arrive! 🚀
     * 
     * @param int $store_id The store ID to send notifications to
     * @param array $data The notification data array (title, description, order_id, etc.)
     * @return void
     */
    public static function send_notifications_to_store_employees($store_id, array $data)
    {
        try {
            // Aziz - DEBUG: Log when this function is called 🔍
            \Log::info('📱 send_notifications_to_store_employees called', [
                'store_id' => $store_id,
                'order_id' => $data['order_id'] ?? 'N/A',
                'title' => $data['title'] ?? 'N/A'
            ]);
            
            // Get all active employees for this store who have valid firebase tokens
            $employees = \App\Models\VendorEmployee::where('store_id', $store_id)
                ->where('status', 1) // Only active employees
                ->whereNotNull('firebase_token')
                ->where('firebase_token', '!=', '')
                ->where('firebase_token', '!=', '@') // Filter out placeholder tokens
                ->get();
            
            \Log::info('📱 Found employees with tokens', [
                'store_id' => $store_id,
                'employee_count' => $employees->count(),
                'employee_ids' => $employees->pluck('id')->toArray(),
                'employee_emails' => $employees->pluck('email')->toArray()
            ]);
            
            $sent_count = 0;
            // Send notification to each employee's device
            foreach ($employees as $employee) {
                if ($employee->firebase_token && strlen(trim($employee->firebase_token)) > 10) {
                    \Log::info('📱 Sending notification to employee', [
                        'employee_id' => $employee->id,
                        'employee_email' => $employee->email,
                        'token_length' => strlen($employee->firebase_token),
                        'order_id' => $data['order_id'] ?? 'N/A'
                    ]);
                    
                    $result = self::send_push_notif_to_device($employee->firebase_token, $data);
                    
                    \Log::info('📱 Notification send result', [
                        'employee_id' => $employee->id,
                        'success' => $result !== false,
                        'order_id' => $data['order_id'] ?? 'N/A'
                    ]);
                    
                    $sent_count++;
                }
            }
            
            \Log::info('📱 Employee notifications complete', [
                'store_id' => $store_id,
                'total_employees' => $employees->count(),
                'notifications_sent' => $sent_count,
                'order_id' => $data['order_id'] ?? 'N/A'
            ]);
        } catch (\Exception $e) {
            // Log error but don't break the flow - notifications are important but shouldn't crash
            \Log::error('❌ Error sending notifications to store employees: ' . $e->getMessage(), [
                'store_id' => $store_id,
                'order_id' => $data['order_id'] ?? 'N/A',
                'error' => $e->getTraceAsString()
            ]);
        }
    }

    public static function rating_count($item_id, $rating)
    {
        return Review::where(['item_id' => $item_id, 'rating' => $rating])->count();
    }

    public static function dm_rating_count($deliveryman_id, $rating)
    {
        return DMReview::where(['delivery_man_id' => $deliveryman_id, 'rating' => $rating])->count();
    }

    public static function tax_calculate($item, $price)
    {
        // aziz: Cache tax calculation for 60 seconds to prevent 150+ DB queries per item list 🔥
        $itemId = is_object($item) ? $item->id : ($item['id'] ?? null);
        $itemCost = is_object($item) ? ($item->cost ?? 0) : ($item['cost'] ?? 0);
        
        if (!$itemId) {
            // Fallback if no ID (shouldn't happen but safety check)
            return self::tax_calculate_internal($item, $price);
        }
        
        // Create cache key based on item_id, price, and cost (cost affects "On Profit Margin" calculation)
        $cacheKey = 'tax_calculate_' . md5($itemId . '_' . (string)$price . '_' . (string)$itemCost);
        
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 60, function () use ($item, $price) {
            return self::tax_calculate_internal($item, $price);
        });
    }
    
    /**
     * Internal tax calculation logic (uncached)
     */
    private static function tax_calculate_internal($item, $price)
    {
        // if ($item['tax_type'] == 'percent') {
        //     $price_tax = ($price / 100) * $item['tax'];
        // } else {
        //     $price_tax = $item['tax'];
        // }
        // return $price_tax;

        if($item->getTaxCal()=='On Profit Margin'){
            $price_tax = ($price - $item->cost) * ($item->getTax()/100);
        }
        elseif($item->getTaxCal()== 'On Total Price'){
            $price_tax = $price * ($item->getTax() / 100);
        }else{
            $price_tax = $price * ($item->getTax()/100) + ($price - $item->cost) * ($item->getTax()/100);
        }

        return $price_tax;
    }

    public static function discount_calculate($product, $price)
    {
        // aziz: Cache discount calculation for 60 seconds to prevent redundant calculations 🔥
        $productId = is_array($product) ? ($product['id'] ?? null) : (is_object($product) ? $product->id : null);
        $storeDiscount = is_array($product) ? ($product['store_discount'] ?? null) : (is_object($product) ? ($product->store_discount ?? null) : null);
        $discountType = is_array($product) ? ($product['discount_type'] ?? null) : (is_object($product) ? ($product->discount_type ?? null) : null);
        $discount = is_array($product) ? ($product['discount'] ?? null) : (is_object($product) ? ($product->discount ?? null) : null);
        
        if (!$productId) {
            // Fallback if no ID (shouldn't happen but safety check)
            return self::discount_calculate_internal($product, $price);
        }
        
        // Create cache key based on product_id, price, and discount properties
        $cacheKey = 'discount_calculate_' . md5($productId . '_' . (string)$price . '_' . (string)$storeDiscount . '_' . (string)$discountType . '_' . (string)$discount);
        
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 60, function () use ($product, $price) {
            return self::discount_calculate_internal($product, $price);
        });
    }
    
    /**
     * Internal discount calculation logic (uncached)
     */
    private static function discount_calculate_internal($product, $price)
    {
        if ($product['store_discount']) {
            $price_discount = ($price / 100) * $product['store_discount'];
        } else if ($product['discount_type'] == 'percent') {
            $price_discount = ($price / 100) * $product['discount'];
        } else {
            $price_discount = $product['discount'];
        }
        return $price_discount;
    }

    public static function get_product_discount($product)
    {
        $store_discount = self::get_store_discount($product->store);
        if ($store_discount) {
            $discount = $store_discount['discount'] . ' %';
        } else if ($product['discount_type'] == 'percent') {
            $discount = $product['discount'] . ' %';
        } else {
            $discount = self::format_currency($product['discount'] , true);
        }
        return $discount;
    }

    public static function product_discount_calculate($product, $price, $store)
    {
        $running_flash_sale = FlashSaleItem::Active()->whereHas('flashSale', function ($query) {
            $query->Active()->Running();
        })
            ->where(['item_id' => $product->id])->first();

        if($running_flash_sale){
            if ($running_flash_sale['discount_type'] == 'percent') {
                $price_discount = ($price / 100) * $running_flash_sale['discount'];
            } else {
                $price_discount = $running_flash_sale['discount'];
            }
            return [
                'discount_type'=>'flash_sale',
                'discount_amount'=> $price_discount,
                'admin_discount_amount'=> ($price_discount*$running_flash_sale->flashSale->admin_discount_percentage)/100,
                'vendor_discount_amount'=> ($price_discount*$running_flash_sale->flashSale->vendor_discount_percentage)/100,
            ];
        }

        $store_discount = self::get_store_discount($store);
        if (isset($store_discount)) {
            $price_discount = ($price / 100) * $store_discount['discount'];
        } else if ($product['discount_type'] == 'percent') {
            $price_discount = ($price / 100) * $product['discount'];
        } else {
            $price_discount = $product['discount'];
        }

        return [
            'discount_type'=>isset($store_discount)?'store_discount':'product_discount',
            'discount_amount'=> $price_discount
        ];
    }

    public static function get_price_range($product, $discount = false)
    {
        $lowest_price = $product->price;
        $highest_price = $product->price;
        if ($product->variations && is_array(json_decode($product['variations'], true))) {
            foreach (json_decode($product->variations) as $key => $variation) {
                if ($lowest_price > $variation->price) {
                    $lowest_price = round($variation->price, 2);
                }
                if ($highest_price < $variation->price) {
                    $highest_price = round($variation->price, 2);
                }
            }
        }

        if ($discount) {
            $lowest_price -= self::product_discount_calculate($product, $lowest_price, $product->store)['discount_amount'];
            $highest_price -= self::product_discount_calculate($product, $highest_price, $product->store)['discount_amount'];
        }
        $lowest_price = self::format_currency($lowest_price,true);
        $highest_price = self::format_currency($highest_price , true);

        if ($lowest_price == $highest_price) {
            return $lowest_price;
        }
        return $lowest_price . ' - ' . $highest_price;
    }
    public static function get_food_price_range($product, $discount = false)
    {
        $lowest_price = $product->price;


        if ($discount) {
            $lowest_price -= self::product_discount_calculate($product, $lowest_price, $product->store)['discount_amount'];

        }
        $lowest_price = self::format_currency($lowest_price, true);
        return $lowest_price;
    }

    public static function get_store_discount($store)
    {
        if ($store?->discount) {
            if (date('Y-m-d', strtotime($store->discount->start_date)) <= now()->format('Y-m-d') && date('Y-m-d', strtotime($store->discount->end_date)) >= now()->format('Y-m-d') && date('H:i', strtotime($store->discount->start_time)) <= now()->format('H:i') && date('H:i', strtotime($store->discount->end_time)) >= now()->format('H:i')) {
                return [
                    'discount' => $store->discount->discount,
                    'min_purchase' => $store->discount->min_purchase,
                    'max_discount' => $store->discount->max_discount
                ];
            }
        }
        return null;
    }

    public static function max_earning()
    {
        $data = Order::where(['order_status' => 'delivered'])->select('id', 'created_at', 'order_amount')
            ->get()
            ->groupBy(function ($date) {
                return Carbon::parse($date->created_at)->format('m');
            });

        $max = 0;
        foreach ($data as $month) {
            $count = 0;
            foreach ($month as $order) {
                $count += $order['order_amount'];
            }
            if ($count > $max) {
                $max = $count;
            }
        }
        return $max;
    }

    public static function max_orders()
    {
        $data = Order::select('id', 'created_at')
            ->get()
            ->groupBy(function ($date) {
                return Carbon::parse($date->created_at)->format('m');
            });

        $max = 0;
        foreach ($data as $month) {
            $count = 0;
            foreach ($month as $order) {
                $count += 1;
            }
            if ($count > $max) {
                $max = $count;
            }
        }
        return $max;
    }

    public static function order_status_update_message($status,$module_type, $lang='en')
    {
        if ($status == 'pending') {
            $data = NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'order_pending_message')->first();
        } elseif ($status == 'confirmed') {
            $data =  NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'order_confirmation_msg')->first();
        } elseif ($status == 'processing') {
            $data = NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'order_processing_message')->first();
        } elseif ($status == 'picked_up') {
            $data = NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'out_for_delivery_message')->first();
        } elseif ($status == 'handover') {
            $data = NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'order_handover_message')->first();
        } elseif ($status == 'delivered') {
            $data = NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'order_delivered_message')->first();
        } elseif ($status == 'delivery_boy_delivered') {
            $data = NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'delivery_boy_delivered_message')->first();
        } elseif ($status == 'accepted') {
            $data = NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'delivery_boy_assign_message')->first();
        } elseif ($status == 'canceled') {
            $data = NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'order_cancled_message')->first();
        } elseif ($status == 'refunded') {
            $data = NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'order_refunded_message')->first();
        } elseif ($status == 'refund_request_canceled') {
            $data = NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'refund_request_canceled')->first();
        } elseif ($status == 'offline_verified') {
            $data = NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'offline_order_accept_message')->first();
        } elseif ($status == 'offline_denied') {
            $data = NotificationMessage::with(['translations'=>function($query)use($lang){
                $query->where('locale', $lang);
            }])->where('module_type',$module_type)->where('key', 'offline_order_deny_message')->first();
        } else {
            $data = ["status"=>"0","message"=>"",'translations'=>[]];
        }

        if($data){
            if ($data['status'] == 0) {
                return 0;
            }
            return count($data->translations) > 0 ? $data->translations[0]->value : $data['message'];
        }else{
            return false;
        }
    }

    public static function send_order_notification($order)
    {
        $push_notification_status=self::getNotificationStatusData('store','store_order_notification','push_notification_status', $order?->store?->id);

        try {
            // Aziz - COMPLETE REFACTOR: Simplified notification system that works for ALL payment methods 🚀
            // No more payment-method-specific conditions - everyone gets notified when orders are created/updated!
            
            // aziz: For modules 6/7/8/9, orders stay pending waiting for DM acceptance (not vendor) 🚫
            $modules_dm_replaces_vendor = [6, 7, 8, 9];
            $is_dm_replacing_vendor = in_array($order->module_id, $modules_dm_replaces_vendor);
            
            // 1. ADMIN NOTIFICATION - Always notify admin when new order (pending or confirmed based on payment)
            $should_notify_admin = false;
            if (in_array($order->payment_method, ['cash_on_delivery', 'offline_payment']) && $order->order_status == 'pending') {
                $should_notify_admin = true; // COD/offline with pending status
            } elseif (!in_array($order->payment_method, ['cash_on_delivery', 'offline_payment']) && $order->order_status == 'confirmed') {
                $should_notify_admin = true; // Digital payment with confirmed status
            } elseif ($is_dm_replacing_vendor && $order->order_status == 'pending') {
                // aziz: For modules 6/7/8/9, notify admin even for wallet_qidha pending orders 📱
                $should_notify_admin = true;
            }
            
            if ($should_notify_admin) {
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
                self::send_push_notif_to_topic($data, 'admin_message', 'order_request', url('/').'/admin/order/list/all');
            }
            
            // 2. VENDOR & EMPLOYEE NOTIFICATIONS - When order is created (pending OR confirmed, any payment method!)
            // aziz: Skip vendor notifications for modules 6/7/8/9 (DM replaces vendor role) 🚫
            // This covers ALL cases: COD pending, wallet/card confirmed, take-away, delivery, etc.
            $should_notify_vendor_employee = false;
            $vendor_notification_data = null;
            
            // Determine when to notify vendors/employees based on order creation
            // Aziz - UNIVERSAL: Notify vendors/employees when order is created, regardless of payment method! 💯
            // This ensures they know about ALL new orders immediately (pending or confirmed)
            if (!$is_dm_replacing_vendor && !$order->scheduled && $order->order_status == 'pending') {
                // ANY payment method with pending status - notify immediately when order is created
                // This covers: COD pending, wallet pending, card pending, etc.
                $should_notify_vendor_employee = true;
            } elseif (!$is_dm_replacing_vendor && !$order->scheduled && !in_array($order->payment_method, ['cash_on_delivery', 'offline_payment']) && $order->order_status == 'confirmed') {
                // Wallet/Card/Digital payment that got confirmed (payment successful)
                // Also notify here in case order was created with different flow
                $should_notify_vendor_employee = true;
            }
            
            // Fix: Load store relationship if not loaded, and check vendor exists
            if ($should_notify_vendor_employee && $push_notification_status) {
                // Load store relationship if not already loaded
                if (!$order->relationLoaded('store')) {
                    try {
                        $order->load('store');
                    } catch (\Exception $e) {
                        \Log::warning('Could not load store for notification', ['order_id' => $order->id, 'error' => $e->getMessage()]);
                        $order->store = null;
                    }
                }
                
                // Try to load vendor relationship if store exists, but don't fail if vendor class doesn't exist
                if ($order->store && !$order->store->relationLoaded('vendor')) {
                    try {
                        // Check if Vendor class exists before trying to load
                        if (class_exists('App\Models\Vendor')) {
                            $order->store->load('vendor');
                        } else {
                            \Log::warning('Vendor class not found, skipping vendor notifications', ['order_id' => $order->id]);
                            $order->store->vendor = null;
                        }
                    } catch (\Exception $e) {
                        \Log::warning('Could not load vendor relationship', ['order_id' => $order->id, 'error' => $e->getMessage()]);
                        $order->store->vendor = null;
                    }
                }
                
                // Only proceed if store and vendor exist
                if ($order->store && $order->store->vendor) {
                    $vendor_notification_data = [
                        'title' => translate('Order_Notification'),
                        'description' => translate('messages.new_order_push_description'),
                        'order_id' => $order->id,
                        'module_id' => $order->module_id ?? null,
                        'order_type' => $order->order_type,
                        'image' => '',
                        'type' => 'new_order',
                    ];
                    
                    // Send to vendor owner
                    if ($order->store->vendor->firebase_token) {
                        self::send_push_notif_to_device($order->store->vendor->firebase_token, $vendor_notification_data);
                    }
                    
                    // Send to ALL employees
                    self::send_notifications_to_store_employees($order->store_id, $vendor_notification_data);
                    
                    // Send to topic (web subscriptions)
                    $web_push_link = url('/').'/vendor-panel/order/list/all';
                    self::send_push_notif_to_topic($vendor_notification_data, "store_panel_{$order->store_id}_message", 'new_order', $web_push_link);
                    
                    // Save to database
                    DB::table('user_notifications')->insert([
                        'data' => json_encode($vendor_notification_data),
                        'vendor_id' => $order->store->vendor_id,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            }
            
            // 3. DELIVERY MAN NOTIFICATIONS - When delivery order is available (pending OR confirmed)
            if ($order->order_type == 'delivery' && !$order->scheduled && 
                in_array($order->order_status, ['pending', 'confirmed']) &&
                self::getNotificationStatusData('deliveryman','deliveryman_order_notification','push_notification_status')) {
                
                $dm_notification_data = [
                    'title' => translate('Order_Notification'),
                    'description' => translate('messages.new_order_push_description'),
                    'order_id' => $order->id,
                    'module_id' => $order->module_id ?? null,
                    'order_type' => $order->order_type,
                    'image' => '',
                    'type' => 'new_order',
                ];
                
                if ($order->store && $order->store->sub_self_delivery && $push_notification_status) {
                    // Self-delivery stores
                    self::send_push_notif_to_topic($dm_notification_data, "restaurant_dm_{$order->store_id}", 'order_request', null);
                } elseif ($order->zone) {
                    // Zone-based delivery men
                    if ($order->dm_vehicle_id) {
                        $topic = 'delivery_man_'.$order->zone_id.'_'.$order->dm_vehicle_id;
                        self::send_push_notif_to_topic($dm_notification_data, $topic, 'order_request');
                    }
                    if ($order->zone->deliveryman_wise_topic) {
                        self::send_push_notif_to_topic($dm_notification_data, $order->zone->deliveryman_wise_topic, 'order_request');
                    }
                }
            }
            
            // 4. PARCEL ORDERS - Delivery men for parcels
            if ($order->order_type == 'parcel' && !$order->scheduled && 
                in_array($order->order_status, ['pending', 'confirmed']) &&
                $order->zone && 
                self::getNotificationStatusData('deliveryman','deliveryman_order_notification','push_notification_status')) {
                $dm_notification_data = [
                    'title' => translate('Order_Notification'),
                    'description' => translate('messages.new_order_push_description'),
                    'order_id' => $order->id,
                    'module_id' => $order->module_id ?? null,
                    'order_type' => 'parcel_order',
                    'image' => '',
                ];
                
                if ($order->dm_vehicle_id) {
                    $topic = 'delivery_man_'.$order->zone_id.'_'.$order->dm_vehicle_id;
                    self::send_push_notif_to_topic($dm_notification_data, $topic, 'order_request');
                }
                if ($order->zone->deliveryman_wise_topic) {
                    self::send_push_notif_to_topic($dm_notification_data, $order->zone->deliveryman_wise_topic, 'order_request');
                }
            }

            // 5. CUSTOMER NOTIFICATIONS - For order status updates (confirmed, picked_up, processing, etc.)
            // Aziz - Customers get notified when order is confirmed AND when picked_up, regardless of payment method! 🎯
            $status = ($order->order_status == 'delivered' && $order->delivery_man) ? 'delivery_boy_delivered' : $order->order_status;

            // Prepare customer notification message
            if($order->is_guest){
                $customer_details = json_decode($order['delivery_address'],true);
                $value = self::order_status_update_message($status,$order->module->module_type,'en');
                $value = self::text_variable_data_format(value:$value,store_name:$order->store?->name,order_id:$order->id,user_name:"{$customer_details['contact_person_name']}",delivery_man_name:"{$order->delivery_man?->f_name} {$order->delivery_man?->l_name}");
                $user_fcm = $order->guest->fcm_token;
            } else {
                $value = self::order_status_update_message($status,$order->module->module_type,$order->customer?
                    $order->customer->current_language_key:'en');
                $value = self::text_variable_data_format(value:$value,store_name:$order->store?->name,order_id:$order->id,user_name:"{$order->customer?->f_name} {$order->customer?->l_name}",delivery_man_name:"{$order->delivery_man?->f_name} {$order->delivery_man?->l_name}");
                $user_fcm = $order?->customer?->cm_firebase_token;
            }

            // Send to customer for ANY status update (confirmed, picked_up, processing, etc.)
            // Payment method doesn't matter - customer always gets notified! 💯
            if (self::getNotificationStatusData('customer','customer_order_notification','push_notification_status') &&  $value && $user_fcm) {
                $customer_data = [
                    'title' => translate('Order_Notification'),
                    'description' => $value,
                    'order_id' => $order->id,
                    'image' => '',
                    'type' => 'order_status',
                ];
                self::send_push_notif_to_device($user_fcm, $customer_data);
                DB::table('user_notifications')->insert([
                    'data' => json_encode($customer_data),
                    'user_id' => $order->user_id,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            // 6. VENDOR & EMPLOYEE - Order status updates (picked_up, processing, etc.)
            // When order is picked up, vendor and employees should know too!
            if ($status == 'picked_up' && $order->store && $order->store->vendor && $push_notification_status) {
                $status_update_data = [
                    'title' => translate('Order_Notification'),
                    'description' => $value,
                    'order_id' => $order->id,
                    'image' => '',
                    'type' => 'order_status',
                ];
                
                // Notify vendor owner
                if ($order->store->vendor->firebase_token) {
                    self::send_push_notif_to_device($order->store->vendor->firebase_token, $status_update_data);
                }
                
                // Notify all employees
                if ($order->store_id) {
                    self::send_notifications_to_store_employees($order->store_id, $status_update_data);
                }
                
                DB::table('user_notifications')->insert([
                    'data' => json_encode($status_update_data),
                    'vendor_id' => $order->store->vendor_id,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            // 7. DELIVERY MAN - Status updates (processing, handover)
            // When order is processing or ready for delivery, notify the assigned delivery man
            if (in_array($order->order_status, ['processing', 'handover']) && $order->delivery_man && 
                self::getNotificationStatusData('deliveryman','deliveryman_order_notification','push_notification_status')) {
                $dm_status_data = [
                    'title' => translate('Order_Notification'),
                    'description' => $order->order_status == 'processing' ? translate('messages.Proceed_for_cooking') : translate('messages.ready_for_delivery'),
                    'order_id' => $order->id,
                    'image' => '',
                    'type' => 'order_status'
                ];
                if ($order->delivery_man->fcm_token) {
                    self::send_push_notif_to_device($order->delivery_man->fcm_token, $dm_status_data);
                }
                DB::table('user_notifications')->insert([
                    'data' => json_encode($dm_status_data),
                    'delivery_man_id' => $order->delivery_man->id,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            // 8. EMAIL NOTIFICATIONS (keeping existing email logic)
            try {
                if ($order->order_status == 'confirmed' && $order->payment_method != 'cash_on_delivery' && config('mail.status') && Helpers::get_mail_status('place_order_mail_status_user') == '1' && $order->is_guest == 0 && Helpers::getNotificationStatusData('customer','customer_order_notification','mail_status')) {
                    Mail::to($order->customer->email)->send(new PlaceOrder($order->id));
                }
                $order_verification_mail_status = Helpers::get_mail_status('order_verification_mail_status_user');
                if ($order->order_status == 'pending' && config('order_delivery_verification') == 1  && config('mail.status') && $order_verification_mail_status == '1' && $order->is_guest == 0 && Helpers::getNotificationStatusData('customer','customer_delivery_verification','mail_status')) {
                    Mail::to($order->customer->email)->send(new OrderVerificationMail($order->otp,$order->customer->f_name));
                }
            } catch (\Exception $ex) {
                info($ex->getMessage());
            }
            return true;
        } catch (\Exception $e) {
            info($e->getMessage());
        }
        return false;
    }

    public static function day_part()
    {
        $part = "";
        $morning_start = date("h:i:s", strtotime("5:00:00"));
        $afternoon_start = date("h:i:s", strtotime("12:01:00"));
        $evening_start = date("h:i:s", strtotime("17:01:00"));
        $evening_end = date("h:i:s", strtotime("21:00:00"));

        if (time() >= $morning_start && time() < $afternoon_start) {
            $part = "morning";
        } elseif (time() >= $afternoon_start && time() < $evening_start) {
            $part = "afternoon";
        } elseif (time() >= $evening_start && time() <= $evening_end) {
            $part = "evening";
        } else {
            $part = "night";
        }

        return $part;
    }

    public static function env_update($key, $value)
    {
        $path = base_path('.env');
        if (file_exists($path)) {
            file_put_contents($path, str_replace(
                $key . '=' . env($key),
                $key . '=' . $value,
                file_get_contents($path)
            ));
        }
    }

    public static function env_key_replace($key_from, $key_to, $value)
    {
        $path = base_path('.env');
        if (file_exists($path)) {
            file_put_contents($path, str_replace(
                $key_from . '=' . env($key_from),
                $key_to . '=' . $value,
                file_get_contents($path)
            ));
        }
    }

    public static  function remove_dir($dir)
    {
        if (is_dir($dir)) {
            $objects = scandir($dir);
            foreach ($objects as $object) {
                if ($object != "." && $object != "..") {
                    if (filetype($dir . "/" . $object) == "dir") Helpers::remove_dir($dir . "/" . $object);
                    else unlink($dir . "/" . $object);
                }
            }
            reset($objects);
            rmdir($dir);
        }
    }

    public static function get_store_id()
    {
        if (auth('vendor_employee')->check()) {
            return auth('vendor_employee')->user()->store->id;
        }
        return auth('vendor')->user()->stores[0]->id;
    }

    public static function get_vendor_id()
    {
        if (auth('vendor')->check()) {
            return auth('vendor')->id();
        } else if (auth('vendor_employee')->check()) {
            return auth('vendor_employee')->user()->vendor_id;
        }
        return 0;
    }

    public static function get_vendor_data()
    {
        if (auth('vendor')->check()) {
            return auth('vendor')->user();
        } else if (auth('vendor_employee')->check()) {
            return auth('vendor_employee')->user()->vendor;
        }
        return 0;
    }

    public static function get_loggedin_user()
    {
        if (auth('vendor')->check()) {
            return auth('vendor')->user();
        } else if (auth('vendor_employee')->check()) {
            return auth('vendor_employee')->user();
        }
        return 0;
    }

    public static function get_store_data()
    {
        if (auth('vendor_employee')->check()) {
            return auth('vendor_employee')->user()->store;
        }
        return auth('vendor')->user()->stores[0];
    }

    public static function getDisk()
    {
        $config=\App\CentralLogics\Helpers::get_business_settings('local_storage');

        return isset($config)?($config==0?'s3':'public'):'public';
    }

    public static function upload(string $dir, string $format, $image = null)
    {
        try {
            if ($image != null) {
                // aziz: Use Str::random(20) for base filename to avoid Arabic character path issues 🔥
                $baseFilename = Str::random(20);
                $imageName = $baseFilename . "." . $format;
                
                $disk = self::getDisk();
                if (!Storage::disk($disk)->exists($dir)) {
                    Storage::disk($disk)->makeDirectory($dir);
                }
                
                // aziz: Save original image first 🔥
                Storage::disk($disk)->putFileAs($dir, $image, $imageName);
                
                // aziz: Generate WebP thumbnail and medium versions using Intervention Image 💀
                try {
                    $manager = new ImageManager(new Driver());
                    $img = $manager->read($image->getRealPath());
                    
                    // aziz: Generate thumbnail: max-width 250px, quality 75% 🔥
                    $thumbImg = clone $img;
                    $thumbImg->scale(width: 250);
                    $thumbWebp = $thumbImg->toWebp(75);
                    $thumbFilename = $baseFilename . '-thumb.webp';
                    Storage::disk($disk)->put($dir . '/' . $thumbFilename, $thumbWebp);
                    
                    // aziz: Generate medium: max-width 1200px, quality 90% (HD banners for retina displays) 🚀
                    $mediumImg = clone $img;
                    $mediumImg->scale(width: 1200);
                    $mediumWebp = $mediumImg->toWebp(90);
                    $mediumFilename = $baseFilename . '-medium.webp';
                    Storage::disk($disk)->put($dir . '/' . $mediumFilename, $mediumWebp);
                    
                    // aziz: Generate original WebP: 100% quality (preserve maximum quality) 💀
                    $originalWebp = $img->toWebp(100);
                    $originalWebpFilename = $baseFilename . '-original.webp';
                    Storage::disk($disk)->put($dir . '/' . $originalWebpFilename, $originalWebp);
                } catch (\Exception $e) {
                    // aziz: If image processing fails, continue with original only (backward compatible) 💀
                    \Log::warning('Image processing failed in upload', [
                        'error' => $e->getMessage(),
                        'file' => $imageName
                    ]);
                }
                
                // aziz: Generate BlurHash for progressive image loading 🔥
                // Returns BlurHash string that can be stored in database and sent to Flutter
                try {
                    $blurHash = self::generateBlurHash($image->getRealPath());
                    // Note: BlurHash is returned but not stored here - models should store it when saving
                    // This allows flexibility for different models (Store, Category, Banner, Item)
                } catch (\Exception $e) {
                    // aziz: BlurHash generation is non-critical - log but don't fail upload 💀
                    \Log::warning('BlurHash generation failed in upload', [
                        'error' => $e->getMessage(),
                        'file' => $imageName
                    ]);
                }
            } else {
                $imageName = 'def.png';
            }
        } catch (\Exception $e) {
            // aziz: Fallback to original behavior if upload fails 💀
            \Log::error('Image upload failed', ['error' => $e->getMessage()]);
        }
        return $imageName;
    }

    public static function update(string $dir, $old_image, string $format, $image = null)
    {
        if ($image == null) {
            return $old_image;
        }
        try {
            $disk = self::getDisk();
            
            // aziz: Delete old image and its variants (thumbnail, medium, original) 🔥
            if ($old_image && $old_image !== 'def.png') {
                // aziz: Delete original file 💀
                if (Storage::disk($disk)->exists($dir . $old_image)) {
                    Storage::disk($disk)->delete($dir . $old_image);
                }
                
                // aziz: Extract base filename and delete variants 🚀
                $pathInfo = pathinfo($old_image);
                $baseFilename = $pathInfo['filename'];
                
                // aziz: Delete thumbnail variant 🔥
                $thumbFilename = $baseFilename . '-thumb.webp';
                if (Storage::disk($disk)->exists($dir . $thumbFilename)) {
                    Storage::disk($disk)->delete($dir . $thumbFilename);
                }
                
                // aziz: Delete medium variant 💀
                $mediumFilename = $baseFilename . '-medium.webp';
                if (Storage::disk($disk)->exists($dir . $mediumFilename)) {
                    Storage::disk($disk)->delete($dir . $mediumFilename);
                }
                
                // aziz: Delete original WebP variant 🚀
                $originalWebpFilename = $baseFilename . '-original.webp';
                if (Storage::disk($disk)->exists($dir . $originalWebpFilename)) {
                    Storage::disk($disk)->delete($dir . $originalWebpFilename);
                }
                
                // aziz: Also check and delete from other disk if exists (for migration scenarios) 🔥
                $otherDisk = $disk === 's3' ? 'public' : 's3';
                if (Storage::disk($otherDisk)->exists($dir . $old_image)) {
                    Storage::disk($otherDisk)->delete($dir . $old_image);
                }
                if (Storage::disk($otherDisk)->exists($dir . $thumbFilename)) {
                    Storage::disk($otherDisk)->delete($dir . $thumbFilename);
                }
                if (Storage::disk($otherDisk)->exists($dir . $mediumFilename)) {
                    Storage::disk($otherDisk)->delete($dir . $mediumFilename);
                }
                if (Storage::disk($otherDisk)->exists($dir . $originalWebpFilename)) {
                    Storage::disk($otherDisk)->delete($dir . $originalWebpFilename);
                }
            }
        } catch (\Exception $e) {
            // aziz: Continue with upload even if deletion fails 💀
            \Log::warning('Failed to delete old image variants', ['error' => $e->getMessage()]);
        }
        
        // aziz: Generate new 3 versions using refactored upload() method 🔥
        $imageName = Helpers::upload($dir, $format, $image);
        return $imageName;
    }

    public static function check_and_delete(string $dir, $old_image)
    {
        try {
            if ($old_image && $old_image !== 'def.png') {
                // aziz: Delete original file from both disks 🔥
                if (Storage::disk('public')->exists($dir . $old_image)) {
                    Storage::disk('public')->delete($dir . $old_image);
                }
                if (Storage::disk('s3')->exists($dir . $old_image)) {
                    Storage::disk('s3')->delete($dir . $old_image);
                }
                
                // aziz: Extract base filename and delete variants (thumbnail, medium, original) 💀
                $pathInfo = pathinfo($old_image);
                $baseFilename = $pathInfo['filename'];
                
                // aziz: Delete thumbnail variant 🔥
                $thumbFilename = $baseFilename . '-thumb.webp';
                if (Storage::disk('public')->exists($dir . $thumbFilename)) {
                    Storage::disk('public')->delete($dir . $thumbFilename);
                }
                if (Storage::disk('s3')->exists($dir . $thumbFilename)) {
                    Storage::disk('s3')->delete($dir . $thumbFilename);
                }
                
                // aziz: Delete medium variant 🚀
                $mediumFilename = $baseFilename . '-medium.webp';
                if (Storage::disk('public')->exists($dir . $mediumFilename)) {
                    Storage::disk('public')->delete($dir . $mediumFilename);
                }
                if (Storage::disk('s3')->exists($dir . $mediumFilename)) {
                    Storage::disk('s3')->delete($dir . $mediumFilename);
                }
                
                // aziz: Delete original WebP variant 💀
                $originalWebpFilename = $baseFilename . '-original.webp';
                if (Storage::disk('public')->exists($dir . $originalWebpFilename)) {
                    Storage::disk('public')->delete($dir . $originalWebpFilename);
                }
                if (Storage::disk('s3')->exists($dir . $originalWebpFilename)) {
                    Storage::disk('s3')->delete($dir . $originalWebpFilename);
                }
            }
        } catch (\Exception $e) {
            // aziz: Log error but don't fail silently 💀
            \Log::warning('Failed to delete image variants', ['error' => $e->getMessage(), 'file' => $old_image]);
        }

        return true;
    }

    public static function format_coordiantes($coordinates)
    {
        $data = [];
        foreach ($coordinates as $coord) {
            $data[] = (object)['lat' => $coord[1], 'lng' => $coord[0]];
        }
        return $data;
    }

    public static function module_permission_check($mod_name)
    {
        if (!auth('admin')->user()->role) {
            return false;
        }

        if ($mod_name == 'zone' && auth('admin')->user()->zone_id) {
            return false;
        }

        $permission = auth('admin')->user()->role->modules;
        if (isset($permission) && in_array($mod_name, (array)json_decode($permission)) == true) {
            return true;
        }

        if (auth('admin')->user()->role_id == 1) {
            return true;
        }
        return false;
    }

    public static function employee_module_permission_check($mod_name)
    {
        if (auth('vendor')->check()) {
            if ($mod_name == 'reviews') {
                return auth('vendor')->user()->stores[0]->reviews_section;
            } else if ($mod_name == 'deliveryman') {
                return auth('vendor')->user()->stores[0]->self_delivery_system;
            } else if ($mod_name == 'pos') {
                return auth('vendor')->user()->stores[0]->pos_system;
            } else if ($mod_name == 'addon') {
                return config('module.' . auth('vendor')->user()->stores[0]->module->module_type)['add_on'];
            }
            return true;
        } else if (auth('vendor_employee')->check()) {
            $permission = auth('vendor_employee')->user()->role->modules;
            if (isset($permission) && in_array($mod_name, (array)json_decode($permission)) == true) {
                if ($mod_name == 'reviews') {
                    return auth('vendor_employee')->user()->store->reviews_section;
                } else if ($mod_name == 'deliveryman') {
                    return auth('vendor_employee')->user()->store->self_delivery_system;
                } else if ($mod_name == 'pos') {
                    return auth('vendor_employee')->user()->store->pos_system;
                } else if ($mod_name == 'addon') {
                    return config('module.' . auth('vendor_employee')->user()->store->module->module_type)['add_on'];
                }
                return true;
            }
        }

        return false;
    }
    public static function calculate_addon_price($addons, $add_on_qtys)
    {
        $add_ons_cost = 0;
        $data = [];
        if ($addons) {
            foreach ($addons as $key2 => $addon) {
                if ($add_on_qtys == null) {
                    $add_on_qty = 1;
                } else {
                    $add_on_qty = $add_on_qtys[$key2];
                }
                $data[] = ['id' => $addon->id, 'name' => $addon->name, 'price' => $addon->price, 'quantity' => $add_on_qty];
                $add_ons_cost += $addon['price'] * $add_on_qty;
            }
            return ['addons' => $data, 'total_add_on_price' => $add_ons_cost];
        }
        return null;
    }

    public static function get_settings($name)
    {
        $config = null;
        $data = BusinessSetting::where(['key' => $name])->first();
        if (isset($data)) {
            $config = json_decode($data['value'], true);
            if (is_null($config)) {
                $config = $data['value'];
            }
        }
        return $config;
    }

    public static function setEnvironmentValue($envKey, $envValue)
    {
        $envFile = app()->environmentFilePath();
        $str = file_get_contents($envFile);
        $oldValue = env($envKey);
        if (strpos($str, $envKey) !== false) {
            $str = str_replace("{$envKey}={$oldValue}", "{$envKey}={$envValue}", $str);
        } else {
            $str .= "{$envKey}={$envValue}\n";
        }
        $fp = fopen($envFile, 'w');
        fwrite($fp, $str);
        fclose($fp);
        return $envValue;
    }

    public static function requestSender()
    {
        $class = new LaravelchkController();
        $response = $class->actch();
        return json_decode($response->getContent(), true);
    }

    public static function insert_business_settings_key($key, $value = null)
    {
        $data =  BusinessSetting::where('key', $key)->first();
        if (!$data) {
            Helpers::businessUpdateOrInsert(['key' => $key], [
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        return true;
    }

    public static function insert_data_settings_key($key,$type, $value = null)
    {
        $data =  DataSetting::where('key', $key)->where('type', $type)->first();
        if (!$data) {
            DataSetting::updateOrCreate(['key' => $key,'type' => $type ], [
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        return true;
    }

    public static function get_language_name($key)
    {
        $languages = array(
            "af" => "Afrikaans",
            "sq" => "Albanian - shqip",
            "am" => "Amharic - አማርኛ",
            "ar" => "Arabic - العربية",
            "an" => "Aragonese - aragonés",
            "hy" => "Armenian - հայերեն",
            "ast" => "Asturian - asturianu",
            "az" => "Azerbaijani - azərbaycan dili",
            "eu" => "Basque - euskara",
            "be" => "Belarusian - беларуская",
            "bn" => "Bengali - বাংলা",
            "bs" => "Bosnian - bosanski",
            "br" => "Breton - brezhoneg",
            "bg" => "Bulgarian - български",
            "ca" => "Catalan - català",
            "ckb" => "Central Kurdish - کوردی (دەستنوسی عەرەبی)",
            "zh" => "Chinese - 中文",
            "zh-HK" => "Chinese (Hong Kong) - 中文（香港）",
            "zh-CN" => "Chinese (Simplified) - 中文（简体）",
            "zh-TW" => "Chinese (Traditional) - 中文（繁體）",
            "co" => "Corsican",
            "hr" => "Croatian - hrvatski",
            "cs" => "Czech - čeština",
            "da" => "Danish - dansk",
            "nl" => "Dutch - Nederlands",
            "en" => "English",
            "en-AU" => "English (Australia)",
            "en-CA" => "English (Canada)",
            "en-IN" => "English (India)",
            "en-NZ" => "English (New Zealand)",
            "en-ZA" => "English (South Africa)",
            "en-GB" => "English (United Kingdom)",
            "en-US" => "English (United States)",
            "eo" => "Esperanto - esperanto",
            "et" => "Estonian - eesti",
            "fo" => "Faroese - føroyskt",
            "fil" => "Filipino",
            "fi" => "Finnish - suomi",
            "fr" => "French - français",
            "fr-CA" => "French (Canada) - français (Canada)",
            "fr-FR" => "French (France) - français (France)",
            "fr-CH" => "French (Switzerland) - français (Suisse)",
            "gl" => "Galician - galego",
            "ka" => "Georgian - ქართული",
            "de" => "German - Deutsch",
            "de-AT" => "German (Austria) - Deutsch (Österreich)",
            "de-DE" => "German (Germany) - Deutsch (Deutschland)",
            "de-LI" => "German (Liechtenstein) - Deutsch (Liechtenstein)",
            "de-CH" => "German (Switzerland) - Deutsch (Schweiz)",
            "el" => "Greek - Ελληνικά",
            "gn" => "Guarani",
            "gu" => "Gujarati - ગુજરાતી",
            "ha" => "Hausa",
            "haw" => "Hawaiian - ʻŌlelo Hawaiʻi",
            "he" => "Hebrew - עברית",
            "hi" => "Hindi - हिन्दी",
            "hu" => "Hungarian - magyar",
            "is" => "Icelandic - íslenska",
            "id" => "Indonesian - Indonesia",
            "ia" => "Interlingua",
            "ga" => "Irish - Gaeilge",
            "it" => "Italian - italiano",
            "it-IT" => "Italian (Italy) - italiano (Italia)",
            "it-CH" => "Italian (Switzerland) - italiano (Svizzera)",
            "ja" => "Japanese - 日本語",
            "kn" => "Kannada - ಕನ್ನಡ",
            "kk" => "Kazakh - қазақ тілі",
            "km" => "Khmer - ខ្មែរ",
            "ko" => "Korean - 한국어",
            "ku" => "Kurdish - Kurdî",
            "ky" => "Kyrgyz - кыргызча",
            "lo" => "Lao - ລາວ",
            "la" => "Latin",
            "lv" => "Latvian - latviešu",
            "ln" => "Lingala - lingála",
            "lt" => "Lithuanian - lietuvių",
            "mk" => "Macedonian - македонски",
            "ms" => "Malay - Bahasa Melayu",
            "ml" => "Malayalam - മലയാളം",
            "mt" => "Maltese - Malti",
            "mr" => "Marathi - मराठी",
            "mn" => "Mongolian - монгол",
            "ne" => "Nepali - नेपाली",
            "no" => "Norwegian - norsk",
            "nb" => "Norwegian Bokmål - norsk bokmål",
            "nn" => "Norwegian Nynorsk - nynorsk",
            "oc" => "Occitan",
            "or" => "Oriya - ଓଡ଼ିଆ",
            "om" => "Oromo - Oromoo",
            "ps" => "Pashto - پښتو",
            "fa" => "Persian - فارسی",
            "pl" => "Polish - polski",
            "pt" => "Portuguese - português",
            "pt-BR" => "Portuguese (Brazil) - português (Brasil)",
            "pt-PT" => "Portuguese (Portugal) - português (Portugal)",
            "pa" => "Punjabi - ਪੰਜਾਬੀ",
            "qu" => "Quechua",
            "ro" => "Romanian - română",
            "mo" => "Romanian (Moldova) - română (Moldova)",
            "rm" => "Romansh - rumantsch",
            "ru" => "Russian - русский",
            "gd" => "Scottish Gaelic",
            "sr" => "Serbian - српски",
            "sh" => "Serbo-Croatian - Srpskohrvatski",
            "sn" => "Shona - chiShona",
            "sd" => "Sindhi",
            "si" => "Sinhala - සිංහල",
            "sk" => "Slovak - slovenčina",
            "sl" => "Slovenian - slovenščina",
            "so" => "Somali - Soomaali",
            "st" => "Southern Sotho",
            "es" => "Spanish - español",
            "es-AR" => "Spanish (Argentina) - español (Argentina)",
            "es-419" => "Spanish (Latin America) - español (Latinoamérica)",
            "es-MX" => "Spanish (Mexico) - español (México)",
            "es-ES" => "Spanish (Spain) - español (España)",
            "es-US" => "Spanish (United States) - español (Estados Unidos)",
            "su" => "Sundanese",
            "sw" => "Swahili - Kiswahili",
            "sv" => "Swedish - svenska",
            "tg" => "Tajik - тоҷикӣ",
            "ta" => "Tamil - தமிழ்",
            "tt" => "Tatar",
            "te" => "Telugu - తెలుగు",
            "th" => "Thai - ไทย",
            "ti" => "Tigrinya - ትግርኛ",
            "to" => "Tongan - lea fakatonga",
            "tr" => "Turkish - Türkçe",
            "tk" => "Turkmen",
            "tw" => "Twi",
            "uk" => "Ukrainian - українська",
            "ur" => "Urdu - اردو",
            "ug" => "Uyghur",
            "uz" => "Uzbek - o‘zbek",
            "vi" => "Vietnamese - Tiếng Việt",
            "wa" => "Walloon - wa",
            "cy" => "Welsh - Cymraeg",
            "fy" => "Western Frisian",
            "xh" => "Xhosa",
            "yi" => "Yiddish",
            "yo" => "Yoruba - Èdè Yorùbá",
            "zu" => "Zulu - isiZulu",
        );
        return array_key_exists($key, $languages) ? $languages[$key] : $key;
    }

    public static function get_view_keys()
    {
        $keys = BusinessSetting::whereIn('key', ['toggle_veg_non_veg', 'toggle_dm_registration', 'toggle_store_registration'])->get();
        $data = [];
        foreach ($keys as $key) {
            $data[$key->key] = (bool)$key->value;
        }
        return $data;
    }

    public static function default_lang()
    {
        if (strpos(url()->current(), '/api')) {
            $lang = App::getLocale();
        } elseif ( request()->is('admin*') && auth('admin')?->check() && session()->has('local')) {
            $lang = session('local');
        }elseif (request()->is('vendor-panel/*') && (auth('vendor_employee')?->check() || auth('vendor')?->check()) && session()->has('vendor_local')) {
            $lang = session('vendor_local');
        }
        elseif (session()->has('landing_local')) {
            $lang = session('landing_local');
        }
        elseif (session()->has('local')) {
            $lang = session('local');
        } else {
            $data = Helpers::get_business_settings('language');
            $code = 'en';
            $direction = 'ltr';
            foreach ($data as $ln) {
                if (is_array($ln) && array_key_exists('default', $ln) && $ln['default']) {
                    $code = $ln['code'];
                    if (array_key_exists('direction', $ln)) {
                        $direction = $ln['direction'];
                    }
                }
            }
            session()->put('local', $code);
            $lang = $code;
        }
        return $lang;
    }

    public static function system_default_language()
    {
        $languages = json_decode(\App\Models\BusinessSetting::where('key', 'system_language')->first()?->value);
        $lang = 'en';

        foreach ($languages as $key => $language) {
            if($language->default){
                $lang = $language->code;
            }
        }
        return $lang;
    }
    public static function system_default_direction()
    {
        $languages = json_decode(\App\Models\BusinessSetting::where('key', 'system_language')->first()?->value);
        $lang = 'en';

        foreach ($languages as $key => $language) {
            if($language->default){
                $lang = $language->direction;
            }
        }
        return $lang;
    }

    //Mail Config Check
    public static function remove_invalid_charcaters($str)
    {
        return str_ireplace(['\'', '"', ';', '<', '>'], ' ', $str);
    }

    //Generate referer code

    public static function generate_referer_code() {
        $ref_code = strtoupper(Str::random(10));

        if (self::referer_code_exists($ref_code)) {
            return self::generate_referer_code();
        }

        return $ref_code;
    }

    public static function referer_code_exists($ref_code) {
        return User::where('ref_code', '=', $ref_code)->exists();
    }


    public static function generate_reset_password_code() {
        $code = strtoupper(Str::random(15));

        if (self::reset_password_code_exists($code)) {
            return self::generate_reset_password_code();
        }

        return $code;
    }

    public static function reset_password_code_exists($code) {
        return DB::table('password_resets')->where('token', '=', $code)->exists();
    }

    public static function number_format_short( $n ) {
        if ($n < 900) {
            // 0 - 900
            $n = $n;
            $suffix = '';
        } else if ($n < 900000) {
            // 0.9k-850k
            $n = $n / 1000;
            $suffix = 'K';
        } else if ($n < 900000000) {
            // 0.9m-850m
            $n = $n / 1000000;
            $suffix = 'M';
        } else if ($n < 900000000000) {
            // 0.9b-850b
            $n = $n / 1000000000;
            $suffix = 'B';
        } else {
            // 0.9t+
            $n = $n / 1000000000000;
            $suffix = 'T';
        }

        if(!session()->has('currency_symbol_position')){
            $currency_symbol_position = BusinessSetting::where(['key' => 'currency_symbol_position'])->first()->value;
            session()->put('currency_symbol_position',$currency_symbol_position);
        }
        $currency_symbol_position = session()->get('currency_symbol_position');

        return $currency_symbol_position == 'right' ? number_format($n, config('round_up_to_digit')).$suffix . ' ' . self::currency_symbol() : self::currency_symbol() . ' ' . number_format($n, config('round_up_to_digit')).$suffix;
    }
    // public static function export_attributes($collection){
    //     $data = [];
    //     foreach($collection as $key=>$item){
    //         $data[] = [
    //             'SL'=>$key+1,
    //              translate('messages.id') => $item['id'],
    //              translate('messages.name') => $item['name'],
    //         ];
    //     }
    //     return $data;
    // }


    public static function export_store_withdraw($collection){
        $data = [];
        $status = ['pending','approved','denied'];
        foreach($collection as $key=>$item){
            $data[] = [
                'SL'=>$key+1,
                translate('messages.amount') => $item->amount,
                translate('messages.store') => isset($item->vendor) ? $item->vendor->stores[0]->name : '',
                translate('messages.request_time') => date('Y-m-d '.config('timeformat'),strtotime($item->created_at)),
                translate('messages.status') => isset($status[$item->approved])?translate("messages.".$status[$item->approved]):"",
            ];
        }
        return $data;
    }

    public static function export_account_transaction($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'SL'=>$key+1,
                translate('messages.collect_from') => $item->store ? $item->store?->name : ($item->deliveryman ? $item->deliveryman->f_name . ' ' . $item->deliveryman->l_name : translate('messages.not_found')),
                translate('messages.type') => $item->from_type,
                translate('messages.received_at') => $item->created_at->format('Y-m-d '.config('timeformat')),
                translate('messages.amount') => $item->amount,
                translate('messages.reference') => $item->ref,
            ];
        }
        return $data;
    }

    public static function export_dm_earning($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'SL'=>$key+1,
                translate('messages.name') => isset($item->delivery_man) ? $item->delivery_man->f_name.' '.$item->delivery_man->l_name : translate('messages.not_found'),
                translate('messages.received_at') => $item->created_at->format('Y-m-d '.config('timeformat')),
                translate('messages.amount') => $item->amount,
                translate('messages.method') => $item->method,
                translate('messages.reference') => $item->ref,
            ];
        }
        return $data;
    }

    public static function export_items($foods,$module_type){
        $storage = [];
        foreach($foods as $item)
        {
            $category_id = 0;
            $sub_category_id = 0;
            foreach(json_decode($item->category_ids, true) as $key=>$category)
            {
                if($key==0)
                {
                    $category_id = $category['id'];
                }
                else if($key==1)
                {
                    $sub_category_id = $category['id'];
                }
            }
            $storage[] = [
                'Id'=>$item->id,
                'Name'=>$item->name,
                'Description'=>$item->description,
                'Image'=>$item->image,
                'Images'=>$item->images,
                'CategoryId'=>$category_id,
                'SubCategoryId'=>$sub_category_id,
                'UnitId'=>$item->unit_id,
                'Stock'=>$item->stock,
                'Price'=>$item->price,
                'Discount'=>$item->discount,
                'DiscountType'=>$item->discount_type,
                'AvailableTimeStarts'=>$item->available_time_starts,
                'AvailableTimeEnds'=>$item->available_time_ends,
                'Variations'=>$module_type == 'food'?$item->food_variations:$item->variations,
                'AddOns'=>str_replace(['"','[',']'],'',$item->add_ons),
                'Attributes'=>str_replace(['"','[',']'],'',$item->attributes),
                'StoreId'=>$item->store_id,
                'ModuleId'=>$item->module_id,
                'Status'=>$item->status == 1 ? 'active' : 'inactive',
                'Veg'=>$item->veg == 1 ? 'yes' : 'no',
                'Recommended'=>$item->recommended == 1 ? 'yes' : 'no',
            ];
        }

        return $storage;
    }

    public static function export_store_item($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'SL'=>$key+1,
                translate('messages.id') => $item['id'],
                translate('messages.name') => $item['name'],
                translate('messages.type') => $item->category?$item->category->name:'',
                translate('messages.price') => $item['price'],
                translate('messages.status') => $item['status'],
            ];
        }
        return $data;
    }

    public static function export_stores($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'id'=>$item->id,
                'ownerId'=>$item->vendor->id,
                'ownerFirstName'=>$item->vendor->f_name,
                'ownerLastName'=>$item->vendor->l_name,
                'storeName'=>$item->name,
                'phone'=>$item->vendor->phone,
                'email'=>$item->vendor->email,
                'logo'=>$item->logo,
                'CoverPhoto'=>$item->cover_photo,
                'latitude'=>$item->latitude,
                'longitude'=>$item->longitude,
                'Address'=>$item->address ?? null,
                'zone_id'=>$item->zone_id,
                'module_id'=>$item->module_id,
                'MinimumOrderAmount'=>$item->minimum_order,
                'Comission'=>$item->comission ?? 0,
                'Tax'=>$item->tax ?? 0,
                'DeliveryTime'=>$item->delivery_time ?? '20-30',
                'MinimumDeliveryFee'=>$item->minimum_shipping_charge ?? 0,
                'PerKmDeliveryFee'=>$item->per_km_shipping_charge ?? 0,
                'MaximumDeliveryFee'=>$item->maximum_shipping_charge ?? 0,
                'ScheduleOrder'=> $item->schedule_order == 1 ? 'yes' : 'no',
                'Status'=> $item->status == 1 ? 'active' : 'inactive',
                'SelfDeliverySystem'=> $item->self_delivery_system == 1 ? 'active' : 'inactive',
                'Veg'=> $item->veg == 1 ? 'yes' : 'no',
                'NonVeg'=> $item->non_veg == 1 ? 'yes' : 'no',
                'FreeDelivery'=> $item->free_delivery == 1 ? 'yes' : 'no',
                'TakeAway'=> $item->take_away == 1 ? 'yes' : 'no',
                'Delivery'=> $item->delivery == 1 ? 'yes' : 'no',
                'ReviewsSection'=> $item->reviews_section == 1 ? 'active' : 'inactive',
                'PosSystem'=> $item->pos_system == 1 ? 'active' : 'inactive',
                'storeOpen'=> $item->active == 1 ? 'yes' : 'no',
                'FeaturedStore'=> $item->featured == 1 ? 'yes' : 'no',
            ];
        }
        return $data;
    }

    public static function export_units($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'SL'=>$key+1,
                translate('messages.id') => $item['id'],
                translate('messages.unit') => $item['unit'],
            ];
        }
        return $data;
    }

    public static function export_customers($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'SL'=>$key+1,
                translate('messages.id') => $item['id'],
                translate('messages.name') => $item->f_name.' '.$item->l_name,
                translate('messages.phone') => $item['phone'],
                translate('messages.email') => $item['email'],
                translate('messages.total_order') => $item['order_count'],
                translate('messages.status') => $item['status'],
            ];
        }
        return $data;
    }

    public static function export_day_wise_report($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'SL'=>$key+1,
                translate('messages.order_id') => $item['order_id'],
                translate('messages.store')=>$item->order->store?$item->order->store->name:translate('messages.invalid'),
                translate('messages.customer_name')=>$item->order->customer?$item->order->customer['f_name'].' '.$item->order->customer['l_name']:translate('messages.invalid_customer_data'),
                translate('total_item_amount')=>\App\CentralLogics\Helpers::format_currency($item->order['order_amount'] - $item->order['dm_tips']-$item->order['delivery_charge'] - $item['tax'] + $item->order['coupon_discount_amount'] + $item->order['store_discount_amount']),
                translate('item_discount')=>\App\CentralLogics\Helpers::format_currency($item->order->details->sum('discount_on_item')),
                translate('coupon_discount')=>\App\CentralLogics\Helpers::format_currency($item->order['coupon_discount_amount']),
                translate('discounted_amount')=>\App\CentralLogics\Helpers::format_currency($item->order['coupon_discount_amount'] + $item->order['store_discount_amount']),
                translate('messages.tax')=>\App\CentralLogics\Helpers::format_currency($item->order['total_tax_amount']),
                translate('messages.delivery_charge')=>\App\CentralLogics\Helpers::format_currency($item['delivery_charge']),
                translate('messages.total_order_amount') => \App\CentralLogics\Helpers::format_currency($item['order_amount']),
                translate('messages.admin_discount') => \App\CentralLogics\Helpers::format_currency($item['admin_expense']),
                translate('messages.store_discount') => \App\CentralLogics\Helpers::format_currency($item->order['store_discount_amount']),
                translate('messages.admin_commission') => \App\CentralLogics\Helpers::format_currency(($item->admin_commission + $item->admin_expense) - $item->delivery_fee_comission),
                translate('Comission on delivery fee') => \App\CentralLogics\Helpers::format_currency($item['delivery_fee_comission']),
                translate('admin_net_income') => \App\CentralLogics\Helpers::format_currency($item['admin_commission']),
                translate('store_net_income') => \App\CentralLogics\Helpers::format_currency($item['store_amount'] - $item['tax']),
                translate('messages.amount_received_by') => $item['received_by'],
                translate('messages.payment_method')=>translate(str_replace('_', ' ', $item->order['payment_method'])),
                translate('messages.payment_status') => $item->status ? translate("messages.refunded") : translate("messages.completed"),
            ];
        }
        return $data;
    }


    public static function export_expense_wise_report($collection){
        $data = [];
        foreach($collection as $key=>$item){
            if(isset($item->order->customer)){
                $customer_name= $item->order->customer->f_name.' '.$item->order->customer->l_name;
            }
            $data[] = [
                'SL'=>$key+1,
                translate('messages.order_id') => $item['order_id'],
                translate('messages.expense_date') =>  $item['created_at'],
                // translate('messages.expense_date') =>  $item->created_at->format('Y-m-d '.config('timeformat')),
                translate('messages.type') => str::title( str_replace('_', ' ',  $item['type'])),
                translate('messages.customer_name') => $customer_name,
                translate('messages.amount') => $item['amount'],
            ];
        }
        return $data;
    }

    public static function export_item_wise_report($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'SL'=>$key+1,
                translate('messages.id') => $item['id'],
                translate('messages.name') => $item['name'],
                translate('messages.module') =>$item->module ? $item->module->module_name : '',
                translate('messages.store') => $item->store ? $item->store?->name : '',
                translate('messages.order') => $item->orders_count,
                translate('messages.price') => \App\CentralLogics\Helpers::format_currency($item->price),
                translate('messages.total_amount_sold') => \App\CentralLogics\Helpers::format_currency($item->orders_sum_price),
                translate('messages.total_discount_given') => \App\CentralLogics\Helpers::format_currency($item->orders_sum_discount_on_item),
                translate('messages.average_sale_value') => $item->orders_count>0? \App\CentralLogics\Helpers::format_currency(($item->orders_sum_price-$item->orders_sum_discount_on_item)/$item->orders_count):0 ,
                translate('messages.average_ratings') => round($item->avg_rating,1),
            ];
        }
        return $data;
    }

    public static function export_stock_wise_report($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'SL'=>$key+1,
                translate('messages.id') => $item['id'],
                translate('messages.name') => $item['name'],
                translate('messages.store') => $item->store?$item->store?->name : '',
                translate('messages.zone') => ($item->store && $item->store?->zone) ? $item->store?->zone->name:'',
                translate('messages.stock') => $item['stock'],
            ];
        }
        return $data;
    }

    public static function export_delivery_men($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'SL'=>$key+1,
                translate('messages.id') => $item['id'],
                translate('messages.name') => $item->f_name.' '.$item->l_name,
                translate('messages.phone') => $item['phone'],
                translate('messages.zone') => $item->zone?$item->zone->name:'',
                translate('messages.total_order') => $item['order_count'],
                translate('messages.currently_assigned_orders') => (int) $item['current_orders'],
                translate('messages.status') => $item['status'],
            ];
        }
        return $data;
    }

    public static function hex_to_rbg($color){
        list($r, $g, $b) = sscanf($color, "#%02x%02x%02x");
        $output = "$r, $g, $b";
        return $output;
    }

    public static function expenseCreate($amount,$type,$datetime,$created_by,$order_id=null,$store_id=null,$description='',$delivery_man_id=null,$user_id=null)
    {
        $expense = new Expense();
        $expense->amount = $amount;
        $expense->type = $type;
        $expense->order_id = $order_id;
        $expense->created_by = $created_by;
        $expense->store_id = $store_id;
        $expense->delivery_man_id = $delivery_man_id;
        $expense->user_id = $user_id;
        $expense->description = $description;
        $expense->created_at = now();
        $expense->updated_at = now();
        return $expense->save();
    }

    public static function get_varient(array $product_variations, $variations)
    {
        $result = [];
        $variation_price = 0;

        // aziz: CRITICAL FIX - Calculate variation price directly from request data 🔥
        // Since Flutter already sends the optionPrice in each value, we can sum them directly!
        foreach($variations as $k=> $variation){
            if (isset($variation['values']) && is_array($variation['values'])) {
                // Check if values are in new format (array of objects with optionPrice)
                if (isset($variation['values'][0]) && is_array($variation['values'][0]) && isset($variation['values'][0]['optionPrice'])) {
                    // New format: sum optionPrice from each value object
                    foreach ($variation['values'] as $value) {
                        $variation_price += $value['optionPrice'] ?? 0;
                    }
                }
            }
            
            // Also match against product variations for the result array
            foreach($product_variations as  $product_variation){
                if( isset($variation['values']) && isset($product_variation['values']) && $product_variation['name'] == $variation['name']  ){
                    $result[$k] = $product_variation;
                    $result[$k]['values'] = [];
                    
                    // aziz: Extract labels from request format 🔥
                    $selectedLabels = [];
                    
                    if (isset($variation['values'][0]) && is_array($variation['values'][0]) && isset($variation['values'][0]['label'])) {
                        // New format: array of objects with 'label' and 'optionPrice'
                        $selectedLabels = array_column($variation['values'], 'label');
                    } elseif (isset($variation['values']['label']) && is_array($variation['values']['label'])) {
                        // Old format: nested array with 'label' key containing array of labels
                        $selectedLabels = $variation['values']['label'];
                    } else {
                        // Fallback: treat values directly as array of labels
                        $selectedLabels = $variation['values'];
                    }
                    
                    foreach($product_variation['values'] as $key=> $option){
                        if(in_array($option['label'], $selectedLabels)){
                            $result[$k]['values'][] = $option;
                        }
                    }
                }
            }
        }

        return ['price'=>$variation_price,'variations'=>$result];
    }

    public static function food_variation_price($product, $variations)
    {
        // $match = json_decode($variations, true)[0];
        $match = $variations;
        $result = 0;
        // foreach (json_decode($product['variations'], true) as $property => $value) {
        //     if ($value['type'] == $match['type']) {
        //         $result = $value['price'];
        //     }
        // }
        foreach($product as $product_variation){
            foreach($product_variation['values'] as $option){
                foreach($match as $variation){
                    if($product_variation['name'] == $variation['name'] && isset($variation['values']) && in_array($option['label'], $variation['values']['label'])){
                        $result += $option['optionPrice'];
                    }
                }
            }
        }

        return $result;
    }

    public static function gen_mpdf($view, $file_prefix, $file_postfix)
    {
        $mpdf = new \Mpdf\Mpdf(['tempDir' => __DIR__ . '/../../storage/tmp','default_font' => 'Inter', 'mode' => 'utf-8', 'format' => [190, 250]]);
        /* $mpdf->AddPage('XL', '', '', '', '', 10, 10, 10, '10', '270', '');*/
        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = true;

        $mpdf_view = $view;
        $mpdf_view = $mpdf_view->render();
        $mpdf->WriteHTML($mpdf_view);
        $mpdf->Output($file_prefix . $file_postfix . '.pdf', 'D');
    }

    public static function auto_translator($q, $sl, $tl)
    {
        $res = file_get_contents("https://translate.googleapis.com/translate_a/single?client=gtx&ie=UTF-8&oe=UTF-8&dt=bd&dt=ex&dt=ld&dt=md&dt=qca&dt=rw&dt=rm&dt=ss&dt=t&dt=at&sl=" . $sl . "&tl=" . $tl . "&hl=hl&q=" . urlencode($q), $_SERVER['DOCUMENT_ROOT'] . "/transes.html");
        $res = json_decode($res);
        return str_replace('_',' ',$res[0][0][0]);
    }

    public static function getLanguageCode(string $country_code): string
    {
        $locales = array(
            'en-English(default)',
            'af-Afrikaans',
            'sq-Albanian - shqip',
            'am-Amharic - አማርኛ',
            'ar-Arabic - العربية',
            'an-Aragonese - aragonés',
            'hy-Armenian - հայերեն',
            'ast-Asturian - asturianu',
            'az-Azerbaijani - azərbaycan dili',
            'eu-Basque - euskara',
            'be-Belarusian - беларуская',
            'bn-Bengali - বাংলা',
            'bs-Bosnian - bosanski',
            'br-Breton - brezhoneg',
            'bg-Bulgarian - български',
            'ca-Catalan - català',
            'ckb-Central Kurdish - کوردی (دەستنوسی عەرەبی)',
            'zh-Chinese - 中文',
            'zh-HK-Chinese (Hong Kong) - 中文（香港）',
            'zh-CN-Chinese (Simplified) - 中文（简体）',
            'zh-TW-Chinese (Traditional) - 中文（繁體）',
            'co-Corsican',
            'hr-Croatian - hrvatski',
            'cs-Czech - čeština',
            'da-Danish - dansk',
            'nl-Dutch - Nederlands',
            'en-AU-English (Australia)',
            'en-CA-English (Canada)',
            'en-IN-English (India)',
            'en-NZ-English (New Zealand)',
            'en-ZA-English (South Africa)',
            'en-GB-English (United Kingdom)',
            'en-US-English (United States)',
            'eo-Esperanto - esperanto',
            'et-Estonian - eesti',
            'fo-Faroese - føroyskt',
            'fil-Filipino',
            'fi-Finnish - suomi',
            'fr-French - français',
            'fr-CA-French (Canada) - français (Canada)',
            'fr-FR-French (France) - français (France)',
            'fr-CH-French (Switzerland) - français (Suisse)',
            'gl-Galician - galego',
            'ka-Georgian - ქართული',
            'de-German - Deutsch',
            'de-AT-German (Austria) - Deutsch (Österreich)',
            'de-DE-German (Germany) - Deutsch (Deutschland)',
            'de-LI-German (Liechtenstein) - Deutsch (Liechtenstein)
            ',
            'de-CH-German (Switzerland) - Deutsch (Schweiz)',
            'el-Greek - Ελληνικά',
            'gn-Guarani',
            'gu-Gujarati - ગુજરાતી',
            'ha-Hausa',
            'haw-Hawaiian - ʻŌlelo Hawaiʻi',
            'he-Hebrew - עברית',
            'hi-Hindi - हिन्दी',
            'hu-Hungarian - magyar',
            'is-Icelandic - íslenska',
            'id-Indonesian - Indonesia',
            'ia-Interlingua',
            'ga-Irish - Gaeilge',
            'it-Italian - italiano',
            'it-IT-Italian (Italy) - italiano (Italia)',
            'it-CH-Italian (Switzerland) - italiano (Svizzera)',
            'ja-Japanese - 日本語',
            'kn-Kannada - ಕನ್ನಡ',
            'kk-Kazakh - қазақ тілі',
            'km-Khmer - ខ្មែរ',
            'ko-Korean - 한국어',
            'ku-Kurdish - Kurdî',
            'ky-Kyrgyz - кыргызча',
            'lo-Lao - ລາວ',
            'la-Latin',
            'lv-Latvian - latviešu',
            'ln-Lingala - lingála',
            'lt-Lithuanian - lietuvių',
            'mk-Macedonian - македонски',
            'ms-Malay - Bahasa Melayu',
            'ml-Malayalam - മലയാളം',
            'mt-Maltese - Malti',
            'mr-Marathi - मराठी',
            'mn-Mongolian - монгол',
            'ne-Nepali - नेपाली',
            'no-Norwegian - norsk',
            'nb-Norwegian Bokmål - norsk bokmål',
            'nn-Norwegian Nynorsk - nynorsk',
            'oc-Occitan',
            'or-Oriya - ଓଡ଼ିଆ',
            'om-Oromo - Oromoo',
            'ps-Pashto - پښتو',
            'fa-Persian - فارسی',
            'pl-Polish - polski',
            'pt-Portuguese - português',
            'pt-BR-Portuguese (Brazil) - português (Brasil)',
            'pt-PT-Portuguese (Portugal) - português (Portugal)',
            'pa-Punjabi - ਪੰਜਾਬੀ',
            'qu-Quechua',
            'ro-Romanian - română',
            'mo-Romanian (Moldova) - română (Moldova)',
            'rm-Romansh - rumantsch',
            'ru-Russian - русский',
            'gd-Scottish Gaelic',
            'sr-Serbian - српски',
            'sh-Serbo-Croatian - Srpskohrvatski',
            'sn-Shona - chiShona',
            'sd-Sindhi',
            'si-Sinhala - සිංහල',
            'sk-Slovak - slovenčina',
            'sl-Slovenian - slovenščina',
            'so-Somali - Soomaali',
            'st-Southern Sotho',
            'es-Spanish - español',
            'es-AR-Spanish (Argentina) - español (Argentina)',
            'es-419-Spanish (Latin America) - español (Latinoamérica)
            ',
            'es-MX-Spanish (Mexico) - español (México)',
            'es-ES-Spanish (Spain) - español (España)',
            'es-US-Spanish (United States) - español (Estados Unidos)
            ',
            'su-Sundanese',
            'sw-Swahili - Kiswahili',
            'sv-Swedish - svenska',
            'tg-Tajik - тоҷикӣ',
            'ta-Tamil - தமிழ்',
            'tt-Tatar',
            'te-Telugu - తెలుగు',
            'th-Thai - ไทย',
            'ti-Tigrinya - ትግርኛ',
            'to-Tongan - lea fakatonga',
            'tr-Turkish - Türkçe',
            'tk-Turkmen',
            'tw-Twi',
            'uk-Ukrainian - українська',
            'ur-Urdu - اردو',
            'ug-Uyghur',
            'uz-Uzbek - o‘zbek',
            'vi-Vietnamese - Tiếng Việt',
            'wa-Walloon - wa',
            'cy-Welsh - Cymraeg',
            'fy-Western Frisian',
            'xh-Xhosa',
            'yi-Yiddish',
            'yo-Yoruba - Èdè Yorùbá',
            'zu-Zulu - isiZulu',
        );

        foreach ($locales as $locale) {
            $locale_region = explode('-',$locale);
            if ($country_code == $locale_region[0]) {
                return $locale_region[0];
            }
        }

        return "en";
    }


    public static function pagination_limit()
    {
        $pagination_limit = BusinessSetting::where('key', 'pagination_limit')->first();
        if ($pagination_limit != null) {
            return $pagination_limit->value;
        } else {
            return 25;
        }
    }

    public static function language_load()
    {
        if (\session()->has('language_settings')) {
            $language = \session('language_settings');
        } else {
            $language = BusinessSetting::where('key', 'system_language')->first();
            \session()->put('language_settings', $language);
        }
        return $language;
    }

    public static function vendor_language_load()
    {
        if (\session()->has('vendor_language_settings')) {
            $language = \session('vendor_language_settings');
        } else {
            $language = BusinessSetting::where('key', 'system_language')->first();
            \session()->put('vendor_language_settings', $language);
        }
        return $language;
    }

    public static function landing_language_load()
    {
        if (\session()->has('landing_language_settings')) {
            $language = \session('landing_language_settings');
        } else {
            $language = BusinessSetting::where('key', 'system_language')->first();
            \session()->put('landing_language_settings', $language);
        }
        return $language;
    }


    public static function product_tax($price , $tax, $is_include=false){
        $price_tax = ($price * $tax) / (100 + ($is_include?$tax:0)) ;
        return $price_tax;
    }

    public static function apple_client_secret(){
        // Set up the necessary variables
        $keyId = 'U7KA7F82UM';
        $teamId = '7WSYLQ8Y87';
        $clientId = 'com.sixamtech.sixamMartApp';
        $privateKey = file_get_contents('AuthKey_U7KA7F82UM.p8'); // Should be a string containing the contents of the private key file.

        // Create the JWT header
        $header = [
            'alg' => 'ES256',
            'kid' => $keyId,
        ];

        // Create the JWT payload
        $payload = [
            'iss' => $teamId,
            'iat' => time(),
            'exp' => time() + 86400 * 180, // 180 days in seconds
            'aud' => 'https://appleid.apple.com',
            'sub' => $clientId,
        ];

        // Encode the JWT header and payload
        $base64Header = base64_encode(json_encode($header));
        $base64Payload = base64_encode(json_encode($payload));

        // Create the signature using the private key and the SHA-256 algorithm
        $dataToSign = $base64Header . '.' . $base64Payload;
        $signature = '';
        openssl_sign($dataToSign, $signature, $privateKey, 'sha256');

        // Encode the signature
        $base64Signature = base64_encode($signature);

        // Create the Apple Client Secret key
        $clientSecret = $base64Header . '.' . $base64Payload . '.' . $base64Signature;

        // Output the key
        return $clientSecret;
    }

    public static function error_formater($key, $mesage, $errors = [])
    {
        $errors[] = ['code' => $key, 'message' => $mesage];

        return $errors;
    }

    public static function Export_generator($datas) {
        foreach ($datas as $data) {
            yield $data;
        }
        return true;
    }

    public static function export_addons($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'Id'=>$item->id,
                'Name'=>$item->name,
                'Price'=>$item->price,
                'StoreId'=>$item->store_id,
                'Status'=>$item->status == 1 ? 'active' : 'inactive'
            ];
        }
        return $data;
    }
    public static function export_categories($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'Id'=>$item->id,
                'Name'=>$item->name,
                'Image'=>$item->image,
                'ParentId'=>$item->parent_id,
                'Position'=>$item->position,
                'Priority'=>$item->priority,
                'Status'=>$item->status == 1 ? 'active' : 'inactive',
            ];
        }
        return $data;
    }

    public static function get_mail_status($name)
    {
        $status = BusinessSetting::where('key', $name)->first()?->value ?? 0;
        return $status;
    }

    public static function text_variable_data_format($value,$user_name=null,$store_name=null,$delivery_man_name=null,$transaction_id=null,$order_id=null,$add_id= null)
    {
        $data = $value;
        if ($value) {
            if($user_name){
                $data =  str_replace("{userName}", $user_name, $data);
            }

            if($store_name){
                $data =  str_replace("{storeName}", $store_name, $data);
                $data =  str_replace("{providerName}", $store_name, $data);
            }

            if($delivery_man_name){
                $data =  str_replace("{deliveryManName}", $delivery_man_name, $data);
            }

            if($transaction_id){
                $data =  str_replace("{transactionId}", $transaction_id, $data);
            }

            if($order_id){
                $data =  str_replace("{orderId}", $order_id, $data);
                $data =  str_replace("{tripId}", $order_id, $data);
            }
            if($add_id){
                $data =  str_replace("{advertisementId}", $add_id, $data);
            }
        }

        return $data;
    }

    public static function get_login_url($type){
        $data=DataSetting::whereIn('key',['store_employee_login_url','store_login_url','admin_employee_login_url','admin_login_url','delegate_login_url'
        ])->pluck('key','value')->toArray();

        return array_search($type,$data);
    }

    public static function react_activation_check($react_domain, $react_license_code){
        $scheme = str_contains($react_domain, 'localhost')?'http://':'https://';
        $url = empty(parse_url($react_domain)['scheme']) ? $scheme . ltrim($react_domain, '/') : $react_domain;
        $response = Http::post('https://www.linkedin.com/in/aziz-baffoun-86788b267/api/v1/customer/license-check', [
            'domain_name' => str_ireplace('www.', '', parse_url($url, PHP_URL_HOST)),
            'license_code' => $react_license_code
        ]);
        return ($response->successful() && isset($response->json('content')['is_active']) && $response->json('content')['is_active']);
    }

    public static function activation_submit($purchase_key)
    {
        $post = [
            'purchase_key' => $purchase_key
        ];
        $live = 'https://www.linkedin.com/in/aziz-baffoun-86788b267';
        $ch = curl_init($live . '/api/v1/software-check');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
        $response = curl_exec($ch);

        curl_close($ch);
        $response_body = json_decode($response, true);

        try {
            if ($response_body['is_valid'] && $response_body['result']['item']['id'] == env('REACT_APP_KEY')) {
                $previous_active = json_decode(BusinessSetting::where('key', 'app_activation')->first()->value ?? '[]');
                $found = 0;
                foreach ($previous_active as $key => $item) {
                    if ($item->software_id == env('REACT_APP_KEY')) {
                        $found = 1;
                    }
                }
                if (!$found) {
                    $previous_active[] = [
                        'software_id' => env('REACT_APP_KEY'),
                        'is_active' => 1
                    ];
                    Helpers::businessUpdateOrInsert(['key' => 'app_activation'], [
                        'value' => json_encode($previous_active)
                    ]);
                }
                return true;
            }

        } catch (\Exception $exception) {
            info($exception->getMessage());

            $previous_active[] = [
                'software_id' => env('REACT_APP_KEY'),
                'is_active' => 1
            ];
            Helpers::businessUpdateOrInsert(['key' => 'app_activation'], [
                'value' => json_encode($previous_active)
            ]);

            return true;
        }
        return false;
    }

    public static function react_domain_status_check(){
        $data = self::get_business_settings('react_setup');
        if($data && isset($data['react_domain']) && isset($data['react_license_code'])){
            if(isset($data['react_platform']) && $data['react_platform'] == 'codecanyon'){
                $data['status'] = (int)self::activation_submit($data['react_license_code']);
            }elseif(!self::react_activation_check($data['react_domain'], $data['react_license_code'])){
                $data['status']=0;
            }elseif($data['status'] != 1){
                $data['status']=1;
            }
            Helpers::businessUpdateOrInsert(['key' => 'react_setup'], [
                'value' => json_encode($data)
            ]);
        }
    }

    public static function export_order_transaction_report($collection){
        $data = [];
        foreach($collection as $key=>$item){
            $data[] = [
                'SL'=>$key+1,
                translate('messages.id') => $item['id'],
                translate('messages.vendor_id') => $item['vendor_id'],
                translate('messages.delivery_man_id') => $item['delivery_man_id'],
                translate('messages.order_id') => $item['order_id'],
                translate('messages.order_amount') => $item['order_amount'],
                translate('messages.store_amount') => $item['store_amount']-$item['tax'],
                translate('messages.admin_commission') => $item['admin_commission'],
                translate('messages.received_by') => $item['received_by'],
                translate('messages.status') => $item['status'],
                translate('messages.created_at') => $item['created_at'],
                translate('messages.updated_at') => $item['updated_at'],
                translate('messages.delivery_charge') => $item['delivery_charge'],
                translate('messages.original_delivery_charge') => $item['original_delivery_charge'],
                translate('messages.tax') => $item['tax'],
                translate('messages.zone_id') => $item['zone_id'],
                translate('messages.module_id') => $item['module_id'],
                translate('messages.parcel_catgory_id') => $item['parcel_catgory_id'],
                translate('messages.dm_tips') => $item['dm_tips'],
                translate('messages.delivery_fee_comission') => $item['delivery_fee_comission'],
                translate('messages.admin_expense') => $item['admin_expense'],
                translate('messages.store_expense') => $item['store_expense'],
                translate('messages.discount_amount_by_store') => $item['discount_amount_by_store'],
            ];
        }
        return $data;
    }

    public static function get_zones_name($zones){
        if(is_array($zones)){
            $data = Zone::whereIn('id',$zones)->pluck('name')->toArray();
        }else{
            $data = Zone::where('id',$zones)->pluck('name')->toArray();
        }
        $data = implode(', ', $data);
        return $data;
    }

    public static function get_stores_name($stores){
        if(is_array($stores)){
            $data = Store::whereIn('id',$stores)->pluck('name')->toArray();
        }else{
            $data = Store::where('id',$stores)->pluck('name')->toArray();
        }
        $data = implode(', ', $data);
        return $data;
    }

    public static function get_category_name($id){
        $id=Json_decode($id,true);
        $id=data_get($id,'0.id','NA');
        return Category::where('id',$id)->first()?->name;
    }
    public static function get_sub_category_name($id){
        $id=Json_decode($id,true);
        $id=data_get($id,'1.id','NA');
        return Category::where('id',$id)->first()?->name;
    }
    public static function get_attributes($choice_options){
        try{
            $data=[];
            foreach((array)json_decode($choice_options) as $key => $choice){
                $data[$choice->title] =$choice->options;
            }
            return str_ireplace(['\'', '"', '{','}', '[',']', ';', '<', '>', '?'], ' ',json_encode($data));
        } catch (\Exception $ex) {
            info(["line___{$ex->getLine()}",$ex->getMessage()]);
            return 0;
        }
    }

    public static function get_module_name($id){
        return Module::where('id',$id)->first()?->module_name;
    }

    public static function get_food_variations($variations){
        try{
            $data=[];
            $data2=[];
            foreach((array)json_decode($variations,true) as $key => $choice){
                foreach($choice['values'] as $k => $v){
                    $data2[$k] =  $v['label'];
                    // if(!next($choice['values'] )) {
                    //     $data2[$k] =  $v['label'].";";
                    // }
                }
                $data[$choice['name']] = $data2;
            }
            return str_ireplace(['\'', '"', '{','}', '[',']', '<', '>', '?'], ' ',json_encode($data));
        } catch (\Exception $ex) {
            info(["line___{$ex->getLine()}",$ex->getMessage()]);
            return 0;
        }

    }

    /**
     * Enrich preset choices with Arabic and English translations from food_variations
     * 
     * aziz: Looks up choice IDs in food_variations to add name_ar and name_en fields 🔥
     * 
     * @param array $choiceGroups Preset choice_groups from preset_data
     * @param array $foodVariations Item's food_variations (already transformed)
     * @return array Enriched choice_groups with translations
     */
    public static function enrichPresetChoicesWithTranslations($choiceGroups, $foodVariations)
    {
        if (empty($choiceGroups) || empty($foodVariations)) {
            return $choiceGroups;
        }
        
        // Build a lookup map: choice_id => {label, label_ar, label_en}
        $choiceLookup = [];
        foreach ($foodVariations as $variation) {
            if (!empty($variation['values']) && is_array($variation['values'])) {
                foreach ($variation['values'] as $value) {
                    $choiceId = $value['id'] ?? null;
                    if ($choiceId) {
                        $choiceLookup[$choiceId] = [
                            'label' => $value['label'] ?? '',
                            'label_ar' => $value['label_ar'] ?? '',
                            'label_en' => $value['label_en'] ?? $value['label'] ?? '',
                        ];
                    }
                }
            }
        }
        
        // Enrich choices in choice_groups
        foreach ($choiceGroups as &$choiceGroup) {
            if (!empty($choiceGroup['choices']) && is_array($choiceGroup['choices'])) {
                foreach ($choiceGroup['choices'] as &$choice) {
                    $choiceId = $choice['id'] ?? null;
                    if ($choiceId && isset($choiceLookup[$choiceId])) {
                        // Add translations if not already present
                        if (!isset($choice['name_ar'])) {
                            $choice['name_ar'] = $choiceLookup[$choiceId]['label_ar'] ?: $choice['name'] ?? '';
                        }
                        if (!isset($choice['name_en'])) {
                            $choice['name_en'] = $choiceLookup[$choiceId]['label_en'] ?: $choice['name'] ?? '';
                        }
                        // Keep original name if no translation found
                        if (empty($choice['name'])) {
                            $choice['name'] = $choiceLookup[$choiceId]['label'] ?: '';
                        }
                    } else {
                        // If choice not found in lookup, ensure name_ar and name_en exist
                        if (!isset($choice['name_ar'])) {
                            $choice['name_ar'] = $choice['name'] ?? '';
                        }
                        if (!isset($choice['name_en'])) {
                            $choice['name_en'] = $choice['name'] ?? '';
                        }
                    }
                }
            }
        }
        
        return $choiceGroups;
    }

    /**
     * Transform food_variations from database format to Flutter's expected format
     * 
     * aziz: Converts nested structure (values → options) to flat structure (values)
     * and renames fields: options → values, name → label, price → optionPrice 🔥
     * 
     * @param array $foodVariations Raw food_variations from database
     * @param string $locale 'en' or 'ar'
     * @return array Transformed food_variations for Flutter
     */
    public static function transform_food_variations_for_flutter($foodVariations, $locale = 'en')
    {
        // aziz: Handle both array and object formats - convert object to array if needed 💀
        if (empty($foodVariations)) {
            return [];
        }
        
        // If it's an object (not array), try to extract variations from it
        if (is_object($foodVariations)) {
            $foodVariations = json_decode(json_encode($foodVariations), true);
        }
        
        // aziz: CRITICAL FIX - Handle preset metadata format! 🔥
        // Database stores: {"89033133": {"ar": {"variations": [{"choice_groups": [...]}]}}}
        // Need to extract choice_groups and transform them
        if (is_array($foodVariations) && !empty($foodVariations)) {
            // Check if it's preset metadata format (object with numeric keys)
            $firstKey = array_key_first($foodVariations);
            if (is_numeric($firstKey) && isset($foodVariations[$firstKey]['ar']['variations'])) {
                // Extract choice_groups from preset metadata format
                $choiceGroups = [];
                $arData = $foodVariations[$firstKey]['ar'] ?? [];
                $enData = $foodVariations[$firstKey]['en'] ?? [];
                
                // Get choice_groups from Arabic version (primary)
                $arVariations = $arData['variations'] ?? [];
                $enVariations = $enData['variations'] ?? [];
                
                // aziz: Use a map to deduplicate choice_groups by ID - prevent duplicates when multiple variations share same choice_group! 🔥
                $choiceGroupsMap = []; // Key: choice_group ID, Value: merged choice_group data
                
                foreach ($arVariations as $arVar) {
                    $arChoiceGroups = $arVar['choice_groups'] ?? [];
                    
                    // Find matching English variation
                    $enVar = null;
                    foreach ($enVariations as $ev) {
                        if (($ev['id'] ?? null) == ($arVar['id'] ?? null)) {
                            $enVar = $ev;
                            break;
                        }
                    }
                    $enChoiceGroups = $enVar['choice_groups'] ?? [];
                    
                    // aziz: FIX - Handle variations without choice_groups 🔥
                    // If variation has no choice_groups, create a variation entry from the variation itself
                    if (empty($arChoiceGroups) && empty($enChoiceGroups)) {
                        // Variation exists but has no choice_groups - create a simple variation entry
                        $variationId = $arVar['id'] ?? ($enVar ? ($enVar['id'] ?? null) : null);
                        $variationNameAr = $arVar['name'] ?? '';
                        $variationNameEn = $enVar ? ($enVar['name'] ?? '') : '';
                        
                        if ($variationId) {
                            $choiceGroupsMap['variation_' . $variationId] = [
                                'id' => (string)$variationId,
                                'name' => $variationNameEn ?: $variationNameAr,
                                'name_ar' => $variationNameAr ?: $variationNameEn,
                                'name_en' => $variationNameEn ?: $variationNameAr,
                                'type' => 'single',
                                'min' => 1,
                                'max' => 1,
                                'required' => false,
                                'choices' => []
                            ];
                        }
                        continue; // Skip to next variation
                    }
                    
                    // Merge Arabic and English choice groups
                    foreach ($arChoiceGroups as $index => $arCg) {
                        $choiceGroupId = $arCg['id'] ?? null;
                        
                        // aziz: Skip if we already processed this choice_group ID (deduplicate) 💀
                        if ($choiceGroupId !== null && isset($choiceGroupsMap[$choiceGroupId])) {
                            continue; // Already processed this choice_group, skip duplicate
                        }
                        
                        $enCg = $enChoiceGroups[$index] ?? [];
                        
                        // Merge choices by ID (more reliable than index)
                        $mergedChoices = [];
                        $arChoices = $arCg['choices'] ?? [];
                        $enChoices = $enCg['choices'] ?? [];
                        
                        // Create lookup map for English choices by ID
                        $enChoicesMap = [];
                        foreach ($enChoices as $ec) {
                            $enChoicesMap[$ec['id'] ?? ''] = $ec;
                        }
                        
                        // Merge Arabic choices with English names
                        foreach ($arChoices as $arChoice) {
                            $choiceId = $arChoice['id'] ?? '';
                            $enChoice = $enChoicesMap[$choiceId] ?? [];
                            
                            $mergedChoices[] = [
                                'id' => (string)$choiceId,
                                'name' => $enChoice['name'] ?? '',  // English
                                'name_ar' => $arChoice['name'] ?? '',  // Arabic
                                'price' => (float)($arChoice['price'] ?? 0),
                                'calories' => (int)($arChoice['calories'] ?? 0),
                                'available' => isset($arChoice['available']) ? (int)$arChoice['available'] : 1,
                            ];
                        }
                        
                        $mergedChoiceGroup = [
                            'id' => $choiceGroupId,
                            'name' => $enCg['name'] ?? '',  // English name
                            'name_ar' => $arCg['name'] ?? '',  // Arabic name
                            'type' => ($arCg['type'] ?? '') === 'RADIO_BUTTON' ? 'single' : 'multi',
                            'min' => (int)($arCg['min_option'] ?? 0),
                            'max' => (int)($arCg['max_option'] ?? 1),
                            'choices' => $mergedChoices
                        ];
                        
                        // aziz: Store in map by ID to deduplicate - if same ID appears again, skip it 🔥
                        if ($choiceGroupId !== null) {
                            $choiceGroupsMap[$choiceGroupId] = $mergedChoiceGroup;
                        } else {
                            // aziz: If no ID, use a unique key to prevent duplicates even without ID 💀
                            // This handles edge cases where choice_groups have no ID but are still duplicates
                            $uniqueKey = md5(json_encode($mergedChoiceGroup, JSON_UNESCAPED_UNICODE));
                            $choiceGroupsMap[$uniqueKey] = $mergedChoiceGroup;
                        }
                    }
                }
                
                // aziz: Convert map back to array - this ensures no duplicates! 🔥
                $choiceGroups = array_values($choiceGroupsMap);
                
                // Replace with extracted choice_groups (now in standard format)
                $foodVariations = $choiceGroups;
            }
        }
        
        if (!is_array($foodVariations)) {
            return [];
        }

        $transformed = [];

        foreach ($foodVariations as $variation) {
            if (!is_array($variation)) {
                continue;
            }

            // Start with base variation structure
            // aziz: Set name based on locale - if Arabic, use name_ar, else use name 🔥
            $variationNameAr = $variation['name_ar'] ?? '';
            $variationNameEn = $variation['name'] ?? '';
            $transformedVariation = [
                'id' => $variation['id'] ?? null, // aziz: CRITICAL - Include ID for preset matching! 🔥
                'name' => $locale === 'ar' ? ($variationNameAr ?: $variationNameEn) : ($variationNameEn ?: $variationNameAr),
                'name_ar' => $variationNameAr ?: $variationNameEn,
                'name_en' => $variationNameEn ?: $variationNameAr,
                'type' => $variation['type'] ?? 'single',
                'min' => isset($variation['min']) ? (int)$variation['min'] : 0,
                'max' => isset($variation['max']) ? (int)$variation['max'] : 1,
                'required' => ($variation['required'] ?? 'off') === 'on' || ($variation['required'] ?? false) === true,
                'values' => []
            ];

            // aziz: Handle choice_groups format (from preset metadata extraction) 🔥
            if (isset($variation['choices']) && is_array($variation['choices'])) {
                // This is a choice_group with choices array - flatten directly to values
                foreach ($variation['choices'] as $choice) {
                    // aziz: Set label based on locale - if Arabic, use name_ar, else use name 🔥
                    $choiceNameAr = $choice['name_ar'] ?? '';
                    $choiceNameEn = $choice['name'] ?? '';
                    $transformedVariation['values'][] = [
                        'label' => $locale === 'ar' ? ($choiceNameAr ?: $choiceNameEn) : ($choiceNameEn ?: $choiceNameAr),
                        'label_ar' => $choiceNameAr ?: $choiceNameEn,
                        'label_en' => $choiceNameEn ?: $choiceNameAr,
                        'optionPrice' => isset($choice['price']) ? (float)$choice['price'] : 0.0,
                        'id' => isset($choice['id']) ? (string)$choice['id'] : null,
                        'calories' => isset($choice['calories']) ? (int)$choice['calories'] : 0,
                        'available' => isset($choice['available']) ? (int)$choice['available'] : 1,
                        'isSelected' => false
                    ];
                }
            }
            // Handle nested structure: values → options
            elseif (isset($variation['values']) && is_array($variation['values'])) {
                foreach ($variation['values'] as $valueGroup) {
                    // If valueGroup has nested 'options', flatten them
                    if (isset($valueGroup['options']) && is_array($valueGroup['options'])) {
                        foreach ($valueGroup['options'] as $option) {
                            // aziz: Set label based on locale - if Arabic, use name_ar, else use name 🔥
                            $optionNameAr = $option['name_ar'] ?? $option['label_ar'] ?? '';
                            $optionNameEn = $option['name'] ?? $option['label'] ?? '';
                            $transformedVariation['values'][] = [
                                'label' => $locale === 'ar' ? ($optionNameAr ?: $optionNameEn) : ($optionNameEn ?: $optionNameAr),
                                'label_ar' => $optionNameAr ?: $optionNameEn,
                                'label_en' => $optionNameEn ?: $optionNameAr,
                                'optionPrice' => isset($option['price']) ? (float)$option['price'] : (isset($option['optionPrice']) ? (float)$option['optionPrice'] : 0.0),
                                'id' => $option['id'] ?? null,
                                'calories' => isset($option['calories']) ? (int)$option['calories'] : 0,
                                'available' => isset($option['available']) ? (int)$option['available'] : 1,
                                'isSelected' => false
                            ];
                        }
                    } else {
                        // Already flat structure - just transform field names
                        // aziz: Set label based on locale - if Arabic, use name_ar, else use name 🔥
                        $valueNameAr = $valueGroup['name_ar'] ?? $valueGroup['label_ar'] ?? '';
                        $valueNameEn = $valueGroup['name'] ?? $valueGroup['label'] ?? '';
                        $transformedVariation['values'][] = [
                            'label' => $locale === 'ar' ? ($valueNameAr ?: $valueNameEn) : ($valueNameEn ?: $valueNameAr),
                            'label_ar' => $valueNameAr ?: $valueNameEn,
                            'label_en' => $valueNameEn ?: $valueNameAr,
                            'optionPrice' => isset($valueGroup['price']) ? (float)$valueGroup['price'] : (isset($valueGroup['optionPrice']) ? (float)$valueGroup['optionPrice'] : 0.0),
                            'id' => $valueGroup['id'] ?? null,
                            'calories' => isset($valueGroup['calories']) ? (int)$valueGroup['calories'] : 0,
                            'available' => isset($valueGroup['available']) ? (int)$valueGroup['available'] : 1,
                            'isSelected' => false
                        ];
                    }
                }
            } 
            // Handle flat structure: direct 'options' array (backward compatibility)
            elseif (isset($variation['options']) && is_array($variation['options'])) {
                foreach ($variation['options'] as $option) {
                    // aziz: Set label based on locale - if Arabic, use name_ar, else use name 🔥
                    $optionNameAr = $option['name_ar'] ?? $option['label_ar'] ?? '';
                    $optionNameEn = $option['name'] ?? $option['label'] ?? '';
                    $transformedVariation['values'][] = [
                        'label' => $locale === 'ar' ? ($optionNameAr ?: $optionNameEn) : ($optionNameEn ?: $optionNameAr),
                        'label_ar' => $optionNameAr ?: $optionNameEn,
                        'label_en' => $optionNameEn ?: $optionNameAr,
                        'optionPrice' => isset($option['price']) ? (float)$option['price'] : (isset($option['optionPrice']) ? (float)$option['optionPrice'] : 0.0),
                        'id' => $option['id'] ?? null,
                        'calories' => isset($option['calories']) ? (int)$option['calories'] : 0,
                        'available' => isset($option['available']) ? (int)$option['available'] : 1,
                        'isSelected' => false
                    ];
                }
            }

            // aziz: FIX - Add variation even if it has no values (simple variations without choices) 🔥
            // Variations can exist without choices - they're still valid variations
            $transformed[] = $transformedVariation;
        }

        return $transformed;
    }

    public static function get_customer_name($id){
        $user = User::where('id',$id)->first();

        return $user->f_name.' '.$user->l_name;
    }
    public static function get_addon_data($id){
        try{
            $data=[];
            $addon= AddOn::whereIn('id',json_decode($id, true))->get(['name','price'])->toArray();
            foreach($addon as $key => $value){
                $data[$key]= $value['name'] .' - ' .\App\CentralLogics\Helpers::format_currency($value['price']);
            }
            return str_ireplace(['\'', '"', '{','}', '[',']', '<', '>', '?'], ' ',json_encode($data, JSON_UNESCAPED_UNICODE));
        } catch (\Exception $ex) {
            info(["line___{$ex->getLine()}",$ex->getMessage()]);
            return 0;
        }
    }



    public static function add_or_update_translations($request, $key_data,$name_field ,$model_name, $data_id,$data_value , $model_class = false){
        try{

            if($model_class === true){
                $model=  $model_name;
            }else{
                $model = 'App\\Models\\'.$model_name;
            }

            $default_lang = str_replace('_', '-', app()->getLocale());
            foreach ($request->lang as $index => $key) {
                if ($default_lang == $key && !($request->{$name_field}[$index])) {
                    if ($key != 'default') {
                        Translation::updateorcreate(
                            [
                                'translationable_type' =>  $model,
                                'translationable_id' => $data_id,
                                'locale' => $key,
                                'key' => $key_data
                            ],
                            ['value' => $data_value]
                        );
                    }
                } else {
                    if ($request->{$name_field}[$index] && $key != 'default') {
                        Translation::updateorcreate(
                            [
                                'translationable_type' => $model,
                                'translationable_id' => $data_id,
                                'locale' => $key,
                                'key' => $key_data
                            ],
                            ['value' => $request->{$name_field}[$index]]
                        );
                    }
                }
            }
            return true;
        } catch(\Exception $e){
            info(["line___{$e->getLine()}",$e->getMessage()]);
            return false;
        }
    }

    public static function offline_payment_formater($user_data)
    {
        $userInputs = [];

        // تأكد من أن payment_info صالح كـ JSON
        $decoded = json_decode($user_data->payment_info, true);

        if (!is_array($decoded)) {
            return [
                'input' => [],
                'data' => [
                    'status' => $user_data->status ?? null,
                    'method_id' => null,
                    'method_name' => null,
                    'customer_note' => $user_data->customer_note ?? null,
                    'admin_note' => $user_data->note ?? null,
                ],
                'method_fields' => [],
            ];
        }

        $method_name = $decoded['method_name'] ?? null;
        $method_id = $decoded['method_id'] ?? null;

        foreach ($decoded as $key => $value) {
            if (!in_array($key, ['method_name', 'method_id'])) {
                $userInputs[] = [
                    'user_input' => $key,
                    'user_data' => $value,
                ];
            }
        }

        return [
            'input' => $userInputs,
            'data' => [
                'status' => $user_data->status ?? null,
                'method_id' => $method_id,
                'method_name' => $method_name,
                'customer_note' => $user_data->customer_note ?? null,
                'admin_note' => $user_data->note ?? null,
            ],
            'method_fields' => json_decode($user_data->method_fields ?? '[]', true),
        ];
    }

    public static function time_date_format($data){
        $time=config('timeformat') ?? 'H:i';
        return  Carbon::parse($data)->locale(app()->getLocale())->translatedFormat('d M Y ' . $time);
    }
    public static function date_format($data){
        return  Carbon::parse($data)->locale(app()->getLocale())->translatedFormat('d M Y');
    }
    public static function time_format($data){
        $time=config('timeformat') ?? 'H:i';
        return  Carbon::parse($data)->locale(app()->getLocale())->translatedFormat($time);
    }

    public static function get_full_url($path,$data,$type,$placeholder = null,$size = null){
        // aziz: CDN prefixing support - check for CDN_URL or AWS_URL from .env 🔥
        // aziz: Priority: CDN_URL > AWS_URL > default base URL 💀
        $cdnUrl = env('CDN_URL') ?: env('AWS_URL');
        
        $place_holders = [
            'default' => asset('public/assets/admin/img/100x100/2.jpg'),
            'business' => asset('public/assets/admin/img/160x160/img2.jpg'),
            'contact_us_image' => asset('public/assets/admin/img/160x160/img2.jpg'),
            'profile' => asset('public/assets/admin/img/160x160/img2.jpg'),
            'product' => asset('public/assets/admin/img/160x160/img2.jpg'),
            'order' => asset('public/assets/admin/img/160x160/img2.jpg'),
            'refund' => asset('public/assets/admin/img/160x160/img2.jpg'),
            'delivery-man' => asset('public/assets/admin/img/160x160/img2.jpg'),
            'admin' => asset('public/assets/admin/img/160x160/img1.jpg'),
            'conversation' => asset('public/assets/admin/img/160x160/img1.jpg'),
            'banner' => asset('public/assets/admin/img/900x400/img1.jpg'),
            'campaign' => asset('public/assets/admin/img/900x400/img1.jpg'),
            'notification' => asset('public/assets/admin/img/900x400/img1.jpg'),
            'category' => asset('public/assets/admin/img/100x100/2.jpg'),
            'store' => asset('public/assets/admin/img/160x160/img1.jpg'),
            'vendor' => asset('public/assets/admin/img/160x160/img1.jpg'),
            'brand' => asset('public/assets/admin/img/100x100/2.jpg'),
            'upload_image' => asset('public/assets/admin/img/upload-img.png'),
            'store/cover' => asset('public/assets/admin/img/100x100/2.jpg'),
            'upload_image_4' => asset('/public/assets/admin/img/upload-4.png'),
            'promotional_banner' => asset('public/assets/admin/img/100x100/2.jpg'),
            'admin_feature' => asset('public/assets/admin/img/100x100/2.jpg'),
            'aspect_1' => asset('/public/assets/admin/img/aspect-1.png'),
            'special_criteria' => asset('public/assets/admin/img/100x100/2.jpg'),
            'download_user_app_image' => asset('public/assets/admin/img/100x100/2.jpg'),
            'reviewer_image' => asset('public/assets/admin/img/100x100/2.jpg'),
            'fixed_header_image' => asset('/public/assets/admin/img/aspect-1.png'),
            'header_icon' => asset('/public/assets/admin/img/aspect-1.png'),
            'available_zone_image' => asset('public/assets/admin/img/100x100/2.jpg'),
            'why_choose' => asset('/public/assets/admin/img/aspect-1.png'),
            'header_banner' => asset('/public/assets/admin/img/aspect-1.png'),
            'reviewer_company_image' => asset('public/assets/admin/img/100x100/2.jpg'),
            'module' => asset('public/assets/admin/img/100x100/2.jpg'),
            'parcel_category' => asset('/public/assets/admin/img/400x400/img2.jpg'),
            'favicon' => asset('/public/assets/admin/img/favicon.png'),
            'seller' => asset('public/assets/back-end/img/160x160/img1.jpg'),
            'upload_placeholder' => asset('/public/assets/admin/img/upload-placeholder.png'),
            'payment_modules/gateway_image' => asset('/public/assets/admin/img/payment/placeholder.png'),
            'email_template' => asset('/public/assets/admin/img/blank1.png'),
            'offers-banners' => asset('public/assets/admin/img/900x400/img1.jpg'), // aziz: Added for offer banners 🔥
        ];

        // aziz: Handle size parameter for optimized images (thumbnail, medium, original) 🔥
        $filename = $data;
        if (in_array($size, ['thumbnail', 'medium', 'original']) && $data) {
            // aziz: Extract base filename (remove extension) and construct variant filename 💀
            $pathInfo = pathinfo($data);
            $baseFilename = $pathInfo['filename'];
            
            // aziz: Map size to filename suffix 🚀
            $sizeMap = [
                'thumbnail' => '-thumb.webp',
                'medium' => '-medium.webp',
                'original' => '-original.webp'
            ];
            $variantFilename = $baseFilename . $sizeMap[$size];
            
            // aziz: Check if variant exists in storage, fallback to original if not 🔥
            try {
                if ($type == 's3' && Storage::disk('s3')->exists($path . '/' . $variantFilename)) {
                    return Storage::disk('s3')->url($path . '/' . $variantFilename);
                }
                if ($type == 'public' && Storage::disk('public')->exists($path . '/' . $variantFilename)) {
                    // aziz: CDN prefixing - use CDN_URL/AWS_URL if configured, otherwise use default base URL 🔥
                    // aziz: Priority: CDN_URL > AWS_URL > shellafood.com (for API) > config/app.url 💀
                    $baseUrl = $cdnUrl ?: (request()->is('api/*') 
                        ? 'https://shellafood.com' 
                        : (config('app.url') ?: request()->getSchemeAndHttpHost()));
                    return rtrim($baseUrl, '/') . '/storage/' . $path . '/' . $variantFilename;
                }
            } catch (\Exception $e) {
                // aziz: Fallback to original if variant check fails 🚀
            }
            // aziz: Variant doesn't exist, continue with original filename 🔥
        }

        try {
            if ($data && $type == 's3' && Storage::disk('s3')->exists($path .'/'. $filename)) {
                return Storage::disk('s3')->url($path .'/'. $filename);
//                $awsUrl = config('filesystems.disks.s3.url');
//                $awsBucket = config('filesystems.disks.s3.bucket');
//                return rtrim($awsUrl, '/') . '/' . ltrim($awsBucket . '/' . $path . '/' . $data, '/');
            }
        } catch (\Exception $e){
        }

        if ($data && Storage::disk('public')->exists($path .'/'. $filename)) {
            // aziz: CDN prefixing - use CDN_URL/AWS_URL if configured, otherwise use default base URL 🔥
            // aziz: Priority: CDN_URL > AWS_URL > shellafood.com (for API) > config/app.url 💀
            $baseUrl = $cdnUrl ?: (request()->is('api/*') 
                ? 'https://shellafood.com' 
                : (config('app.url') ?: request()->getSchemeAndHttpHost()));
            return rtrim($baseUrl, '/') . '/storage/' . $path . '/' . $filename;
        }

        // Aziz - FIX: For API requests, return placeholder instead of null when file doesn't exist
        // This ensures categories with def.png show the placeholder image instead of null
        // aziz: Also ensure placeholder URLs use https://shellafood.com for CDN compatibility 🔥
        if (request()->is('api/*')) {
            // Return placeholder for API requests when file doesn't exist
            $placeholderUrl = null;
            if(isset($placeholder) && array_key_exists($placeholder, $place_holders)){
                $placeholderUrl = $place_holders[$placeholder];
            }elseif(array_key_exists($path, $place_holders)){
                $placeholderUrl = $place_holders[$path];
            }else{
                $placeholderUrl = $place_holders['default'];
            }
            // aziz: CDN prefixing for placeholders - use CDN_URL/AWS_URL if configured 🔥
            // aziz: Priority: CDN_URL > AWS_URL > shellafood.com (for API) 💀
            $placeholderBaseUrl = $cdnUrl ?: (request()->is('api/*') ? 'https://shellafood.com' : (config('app.url') ?: request()->getSchemeAndHttpHost()));
            
            if ($placeholderUrl && filter_var($placeholderUrl, FILTER_VALIDATE_URL)) {
                // Extract path from existing URL and rebuild with CDN/base domain
                $parsedUrl = parse_url($placeholderUrl);
                $path = $parsedUrl['path'] ?? '/';
                return rtrim($placeholderBaseUrl, '/') . $path;
            } elseif ($placeholderUrl) {
                // Relative URL - convert to absolute with CDN/base domain
                return rtrim($placeholderBaseUrl, '/') . ($placeholderUrl[0] === '/' ? '' : '/') . ltrim($placeholderUrl, '/');
            }
            return $placeholderUrl;
        }

        if(isset($placeholder) && array_key_exists($placeholder, $place_holders)){
            return $place_holders[$placeholder];
        }elseif(array_key_exists($path, $place_holders)){
            return $place_holders[$path];
        }else{
            return $place_holders['default'];
        }

        return 'def.png';
    }

    /**
     * Generate Cloudflare CDN transformation URL
     * 
     * aziz: Creates CDN transformation URLs using Cloudflare's /cdn-cgi/image/ format 🔥
     * Format: https://domain.com/cdn-cgi/image/<OPTIONS>/<SOURCE-IMAGE>
     * 
     * @param string $imageUrl Original image URL (full URL or path)
     * @param array $options Transformation options (width, height, format, quality, etc.)
     * @return string Transformed image URL
     * 
     * Examples:
     * - get_cdn_image_url($url, ['format' => 'webp']) → /cdn-cgi/image/format=webp/...
     * - get_cdn_image_url($url, ['width' => 800, 'format' => 'webp']) → /cdn-cgi/image/width=800,format=webp/...
     */
    public static function get_cdn_image_url(string $imageUrl, array $options = [], ?string $version = null): string
    {
        // aziz: If no options, return original URL (no transformation) 💀
        if (empty($options)) {
            // aziz: Still append version if provided (for cache busting) 🔥
            if ($version !== null) {
                $separator = strpos($imageUrl, '?') !== false ? '&' : '?';
                return $imageUrl . $separator . 'v=' . $version;
            }
            return $imageUrl;
        }

        // aziz: Parse the image URL to extract domain and path 🔥
        $parsedUrl = parse_url($imageUrl);
        
        // aziz: Handle relative URLs (paths only) 💀
        if (!isset($parsedUrl['host'])) {
            $baseUrl = request()->is('api/*') 
                ? 'https://shellafood.com' 
                : (config('app.url') ?: request()->getSchemeAndHttpHost());
            $imagePath = ltrim($imageUrl, '/');
        } else {
            $baseUrl = $parsedUrl['scheme'] . '://' . $parsedUrl['host'];
            $imagePath = $parsedUrl['path'] ?? '';
        }

        // aziz: Build transformation options string (comma-separated) 🔥
        $optionParts = [];
        foreach ($options as $key => $value) {
            if ($value !== null && $value !== '') {
                $optionParts[] = "{$key}={$value}";
            }
        }

        if (empty($optionParts)) {
            // aziz: No valid options, return original (with version if provided) 💀
            if ($version !== null) {
                $separator = strpos($imageUrl, '?') !== false ? '&' : '?';
                return $imageUrl . $separator . 'v=' . $version;
            }
            return $imageUrl;
        }

        $optionsString = implode(',', $optionParts);

        // CDN proxy disabled - return original image URL directly
        $originalUrl = rtrim($baseUrl, '/') . '/' . ltrim($imagePath, '/');
        
        if ($version !== null) {
            $separator = strpos($originalUrl, '?') !== false ? '&' : '?';
            $originalUrl .= $separator . 'v=' . $version;
        }
        
        return $originalUrl;
    }

    /**
     * Get optimized image URL with strict priority-based CDN transformation
     * 
     * Principal Backend Architect: Strict priority tiers to protect 100k/month Cloudflare budget 🔥
     * Priority Tiers:
     * - FORCE TRANSFORM: banner, brand, offer (full quality, no width limit)
     * - SMART TRANSFORM: store_logo, category_icon (200px width, optimized)
     * - CONDITIONAL TRANSFORM: product_main (400px width, only when explicitly requested)
     * - FALLBACK: product_gallery, store_cover, others (raw URLs, no transformation)
     * 
     * @param string $imageUrl Original image URL
     * @param string $imageType Image type: 'banner', 'brand', 'offer', 'store_logo', 'category_icon', 'product_main', 'product_gallery', 'store_cover'
     * @param int|null $categoryId Category ID (optional, for category_icon type)
     * @param array $options Additional transformation options (will be merged with defaults)
     * @param string|null $version Version string (typically timestamp) for cache busting
     * @return string Optimized image URL (transformed if priority tier, original if fallback)
     */
    public static function get_optimized_image_url(string $imageUrl, string $imageType = 'item', ?int $categoryId = null, array $options = [], ?string $version = null): string
    {
        // aziz: Check if transformations are enabled 💀
        if (!env('CLOUDFLARE_TRANSFORMATIONS_ENABLED', false)) {
            return $imageUrl; // Return original if transformations disabled
        }

        // aziz: Skip transformation ONLY for truly external URLs (not our domain) AND only if no explicit options provided 🔥
        // aziz: If explicit width/height options are provided, apply transformation even to external URLs 💀
        $hasExplicitOptions = !empty($options) && (isset($options['width']) || isset($options['height']));
        
        if (filter_var($imageUrl, FILTER_VALIDATE_URL) && (str_starts_with($imageUrl, 'http://') || str_starts_with($imageUrl, 'https://'))) {
            // Check if it's an external domain (not our domain)
            $ourDomain = env('APP_URL', 'https://shellafood.com');
            $parsedUrl = parse_url($imageUrl);
            $ourDomainParsed = parse_url($ourDomain);
            
            // If it's an external domain (not ours) AND no explicit options, skip transformation
            if (isset($parsedUrl['host']) && isset($ourDomainParsed['host']) && 
                $parsedUrl['host'] !== $ourDomainParsed['host'] && 
                !str_ends_with($parsedUrl['host'], '.' . $ourDomainParsed['host']) &&
                !$hasExplicitOptions) {
                // External URL - might already be optimized, skip transformation
                // Still append version for cache busting if provided
                if ($version !== null) {
                    $separator = strpos($imageUrl, '?') !== false ? '&' : '?';
                    return $imageUrl . $separator . 'v=' . $version;
                }
                return $imageUrl;
            }
            // Our domain URL OR external URL with explicit options - continue with transformation
        }

        // aziz: Define priority tiers with transformation settings 🔥
        $forceTransformTypes = ['banner', 'brand', 'offer'];
        $smartTransformTypes = ['store_logo', 'category_icon'];
        $conditionalTransformTypes = ['product_main'];
        $fallbackTypes = ['product_gallery', 'store_cover'];
        
        // aziz: Determine transformation tier and settings 💀
        $shouldTransform = false;
        $transformationOptions = [];
        
        if (in_array($imageType, $forceTransformTypes)) {
            // FORCE TRANSFORM: Highest quality, no width limit
            $shouldTransform = true;
            $transformationOptions = [
                'format' => 'auto',
                'quality' => 85
            ];
        } elseif (in_array($imageType, $smartTransformTypes)) {
            // SMART TRANSFORM: Low bandwidth, 200px width
            $shouldTransform = true;
            $transformationOptions = [
                'width' => 200,
                'format' => 'auto',
                'quality' => 85
            ];
        } elseif (in_array($imageType, $conditionalTransformTypes)) {
            // CONDITIONAL TRANSFORM: Medium size, 400px width (only when explicitly requested)
            $shouldTransform = true;
            $transformationOptions = [
                'width' => 400,
                'format' => 'auto',
                'quality' => 85
            ];
        } elseif ($imageType === 'store_cover') {
            // SPECIAL CASE: Store cover photos (larger size, 800px width)
            $shouldTransform = true;
            $transformationOptions = [
                'width' => 800,
                'format' => 'auto',
                'quality' => 85
            ];
        } elseif (in_array($imageType, $fallbackTypes)) {
            // FALLBACK: Return raw URL, no transformation
            $shouldTransform = false;
        } else {
            // Unknown type: Return raw URL (safe fallback)
            $shouldTransform = false;
        }
        
        // aziz: Return original URL if not in transform tier 💀
        if (!$shouldTransform) {
            return $imageUrl;
        }
        
        // aziz: Merge with custom options (allow override) 🔥
        $transformationOptions = array_merge($transformationOptions, $options);
        
        // aziz: Generate CDN transformation URL with version caching 💀
        return self::get_cdn_image_url($imageUrl, $transformationOptions, $version);
    }

    public static function create_storage($model,$data_id){
        $config=self::get_business_settings('local_storage');
        $value = isset($config)?($config==0?'s3':'public'):'public';
           return DB::table('storages')->updateOrInsert(['data_type' => $model,'data_id' => $data_id], [
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }


    public static function getCalculatedCashBackAmount($amount,$customer_id,$type=null){
        $data=[
            'calculated_amount'=> (float) 0,
            'cashback_amount'=>0,
            'cashback_type'=>'',
            'min_purchase'=>0,
            'max_discount'=>0,
            'id'=>0,
        ];

        try {
            $percent_bonus = CashBack::active()->when($type, function($query){
                $query->rental();
            })
            ->where('cashback_type', 'percentage')
            ->Running()
            ->where('min_purchase', '<=', $amount)
            ->where(function($query) use ($customer_id) {
                $query->whereJsonContains('customer_id', [ (string) $customer_id])->orWhereJsonContains('customer_id', ['all']);
            })
                ->when(is_numeric($customer_id), function($q) use ($customer_id){
                $q->where('same_user_limit', '>', function($query) use ($customer_id) {
                    $query->select(DB::raw('COUNT(*)'))
                            ->from('cash_back_histories')
                            ->where('user_id', $customer_id)
                            ->whereColumn('cash_back_id', 'cash_backs.id');
                    });
                })

            ->orderBy('cashback_amount', 'desc')
            ->first();

            $amount_bonus = CashBack::active()->where('cashback_type','amount')->when($type, function($query){
                $query->rental();
            })
            ->Running()
            ->where(function($query)use($customer_id){
                $query->whereJsonContains('customer_id', [(string)$customer_id])->orWhereJsonContains('customer_id', ['all']);
            })
            ->where('min_purchase','<=',$amount )
            ->when(is_numeric($customer_id), function($q) use ($customer_id){
                $q->where('same_user_limit', '>', function($query) use ($customer_id) {
                    $query->select(DB::raw('COUNT(*)'))
                            ->from('cash_back_histories')
                            ->where('user_id', $customer_id)
                            ->whereColumn('cash_back_id', 'cash_backs.id');
                    });
                })
            ->orderBy('cashback_amount','desc')->first();

            if($percent_bonus && ($amount >=$percent_bonus->min_purchase)){
                $p_bonus = ($amount  * $percent_bonus->cashback_amount)/100;
                $p_bonus = $p_bonus > $percent_bonus->max_discount ? $percent_bonus->max_discount : $p_bonus;
                $p_bonus = round($p_bonus,config('round_up_to_digit'));
            }else{
                $p_bonus = 0;
            }

            if($amount_bonus && ($amount >=$amount_bonus->min_purchase)){
                $a_bonus = $amount_bonus?$amount_bonus->cashback_amount: 0;
                $a_bonus = round($a_bonus,config('round_up_to_digit'));
            }else{
                $a_bonus = 0;
            }

            $cashback_amount = max([$p_bonus,$a_bonus]);

            if($p_bonus ==  $cashback_amount){
                $data=[
                    'calculated_amount'=> (float)$cashback_amount,
                    'cashback_amount'=>$percent_bonus?->cashback_amount ?? 0,
                    'cashback_type'=>$percent_bonus?->cashback_type ?? '',
                    'min_purchase'=>$percent_bonus?->min_purchase ?? 0,
                    'max_discount'=>$percent_bonus?->max_discount ?? 0,
                    'id'=>$percent_bonus?->id,
                ];

            } elseif($a_bonus == $cashback_amount){
                $data=[
                    'calculated_amount'=> (float)$cashback_amount,
                    'cashback_amount'=>$amount_bonus?->cashback_amount ?? 0,
                    'cashback_type'=>$amount_bonus?->cashback_type ?? '',
                    'min_purchase'=>$amount_bonus?->min_purchase ?? 0,
                    'max_discount'=>$amount_bonus?->max_discount ?? 0,
                    'id'=>$amount_bonus?->id,
                ];
            }

            return $data ;
        } catch (\Exception $exception) {
            info([$exception->getFile(),$exception->getLine(),$exception->getMessage()]);
            return $data ;
        }

    }



     public static function getCusromerFirstOrderDiscount($order_count, $user_creation_date,$refby, $price = null){

        $data=[
            'is_valid' => false,
            'discount_amount' => 0,
            'discount_amount_type' => '',
            'validity' => '',
            'calculated_amount' => 0,
        ];
        if($order_count > 0 || !$refby){
            return $data?? [];
        }
    $settings =  array_column(BusinessSetting::whereIn('key',['new_customer_discount_status','new_customer_discount_amount','new_customer_discount_amount_type','new_customer_discount_amount_validity','new_customer_discount_validity_type',])->get()->toArray(), 'value', 'key');

        $validity_value = data_get($settings,'new_customer_discount_amount_validity');
        $validity_unit = data_get($settings,'new_customer_discount_validity_type');

        if($validity_unit == 'day'){
            $validity_end_date = (new DateTime($user_creation_date))->modify("+$validity_value day");

        } elseif($validity_unit == 'month'){
            $validity_end_date = (new DateTime($user_creation_date))->modify("+$validity_value month");

        } elseif($validity_unit == 'year'){
            $validity_end_date = (new DateTime($user_creation_date))->modify("+$validity_value year");
        }
        else{
            $validity_end_date = (new DateTime($user_creation_date))->modify("-1 day");
        }

        $is_valid=false;
        $current_date = new DateTime();
        if($validity_end_date >= $current_date){
        $is_valid=true;
        }



    if($order_count == 0 && $is_valid && data_get($settings,'new_customer_discount_status' ) == 1 && data_get($settings,'new_customer_discount_amount' ) > 0 ){
        $calculated_amount=0;
        if(data_get($settings,'new_customer_discount_amount_type') == 'percentage' && isset($price)){
            $calculated_amount= ($price / 100) * data_get($settings,'new_customer_discount_amount');
        } else{
            $calculated_amount=data_get($settings,'new_customer_discount_amount');
        }

        $data=[
            'is_valid' => $is_valid,
            'discount_amount' => data_get($settings,'new_customer_discount_amount'),
            'discount_amount_type' => data_get($settings,'new_customer_discount_amount_type'),
            'validity' => data_get($settings,'new_customer_discount_amount_validity') .' '. translate(Str::plural((data_get($settings,'new_customer_discount_validity_type') ?? 'day'),data_get($settings,'new_customer_discount_amount_validity'))),
            'calculated_amount' => round($calculated_amount,config('round_up_to_digit')),
        ];
    }

    return $data?? [];
    }


    public static function send_push_notif_for_demo_reset($data, $topic, $type,)
    {
        $postData = [
            'message' => [
                "topic" => $topic,
                "data" => [
                    "title" => (string)$data['title'],
                    "body" => (string)$data['description'],
                    "type" => (string)$type,
                    "image" => (string)$data['image'],
                    "body_loc_key" => (string)$type,
                ]
            ]
        ];

        return self::sendNotificationToHttp($postData);
    }


    public static function subscriptionConditionsCheck($store_id ,$package_id,){
        $store=Store::findOrFail($store_id);
        $package = SubscriptionPackage::withoutGlobalScope('translate')->find($package_id);
        if($store->module_type == 'rental'){
            $total_food= $store->vehicles()->count();
        } else{
            $total_food= $store->items()->withoutGlobalScope(\App\Scopes\StoreScope::class)->count();
        }
        if ($package->max_product != 'unlimited' &&  $total_food >= $package->max_product  ){
            return ['disable_item_count' => $total_food - $package->max_product];
        }
        return null;
    }

    public static function subscription_plan_chosen($store_id ,$package_id, $payment_method  ,$discount = 0,$pending_bill =0,$reference=null ,$type=null){
        $store=Store::find($store_id);
        $package = SubscriptionPackage::withoutGlobalScope('translate')->find($package_id);
        $add_days=0;
        $add_orders=0;

        try {
            $store_subscription=$store->store_sub;
            $store_old_subscription=$store->store_sub_update_application;
            if (isset($store_subscription) && $type == 'renew') {
                $store_subscription->total_package_renewed= $store_subscription->total_package_renewed + 1;

                $day_left=$store_subscription->expiry_date_parsed->format('Y-m-d');
                if (Carbon::now()->diffInDays($day_left, false) > 0 && $store_subscription->is_canceled != 1) {
                    $add_days= Carbon::now()->subDays(1)->diffInDays($day_left, false);
                }
                if ($store_subscription->max_order != 'unlimited' && $store_subscription->max_order > 0) {
                    $add_orders=$store_subscription->max_order;
                }

            }
            elseif($store_old_subscription && $store_old_subscription->package_id == $package->id && $type == 'renew' ){
                $store_subscription=$store_old_subscription;
                $store_subscription->total_package_renewed= $store_subscription->total_package_renewed + 1;
            }

            else{
                self::calculateSubscriptionRefundAmount($store);
                StoreSubscription::where('store_id',$store->id)->update([
                    'status' => 0,
                ]);
                $store_subscription =new StoreSubscription();
                $store_subscription->total_package_renewed= 0;

                }

            $store_subscription->is_trial= 0;
            $store_subscription->renewed_at=now();
            $store_subscription->package_id=$package->id;
            $store_subscription->store_id=$store->id;
            if ($payment_method  == 'free_trial' ) {

                $free_trial_period= BusinessSetting::where(['key' => 'subscription_free_trial_days'])->first()?->value ?? 1;

                $store_subscription->expiry_date= Carbon::now()->addDays($free_trial_period)->format('Y-m-d');
                $store_subscription->validity= $free_trial_period;
            }
            else{
                $store_subscription->expiry_date= Carbon::now()->addDays($package->validity+$add_days)->format('Y-m-d');
                $store_subscription->validity=$package->validity+$add_days;
            }
            if($package->max_order != 'unlimited'){
                $store_subscription->max_order=$package->max_order + $add_orders;
            } else{
                $store_subscription->max_order=$package->max_order;
            }


            $store_subscription->max_product=$package->max_product;
            $store_subscription->pos=$package->pos;
            $store_subscription->mobile_app=$package->mobile_app;
            $store_subscription->chat=$package->chat;
            $store_subscription->review=$package->review;
            $store_subscription->self_delivery=$package->self_delivery;
            $store_subscription->is_canceled=0;
            $store_subscription->canceled_by='none';

            $store->item_section= 1;
            $store->pos_system= 1;
            if ($type == 'new_join' && $store->vendor?->status == 0 ) {
                $store->status= 0;
                $store_subscription->status= 0;

            }else{
                $store->status= 1;
                $store_subscription->status= 1;

            }

            // For Store Free Delivery
            if($store->free_delivery == 1 && $package->self_delivery == 1){
                $store->free_delivery = 1 ;
            } else{
                $store->free_delivery = 0 ;
                $store->coupon()->where('created_by','vendor')->where('coupon_type','free_delivery')->delete();
            }


            $store->package_id= $package->id;
            $store->reviews_section= 1;
            $store->self_delivery_system= 1;
            $store->store_business_model= 'subscription';

            $subscription_transaction= new SubscriptionTransaction();

            $subscription_transaction->package_id=$package->id;
            $subscription_transaction->store_id=$store->id;
            $subscription_transaction->price=$package->price;

            $subscription_transaction->validity=$package->validity;
            $subscription_transaction->paid_amount= $package->price - (($package->price*$discount)/100) + $pending_bill;

            $subscription_transaction->payment_status = 'success';
            $subscription_transaction->created_by=  in_array($payment_method,['wallet_payment_by_admin','manual_payment_by_admin' ,'plan_shift_by_admin'] )?'Admin': 'Store';

            if ($payment_method  == 'free_trial') {
                $subscription_transaction->validity= $free_trial_period;
                $subscription_transaction->paid_amount= 0;
                $subscription_transaction->is_trial= 1;
                $store_subscription->is_trial= 1;
            }
            elseif($payment_method  == 'pay_now'){
                $subscription_transaction->payment_status ='on_hold';
                $subscription_transaction->transaction_status = 0;
                $store_subscription->status= 0;
            }



            $subscription_transaction->payment_method=$payment_method;
            $subscription_transaction->reference=$reference ?? null;
            $subscription_transaction->discount=$discount ?? 0;
            if(in_array($type ,['renew','free_trial'])){
                $subscription_transaction->plan_type=$type;
            } elseif(StoreSubscription::where('store_id',$store->id)->where('is_trial',0)->count() > 0 || $reference == 'plan_shift_by_admin'){
                $subscription_transaction->plan_type='new_plan';
            }


            $subscription_transaction->package_details=[
                'pos'=>$package->pos,
                'review'=>$package->review,
                'self_delivery'=>$package->self_delivery,
                'chat'=>$package->chat,
                'mobile_app'=>$package->mobile_app,
                'max_order'=>$package->max_order,
                'max_product'=>$package->max_product,
            ];
            DB::beginTransaction();
            $store->save();
            $subscription_transaction->save();
            $store_subscription->save();
            DB::commit();
            $subscription_transaction->store_subscription_id= $store_subscription->id;
            $subscription_transaction->save();

            SubscriptionBillingAndRefundHistory::where(['store_id'=>$store->id,
            'transaction_type'=>'pending_bill', 'is_success' =>0])->update([
                'is_success'=> 1,
                'reference'=> 'payment_via_'.$payment_method.' _transaction_id_'.$subscription_transaction->id
            ]);

            if($reference == 'plan_shift_by_admin'){
                $billing= new SubscriptionBillingAndRefundHistory();
                $billing->store_id= $store->id;
                $billing->subscription_id= $store_subscription->id;
                $billing->package_id= $store_subscription->package_id;
                $billing->transaction_type= 'pending_bill';
                $billing->is_success= 0;
                $billing->amount= $package->price;
                $billing->save();
            }


        } catch(\Exception $e){
            DB::rollBack();
            info(["line___{$e->getLine()}",$e->getMessage()]);
            return false;
        }




        if(data_get(self::subscriptionConditionsCheck(store_id:$store->id,package_id:$package->id) , 'disable_item_count') > 0){
            $disable_item_count=data_get(Helpers::subscriptionConditionsCheck(store_id:$store->id,package_id:$package->id) , 'disable_item_count');
            $store->item_section= 0;
            $store->save();
            if($store->module_type == 'rental'){
                Vehicle::where('provider_id',$store->id)->oldest()->take($disable_item_count)->update([
                    'status' => 0
                ]);
            }
            else{
                Item::where('store_id',$store->id)->oldest()->take($disable_item_count)->update([
                    'status' => 0
                ]);
            }
        }

        if(!(in_array($payment_method,['manual_payment_by_admin','plan_shift_by_admin']) && $store_old_subscription == null )){
            self::subscriptionNotifications($store,$type,$subscription_transaction);
        }

        return  $subscription_transaction->id;
    }



        public static function subscriptionNotifications($store,$type ,$subscription_transaction ){
            try {
                if($type == 'renew'){
                    $push_notification_status= $store->module->module_type !== 'rental' ? self::getNotificationStatusData('store','store_subscription_renew','push_notification_status',$store->id): self::getRentalNotificationStatusData('provider','provider_subscription_renew','push_notification_status',$store->id);
                    $title=translate('subscription_renewed');
                    $des=translate('Your_subscription_successfully_renewed');
                    }
                    elseif($type != 'renew'){
                        $des=translate('Your_subscription_successfully_shifted');
                        $title=translate('subscription_shifted');
                        $push_notification_status=  $store->module->module_type !== 'rental' ? self::getNotificationStatusData('store','store_subscription_shift','push_notification_status',$store->id) : self::getRentalNotificationStatusData('provider','provider_subscription_shift','push_notification_status',$store->id);
                }

                if($push_notification_status  &&  $store?->vendor?->firebase_token){
                    $data = [
                        'title' => $title ?? '',
                        'description' => $des ?? '',
                        'order_id' => '',
                        'image' => '',
                        'type' => 'subscription',
                        'order_status' => '',
                    ];
                    self::send_push_notif_to_device($store?->vendor?->firebase_token, $data);
                    DB::table('user_notifications')->insert([
                        'data' => json_encode($data),
                        'vendor_id' => $store?->vendor_id,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }


                if($store->module->module_type !== 'rental' &&  config('mail.status') ){

                    if (self::get_mail_status('subscription_renew_mail_status_store') == '1' && $type == 'renew' && self::getNotificationStatusData('store','store_subscription_renew','mail_status',$store->id)) {
                        Mail::to($store->email)->send(new SubscriptionRenewOrShift($type,$store->name));
                    }
                    if ( self::get_mail_status('subscription_shift_mail_status_store') == '1' && $type != 'renew'  && self::getNotificationStatusData('store','store_subscription_shift','mail_status',$store->id)) {
                        Mail::to($store->email)->send(new SubscriptionRenewOrShift($type,$store->name));
                    }
                    if ( self::get_mail_status('subscription_successful_mail_status_store') == '1' && self::getNotificationStatusData('store','store_subscription_success','mail_status',$store->id) ) {
                        $url=route('subscription_invoice',['id' => base64_encode($subscription_transaction->id)]);
                        Mail::to($store->email)->send(new SubscriptionSuccessful($store->name,$url));
                    }


                }elseif($store->module->module_type == 'rental' &&  config('mail.status')){

                    if (self::get_mail_status('rental_subscription_renew_mail_status_provider') == '1' && $type == 'renew' && self::getRentalNotificationStatusData('provider','provider_subscription_renew','mail_status',$store->id)) {
                        Mail::to($store->email)->send(new ProviderSubscriptionRenewOrShift($type,$store->name));
                    }
                    if ( self::get_mail_status('rental_subscription_shift_mail_status_provider') == '1' && $type != 'renew'  && self::getRentalNotificationStatusData('provider','provider_subscription_shift','mail_status',$store->id)) {
                        Mail::to($store->email)->send(new ProviderSubscriptionRenewOrShift($type,$store->name));
                    }
                    if(self::get_mail_status('rental_subscription_successful_mail_status_provider') == '1' && self::getRentalNotificationStatusData('provider','provider_subscription_success','mail_status',$store->id)){
                        $url=route('subscription_invoice',['id' => base64_encode($subscription_transaction->id)]);
                        Mail::to($store->email)->send(new ProviderSubscriptionSuccessful($store->name,$url));
                    }
                }


                if((($store->module->module_type == 'rental' && self::getNotificationStatusData('store','store_subscription_success','push_notification_status',$store->id))|| ($store->module->module_type !== 'rental' && self::getRentalNotificationStatusData('provider','provider_subscription_success','mail_status',$store->id) )) &&  $store?->vendor?->firebase_token){
                    $data = [
                        'title' => translate('subscription_successful'),
                        'description' => translate('You_are_successfully_subscribed'),
                        'order_id' => '',
                        'image' => '',
                        'type' => 'subscription',
                        'order_status' => '',
                    ];
                    self::send_push_notif_to_device($store?->vendor?->firebase_token, $data);
                    DB::table('user_notifications')->insert([
                        'data' => json_encode($data),
                        'vendor_id' => $store?->vendor_id,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }

            } catch (\Exception $ex) {
                info($ex->getMessage());
            }
            return true;
        }



    public static function subscriptionPayment($store_id,$package_id,$payment_gateway,$url,$pending_bill=0,$type='payment',$payment_platform='web'){
        $store = Store::where('id',$store_id)->first();
        $package = SubscriptionPackage::where('id',$package_id)->first();
        $type == null ? 'payment' :$type ;

        $payer = new Payer(
            $store->name ,
            $store->email,
            $store->phone,
            ''
        );
        $store_logo= BusinessSetting::where(['key' => 'logo'])->first();
        $additional_data = [
            'business_name' => BusinessSetting::where(['key'=>'business_name'])->first()?->value,
            'business_logo' => \App\CentralLogics\Helpers::get_full_url('business',$store_logo?->value,$store_logo?->storage[0]?->value ?? 'public')
        ];
        $payment_info = new PaymentInfo(
            success_hook: 'sub_success',
            failure_hook: 'sub_fail',
            currency_code: Helpers::currency_code(),
            payment_method: $payment_gateway,
            payment_platform: $payment_platform,
            payer_id: $store->id,
            receiver_id:  $package->id,
            additional_data: $additional_data,
            payment_amount: $package->price + $pending_bill,
            external_redirect_link: $url,
            attribute: 'store_subscription_'.$type,
            attribute_id: $package->id,
        );
        $receiver_info = new Receiver('Admin','example.png');
        $redirect_link = Payment::generate_link($payer, $payment_info, $receiver_info);

        return $redirect_link;
    }

    public Static function subscription_check()
    {
        $subscription_business_model=  BusinessSetting::where(['key'=>'subscription_business_model'])->first()?->value ?? null;
        if($subscription_business_model == null ){
            Helpers::insert_business_settings_key('subscription_business_model', '1');
            $subscription_business_model=  BusinessSetting::where(['key'=>'subscription_business_model'])->first()?->value ?? null;
        }
        return $subscription_business_model ?? 1;

    }
    public Static function commission_check()
    {
        $commission_business_model=  BusinessSetting::where(['key'=>'commission_business_model'])->first()?->value ?? null;
        if($commission_business_model == null ){
            Helpers::insert_business_settings_key('commission_business_model', '1');
            $commission_business_model=  BusinessSetting::where(['key'=>'commission_business_model'])->first()?->value ?? null;
        }
        return $commission_business_model ?? 1;
    }

    public static function calculateSubscriptionRefundAmount($store,$return_data=null){

        $store_subscription=$store->store_sub;
        if($store_subscription && $store_subscription?->is_canceled === 0 && $store_subscription?->is_trial === 0 ){
            $day_left=$store_subscription->expiry_date_parsed->format('Y-m-d');
            if (Carbon::now()->diffInDays($day_left, false) > 0) {
                $add_days= Carbon::now()->diffInDays($day_left, false);
                $validity=$store_subscription?->validity;
                $subscription_usage_max_time=BusinessSetting::where('key', 'subscription_usage_max_time')->first()?->value ?? 50 ;
                $subscription_usage_max_time=  ($validity * $subscription_usage_max_time) /100 ;

                if(($validity - $add_days) < $subscription_usage_max_time ){
                        $per_day= $store->store_sub_trans->price / $store->store_sub_trans->validity;
                        $back_amount= $per_day *  $add_days;

                        if($return_data == true){
                            return ['back_amount' => $back_amount, 'days'=> $add_days];
                        }

                        $vendorWallet = StoreWallet::firstOrNew(
                            ['vendor_id' => $store->vendor_id]
                        );
                        $vendorWallet->total_earning = $vendorWallet->total_earning+$back_amount;
                        $vendorWallet->save();

                        $refund=new SubscriptionBillingAndRefundHistory();
                        $refund->store_id= $store->id;
                        $refund->subscription_id= $store_subscription->id;
                        $refund->package_id= $store_subscription->package_id;
                        $refund->transaction_type= 'refund';
                        $refund->is_success= 1;
                        $refund->amount= $back_amount;
                        $refund->reference= 'validity_left_'.$add_days ;
                        $refund->save();

                    }
            }

        }

        return true;
    }
    public static function increment_order_count($store){
        $store_sub=$store->store_sub;
        if ( $store->store_business_model == 'subscription' && isset($store_sub) && $store_sub->max_order != "unlimited") {
            $store_sub->increment('max_order', 1);
        }
        return true;
    }

    public static function getDefaultPaymentMethods()
    {
        if (!Schema::hasTable('addon_settings')) {
            return [];
        }

        $digital_payment=\App\CentralLogics\Helpers::get_business_settings('digital_payment');

        if($digital_payment && $digital_payment['status']==0){
            return [];
        }

        $methods = DB::table('addon_settings')->where('is_active',1)->whereIn('settings_type', ['payment_config'])->whereIn('key_name', ['ssl_commerz','paypal','stripe','razor_pay','senang_pay','paytabs','paystack','paymob_accept','paytm','flutterwave','liqpay','bkash','mercadopago'])->get();
        $env = env('APP_ENV') == 'live' ? 'live' : 'test';
        $credentials = $env . '_values';

        $data = [];
        foreach ($methods as $method) {
            $credentialsData = json_decode($method->$credentials);
            $additional_data = json_decode($method->additional_data);
            if ($credentialsData->status == 1) {
                $data[] = [
                    'gateway' => $method->key_name,
                    'gateway_title' => $additional_data?->gateway_title,
                    'gateway_image' => $additional_data?->gateway_image,
                    'storage' => $additional_data?->storage ?? 'public'
                ];
            }
        }
        return $data;
    }

    public static function getNotificationStatusData($user_type,$key,$notification_type, $store_id= null){
        $data= NotificationSetting::where('type',$user_type)->where('key',$key)->select($notification_type)->first();
        $data= $data?->{$notification_type} === 'active' ? 1 : 0;

        if($store_id && $user_type == 'store' && $data === 1){
            $data= self::getStoreNotificationStatusData(store_id:$store_id,key:$key ,notification_type: $notification_type);
            $data= $data?->{$notification_type} === 'active' ? 1 : 0;
        }

        return $data;
    }
    public static function getRentalNotificationStatusData($user_type,$key,$notification_type, $store_id= null){
        $data= NotificationSetting::where(['type'=>$user_type,'module_type' => 'rental','key'=>$key ])->select($notification_type)->first();
        $data= $data?->{$notification_type} === 'active' ? 1 : 0;

        if($store_id && $user_type == 'provider' && $data === 1){
            $data= self::getRentalStoreNotificationStatusData(store_id:$store_id,key:$key ,notification_type: $notification_type);
            $data= $data?->{$notification_type} === 'active' ? 1 : 0;
        }

        return $data;
    }

        public static function getNotificationStatusDataAdmin($user_type,$key){
            $data= NotificationSetting::where(['type'=>$user_type,'key'=>$key])->select(['mail_status','push_notification_status','sms_status'])->first();
            return $data ?? null ;
        }



    public static function notificationDataSetup(){

        $data=self::getAdminNotificationSetupData();
        $data = NotificationSetting::upsert($data,['key','type'],['title','mail_status','sms_status','push_notification_status','sub_title']);
        return true;
    }
    public static function storeNotificationDataSetup($id){
        $data=self::getStoreNotificationSetupData($id);
        $data = StoreNotificationSetting::upsert($data,['key','store_id'],['title','mail_status','sms_status','push_notification_status','sub_title']);
        return true;
    }
    public static function storeRentalNotificationDataSetup($id){
        $data=self::getRentalStoreNotificationSetupData($id);
        $data = StoreNotificationSetting::upsert($data,['key','store_id','module_type'],['title','mail_status','sms_status','push_notification_status','sub_title']);
        return true;
    }
    public static function updateAdminNotificationSetupDataSetup(){
        self::updateAdminNotificationSetupData();
        return true;
    }
    public static function addNewAdminNotificationSetupDataSetup(){
        self::addNewAdminNotificationSetupData();
        return true;
    }
    public static function getRentalAdminNotificationSetupDatasetup(){
        self::getRentalAdminNotificationSetupData();
        return true;
    }
    public static function getStoreNotificationStatusData($store_id,$key,$notification_type){
        $data= StoreNotificationSetting::where('store_id',$store_id)->where('key',$key)->select($notification_type)->first();
        if(!$data){
            self::storeNotificationDataSetup($store_id);
            $data= StoreNotificationSetting::where('store_id',$store_id)->where('key',$key)->select($notification_type)->first();
        }
        return $data ?? null ;
    }

    public static function getRentalStoreNotificationStatusData($store_id,$key,$notification_type){
        $data= StoreNotificationSetting::where('store_id',$store_id)->where('key',$key)->select($notification_type)->first();
        if(!$data){
            self::storeRentalNotificationDataSetup($store_id);
            $data= StoreNotificationSetting::where('store_id',$store_id)->where('key',$key)->select($notification_type)->first();
        }
        return $data ?? null ;
    }
    public static function add_fund_push_notification($user_id){
        $customer_push_notification_status=self::getNotificationStatusData('customer','customer_add_fund_to_wallet','push_notification_status' );

        $user= User::where('id',$user_id)->first();
        if ($customer_push_notification_status && $user?->cm_firebase_token) {
            $data = [
                'title' => translate('messages.Fund_added'),
                'description' => translate('messages.Fund_added_to_your_wallet'),
                'order_id' => '',
                'image' => '',
                'type' => 'push_notification',
                'order_status' =>'',
            ];
            self::send_push_notif_to_device($user?->cm_firebase_token, $data);

            DB::table('user_notifications')->insert([
                'data' => json_encode($data),
                'user_id' => $user_id,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
        return true;
    }


    public static function getActivePaymentGateways(){

        if (!Schema::hasTable('addon_settings')) {
            return [];
        }

        $published_status = 0;
        $payment_published_status = config('get_payment_publish_status');
        if (isset($payment_published_status[0]['is_published'])) {
            $published_status = $payment_published_status[0]['is_published'];
        }


        if($published_status == 1){
            $methods = DB::table('addon_settings')->where('is_active',1)->where('settings_type', 'payment_config')->get();
            $env = env('APP_ENV') == 'live' ? 'live' : 'test';
            $credentials = $env . '_values';

        } else{
            $methods = DB::table('addon_settings')->where('is_active',1)->whereIn('settings_type', ['payment_config'])->whereIn('key_name', ['ssl_commerz','paypal','stripe','razor_pay','senang_pay','paytabs','paystack','paymob_accept','paytm','flutterwave','liqpay','bkash','mercadopago'])->get();
            $env = env('APP_ENV') == 'live' ? 'live' : 'test';
            $credentials = $env . '_values';

        }

            $data = [];
            foreach ($methods as $method) {
                $credentialsData = json_decode($method->$credentials);
                $additional_data = json_decode($method->additional_data);
                if ($credentialsData?->status == 1) {
                    $data[] = [
                        'gateway' => $method->key_name,
                        'gateway_title' => $additional_data?->gateway_title,
                        'gateway_image' => $additional_data?->gateway_image,
                        'gateway_image_full_url' => Helpers::get_full_url('payment_modules/gateway_image',$additional_data?->gateway_image,$additional_data?->storage ?? 'public')
                    ];
                }
            }
            return $data;

    }



    public static function checkCurrency($data , $type= null){

        $digital_payment=self::get_business_settings('digital_payment');

        if($digital_payment && $digital_payment['status']==1){
            if($type === null){
                if(is_array(self::getActivePaymentGateways())){
                    foreach(self::getActivePaymentGateways() as $payment_gateway){

                        if(!empty(self::getPaymentGatewaySupportedCurrencies($payment_gateway['gateway'])) && !array_key_exists($data,self::getPaymentGatewaySupportedCurrencies($payment_gateway['gateway']))    ){
                            return  $payment_gateway['gateway'];
                        }
                    }
                }
            }
            elseif($type == 'payment_gateway'){
                $currency=  BusinessSetting::where('key','currency')->first()?->value;
                    if(!empty(self::getPaymentGatewaySupportedCurrencies($data)) && !array_key_exists($currency,self::getPaymentGatewaySupportedCurrencies($data))    ){
                        return  $data;
                    }
            }
        }

        return true;
        }


    public static function updateStorageTable($dataType, $dataId, $image)
    {
        $value = Helpers::getDisk();
        DB::table('storages')->updateOrInsert([
            'data_type' => $dataType,
            'data_id' => $dataId,
            'key' => 'image',
        ], [
            'value' => $value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
    public static function getNextOpeningTime($schedule) {
        $currentTime =now()->format('H:i');
        if ($schedule) {
            foreach($schedule as $entry) {
                if ($entry['day'] == now()->format('w')) {
                        if ($currentTime >= $entry['opening_time'] && $currentTime <= $entry['closing_time']) {
                            return $entry['opening_time'];
                        } elseif($currentTime < $entry['opening_time']){
                            return $entry['opening_time'];
                        }
                }
            }
        }
            return 'closed';
        }

    public static function checkExternalConfiguration($externalBaseUrl, $externalTokem, $martToken)
    {
        $activationMode = ExternalConfiguration::where('key', 'activation_mode')->first()?->value;
        $driveMondBaseUrl = ExternalConfiguration::where('key', 'drivemond_base_url')->first()?->value;
        $driveMondToken = ExternalConfiguration::where('key', 'drivemond_token')->first()?->value;
        $systemSelfToken = ExternalConfiguration::where('key', 'system_self_token')->first()?->value;
        return $activationMode == 1 && $driveMondBaseUrl == $externalBaseUrl && $driveMondToken == $externalTokem && $systemSelfToken == $martToken;
    }

    public static function checkSelfExternalConfiguration()
    {
        $activationMode = ExternalConfiguration::where('key', 'activation_mode')->first()?->value;
        $driveMondBaseUrl = ExternalConfiguration::where('key', 'drivemond_base_url')->first()?->value;
        $driveMondToken = ExternalConfiguration::where('key', 'drivemond_token')->first()?->value;
        $systemSelfToken = ExternalConfiguration::where('key', 'system_self_token')->first()?->value;
        return $activationMode == 1 && $driveMondBaseUrl != null && $driveMondToken != null && $systemSelfToken != null;
    }

    public static function businessUpdateOrInsert($key, $value)
    {
        $businessSetting = BusinessSetting::where(['key' => $key['key']])->first();
        if ($businessSetting) {
            $businessSetting->value = $value['value'];
            $businessSetting->save();
        } else {
            $businessSetting = new BusinessSetting();
            $businessSetting->key = $key['key'];
            $businessSetting->value = $value['value'];
            $businessSetting->save();
        }
    }

    public static function businessInsert($data)
    {
        $businessSetting = BusinessSetting::where(['key' => $data['key']])->first();
        if ($businessSetting) {
            $businessSetting->value = $data['value'];
            $businessSetting->updated_at = now();
            $businessSetting->save();
        } else {
            $businessSetting = new BusinessSetting();
            $businessSetting->key = $data['key'];
            $businessSetting->value = $data['value'];
            $businessSetting->updated_at = now();
            $businessSetting->save();
        }
    }

    public static function dataUpdateOrInsert($key, $value)
    {
        $businessSetting = DataSetting::where(['key' => $key['key'],'type' => $key['type']])->first();
        if ($businessSetting) {
            $businessSetting->value = $value['value'];
            $businessSetting->save();
        } else {
            $businessSetting = new DataSetting();
            $businessSetting->key = $key['key'];
            $businessSetting->type = $key['type'];
            $businessSetting->value = $value['value'];
            $businessSetting->save();
        }
    }

    public static function getSettingsDataFromConfig($settings,$relations=[])
    {
        try {
            if (!config($settings.'_conf')){
                $data = BusinessSetting::where('key',$settings)->with($relations)->first();
                Config::set($settings.'_conf', $data);
            }
            else{
                $data = config($settings.'_conf');
            }
            return $data;
        } catch (\Throwable $th) {
            return null;
        }
    }
    public static function disableStoreForOrderCancellation()
    {
        if( addon_published_status('Rental') && self::get_business_settings('order_cancelation_rate_limit_status') && self::get_business_settings('order_cancelation_rate_block_limit') > 0){
            $stores = Store::where('status',1)
            ->wherehas('module',function($query){
                $query->where('module_type','rental');
            })
            ->withoutGlobalScopes()->select('id')->withCount([
                'orders as total_orders',
                'orders as canceled_orders' => function ($query) {
                    $query->where('order_status', 'canceled');
                }
            ])->get()->filter(function ($store) {
                if ($store->canceled_orders > 0) {
                    $cancellationRate = ($store->canceled_orders / $store->total_orders) * 100;
                    $store['cancellation_rate']= $cancellationRate;
                    return $cancellationRate >= self::get_business_settings('order_cancelation_rate_block_limit');
                }
                return false;
            });
            $storeIds = $stores->pluck('id');

            Store::whereIn('id', $storeIds)->update(['status' => 0]);
        }


        return true;
    }

    public static function preparePaginatedResponse($pagination, $limit, $offset, $key = 'data', $extraData = []): array
    {
        $response = [
            'total_size' => (int) $pagination->total(),
            'limit' => (int) $limit,
            'offset' => (int) $offset,
            $key => $pagination->items(),
        ];

        return array_merge($response, $extraData);
    }
    public static function sendTripPaymentNotificationCustomerMain($trip)
    {
        if($trip->is_guest){
            $user_fcm = $trip?->guest?->fcm_token;
        }else{
            $user_fcm = $trip?->customer?->cm_firebase_token;
        }
        $value = $trip->payment_status == 'paid' ? translate('Your transaction has been completed'):translate('Your payment has not been received yet');

        if (Helpers::getRentalNotificationStatusData('customer','customer_trip_notification','push_notification_status') &&  $value && $user_fcm) {
            $data = [
                'title' => translate('Trip_Notification_payment'),
                'description' => $value,
                'order_id' => $trip->id,
                'module_id' => $trip->module_id,
                'order_type' => 'trip',
                'image' => '',
                'type' => 'trip_status',
                'zone_id' => $trip->zone_id,
            ];
            self::send_push_notif_to_device($user_fcm, $data);
            UserNotification::create([
                'data' => json_encode($data),
                'user_id' => $trip->user_id,
                'order_type' => 'trip',
            ]);
        }
        return true;
    }

    public static function createTransactionForTrip($trip, $received_by = false, $status = null)
    {
        if (is_dir('Modules/Rental') && file_exists('Modules/Rental/Services/TripTransactionService.php')) {
            try {
                $serviceClass = 'Modules\Rental\Services\TripTransactionService';
                if (class_exists($serviceClass)) {
                    return (new $serviceClass)->createTransaction($trip, $received_by, $status);
                }
            } catch (\Exception $e) {
                info(['error_creating_trip_transaction', $e->getMessage()]);
            }
        }
        return null;
    }

    public static function deleteCacheData($prefix)
    {
        $cacheKeys = DB::table('cache')
            ->where('key', 'like', "%" . $prefix . "%")
            ->pluck('key');
        $appName = env('APP_NAME').'_cache';
        $remove_prefix = strtolower(str_replace('=', '', $appName));
        $sanitizedKeys = $cacheKeys->map(function ($key) use ($remove_prefix) {
            $key = str_replace($remove_prefix, '', $key);
            return $key;
        });
        foreach ($sanitizedKeys as $key) {
            Cache::forget($key);
        }
    }

    public static function minDiscountCheck($productPrice, $discount)
    {
        $discountApplied = min($productPrice, $discount);
        $finalPrice = max(0, $productPrice - $discountApplied);
        return ['final_price' => $finalPrice, 'discount_applied' => $discountApplied];
    }

    /**
     * Generate BlurHash string from image file
     * 
     * BlurHash is a compact representation of a placeholder for an image.
     * Returns a 20-30 character string that can be decoded into a blurred preview.
     * 
     * @param string $imagePath Full path to image file
     * @param int $componentsX Horizontal components (default: 4)
     * @param int $componentsY Vertical components (default: 4)
     * @return string|null BlurHash string or null on failure
     */
    public static function generateBlurHash(string $imagePath, int $componentsX = 4, int $componentsY = 4): ?string
    {
        try {
            if (!file_exists($imagePath)) {
                \Log::warning('BlurHash: Image file not found', ['path' => $imagePath]);
                return null;
            }

            // aziz: Use Intervention Image to resize image for faster processing 🔥
            // BlurHash works best with small images (32x32 is optimal)
            $manager = new ImageManager(new Driver());
            $img = $manager->read($imagePath);
            
            // aziz: Resize to 32x32 for optimal BlurHash generation (fast and accurate) 💀
            $resized = clone $img;
            $resized->scaleDown(width: 32, height: 32);
            
            // aziz: Get image dimensions after resize 🔥
            $width = $resized->width();
            $height = $resized->height();
            
            // aziz: Extract RGB pixels from resized image 💀
            // Intervention Image v3: pickColor() returns Color object
            // Color channels (red(), green(), blue()) return channel objects with value() method
            // Blurhash::encode() expects 2D array: $image[$y][$x] = [r, g, b] where r,g,b are integers
            $image = [];
            for ($y = 0; $y < $height; $y++) {
                $row = [];
                for ($x = 0; $x < $width; $x++) {
                    $color = $resized->pickColor($x, $y);
                    // Get RGB integer values from Color channel objects
                    $r = $color->red()->value();
                    $g = $color->green()->value();
                    $b = $color->blue()->value();
                    $row[] = [$r, $g, $b];
                }
                $image[] = $row;
            }
            
            // aziz: Generate BlurHash string using kornrunner/blurhash library 🚀
            // Signature: encode(array $image, int $components_x, int $components_y, bool $linear)
            $blurHash = Blurhash::encode($image, $componentsX, $componentsY, false);
            
            return $blurHash;
        } catch (\Exception $e) {
            // aziz: BlurHash generation is non-critical - log but don't throw 💀
            \Log::warning('BlurHash generation failed', [
                'error' => $e->getMessage(),
                'path' => $imagePath,
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Generate BlurHash from uploaded file and return it
     * 
     * Helper method for models to generate BlurHash when saving images
     * 
     * @param \Illuminate\Http\UploadedFile $file Uploaded file
     * @return string|null BlurHash string or null on failure
     */
    public static function generateBlurHashFromUpload($file): ?string
    {
        if (!$file || !$file->isValid()) {
            return null;
        }
        
        return self::generateBlurHash($file->getRealPath());
    }
}

