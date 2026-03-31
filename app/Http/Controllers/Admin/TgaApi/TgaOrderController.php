<?php
namespace App\Http\Controllers\Admin\TgaApi;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Admin\TgaApi\ErrorCodeCheck;
use Illuminate\Http\Request;
use App\Models\TgaRequest;
use App\Jobs\SendTgaRequestJob;

class TgaOrderController
{
    public $model = 'order';
    public function getOrderView(){
        return view('admin-views.tga.order.get');
    }
    public function createOrderView(){
        return view('admin-views.tga.order.create');
    }
    public function acceptOrderView(){
        return view('admin-views.tga.order.accept');
    }
    public function rejectOrderView(){
        return view('admin-views.tga.order.reject');
    }
    public function executeOrderView(){
        return view('admin-views.tga.order.execute');
    }
    public function cancelOrderView(){
        return view('admin-views.tga.order.cancel');
    }
    public function assignOrderView(){
        return view('admin-views.tga.order.assign');
    }
    public function editAddressView(){
        return view('admin-views.tga.order.edit-address');
    }
    public function getOrderJob(String $refrenceCode)
    {
        $mode = config('tga.mode');
        $endpoint = 'Order/get';

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'refrenceCode' => $refrenceCode,
        ];
        SendTgaRequestJob::dispatch('Get Order', $endpoint, $payload, $this->model, $mode);

    }
    public function getOrder(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Order/get';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'refrenceCode' => $request->refrenceCode,
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Get Order',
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
            Log::channel('tga')->info('GetOrder Response', $body);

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
                'label' => 'Get Order',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('GetOrder Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }
    public function createOrderJob(String $orderNumber, String $orderDate, String $recipientMobileNumber, String $storetName, String $storeLocation, String $regionId, String $cityId, String $deliveryTime, String $authorityId, String $categoryId, String $coordinates)
    {
        $mode = config('tga.mode');
        $endpoint = 'Order/create';

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password' => $credential['password'],
            ],
            'order' => [
                'orderNumber' => $orderNumber,
                'orderDate' => $orderDate,
                'recipientMobileNumber' => $recipientMobileNumber,
                'storetName' => $storetName,
                'storeLocation' => $storeLocation,
                'regionId' => $regionId,
                'cityId' => $cityId,
                'deliveryTime' => $deliveryTime,
                'authorityId' => $authorityId,
                'categoryId' => $categoryId,
                'coordinates' => $coordinates,
            ]
        ];
        SendTgaRequestJob::dispatch('Create Order (Auto)', $orderNumber, $endpoint, $payload, $this->model, $mode);

    }
    public function createOrder(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Order/create';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'order' => [
                'orderNumber' => $request->orderNumber,
                'orderDate' => $request->orderDate,
                'recipientMobileNumber' => $request->recipientMobileNumber,
                'storetName' => $request->storetName,
                'storeLocation' => $request->storeLocation,
                'regionId' => $request->regionId,
                'cityId' => $request->cityId,
                'deliveryTime' => $request->deliveryTime,
                'authorityId' => $request->authorityId,
                'categoryId' => $request->categoryId,
                'coordinates' => $request->coordinates,
            ]
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Create Order',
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
            Log::channel('tga')->info('CreateOrder Response', $body);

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
                'label' => 'Create Order',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('CreateOrder Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function acceptOrderJob(String $order_id, String $referenceCode, String $acceptanceDateTime)
    {
        $mode = config('tga.mode');
        $endpoint = 'Order/accept';

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'referenceCode' => $referenceCode,
            'acceptanceDateTime' => $acceptanceDateTime
        ];
        SendTgaRequestJob::dispatch('Confirm Order (Auto)',$order_id, $endpoint, $payload, $this->model, $mode);

    }

    public function acceptOrder(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Order/accept';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'referenceCode' => $request->referenceCode,
            'acceptanceDateTime' => $request->acceptanceDateTime
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Accept Order',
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
            Log::channel('tga')->info('AcceptOrder Response', $body);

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
                'label' => 'Accept Order',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('AcceptOrder Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function rejectOrderJob(String $referenceCode)
    {
        $mode = config('tga.mode');
        $endpoint = 'Order/reject';

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'referenceCode' => $referenceCode
        ];
        SendTgaRequestJob::dispatch('Reject Order', $endpoint, $payload, $this->model, $mode);

    }
    public function rejectOrder(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Order/reject';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'referenceCode' => $request->referenceCode
            ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Reject Order',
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
            Log::channel('tga')->info('RejectOrder Response', $body);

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
                'label' => 'Reject Order',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('RejectOrder Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function executeOrderJob(String $orderId, $referenceCode, String $executionTime , String $paymentMethodId, String $price, String $priceWithoutDelivery, String $deliveryPrice, String $driverIncome)
    {
        $mode = config('tga.mode');
        $endpoint = 'Order/execute';

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'orderExecutionData' => [
                'referenceCode' => $referenceCode,
                'executionTime' => $executionTime,
                'paymentMethodId' => $paymentMethodId,
                'price' => $price,
                'priceWithoutDelivery' => $priceWithoutDelivery,
                'deliveryPrice' => $deliveryPrice,
                'driverIncome' => $driverIncome
            ]
        ];
        SendTgaRequestJob::dispatch('Execute/Process Order (Auto)', $orderId, $endpoint, $payload, $this->model, $mode);


    }
    public function executeOrder(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Order/execute';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'orderExecutionData' => [
                'referenceCode' => $request->referenceCode,
                'deliveryTime' => $request->deliveryTime,
                'paymentMethodId' => $request->paymentMethodId,
                'price' => $request->price,
                'priceWithoutDelivery' => $request->priceWithoutDelivery,
                'deliveryPrice' => $request->deliveryPrice,
                'driverIncome' => $request->driverIncome
            ]
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Execute Order',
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
            Log::channel('tga')->info('ExecuteOrder Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return [
                    'status' => false,
                    'errorCode' => $firstCode,
                    'message' => $message,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => $body['data']
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Execute Order',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('ExecuteOrder Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function cancelOrderJob(String $referenceCode, String $orderId, String $canelationReasonId)
    {
        $mode = config('tga.mode');
        $endpoint = 'Order/cancel';

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'orderId' => $referenceCode,
            'cancelationReasonId'=> $canelationReasonId
        ];
        SendTgaRequestJob::dispatch('Cancel Order', $orderId, $endpoint, $payload, $this->model, $mode);

    }
    public function cancelOrder(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Order/cancel';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'orderId' => $request->orderId,
            'cancelationReasonId'=> $request->cancelationReasonId
            ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Cancel Order',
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
            Log::channel('tga')->info('CancelOrder Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return [
                    'status' => false,
                    'errorCode' => $firstCode,
                    'message' => $message,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => $body['data']
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Cancel Order',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('CancelOrder Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function assignOrderJob(String $orderId, $referenceCode, String $idNumber)
    {
        $mode = config('tga.mode');
        $endpoint = 'Order/assign-driver-to-order';

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'referenceCode' => $referenceCode,
            'idNumber'=> $idNumber
        ];

        SendTgaRequestJob::dispatch('Assign Order to (Auto)',$orderId,  $endpoint, $payload, $this->model, $mode);
    }
    public function assignOrder(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Order/assign-driver-to-order';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'referenceCode' => $request->referenceCode,
            'idNumber'=> $request->idNumber
            ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Assign Order',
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
            Log::channel('tga')->info('OrderAssignToDriver Response', $body);

            if ($body['status'] != 'true') {
                // Error occurred
                $firstCode = $body['errorCodes'][0] ?? null;
                $message = ErrorCodeCheck::getErrorMessage($firstCode);

                return [
                    'status' => false,
                    'errorCode' => $firstCode,
                    'message' => $message,
                ];
            }

            return response()->json([
                'status' => true,
                'data' => $body['data']
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Assign Order',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('OrderAssignToDriver Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }

    public function editAddressJob(String $orderId, String $referenceCode,String  $regionId, String $cityId, String $coordinates, String $storeLocation)
    {
        $mode = config('tga.mode');
        $endpoint = 'Order/edit-order-delivery-address';

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'deliveryInfo' => [
                    'referenceCode' => $referenceCode,
                    'regionId' => $regionId,
                    'cityId' => $cityId,
                    'coordinates' => $coordinates,
                    'storeLocation' => $storeLocation,
                ]
        ];
        SendTgaRequestJob::dispatch('Edit Order Delivery Address (Auto)', $orderId, $endpoint, $payload, $this->model, $mode);

    }
    public function editAddress(Request $request)
    {
        $mode = config('tga.mode');
        $baseUrl = config("tga.base_urls.$mode");
        $endpoint = 'Order/edit-order-delivery-address';
        $url = $baseUrl . $endpoint;

        $credential = config("tga.credential.$mode");

        $payload = [
            'credential' => [
                'companyName' => $credential['companyName'],
                'password'    => $credential['password'],
            ],
            'deliveryInfo' => [
                    'referenceCode' => $request->referenceCode,
                    'regionId' => $request->regionId,
                    'cityId' => $request->cityId,
                    'coordinates' => $request->coordinates,
                    'storeLocation' => $request->storeLocation,
                    ]
        ];

        try {
            $response = Http::post($url, $payload);
            $body = $response->json();
            TgaRequest::create([
                'label' => 'Edit Order Delivery Address',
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
            Log::channel('tga')->info('OrderEditDeliveryAddress Response', $body);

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
                'data' => $body['data']
            ]);
        } catch (\Exception $e) {
            TgaRequest::create([
                'label' => 'Edit Order Delivery Address',
                'model' => $this->model,
                'mode' => $mode,
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'payload' => $payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Log::channel('tga')->error('OrderEditDeliveryAddress Error: ' . $e->getMessage());
            return [
                'status' => false,
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ];
        }
    }
}
