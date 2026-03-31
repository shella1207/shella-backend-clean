<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Traits\FileManagerTrait;
use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\DeliveryMan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Log;

class DeliveryManLoginController extends Controller
{
    use FileManagerTrait;

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required',
            'password' => 'required|min:6'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $data = [
            'phone' => $request->phone,
            'password' => $request->password
        ];

        if (auth('delivery_men')->attempt($data)) {
            $token = Str::random(120);

            if (auth('delivery_men')->user()->application_status != 'approved') {
                return response()->json([
                    'errors' => [
                        ['code' => 'auth-003', 'message' => translate('messages.Your_account_is_not_approved_yet.')]
                    ]
                ], 401);
            } else if (!auth('delivery_men')->user()->status) {
                $errors = [];
                array_push($errors, ['code' => 'auth-003', 'message' => translate('messages.your_account_has_been_suspended')]);
                return response()->json([
                    'errors' => $errors
                ], 401);
            }

            $delivery_man =  DeliveryMan::where(['phone' => $request['phone']])->first();
            $delivery_man->auth_token = $token;
            $delivery_man->save();

            $topic = 'restaurant_dm_' . $delivery_man?->store_id;
            if (isset($delivery_man->zone)) {
                if ($delivery_man->vehicle_id) {

                    $topic = 'delivery_man_' . $delivery_man->zone->id . '_' . $delivery_man->vehicle_id;
                } else {
                    $topic = $delivery_man->type == 'zone_wise' ? $delivery_man->zone->deliveryman_wise_topic : 'restaurant_dm_' . $delivery_man->store_id;
                }
                $zone_topic =  $delivery_man->type == 'zone_wise' ? $delivery_man->zone->deliveryman_wise_topic . '_push' : '';
            }
            return response()->json(['token' => $token, 'topic' => isset($topic) ? $topic : 'No_topic_found', 'zone_topic' =>  $zone_topic ?? ''], 200);
        } else {
            $errors = [];
            array_push($errors, ['code' => 'auth-001', 'message' => translate('Incorrect_credential,_please_try_again')]);
            return response()->json([
                'errors' => $errors
            ], 401);
        }
    }

    public function store(Request $request)
    {
        $lang = $request->header('X-LANG');
        if ($lang) App::setLocale($lang);
        $validator = Validator::make($request->all(), [
            'f_name' => 'required',
            'identity_type' => 'required|in:passport,driving_license,nid,residence',
            'identity_number' => 'required',
            'identity_image' => 'required',
            // 'driving_license_image' => 'required',
            // 'driver_license_image' => 'required',
            'email' => 'required|unique:delivery_men',
            'phone' => ['required', 'regex:/^\+966\d{9}$/', 'unique:delivery_men,phone'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'zone_id' => 'required',
        ], [
            'f_name.required' => translate('messages.first_name_is_required'),
            'zone_id.required' => trans('validation.zone_id_required'),

            'email.required' => trans('validation.email_required'),
            'email.unique' => trans('validation.email_unique'),
            'password.required' => trans('validation.password_required'),
            'password.min' => trans('validation.password_min'),
            'password.uncompromised' => trans('validation.password_uncompromised'),

            'phone.required' => trans('validation.phone_required'),
            'phone.regex' => trans('validation.phone_regex'),
            'phone.min' => trans('validation.phone_min'),
            'phone.max' => trans('validation.phone_max'),
            'phone.unique' => trans('validation.phone_unique'),

            'identity_image.required' => translate('messages.identity_image_required'),
            'identity_image.image' => translate('messages.identity_image_must_be_image'),
            'identity_image.mimes' => translate('messages.identity_image_mimes'),
            'identity_image.max' =>  translate('messages.identity_image_max_size'),

        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 400);
        }

        // Handle driver_license_image (single or multiple)
        $driverLicenseImageNames = [];
        $driverLicenseImages = $request->file('driver_license_image');
        if (!empty($driverLicenseImages)) {
            if (is_array($driverLicenseImages)) {
                foreach ($driverLicenseImages as $img) {
                    $licenseImage = $this->upload('delivery-man/driver-license', 'png', $img);
                    array_push($driverLicenseImageNames, ['img' => $licenseImage, 'storage' => Helpers::getDisk()]);
                }
            } else {
                $licenseImage = $this->upload('delivery-man/driver-license', 'png', $driverLicenseImages);
                array_push($driverLicenseImageNames, ['img' => $licenseImage, 'storage' => Helpers::getDisk()]);
            }
            $driverLicenseImage = json_encode($driverLicenseImageNames);
        } else {
            $driverLicenseImage = json_encode([]);
        }

        // Handle driving_license_image (single or multiple)
        $drivingLicenseImageNames = [];
        $drivingLicenseImages = $request->file('driving_license_image');
        if (!empty($drivingLicenseImages)) {
            if (is_array($drivingLicenseImages)) {
                foreach ($drivingLicenseImages as $img) {
                    $licenseImage = $this->upload('delivery-man/driving-license', 'png', $img);
                    array_push($drivingLicenseImageNames, ['img' => $licenseImage, 'storage' => Helpers::getDisk()]);
                }
            } else {
                $licenseImage = $this->upload('delivery-man/driving-license', 'png', $drivingLicenseImages);
                array_push($drivingLicenseImageNames, ['img' => $licenseImage, 'storage' => Helpers::getDisk()]);
            }
            $drivingLicenseImage = json_encode($drivingLicenseImageNames);
        } else {
            $drivingLicenseImage = json_encode([]);
        }

        // Handle identity_image (single or multiple)
        $identityImageNames = [];
        $identityImages = $request->file('identity_image');
        if (!empty($identityImages)) {
            if (is_array($identityImages)) {
                foreach ($identityImages as $img) {
                    $identityImage = $this->upload('delivery-man/', 'png', $img);
                    array_push($identityImageNames, ['img'=>$identityImage, 'storage'=> Helpers::getDisk()]);
                }
            } else {
                $identityImage = $this->upload('delivery-man/', 'png', $identityImages);
                array_push($identityImageNames, ['img'=>$identityImage, 'storage'=> Helpers::getDisk()]);
            }
            $identityImage = json_encode($identityImageNames);
        } else {
            $identityImage = json_encode([]);
        }

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }

        if ($request->has('image')) {
            $image_name = Helpers::upload('delivery-man/', 'png', $request->file('image'));
        } else {
            $image_name = 'def.png';
        }

        // $id_img_names = [];
        // if (!empty($request->file('identity_image'))) {
        //     foreach ($request->identity_image as $img) {
        //         $identity_image = Helpers::upload('delivery-man/', 'png', $img);
        //         array_push($id_img_names, ['img'=>$identity_image, 'storage'=> Helpers::getDisk()]);
        //     }
        //     $identity_image = json_encode($id_img_names);
        // } else {
        //     $identity_image = json_encode([]);
        // }

        $dm = new DeliveryMan();
        $dm->f_name = $request->f_name;
        $dm->l_name = $request->l_name;
        $dm->email = $request->email;
        $dm->phone = $request->phone;
        $dm->identity_number = $request->identity_number;
        $dm->identity_type = $request->identity_type;
        $dm->identity_image = $identityImage;
        $dm->driving_license_image = $drivingLicenseImage;
        $dm->driver_license_image = $driverLicenseImage;
        $dm->vehicle_id = $request->vehicle_id;
        $dm->image = $image_name;
        $dm->status = 0;
        $dm->active = 0;
        $dm->application_status = 'pending';
        $dm->zone_id = $request->zone_id;
        $dm->earning = 1;
        $dm->password = bcrypt($request->password);
        $dm->save();
        try {
            $admin = Admin::where('role_id', 1)->first();
            $mail_status = Helpers::get_mail_status('registration_mail_status_dm');
            if (config('mail.status') && $mail_status == '1' && Helpers::getNotificationStatusData('deliveryman', 'deliveryman_registration', 'mail_status')) {
                Mail::to($request->email)->send(new \App\Mail\DmSelfRegistration('pending', $dm->f_name . ' ' . $dm->l_name));
            }
            $mail_status = Helpers::get_mail_status('dm_registration_mail_status_admin');
            if (config('mail.status') && $mail_status == '1' && Helpers::getNotificationStatusData('admin', 'deliveryman_self_registration', 'mail_status')) {
                Mail::to($admin['email'])->send(new \App\Mail\DmRegistration('pending', $dm->f_name . ' ' . $dm->l_name));
            }
        } catch (\Exception $ex) {
            info($ex->getMessage());
        }

        return response()->json(['message' => translate('messages.deliveryman_added_successfully')], 200);
    }

public function status(Request $request)
{
    try {
        $validator = Validator::make($request->all(), [
            'phone' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation Error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $dm = DeliveryMan::where('phone', $request->phone)->first();

        if ($dm) {
            return response()->json([
                'success' => true,
                'message' => 'found',
                'name' => trim($dm->l_name . ' ' . $dm->f_name),
                'phone' => $dm->phone,
                'email' => $dm->email ?? '',
                'status' => $dm->application_status,
            ], 200);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'not found',
            ], 404);
        }

    } catch (\Exception $e) {

        Log::error('API Error in status(): ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Internal Server Error',

        ], 500);
    }
}

}
