<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\BusinessSetting;
use App\Library\Payer;
use App\Library\PaymentInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * PaymentService
 *
 * Secure payment processing service that replaces unsafe eval() usage
 * Handles payment gateway integration and payment processing
 */
class PaymentService
{
    private $paymentGateway;

    public function __construct()
    {
        // Initialize payment gateway based on configuration
        $this->initializePaymentGateway();
    }

    /**
     * Initialize payment gateway safely
     */
    private function initializePaymentGateway()
    {
        $defaultGateway = config('payment.default_gateway', 'ssl_commerz');
        
        switch ($defaultGateway) {
            case 'ssl_commerz':
                $this->paymentGateway = new \App\Library\SslCommerzPayment();
                break;
            case 'stripe':
                $this->paymentGateway = new \App\Library\StripePayment();
                break;
            default:
                $this->paymentGateway = new \App\Library\SslCommerzPayment();
        }
    }

    /**
     * Process payment securely
     */
    public function processPayment(Request $request)
    {
        try {
            // Validate payment request
            $this->validatePaymentRequest($request);

            // Get order details
            $order = $this->getOrderDetails($request);
            if (!$order) {
                return response()->json(['errors' => ['code' => 'order-payment', 'message' => 'Order not found']], 404);
            }

            // Get customer details
            $customer = $this->getCustomerDetails($request, $order);

            // Calculate order amount
            $orderAmount = $order->order_amount - $order->partially_paid_amount;

            // Create payment info
            $paymentInfo = $this->createPaymentInfo($request, $orderAmount);

            // Process payment through gateway
            return $this->paymentGateway->process($paymentInfo, $customer, $order);

        } catch (\Exception $e) {
            Log::error('Payment processing error: ' . $e->getMessage(), [
                'request' => $request->all(),
                'user_id' => $request->customer_id ?? null
            ]);

            return response()->json(['errors' => ['message' => 'Payment processing failed']], 500);
        }
    }

    /**
     * Validate payment request
     */
    private function validatePaymentRequest(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|integer',
            'order_id' => 'required|integer',
            'payment_platform' => 'required|string',
            'payment_method' => 'required|string'
        ]);
    }

    /**
     * Get order details
     */
    private function getOrderDetails(Request $request)
    {
        return Order::where([
            'id' => $request->order_id, 
            'user_id' => $request->customer_id
        ])->first();
    }

    /**
     * Get customer details
     */
    private function getCustomerDetails(Request $request, Order $order)
    {
        if ($order->is_guest) {
            $address = json_decode($order->delivery_address, true);
            return collect([
                'first_name' => $address['contact_person_name'] ?? '',
                'last_name' => '',
                'phone' => $address['contact_person_number'] ?? '',
                'email' => $address['contact_person_email'] ?? '',
            ]);
        } else {
            $customer = User::find($request->customer_id);
            return collect([
                'first_name' => $customer->f_name ?? '',
                'last_name' => $customer->l_name ?? '',
                'phone' => $customer->phone ?? '',
                'email' => $customer->email ?? '',
            ]);
        }
    }

    /**
     * Create payment info object
     */
    private function createPaymentInfo(Request $request, float $orderAmount)
    {
        $currency = BusinessSetting::where(['key' => 'currency'])->first()->value ?? 'USD';
        
        $storeLogo = BusinessSetting::where(['key' => 'logo'])->first();
        $businessName = BusinessSetting::where(['key' => 'business_name'])->first()?->value ?? 'Business';
        
        $additionalData = [
            'business_name' => $businessName,
            'business_logo' => \App\CentralLogics\Helpers::get_full_url(
                'business',
                $storeLogo?->value,
                $storeLogo?->storage[0]?->value ?? 'public'
            )
        ];

        return new PaymentInfo(
            success_hook: 'order_place',
            failure_hook: 'order_failed',
            currency_code: $currency,
            payment_method: $request->payment_method,
            payment_platform: $request->payment_platform,
            additional_data: $additionalData
        );
    }

    /**
     * Get payment gateway status
     */
    public function getGatewayStatus()
    {
        return $this->paymentGateway->getStatus();
    }
}
