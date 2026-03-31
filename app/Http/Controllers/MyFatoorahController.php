<?php

namespace App\Http\Controllers;

use App\Services\MyFatoorahService;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * MyFatoorahController
 * 
 * Handles MyFatoorah payment processing for both web and API
 * Provides endpoints for Flutter app integration
 */
class MyFatoorahController extends Controller
{
    private $myFatoorahService;

    public function __construct(MyFatoorahService $myFatoorahService)
    {
        $this->myFatoorahService = $myFatoorahService;
    }

    /**
     * Create payment link for Flutter app
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createPaymentLink(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|string',
                'amount' => 'required|numeric|min:0.01',
                'currency' => 'string|in:KWD,SAR,AED,BHD,OMR,QAR,EGP',
                'customer_name' => 'required|string|max:255',
                'customer_email' => 'required|email|max:255',
                'customer_phone' => 'required|string|max:20',
                'country_code' => 'string|max:5',
                'items' => 'array',
                'items.*.name' => 'required|string',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.price' => 'required|numeric|min:0.01'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $orderData = [
                'order_id' => $request->order_id,
                'amount' => $request->amount,
                'currency' => $request->currency ?? 'KWD',
                'callback_url' => $request->callback_url ?? url('/api/v1/payment/myfatoorah/success'),
                'error_url' => $request->error_url ?? url('/api/v1/payment/myfatoorah/error'),
                'items' => $request->items ?? []
            ];

            $customerData = [
                'name' => $request->customer_name,
                'email' => $request->customer_email,
                'phone' => $request->customer_phone,
                'country_code' => $request->country_code ?? '965'
            ];

            $result = $this->myFatoorahService->createPaymentLink($orderData, $customerData);

            return response()->json([
                'success' => true,
                'message' => 'Payment link created successfully',
                'data' => [
                    'invoice_id' => $result['InvoiceId'],
                    'payment_url' => $result['InvoiceURL'],
                    'order_id' => $request->order_id
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('MyFatoorah Payment Link Creation Error', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create payment link',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available payment methods
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPaymentMethods(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'amount' => 'required|numeric|min:0.01',
                'currency' => 'string|in:KWD,SAR,AED,BHD,OMR,QAR,EGP'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $methods = $this->myFatoorahService->getAvailablePaymentMethods(
                $request->amount,
                $request->currency ?? 'KWD'
            );

            // Log warning if no methods returned (might indicate API issue)
            if (empty($methods)) {
                Log::warning('MyFatoorah: No payment methods returned', [
                    'amount' => $request->amount,
                    'currency' => $request->currency ?? 'KWD',
                    'api_token_set' => !empty(config('myfatoorah.api_token')),
                    'mode' => config('myfatoorah.mode')
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment methods retrieved successfully',
                'data' => $methods,
                'count' => count($methods) // Add count for debugging
            ]);

        } catch (\Exception $e) {
            Log::error('MyFatoorah Get Payment Methods Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get payment methods',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process payment with selected method
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function processPayment(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|string',
                'amount' => 'required|numeric|min:0.01',
                'currency' => 'string|in:KWD,SAR,AED,BHD,OMR,QAR,EGP',
                'payment_method_id' => 'required|integer',
                'customer_name' => 'required|string|max:255',
                'customer_email' => 'required|email|max:255',
                'customer_phone' => 'required|string|max:20',
                'country_code' => 'string|max:5',
                'items' => 'array',
                'items.*.name' => 'required|string',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.price' => 'required|numeric|min:0.01'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $orderData = [
                'order_id' => $request->order_id,
                'amount' => $request->amount,
                'currency' => $request->currency ?? 'KWD',
                'callback_url' => $request->callback_url ?? url('/api/v1/payment/myfatoorah/success'),
                'error_url' => $request->error_url ?? url('/api/v1/payment/myfatoorah/error'),
                'items' => $request->items ?? []
            ];

            $customerData = [
                'name' => $request->customer_name,
                'email' => $request->customer_email,
                'phone' => $request->customer_phone,
                'country_code' => $request->country_code ?? '965'
            ];

            $result = $this->myFatoorahService->processPaymentWithMethod(
                $orderData,
                $customerData,
                $request->payment_method_id
            );

            return response()->json([
                'success' => true,
                'message' => 'Payment processed successfully',
                'data' => [
                    'invoice_id' => $result['InvoiceId'],
                    'payment_url' => $result['PaymentURL'],
                    'order_id' => $request->order_id
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('MyFatoorah Payment Processing Error', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment processing failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check payment status
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkPaymentStatus(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'key_type' => 'required|in:InvoiceId,PaymentId,CustomerReference',
                'key' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $status = $this->myFatoorahService->getPaymentStatus(
                $request->key_type,
                $request->key
            );

            return response()->json([
                'success' => true,
                'message' => 'Payment status retrieved successfully',
                'data' => $status
            ]);

        } catch (\Exception $e) {
            Log::error('MyFatoorah Check Payment Status Error', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to check payment status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle payment success callback
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function paymentSuccess(Request $request)
    {
        try {
            $invoiceId = $request->get('InvoiceId');
            $paymentId = $request->get('PaymentId');

            if (!$invoiceId && !$paymentId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid payment callback'
                ], 400);
            }

            // Get payment status from MyFatoorah
            $keyType = $paymentId ? 'PaymentId' : 'InvoiceId';
            $key = $paymentId ?: $invoiceId;
            
            $status = $this->myFatoorahService->getPaymentStatus($keyType, $key);

            // Update order status based on payment result
            if ($status['InvoiceStatus'] === 'Paid') {
                // Find order by customer reference
                $order = Order::where('id', $status['CustomerReference'])->first();
                
                if ($order) {
                    $order->update([
                        'payment_status' => 'paid',
                        'order_status' => 'confirmed'
                    ]);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Payment successful',
                    'data' => [
                        'order_id' => $status['CustomerReference'],
                        'payment_status' => 'paid',
                        'invoice_id' => $status['InvoiceId'],
                        'amount' => $status['InvoiceValue']
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment not completed',
                    'data' => [
                        'order_id' => $status['CustomerReference'],
                        'payment_status' => $status['InvoiceStatus'],
                        'invoice_id' => $status['InvoiceId']
                    ]
                ]);
            }

        } catch (\Exception $e) {
            Log::error('MyFatoorah Payment Success Callback Error', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment callback processing failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle payment error callback
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function paymentError(Request $request)
    {
        try {
            $invoiceId = $request->get('InvoiceId');
            $paymentId = $request->get('PaymentId');

            if (!$invoiceId && !$paymentId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid payment callback'
                ], 400);
            }

            // Get payment status from MyFatoorah
            $keyType = $paymentId ? 'PaymentId' : 'InvoiceId';
            $key = $paymentId ?: $invoiceId;
            
            $status = $this->myFatoorahService->getPaymentStatus($keyType, $key);

            // Update order status
            $order = Order::where('id', $status['CustomerReference'])->first();
            
            if ($order) {
                // Aziz (24): yo bro MyFatoorah payment failed, gotta decrement delivery man's current_orders 🇸🇦💳
                if ($order->delivery_man) {
                    $dm = $order->delivery_man;
                    $dm->current_orders = $dm->current_orders > 1 ? $dm->current_orders - 1 : 0;
                    $dm->save();
                }
                
                $order->update([
                    'payment_status' => 'failed',
                    'order_status' => 'failed'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Payment failed',
                'data' => [
                    'order_id' => $status['CustomerReference'],
                    'payment_status' => 'failed',
                    'invoice_id' => $status['InvoiceId'],
                    'error' => $status['InvoiceStatus']
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('MyFatoorah Payment Error Callback Error', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment error callback processing failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle webhook notifications
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function webhook(Request $request)
    {
        try {
            $signature = $request->header('Content-Signature');
            $payload = $request->getContent();

            // Verify webhook signature
            if (!$this->myFatoorahService->verifyWebhookSignature($payload, $signature)) {
                Log::warning('MyFatoorah Webhook: Invalid signature');
                return response()->json(['error' => 'Invalid signature'], 401);
            }

            $data = json_decode($payload, true);

            // Process webhook based on event type
            $this->processWebhookEvent($data);

            return response()->json(['status' => 'success']);

        } catch (\Exception $e) {
            Log::error('MyFatoorah Webhook Error', [
                'error' => $e->getMessage(),
                'payload' => $request->getContent()
            ]);

            return response()->json(['error' => 'Webhook processing failed'], 500);
        }
    }

    /**
     * Process webhook event
     * 
     * @param array $data Webhook data
     */
    private function processWebhookEvent(array $data)
    {
        $eventType = $data['EventType'] ?? '';

        switch ($eventType) {
            case 'InvoiceStatusChanged':
                $this->handleInvoiceStatusChange($data);
                break;
            case 'RefundStatusChanged':
                $this->handleRefundStatusChange($data);
                break;
            default:
                Log::info('MyFatoorah Webhook: Unhandled event type', ['event_type' => $eventType]);
        }
    }

