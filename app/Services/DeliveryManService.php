<?php

namespace App\Services;
use App\CentralLogics\Helpers;
use App\Traits\FileManagerTrait;
use Illuminate\Support\Facades\Storage;
use PhpParser\Node\Expr\Cast\Object_;

class DeliveryManService
{
    use FileManagerTrait;

    public function getAddData(Object $request): array
    {
        if ($request->has('image')) {
            $imageName = $this->upload('delivery-man/', 'png', $request->file('image'));
        } else {
            $imageName = 'def.png';
        }
        if($request->has('driver-license-image')){
            $driverLicenseImage = $this->upload('delivery-man/driver-license', 'png', $request->file('driver-license-image'));
        }

        $driverLicenseImageNames = [];
        if (!empty($request->file('driver_license_image'))) {
            foreach ($request->driver_license_image as $img) {
                $licenseImage = $this->upload('delivery-man/driver-license', 'png', $img);
                array_push($driverLicenseImageNames, ['img' => $licenseImage, 'storage' => Helpers::getDisk()]);
            }
            $driverLicenseImage = json_encode($driverLicenseImageNames);
        } else {
            $driverLicenseImage = json_encode([]);
        }

        if($request->has('driving-license-image')){
            $drivingLicenseImage = $this->upload('delivery-man/driving-license', 'png', $request->file('driving-license-image'));
        }

        $drivingLicenseImageNames = [];
        if (!empty($request->file('driving_license_image'))) {
            foreach ($request->driving_license_image as $img) {
                $licenseImage = $this->upload('delivery-man/driving-license', 'png', $img);
                array_push($drivingLicenseImageNames, ['img' => $licenseImage, 'storage' => Helpers::getDisk()]);
            }
            $drivingLicenseImage = json_encode($drivingLicenseImageNames);
        } else {
            $drivingLicenseImage = json_encode([]);
        }

        $identityImageNames = [];
        if (!empty($request->file('identity_image'))) {
            foreach ($request->identity_image as $img) {
                $identityImage = $this->upload('delivery-man/', 'png', $img);
                array_push($identityImageNames, ['img'=>$identityImage, 'storage'=> Helpers::getDisk()]);
            }
            $identityImage = json_encode($identityImageNames);
        } else {
            $identityImage = json_encode([]);
        }

        return [
            'f_name' => $request->f_name,
            'l_name' => $request->l_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'identity_number' => $request->identity_number,
            'identity_type' => $request->identity_type,
            'vehicle_id' => $request->vehicle_id,
            'zone_id' => $request->zone_id,
            'identity_image' => $identityImage,
            'image' => $imageName,
            'driving_license_image' => $drivingLicenseImage,
            'driver_license_image' => $driverLicenseImage,
            'active' => 0,
            'earning' => $request->earning,
            'delivery_company_id' => $request->earning == 2?  $request->delivery_company_id : null,
            'application_status' => 'pending',
            'password' => bcrypt($request->password),
        ];
    }

    public function getUpdateData(Object $request, Object $deliveryMan): array
    {
        if ($request->has('image')) {
            $imageName = $this->updateAndUpload('delivery-man/', $deliveryMan->image, 'png', $request->file('image'));
        } else {
            $imageName = $deliveryMan['image'];
        }

        if ($request->has('driving_license_image')){
            foreach (json_decode($deliveryMan['driving_license_image'], true) as $img) {

                Helpers::check_and_delete('delivery-man/driving-license' , $img);

            }
            $imgKeeper = [];
            foreach ($request->driving_license_image as $img) {
                $drivingLicenseImage = $this->upload('delivery-man/driving-license', 'png', $img);
                array_push($imgKeeper, ['img'=>$drivingLicenseImage, 'storage'=> Helpers::getDisk()]);
            }
            $drivingLicenseImage = json_encode($imgKeeper);
        } else {
            $drivingLicenseImage = $deliveryMan['driving_license_image'];
        }

        if ($request->has('driver_license_image')){
            foreach (json_decode($deliveryMan['driver_license_image'], true) as $img) {

                Helpers::check_and_delete('delivery-man/driver-license' , $img);

            }
            $imgKeeper = [];
            foreach ($request->driver_license_image as $img) {
                $driverLicenseImage = $this->upload('delivery-man/driver-license', 'png', $img);
                array_push($imgKeeper, ['img'=>$driverLicenseImage, 'storage'=> Helpers::getDisk()]);
            }
            $driverLicenseImage = json_encode($imgKeeper);
        } else {
            $driverLicenseImage = $deliveryMan['driver_license_image'];
        }

        if ($request->has('identity_image')){
            foreach (json_decode($deliveryMan['identity_image'], true) as $img) {

                Helpers::check_and_delete('delivery-man/' , $img);

            }
            $imgKeeper = [];
            foreach ($request->identity_image as $img) {
                $identityImage = $this->upload('delivery-man/', 'png', $img);
                array_push($imgKeeper, ['img'=>$identityImage, 'storage'=> Helpers::getDisk()]);
            }
            $identityImage = json_encode($imgKeeper);
        } else {
            $identityImage = $deliveryMan['identity_image'];
        }

        return [
            "f_name" => $request->f_name,
            "l_name" => $request->l_name,
            "email" => $request->email,
            "phone" => $request->phone,
            "identity_number" => $request->identity_number,
            "vehicle_id" => $request->vehicle_id,
            "identity_type" => $request->identity_type,
            "zone_id" => $request->zone_id,
            "identity_image" => $identityImage,
            'driving_license_image' => $drivingLicenseImage,
            'driver_license_image' => $driverLicenseImage,
            "image" => $imageName,
            "earning" => $request->earning,
            'delivery_company_id' => $request->earning == 2?  $request->delivery_company_id : null,
            "password" => strlen($request->password)>1?bcrypt($request->password):$deliveryMan['password'],
            "application_status" => $request->application_status ? $request->application_status : (in_array($deliveryMan['application_status'], ['pending','denied']) ? 'approved' : $deliveryMan['application_status']),
            "status" => in_array($deliveryMan['application_status'], ['pending','denied']) ? 1 : $deliveryMan['status'],
        ];
    }

}
