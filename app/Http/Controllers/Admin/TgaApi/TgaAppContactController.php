<?php
namespace App\Http\Controllers\Admin\TgaApi;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Admin\TgaApi\ErrorCodeCheck;
use Illuminate\Http\Request;
use App\Models\TgaRequest;

class TgaAppContactController
{
    public $model = 'AppContact';
    public function setAppContactView(){
        return view('admin-views.tga.app-contact.set');
    }
    public function getAppContactView(){
        return view('admin-views.tga.app-contact.get');
    }
    public function setAppContact(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'app/contact-info';
        $url = $baseUrl . $endpoint;
        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'appContactInfo' => [
                'responsibleName' => $request->responsibleName,
                'responsibleEmail' => $request->responsibleEmail,
                'responsibleMobileNumber' => $request->responsibleMobileNumber,
                'technicalName' => $request->technicalName,
                'technicalEmail' => $request->technicalEmail,
                'technicalMobileNumber' => $request->technicalMobileNumber
            ],
        ];
        try {
            $response = Http::post($url, $payload);
            $body = $response->json();

            TgaRequest::create([
                'label' => 'Set App Contact Info',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => $body,
                'success' => !isset($body['status']) || $body['status'], // Success requests don't return 'status' key
                'error_code' => isset($body['status']) ? $body['errorCodes'][0] : null,
                'error_message' => isset($body['status']) ? ErrorCodeCheck::getErrorMessage($body['errorCodes'][0]) : null,
            ]);
            Log::channel('tga')->info('Contact Info Set Successful, No response returned. Payload', $payload);

            if(isset($body)){
                if (isset($body['status'])) {
                    // Error occurred
                    $firstCode = $body['errorCodes'][0] ?? null;
                    $message = ErrorCodeCheck::getErrorMessage($firstCode);

                    return response()->json([
                        'status' => false,
                        'message' => $message,
                        'errorCode' => $firstCode,
                    ]);
                }

                return response()->json([
                    'status' => true,
                    'data' => $body['data'],
                ]);
            }
            if ($response->successful()) {
                return response()->json([
                    'status' => true,
                    'message' => 'Contact info submitted successfully.',
                ]);
            }
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Set App Contact Info',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::error('TGA API Contact Info Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function getAppContact(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'app/contact-info/get';
        $url = $baseUrl . $endpoint;
        $credential = config("tga.credential.$mode");

        $payload = [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Get App Contact Info',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => $body,
                'success' => !isset($body['status']) || $body['status'], // Success requests don't return 'status' key
                'error_code' => isset($body['status']) ? $body['errorCodes'][0] : null,
                'error_message' => isset($body['status']) ? ErrorCodeCheck::getErrorMessage($body['errorCodes'][0]) : null,
            ]);
            Log::channel('tga')->info('GetContactInfo Response', $body);
            if (isset($body['status'])) {
                if ($body['status']!= 'true') {
                    // Error occurred
                    $firstCode = $body['errorCodes'][0] ?? null;
                    $message = ErrorCodeCheck::getErrorMessage($firstCode);

                    return [
                        'status' => false,
                        'message' => $message,
                        'errorCode' => $firstCode,
                    ];
                }
            }
            return response()->json([
                'status' => true,
                'data' => $body,
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Get App Contact Info',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('GetContactInfo Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }
}