    /**
     * Handle invoice status change
     * 
     * @param array $data Webhook data
     */
    private function handleInvoiceStatusChange(array $data)
    {
        $invoiceData = $data['Data'] ?? [];
        $invoiceId = $invoiceData['InvoiceId'] ?? null;
        $status = $invoiceData['InvoiceStatus'] ?? '';
        $customerReference = $invoiceData['CustomerReference'] ?? null;

        if ($invoiceId && $customerReference) {
            $order = Order::where('id', $customerReference)->first();
            
            if ($order) {
                $paymentStatus = $status === 'Paid' ? 'paid' : 'failed';
                $orderStatus = $status === 'Paid' ? 'confirmed' : 'failed';
                
                $order->update([
                    'payment_status' => $paymentStatus,
                    'order_status' => $orderStatus
                ]);

                Log::info('MyFatoorah Webhook: Order status updated', [
                    'order_id' => $customerReference,
                    'payment_status' => $paymentStatus,
                    'invoice_id' => $invoiceId
                ]);
            }
        }
    }

    /**
     * Handle refund status change
     * 
     * @param array $data Webhook data
     */
    private function handleRefundStatusChange(array $data)
    {
        $refundData = $data['Data'] ?? [];
        $refundId = $refundData['RefundId'] ?? null;
        $status = $refundData['RefundStatus'] ?? '';

        Log::info('MyFatoorah Webhook: Refund status changed', [
            'refund_id' => $refundId,
            'status' => $status
        ]);
    }

