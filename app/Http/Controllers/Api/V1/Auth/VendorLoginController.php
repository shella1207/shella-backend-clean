<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Models\Zone;
use App\Models\Admin;
use App\Models\Store;
use App\Models\Module;
use App\Models\Vendor;
use App\Models\Translation;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Models\VendorEmployee;
use App\Mail\StoreRegistration;
use App\Models\BusinessSetting;
use App\CentralLogics\StoreLogic;
use App\Http\Controllers\Controller;
use App\Mail\VendorSelfRegistration;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use MatanYadaev\EloquentSpatial\Objects\Point;
use Modules\Rental\Emails\ProviderRegistration;
use Modules\Rental\Emails\ProviderSelfRegistration;

class VendorLoginController extends Controller
{
    public function login(Request $request)
    {
        // aziz (24): yo bro, let's log what we're getting from the flutter app to debug this auth issue 🔍
        \Log::info('🔐 Vendor Login Attempt', [
            'email' => $request->email,
            'vendor_type' => $request->vendor_type,
            'password_length' => strlen($request->password ?? ''),
            'all_inputs' => $request->all(),
            'headers' => $request->headers->all(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);
        
        $validator = Validator::make($request->all(), [
            'email' => 'required',
            'password' => 'required|min:6'
        ]);

        if ($validator->fails()) {
            \Log::warning('❌ Vendor Login Validation Failed', [
                'email' => $request->email,
                'errors' => $validator->errors()->toArray()
            ]);
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $vendor_type = $request->vendor_type;

        $data = [
            'email' => $request->email,
            'password' => $request->password
        ];

        if ($vendor_type == 'owner') {
            if (auth('vendor')->attempt($data)) {
                $token = $this->genarate_token($request['email']);
                $vendor = Vendor::where(['email' => $request['email']])->first();

                $storeSubscriptionCheck =  $this->storeSubscriptionCheck($vendor?->stores[0], $vendor, $token);

                if (data_get($storeSubscriptionCheck, 'type') != null) {
                    return response()->json(data_get($storeSubscriptionCheck, 'data'), data_get($storeSubscriptionCheck, 'code'));
                }

                if ($vendor?->stores[0]?->module?->module_type == 'rental') {
                    if (!addon_published_status('Rental')) {
                        $errors = [];
                        array_push($errors, ['code' => 'auth-001', 'message' => translate('rental_module_is_not_available')]);
                        return response()->json([
                            'errors' => $errors
                        ], 401);
                    }
                }
                $vendor->auth_token = $token;
                $vendor->save();
                return response()->json(['token' => $token, 'zone_wise_topic' => $vendor->stores[0]->zone->store_wise_topic, 'module_type' => $vendor?->stores[0]?->module?->module_type], 200);
            } else {
                $errors = [];
                array_push($errors, ['code' => 'auth-001', 'message' => translate('Credential_do_not_match,_please_try_again')]);
                return response()->json([
                    'errors' => $errors
                ], 401);
            }
        } elseif ($vendor_type == 'employee') {

            \Log::info('🔍 Attempting employee auth', [
                'email' => $data['email'],
                'password_provided' => !empty($data['password'])
            ]);
            
            if (auth('vendor_employee')->attempt($data)) {
                \Log::info('✅ Employee auth SUCCESS', ['email' => $request['email']]);
                $token = $this->genarate_token($request['email']);
                $vendor = VendorEmployee::where(['email' => $request['email']])->first();
                $storeSubscriptionCheck =  $this->storeSubscriptionCheck($vendor?->store, $vendor, $token);
                if (data_get($storeSubscriptionCheck, 'type') != null) {
                    return response()->json(data_get($storeSubscriptionCheck, 'data'), data_get($storeSubscriptionCheck, 'code'));
                }

                if ($vendor?->store?->module_type == 'rental') {
                    if (!addon_published_status('Rental')) {
                        $errors = [];
                        array_push($errors, ['code' => 'auth-001', 'message' => translate('rental_module_is_not_available')]);
                        return response()->json([
                            'errors' => $errors
                        ], 401);
                    }
                }

                $vendor->auth_token = $token;
                $vendor->save();
                $role = $vendor->role ? json_decode($vendor->role->modules) : [];
                return response()->json([
                    'token' => $token,
                    'zone_wise_topic' => $vendor->store->zone->store_wise_topic,
                    'role' => $role,
                    'module_type' => $vendor?->store?->module_type
                ], 200);
            } else {
                \Log::warning('❌ Employee auth FAILED', [
                    'email' => $request['email'],
                    'employee_exists' => VendorEmployee::where('email', $request['email'])->exists(),
                    'employee_status' => VendorEmployee::where('email', $request['email'])->value('status')
                ]);
                $errors = [];
                array_push($errors, ['code' => 'auth-001', 'message' => translate('Credential_do_not_match,_please_try_again')]);
                return response()->json([
                    'errors' => $errors
                ], 401);
            }
        } else {
            $errors = [];
            array_push($errors, ['code' => 'auth-001', 'message' => translate('Credential_do_not_match,_please_try_again')]);
            return response()->json([
                'errors' => $errors
            ], 401);
        }
    }

    private function genarate_token($email)
    {


        $token = Str::random(120);
        $is_available = Vendor::where('auth_token', $token)->where('email', '!=', $email)->count();
        if ($is_available) {
            $this->genarate_token($email);
        }
        return $token;
    }

   public function register(Request $request)
{
    $lang = $request->header('X-LANG');
    if ($lang) App::setLocale($lang);

    $status = BusinessSetting::where('key', 'toggle_store_registration')->first();
    if (!isset($status) || $status->value == '0') {
        return response()->json(['errors' => Helpers::error_processor('self-registration', translate('messages.store_self_registration_disabled'))]);
    }

    $validator = Validator::make($request->all(), [
        'f_name' => 'required|max:100',
        'l_name' => 'nullable|max:100',
        'latitude' => 'required',
        'longitude' => 'required',
        'address' => 'nullable|string',
        'email' => 'required|unique:vendors',
        'phone' => 'required|regex:/^([0-9\s\-\+\(\)]*)$/|min:10|max:20|unique:vendors',
        'password' => ['required', Password::min(8)->uncompromised()],
        'zone_id' => 'required',
        'module_id' => 'required',
        'logo' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        // 'tax' => 'required',
        // 'tax_cal' => 'required'
    ], [
        'f_name.required' => trans('validation.first_name_required'),
        'f_name.max' => trans('validation.first_name_max'),
        'l_name.max' => trans('validation.last_name_max'),
        'latitude.required' => trans('validation.latitude_required'),
        'longitude.required' => trans('validation.longitude_required'),
        'email.required' => trans('validation.email_required'),
        'email.unique' => trans('validation.email_unique'),
        'phone.required' => trans('validation.phone_required'),
        'phone.regex' => trans('validation.phone_regex'),
        'phone.min' => trans('validation.phone_min'),
        'phone.max' => trans('validation.phone_max'),
        'phone.unique' => trans('validation.phone_unique'),
        'password.required' => trans('validation.password_required'),
        'password.min' => trans('validation.password_min'),
        'password.uncompromised' => trans('validation.password_uncompromised'),
        'zone_id.required' => trans('validation.zone_id_required'),
        'module_id.required' => trans('validation.module_id_required'),
        'logo.required' => trans('validation.logo_required'),
        'logo.image' => trans('validation.logo_image'),
        'logo.mimes' => trans('validation.logo_mimes'),
        'logo.max' => trans('validation.logo_max'),
        'tax.required' => trans('validation.tax_required')
    ]);

    if ($request->zone_id) {
        $zone = Zone::query()
            ->whereContains('coordinates', new Point(doubleval($request->latitude), doubleval($request->longitude), POINT_SRID))
            ->where('id', ($request->zone_id))
            ->first();
            // dd($zone);
        if (!$zone) {
            $validator->getMessageBag()->add('latitude', translate('messages.coordinates_out_of_zone'));
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }
    }

    $module = Module::find($request['module_id']);
    if ($module?->module_type == 'rental' && addon_published_status('Rental') && empty($request['pickup_zone_id'])) {
        $validator->getMessageBag()->add('pickup_zone_id', translate('messages.You_must_select_a_pickup_zone'));
        return response()->json(['errors' => Helpers::error_processor($validator)]);
    }

    if ($validator->fails()) {
        return response()->json(['errors' => Helpers::error_processor($validator)]);
    }

    // Handle translations if needed
    $data = [];
    if ($request->has('translations')) {
        $data = json_decode($request->translations, true);
        if (count($data) < 1) {
            $validator->getMessageBag()->add('translations', translate('messages.Name_and_description_in_english_is_required'));
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }
    }

    $vendor = new Vendor();
    $vendor->f_name = $request->f_name;
    $vendor->l_name = $request->l_name;
    $vendor->email = $request->email;
    $vendor->phone = $request->phone;
    $vendor->password = bcrypt($request->password);
    $vendor->status = 1; // Default status set to 1 (active) in order for the store to be displayed in the stores list
    $vendor->save();

    $store = new Store;
    $store->name = $request->f_name . ' ' . $request->l_name;
    $store->phone = $request->phone;
    $store->email = $request->email;
    $store->logo = Helpers::upload('store/', 'png', $request->file('logo'));
    if ($request->hasFile('cover_photo')) {
        $store->cover_photo = Helpers::upload('store/cover/', 'png', $request->file('cover_photo'));
    }
    $store->address = $request->address;
    $store->latitude = $request->latitude;
    $store->longitude = $request->longitude;
    $store->vendor_id = $vendor->id;
    $store->zone_id = $request->zone_id;
    $store->tax = $request->tax;
    $store->tax_cal = $request->tax_cal ?? "";
    $store->delivery_time = $request->minimum_delivery_time .'-'. $request->maximum_delivery_time.' '.$request->delivery_time_type;
    $store->module_id = $request->module_id;
    $store->status = 0;
    $store->store_business_model = 'none';
    $store->pickup_zone_id = $request['pickup_zone_id'] ?? json_encode([]);
    $store->save();

    if (config('module.' . $store->module->module_type)['always_open']) {
        StoreLogic::insert_schedule($store->id);
    }

    if (!empty($data)) {
        foreach ($data as $key => $i) {
            $data[$key]['translationable_type'] = 'App\Models\Store';
            $data[$key]['translationable_id'] = $store->id;
        }
        Translation::insert($data);
    }

    try {
        $admin = Admin::where('role_id', 1)->first();
        $mail_status = Helpers::get_mail_status('registration_mail_status_store');
        if ($module?->module_type != 'rental' && config('mail.status') && $mail_status == '1' && Helpers::getNotificationStatusData('store', 'store_registration', 'mail_status')) {
            Mail::to($request['email'])->send(new VendorSelfRegistration('pending', $vendor->f_name . ' ' . $vendor->l_name));
        } elseif ($module?->module_type == 'rental' && addon_published_status('Rental') && config('mail.status') && Helpers::get_mail_status('rental_registration_mail_status_provider') == '1' && Helpers::getRentalNotificationStatusData('provider', 'provider_registration', 'mail_status')) {
            Mail::to($request['email'])->send(new ProviderSelfRegistration('pending', $vendor->f_name . ' ' . $vendor->l_name));
        }

        $mail_status = Helpers::get_mail_status('store_registration_mail_status_admin');
        if ($module?->module_type != 'rental' && config('mail.status') && $mail_status == '1' && Helpers::getNotificationStatusData('admin', 'store_self_registration', 'mail_status')) {
            Mail::to($admin['email'])->send(new StoreRegistration('pending', $vendor->f_name . ' ' . $vendor->l_name));
        } elseif ($module?->module_type == 'rental' && addon_published_status('Rental') && config('mail.status') && Helpers::get_mail_status('rental_provider_registration_mail_status_admin') == '1' && Helpers::getRentalNotificationStatusData('admin', 'provider_self_registration', 'mail_status')) {
            Mail::to($admin['email'])->send(new ProviderRegistration('pending', $vendor->f_name . ' ' . $vendor->l_name));
        }
    } catch (\Exception $ex) {
        info($ex->getMessage());
    }

    if (Helpers::subscription_check()) {
        if ($request->business_plan == 'subscription' && $request->package_id != null) {
            $store->package_id = $request->package_id;
            $store->save();

            return response()->json([
                'store_id' => $store->id,
                'package_id' => $store->package_id,
                'type' => 'subscription',
                'message' => translate('messages.application_placed_successfully')
            ], 200);
        } elseif ($request->business_plan == 'commission') {
            $store->store_business_model = 'commission';
            $store->save();
            return response()->json([
                'store_id' => $store->id,
                'type' => 'commission',
                'message' => translate('messages.application_placed_successfully')
            ], 200);
        }
    }

    // Default case
    $store->store_business_model = 'commission';
    $store->save();
    return response()->json([
        'store_id' => $store->id,
        'type' => 'commission',
        'message' => translate('messages.application_placed_successfully')
    ], 200);
}





    private function storeSubscriptionCheck($store, $vendor, $token)
    {
        if ($store?->store_business_model == 'none') {
            $vendor->auth_token = $token;
            $vendor?->save();
            return [
                'type' => 'subscribed',
                'code' => 200,
                'data' => [
                    'subscribed' => [
                        'store_id' => $store?->id,
                        'token' => $token,
                        'package_id' => $store?->package_id,
                        'zone_wise_topic' => $store?->zone?->store_wise_topic,
                        'type' => 'new_join',
                        'module_type' => $store?->module?->module_type
                    ]
                ]
            ];
        }

        if ($store->status == 0 && $vendor->status == 0) {
            return [
                'type' => 'errors',
                'code' => 403,
                'data' => [
                    'errors' => [
                        ['code' => 'auth-002', 'message' => translate('messages.Your_registration_is_not_approved_yet._You_can_login_once_admin_approved_the_request')]
                    ]
                ]
            ];
        } elseif ($store->status == 0 && $vendor->status == 1 && in_array($store?->store_business_model, ['subscription', 'commission'])) {
            return [
                'type' => 'errors',
                'code' => 403,
                'data' => [
                    'errors' => [
                        ['code' => 'auth-002', 'message' => translate('messages.Your_account_is_suspended')]
                    ]
                ]
            ];
        }

        if ($store?->store_business_model == 'subscription') {
            $store_sub = $store?->store_sub;
            if (isset($store_sub)) {
                if ($store_sub?->mobile_app == 0) {
                    return [
                        'type' => 'errors',
                        'code' => 401,
                        'data' => [
                            'errors' => [
                                ['code' => 'no_mobile_app', 'message' => translate('messages.Your Subscription Plan is not Active for Mobile App')]
                            ]
                        ]
                    ];
                }
            }
        }

        if ($store?->store_business_model == 'unsubscribed' && isset($store?->store_sub_update_application)) {
            return null;
        }

        if ($store?->store_business_model == 'unsubscribed' && !isset($store?->store_sub_update_application)) {
            $vendor->auth_token = $token;
            $vendor?->save();
            return [
                'type' => 'subscribed',
                'code' => 200,
                'data' => [
                    'subscribed' => [
                        'store_id' => $store?->id,
                        'token' => $token,
                        'zone_wise_topic' => $store?->zone?->store_wise_topic,
                        'type' => 'new_join',
                        'module_type' => $store?->module?->module_type
                    ]
                ]
            ];
        }
        return null;
    }
}
