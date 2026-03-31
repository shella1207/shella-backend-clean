<?php
namespace App\Http\Controllers\Admin\TgaApi;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Admin\TgaApi\ErrorCodeCheck;
use Illuminate\Http\Request;
use function PHPUnit\Framework\isEmpty;
use App\Models\TgaRequest;
use App\Jobs\SendTgaRequestJob;

class TgaDriverController
{
    public $model = 'driver';
    public function getDriverView(){
        return view('admin-views.tga.driver.get');
    }

    public function createDriverView(){
        return view('admin-views.tga.driver.create');
    }

    public function editDriverView(){
        return view('admin-views.tga.driver.edit');
    }

    public function deactivateDriverView(){
        return view('admin-views.tga.driver.deactivate');
    }

    public function getDriverJob(Request $request)
    {
        $mode = config('tga.mode');
        $endpoint = 'Driver/get'; // Ensure correct endpoint (case-sensitive)
        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'idNumber' => $request->idNumber,
        ];
        SendTgaRequestJob::dispatch('Driver Get', $endpoint, $payload, $this->model, $mode);

    }
    public function getDriver(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Driver/get'; // Ensure correct endpoint (case-sensitive)
        $url = $baseUrl . $endpoint;
        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'idNumber' => $request->idNumber,
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Driver Get',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => $body,
                'success' => $body['status'] == 'true',
                'error_code' => $body['status'] != 'true' ? $body['errorCodes'][0] : null,
                'error_message' => $body['status'] != 'true' ? ErrorCodeCheck::getErrorMessage($body['errorCodes'][0]) : null,
            ]);
            Log::channel('tga')->info('Driver Get Response', $body);

            if ($body['status'] != 'true') {
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return response()->json([
                    'status' => false,
                    'errorCode' => $firstCode,
                    'message' => $message
                ]);
            }

            return response()->json([
                'status' => true,
                'data' => $body['data']
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Driver Get',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            return response()->json([
                'status' => false,
                'error' => 'Request fffffailed',
                'message' => $e->getMessage()
            ]);
        }
    }

    public function createDriverJob(String $driverId, String $identityTypeId,String $idNumber, String $dateOfBirth, String $registrationDate,
    String $mobile, String $regionId, String $cityId, String $carTypeId, String $carNumber, String $vehicleSequenceNumber)
    {
        $mode = config('tga.mode');
        $endpoint = 'Driver/create';

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'driver' => [
                'identityTypeId' => $identityTypeId,
                'idNumber'       => $idNumber,
                'dateOfBirth'    => $dateOfBirth,
                'registrationDate' => $registrationDate,
                'mobile'         => $mobile,
                'regionId'       => $regionId,
                'cityId'         => $cityId,
                'carTypeId'      => $carTypeId,
                'carNumber'      => $carNumber,
                'vehicleSequenceNumber' => $vehicleSequenceNumber
            ],
        ];
        SendTgaRequestJob::dispatch('Create Driver (Auto)', $driverId, $endpoint, $payload, $this->model, $mode);

    }
    public function createDriver(Request $request)
    {
        // dd($request->all());
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Driver/create';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'driver' => [
                'identityTypeId' => $request->identityTypeId,
                'idNumber'       => $request->idNumber,
                'dateOfBirth'    => $request->dateOfBirth,
                'registrationDate' => $request->registrationDate,
                'mobile'         => $request->mobile,
                'regionId'       => $request->regionId,
                'cityId'         => $request->cityId,
                'carTypeId'      => $request->carTypeId,
                'carNumber'      => $request->carNumber,
                'vehicleSequenceNumber' => $request->vehicleSequenceNumber
            ],
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Driver Create',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => $body,
                'success' => $body['status'] == 'true',
                'error_code' => $body['status'] != 'true' ? $body['errorCodes'][0] : null,
                'error_message' => $body['status'] != 'true' ? ErrorCodeCheck::getErrorMessage($body['errorCodes'][0]) : null,
            ]);
            Log::channel('tga')->info('Driver Create Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return response()->json([
                    'status' => false,
                    'errorCode' => $firstCode,
                    'message' => $message
                ]);
            }

            return response()->json([
                'status' => true,
                'data' => $body['data']
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Driver Create',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('Driver Create Error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ]);
        }
    }

    public function editDriverJob(String $refrenceCode, String $driverId, String $identityTypeId,String $idNumber, String $dateOfBirth, String $registrationDate,
    String $mobile, String $regionId, String $cityId, String $carTypeId, String $carNumber, String $vehicleSequenceNumber)
    {
        $mode = config('tga.mode');
        $endpoint = 'Driver/edit';

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'driver' => [
                'refrenceCode' => $refrenceCode,
                'identityTypeId' => $identityTypeId,
                'idNumber'       => $idNumber,
                'dateOfBirth'    => $dateOfBirth,
                'registrationDate' => $registrationDate,
                'mobile'         => $mobile,
                'regionId'       => $regionId,
                'cityId'         => $cityId,
                'carTypeId'      => $carTypeId,
                'carNumber'      => $carNumber,
                'vehicleSequenceNumber' => $vehicleSequenceNumber
            ],
        ];
        SendTgaRequestJob::dispatch('Edit Driver (Auto)', $driverId, $endpoint, $payload, $this->model, $mode);

    }
    public function editDriver(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Driver/edit';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'driver' => [
                'refrenceCode' => $request->refrenceCode,
                'identityTypeId' => $request->identityTypeId,
                'idNumber'       => $request->idNumber,
                'dateOfBirth'    => $request->dateOfBirth,
                'registrationDate' => $request->registrationDate,
                'mobile'         => $request->mobile,
                'regionId'       => $request->regionId,
                'cityId'         => $request->cityId,
                'carTypeId'      => $request->carTypeId,
                'carNumber'      => $request->carNumber,
                'vehicleSequenceNumber' => $request->vehicleSequenceNumber
            ],
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Driver Edit',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => $body,
                'success' => $body['status'] == 'true',
                'error_code' => $body['status'] != 'true' ? $body['errorCodes'][0] : null,
                'error_message' => $body['status'] != 'true' ? ErrorCodeCheck::getErrorMessage($body['errorCodes'][0]) : null,
            ]);
            Log::channel('tga')->info('Driver Edit Response', $body);
            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return response()->json([
                    'status' => false,
                    'errorCode' => $firstCode,
                    'message' => $message
                ]);
            }

            return response()->json([
                'status' => true,
                'data' => $body['data']
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Driver Edit',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('Driver Edit Error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ]);
        }
    }

    public function deactivateDriverJob(Request $request)
    {
        $mode = config('tga.mode');
        $endpoint = 'Driver/deActivate';

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => $credential,
            'idNumber' => $request->idNumber,
        ];

        SendTgaRequestJob::dispatch('Driver Deactivate (Auto)', $request->id, $endpoint, $payload, $this->model, $mode);
    }
    public function deactivateDriver(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Driver/deActivate';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => $credential,
            'idNumber' => $request->idNumber,
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Driver Deactivate',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => $body,
                'success' => $body['status'] == 'true',
                'error_code' => $body['status'] != 'true' ? $body['errorCodes'][0] : null,
                'error_message' => $body['status'] != 'true' ? ErrorCodeCheck::getErrorMessage($body['errorCodes'][0]) : null,
            ]);
            Log::channel('tga')->info('Driver Deactivate Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return response()->json([
                    'status' => false,
                    'errorCode' => $firstCode,
                    'message' => $message
                ]);
            }

            return response()->json([
                'status' => true,
                'data' => $body['data']
            ]);
            } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Driver Deactivate',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('Driver Deactivate Error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ]);
        }
    }


}
