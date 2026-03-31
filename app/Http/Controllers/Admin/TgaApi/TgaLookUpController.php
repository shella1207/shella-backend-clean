<?php
namespace App\Http\Controllers\Admin\TgaApi;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Admin\TgaApi\ErrorCodeCheck;
use Illuminate\Http\Request;
use App\Models\TgaRequest;
use App\Http\Controllers\Admin\TgaApi\TgaHelper;

class TgaLookUpController
{
    public $model = 'lookup';

    public function lookupView()
    {
        return view('admin-views.tga.lookup.panel');
    }

    public function getCitiesByRegionId(Request $request){
        $regionId = str_replace(' ', '+', $request->regionId);
        $lookup = TgaRequest::where('label', 'like', '%Cities%')
            ->whereJsonContains('payload->regionId', $regionId)
            ->orderBy('id', 'asc')
            ->first();
        if($lookup && $lookup->response){
            $response = $lookup->response;
            if(isset($response['data']) && is_array($response['data'])){
                return $response['data'];
            }
        }else{
            $response = $this->citiesListLookUp($request);
            // Normalize the response to an array
            if ($response instanceof \Illuminate\Http\JsonResponse) {
                $response = $response->getData(true); // Convert JsonResponse to array
            }

            // Now it's safe to access $response['data']
            if (isset($response['data']) && is_array($response['data'])) {
                Log::info('Response', $response['data']);
                return $response['data'];}
        }
        return [];
    }
    public function authoritiesLookUp()
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Lookup/authorities-list';
        $url = $baseUrl . $endpoint;
        $credential = config("tga.credential.$mode");

        $payload = [
            'companyName' => $credential['companyName'],
            'password' => $credential['password'],
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();

            TgaRequest::create([
                'label' => 'Authorities Lookup',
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

            Log::channel('tga')->info('AuthoritiesLookUp Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return [
                    'status' => false,
                    'message' => $message,
                    'errorCode' => $firstCode,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => $body['data'] ?? [],
            ]);
        } catch (\Exception $e) {
            Log::channel('tga')->error('AuthoritiesLookUp Error: ' . $e->getMessage());
            TgaRequest::create([
                'label' => 'Authorities Lookup',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function cancellationReasonsListLookUp()
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Lookup/cancellation-reasons-list';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'companyName' => $credential['companyName'],
            'password' => $credential['password'],
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();

            TgaRequest::create([
                'label' => 'Cancellation Reasons Lookup',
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

            Log::channel('tga')->info('CancellationReasonsListLookUp Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return [
                    'status' => false,
                    'message' => $message,
                    'errorCode' => $firstCode,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => $body['data'] ?? [],
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Cancellation Reasons Lookup',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('CancellationReasonsListLookUp Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function regionsListLookUp()
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Lookup/regions-list';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'companyName' => $credential['companyName'],
            'password' => $credential['password'],
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Regions Lookup',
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
            Log::channel('tga')->info('RegionsListLookUp Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return [
                    'status' => false,
                    'message' => $message,
                    'errorCode' => $firstCode,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => $body['data'] ?? [],
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Regions Lookup',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('RegionsListLookUp Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function categoriesListLookUp()
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Lookup/categories-list';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'companyName' => $credential['companyName'],
            'password' => $credential['password'],

        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Categories Lookup',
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
            Log::channel('tga')->info('CategoriesListLookUp Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return [
                    'status' => false,
                    'message' => $message,
                    'errorCode' => $firstCode,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => $body['data'] ?? [],
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Categories Lookup',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('CategoriesListLookUp Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function identityTypesListLookUp()
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Lookup/identity-types-list';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'companyName' => $credential['companyName'],
            'password' => $credential['password'],
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();

            TgaRequest::create([
                'label' => 'Identity Types Lookup',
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
            Log::channel('tga')->info('IdentityTypesListLookUp Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return [
                    'status' => false,
                    'message' => $message,
                    'errorCode' => $firstCode,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => $body['data'] ?? [],
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Identity Types Lookup',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('IdentityTypesListLookUp Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function paymentMethodsListLookUp()
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Lookup/payment-methods-list';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'companyName' => $credential['companyName'],
            'password' => $credential['password'],
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Payment Methods Lookup',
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
            Log::channel('tga')->info('PaymentMethodsListLookUp Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return [
                    'status' => false,
                    'message' => $message,
                    'errorCode' => $firstCode,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => $body['data'] ?? [],
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Payment Methods Lookup',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('PaymentMethodsListLookUp Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function carTypesListLookUp()
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Lookup/car-types-list';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'companyName' => $credential['companyName'],
            'password' => $credential['password'],
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Car Types Lookup',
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
            Log::channel('tga')->info('CarTypesList Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return [
                    'status' => false,
                    'message' => $message,
                    'errorCode' => $firstCode,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => $body['data'] ?? [],
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Car Types Lookup',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('CarTypesList Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function countriesListLookUp()
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Lookup/countries-list';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'companyName' => $credential['companyName'],
            'password' => $credential['password'],
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Countries Lookup',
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
            Log::channel('tga')->info('CountriesList Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return [
                    'status' => false,
                    'message' => $message,
                    'errorCode' => $firstCode,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => $body['data'] ?? [],
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Countries Lookup',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('CountriesList Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function citiesListLookUp(Request $request)
    {
        $regionId = str_replace(' ', '+', $request->regionId);
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Lookup/cities-list';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password' => $credential['password'],
            ],
            'regionId' => $regionId
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Cities Lookup',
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

            Log::channel('tga')->info('CitiesListLookUp Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return [
                    'status' => false,
                    'message' => $message,
                    'errorCode' => $firstCode,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => $body['data'] ?? [],
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Cities Lookup',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('CitiesListLookUp Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }
}