    /**
     * Process direct payment with card details (for in-app Flutter payment)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function processDirectPayment(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|string',
                'amount' => 'required|numeric|min:0.01',
                'currency' => 'string|in:KWD,SAR,AED,BHD,OMR,QAR,EGP',
                'payment_method' => 'required|string|in:KNET,VISA/MASTER,AMEX,Benefit,MADA,UAE Debit Cards,Qatar Debit Cards,Apple Pay,Google Pay,STC Pay,Oman Net,Mobile Wallet (Egypt),Meeza',
                'card_number' => 'required|string|min:13|max:19',
                'expiry_month' => 'required|string|size:2',
                'expiry_year' => 'required|string|size:4',
                'cvv' => 'required|string|min:3|max:4',
                'cardholder_name' => 'required|string|max:255',
                'customer_name' => 'required|string|max:255',
                'customer_email' => 'required|email|max:255',
                'customer_phone' => 'required|string|max:20',
                'country_code' => 'string|max:5',
                'items' => 'array',
                'items.*.name' => 'required|string',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.price' => 'required|numeric|min:0.01'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get payment method ID from MyFatoorah
            $paymentMethods = $this->myFatoorahService->getAvailablePaymentMethods(
                $request->amount,
                $request->currency ?? 'KWD'
            );

            $paymentMethodId = null;
            foreach ($paymentMethods as $method) {
                if ($method['PaymentMethodAr'] === $request->payment_method || 
                    $method['PaymentMethodEn'] === $request->payment_method) {
                    $paymentMethodId = $method['PaymentMethodId'];
                    break;
                }
            }

            if (!$paymentMethodId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selected payment method not available',
                    'available_methods' => $paymentMethods
                ], 400);
            }

            // Prepare direct payment data
            $directPaymentData = [
                'PaymentMethodId' => $paymentMethodId,
                'CustomerName' => $request->customer_name,
                'CustomerEmail' => $request->customer_email,
                'CustomerMobile' => $request->customer_phone,
                'MobileCountryCode' => $request->country_code ?? '965',
                'InvoiceValue' => $request->amount,
                'DisplayCurrencyIso' => $request->currency ?? 'KWD',
                'CustomerReference' => $request->order_id,
                'Language' => 'EN',
                'CallBackUrl' => $request->callback_url ?? url('/api/v1/payment/myfatoorah/success'),
                'ErrorUrl' => $request->error_url ?? url('/api/v1/payment/myfatoorah/error'),
                'InvoiceItems' => $request->items ?? [],
                'CardInfo' => [
                    'CardNumber' => $request->card_number,
                    'ExpiryMonth' => $request->expiry_month,
                    'ExpiryYear' => $request->expiry_year,
                    'SecurityCode' => $request->cvv,
                    'CardholderName' => $request->cardholder_name
                ]
            ];

            $result = $this->myFatoorahService->directPayment($directPaymentData);

            // Update order status to processing
            $order = Order::where('id', $request->order_id)->first();
            if ($order) {
                $order->update([
                    'payment_status' => 'processing',
                    'order_status' => 'pending'
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment processed successfully',
                'data' => [
                    'order_id' => $request->order_id,
                    'payment_id' => $result['PaymentId'] ?? null,
                    'invoice_id' => $result['InvoiceId'] ?? null,
                    'payment_status' => $result['InvoiceStatus'] ?? 'processing',
                    'amount' => $request->amount,
                    'currency' => $request->currency ?? 'KWD'
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('MyFatoorah Direct Payment Error', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment processing failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get payment methods with their IDs for Flutter app
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPaymentMethodsWithIds(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'amount' => 'required|numeric|min:0.01',
                'currency' => 'string|in:KWD,SAR,AED,BHD,OMR,QAR,EGP'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $methods = $this->myFatoorahService->getAvailablePaymentMethods(
                $request->amount,
                $request->currency ?? 'KWD'
            );

            // Format methods for Flutter app
            $formattedMethods = [];
            foreach ($methods as $method) {
                $formattedMethods[] = [
                    'id' => $method['PaymentMethodId'],
                    'name_en' => $method['PaymentMethodEn'],
                    'name_ar' => $method['PaymentMethodAr'],
                    'logo_url' => $method['PaymentMethodLogoUrl'] ?? null,
                    'is_direct_payment' => $method['IsDirectPayment'] ?? false,
                    'service_charge' => $method['ServiceCharge'] ?? 0,
                    'total_amount' => $method['TotalAmount'] ?? $request->amount
                ];
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment methods retrieved successfully',
                'data' => $formattedMethods
            ]);

        } catch (\Exception $e) {
            Log::error('MyFatoorah Get Payment Methods Error', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get payment methods',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create refund
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createRefund(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'key_type' => 'required|in:InvoiceId,PaymentId',
                'key' => 'required|string',
                'amount' => 'required|numeric|min:0.01',
                'reason' => 'string|max:255'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $refundData = [
                'KeyType' => $request->key_type,
                'Key' => $request->key,
                'Amount' => $request->amount,
                'ServiceChargeOnCustomer' => false,
                'Comment' => $request->reason ?? 'Refund requested'
            ];

            $result = $this->myFatoorahService->createRefund($refundData);

            return response()->json([
                'success' => true,
                'message' => 'Refund created successfully',
                'data' => $result
            ]);

        } catch (\Exception $e) {
            Log::error('MyFatoorah Create Refund Error', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Refund creation failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
