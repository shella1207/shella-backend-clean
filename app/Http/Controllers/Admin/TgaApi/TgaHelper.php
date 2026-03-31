<?php
namespace App\Http\Controllers\Admin\TgaApi;

use Hamcrest\Arrays\IsArray;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Admin\TgaApi\ErrorCodeCheck;
use Illuminate\Http\Request;
use App\Models\TgaRequest;
use Illuminate\Support\Str;

class TGAHelper {


    public function formatPhoneNumber($phoneNumber)
    {
        if (Str::startsWith($phoneNumber, '+966')) {
            // Remove the country code "+966" (first 4 characters) and prefix with "0"
            return '0' . substr($phoneNumber, 4);
        }
        return $phoneNumber;
}
    public function getCategoryId($category){
        if ($category == 'ecommerce'){
            return 'oIcaYzeDfQQ=';
        }

        return 'A/VaSUhyG28=';
    }

    // public function getCategoryId($category){
    //     $bestMatch = 'A/VaSUhyG28=';

    //     $request = TgaRequest::where('lable', 'like', '%Categories&')
    //         ->orderBy('id', 'desc')
    //         ->first();

    //     if($request && $request->response){
    //         $response = $request->response;
    //     }else{
    //         $lookup = new TgaLookUpController();
    //         $response = $lookup->categoriesListLookUp();
    //     }

    //     if(isset($response['data']) && is_array($response['data'])){
    //         $highestSimilarity = 0;

    //         foreach ($response['data'] as $tgaCategory) {
    //             similar_text(strtolower($category), strtolower($tgaCategory['nameAr']), $percent);
    //             if ($percent > $highestSimilarity) {
    //                 $highestSimilarity = $percent;
    //                 $bestMatch = $tgaCategory['id'];
    //             }
    //         }
    //     }

    //     return $bestMatch;
    // }
    public function getDriverByIdNumber($idNumber){
        $request = TgaRequest::where('label', 'like', '%Create Driver%')
            ->whereJsonContains('payload->driver->idNumber', $idNumber)
            ->orderBy('id', 'desc')
            ->first();
        if($request && $request->response){
            $response = $request->response;
            if(isset($response['data']) && is_array($response['data'])){
                return $response['data'];
            }
        }else{
            $lookup = new TgaDriverController();
            $response = $lookup->getDriver($request()->merge(['idNumber' => $idNumber]));
            if(isset($response['data']) && is_array($response['data'])){
                return $response['data'];
            }
        }
    }
    public function getCarTypesId(){
        $request = TgaRequest::where('label', 'like', '%Car Types%')
            ->orderBy('id', 'desc')
            ->first();
        if($request && $request->response){
            $response = $request->response;
            if(isset($response['data']) && is_array($response['data'])){
                return $response['data'];
            }
        }else{
            $lookup = new TgaLookUpController();
            $response = $lookup->carTypesListLookUp();
            if(isset($response['data']) && is_array($response['data'])){
                return $response['data'];
            }else{
                $response = $response->toArray();
                return $response['data'];
            }
        }
    }
    public function getIdentityTypesId(){
        $request = TgaRequest::where('label', 'like', '%Identity Types%')
            ->orderBy('id', 'desc')
            ->first();
        if($request && $request->response){
            $response = $request->response;
            if(isset($response['data']) && is_array($response['data'])){
                return $response['data'];
            }
        }else{
            $lookup = new TgaLookUpController();
            $response = $lookup->identityTypesListLookUp();
            if(isset($response['data']) && is_array($response['data'])){
                return $response['data'];
            }
        }
    }
    public function getRegionIds(){
        $request = TgaRequest::where('label', 'like', '%Regions%')
            ->orderBy('id', 'desc')
            ->first();
        if($request && $request->response){
            $response = $request->response;
            if(isset($response['data']) && is_array($response['data'])){
                return $response['data'];
            }
        }else{
            $lookup = new TgaLookUpController();
            $response = $lookup->regionsListLookUp();
            if(isset($response['data']) && is_array($response['data'])){
                return $response['data'];
            }
        }
    }
    public function getRegionId($region){
        $request = TgaRequest::where('label', 'like', '%Regions%')
            ->orderBy('id', 'desc')
            ->first();
        if ($request && $request->response) {
            $response = $request->response;
            if (isset($response['data']) && is_array($response['data'])) {
                foreach ($response['data'] as $item) {
                    if (
                        stripos($region, $item['nameAr']) !== false ||
                        stripos($region, $item['nameEn']) !== false
                    ) {
                            return $item['id'];
                        }
                    }
                }
            }else{
                $lookup = new TgaLookUpController();
                $response = $lookup->regionsListLookUp();
                if (isset($response['data']) && is_array($response['data'])) {
                    foreach ($response['data'] as $item) {
                        if (
                            stripos($region, $item['nameAr']) !== false ||
                            stripos($region, $item['nameEn']) !== false
                        ) {
                                return $item['id'];
                            }
                        }
                    }
            }
        return 'ُError';
    }
    public function getCityId($regionId, $city){
        $request = TgaRequest::where('label', 'like', '%Cities%')
            ->whereJsonContains('payload->regionId', $regionId)
            ->orderBy('id', 'desc')
            ->first();
        if ($request && $request->response) {
            $response = $request->response;
            if (isset($response['data']) && is_array($response['data'])) {
                foreach ($response['data'] as $item) {
                    if (
                        stripos($city, $item['nameAr']) !== false ||
                        stripos($city, $item['nameEn']) !== false
                    ) {
                            return $item['id'];
                    }
                }
            }
        }else{
            $lookup = new TgaLookUpController();
            $response = $lookup->citiesListLookUp(request()->merge(['regionId' => $regionId]));
            if (isset($response['data']) && is_array($response['data'])) {
                foreach ($response['data'] as $item) {
                    if (
                        stripos($city, $item['nameAr']) !== false ||
                        stripos($city, $item['nameEn']) !== false
                    ) {
                            return $item['id'];
                        }
                    }
                }
        }
        return 'Not Found';
    }
    public function getAuthorityId($module_type){
        $request = TgaRequest::where('label', 'like', '%Authorities%')
            ->orderBy('id', 'desc')
            ->first();
            if ($request && $request->response) {
                $response = $request->response;
                if (isset($response['data']) && is_array($response['data'])) {
                    foreach ($response['data'] as $item) {
                        if (
                            stripos($module_type, $item['nameAr']) !== false ||
                            stripos($module_type, $item['nameEn']) !== false
                        ) {
                                return $item['id'];
                            }
                        }
                    }
                    return 'K752JTDp22o=';
                }
            else{
                $lookup = new TgaLookUpController();
                $response = $lookup->authoritiesLookUp();
                if (isset($response['data']) && is_array($response['data'])) {
                    foreach ($response['data'] as $item) {
                        if (
                            stripos($module_type, $item['nameAr']) !== false ||
                            stripos($module_type, $item['nameEn']) !== false
                        ) {
                                return $item['id'];
                            }
                        }
                    }
            }
            return 'Not Found';
    }

}
