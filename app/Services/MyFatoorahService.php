<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * MyFatoorahService
 * 
 * Complete MyFatoorah API v2 integration service
 * Handles all payment operations including invoice creation, payment processing, and status checking
 */
class MyFatoorahService
{
    private $baseUrl;
    private $apiToken;
    private $isLive;

    public function __construct()
    {
        $this->isLive = config('myfatoorah.mode') === 'live';
        $this->baseUrl = $this->isLive ? config('myfatoorah.live_url') : config('myfatoorah.sandbox_url');
        $this->apiToken = config('myfatoorah.api_token');
    }

    /**
     * Create a payment invoice
     * 
     * @param array $data Payment data
     * @return array Response data
     */
    public function createInvoice(array $data): array
    {
        try {
            // aziz: CRITICAL - Add timeout to prevent infinite hangs 🔥
            $response = Http::timeout(10)
                ->connectTimeout(3)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type' => 'application/json'
                ])->post($this->baseUrl . '/v2/SendPayment', $data);

            $result = $response->json();

            if (!$response->successful()) {
                Log::error('MyFatoorah API Error', [
                    'status' => $response->status(),
                    'response' => $result
                ]);
                throw new Exception('MyFatoorah API request failed: ' . ($result['Message'] ?? 'Unknown error'));
            }

            return $result;
        } catch (Exception $e) {
            Log::error('MyFatoorah Service Error', [
                'method' => 'createInvoice',
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Initiate payment and get available payment methods
     * 
     * @param float $amount Payment amount
     * @param string $currency Currency code
     * @return array Available payment methods
     */
    public function initiatePayment(float $amount, string $currency = 'KWD'): array
    {
        try {
            $data = [
                'InvoiceAmount' => $amount,
                'CurrencyIso' => $currency
            ];

            // aziz: CRITICAL - Add timeout to prevent infinite hangs 🔥
            $response = Http::timeout(10)
                ->connectTimeout(3)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type' => 'application/json'
                ])->post($this->baseUrl . '/v2/InitiatePayment', $data);

            $result = $response->json();

            if (!$response->successful() || !$result['IsSuccess']) {
                Log::error('MyFatoorah InitiatePayment Error', [
                    'status' => $response->status(),
                    'response' => $result,
                    'response_body' => $response->body(),
                    'headers' => $response->headers(),
                    'api_token_length' => strlen($this->apiToken),
                    'api_token_preview' => substr($this->apiToken, 0, 20) . '...',
                    'base_url' => $this->baseUrl,
                    'request_data' => $data
                ]);
                throw new Exception('Failed to initiate payment: ' . ($result['Message'] ?? 'Unknown error'));
            }

            return $result['Data'];
        } catch (Exception $e) {
            Log::error('MyFatoorah Service Error', [
                'method' => 'initiatePayment',
                'error' => $e->getMessage(),
                'amount' => $amount,
                'currency' => $currency
            ]);
            throw $e;
        }
    }

    /**
     * Execute payment with selected method
     * 
     * @param array $data Payment execution data
     * @return array Payment response
     */
    public function executePayment(array $data): array
    {
        try {
            // aziz: CRITICAL - Add timeout to prevent infinite hangs 🔥
            $response = Http::timeout(10)
                ->connectTimeout(3)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type' => 'application/json'
                ])->post($this->baseUrl . '/v2/DirectPayment', $data);

            $result = $response->json();

            if (!$response->successful() || !$result['IsSuccess']) {
                Log::error('MyFatoorah ExecutePayment Error', [
                    'status' => $response->status(),
                    'response' => $result
                ]);
                throw new Exception('Payment execution failed: ' . ($result['Message'] ?? 'Unknown error'));
            }

            return $result['Data'];
        } catch (Exception $e) {
            Log::error('MyFatoorah Service Error', [
                'method' => 'executePayment',
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Process direct payment with card details
     * 
     * @param array $data Direct payment data
     * @return array Payment response
     */
    public function directPayment(array $data): array
    {
        try {
            // aziz: CRITICAL - Add timeout to prevent infinite hangs 🔥
            $response = Http::timeout(10)
                ->connectTimeout(3)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type' => 'application/json'
                ])->post($this->baseUrl . '/v2/DirectPayment', $data);

            $result = $response->json();

            if (!$response->successful() || !$result['IsSuccess']) {
                Log::error('MyFatoorah DirectPayment Error', [
                    'status' => $response->status(),
                    'response' => $result
                ]);
                throw new Exception('Direct payment failed: ' . ($result['Message'] ?? 'Unknown error'));
            }

            return $result['Data'];
        } catch (Exception $e) {
            Log::error('MyFatoorah Service Error', [
                'method' => 'directPayment',
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Get payment status
     * 
     * @param string $keyType Type of key (InvoiceId, PaymentId, CustomerReference)
     * @param string $key The key value
     * @return array Payment status
     */
    public function getPaymentStatus(string $keyType, string $key): array
    {
        try {
            $data = [
                'KeyType' => $keyType,
                'Key' => $key
            ];

            // aziz: CRITICAL - Add timeout to prevent infinite hangs 🔥
            $response = Http::timeout(10)
                ->connectTimeout(3)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type' => 'application/json'
                ])->post($this->baseUrl . '/v2/GetPaymentStatus', $data);

            $result = $response->json();

            if (!$response->successful() || !$result['IsSuccess']) {
                Log::error('MyFatoorah GetPaymentStatus Error', [
                    'status' => $response->status(),
                    'response' => $result
                ]);
                throw new Exception('Failed to get payment status: ' . ($result['Message'] ?? 'Unknown error'));
            }

            return $result['Data'];
        } catch (Exception $e) {
            Log::error('MyFatoorah Service Error', [
                'method' => 'getPaymentStatus',
                'error' => $e->getMessage(),
                'keyType' => $keyType,
                'key' => $key
            ]);
            throw $e;
        }
    }

    /**
     * Create refund
     * 
     * @param array $data Refund data
     * @return array Refund response
     */
    public function createRefund(array $data): array
    {
        try {
            // aziz: CRITICAL - Add timeout to prevent infinite hangs 🔥
            $response = Http::timeout(10)
                ->connectTimeout(3)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type' => 'application/json'
                ])->post($this->baseUrl . '/v2/MakeRefund', $data);

            $result = $response->json();

            if (!$response->successful() || !$result['IsSuccess']) {
                Log::error('MyFatoorah MakeRefund Error', [
                    'status' => $response->status(),
                    'response' => $result
                ]);
                throw new Exception('Refund creation failed: ' . ($result['Message'] ?? 'Unknown error'));
            }

            return $result['Data'];
        } catch (Exception $e) {
            Log::error('MyFatoorah Service Error', [
                'method' => 'createRefund',
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Get refund status
     * 
     * @param string $keyType Type of key
     * @param string $key The key value
     * @return array Refund status
     */
    public function getRefundStatus(string $keyType, string $key): array
    {
        try {
            $data = [
                'KeyType' => $keyType,
                'Key' => $key
            ];

            // aziz: CRITICAL - Add timeout to prevent infinite hangs 🔥
            $response = Http::timeout(10)
                ->connectTimeout(3)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiToken,
                    'Content-Type' => 'application/json'
                ])->post($this->baseUrl . '/v2/GetRefundStatus', $data);

            $result = $response->json();

            if (!$response->successful() || !$result['IsSuccess']) {
                Log::error('MyFatoorah GetRefundStatus Error', [
                    'status' => $response->status(),
                    'response' => $result
                ]);
                throw new Exception('Failed to get refund status: ' . ($result['Message'] ?? 'Unknown error'));
            }

            return $result['Data'];
        } catch (Exception $e) {
            Log::error('MyFatoorah Service Error', [
                'method' => 'getRefundStatus',
                'error' => $e->getMessage(),
                'keyType' => $keyType,
                'key' => $key
            ]);
            throw $e;
        }
    }

    /**
     * Verify webhook signature
     * 
     * @param string $payload Webhook payload
     * @param string $signature Webhook signature
     * @return bool Verification result
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $webhookSecret = config('myfatoorah.webhook_secret');
        $expectedSignature = hash_hmac('sha256', $payload, $webhookSecret);
        
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Get available payment methods for amount
     * 
     * @param float $amount Payment amount
     * @param string $currency Currency code
     * @return array Available payment methods
     */
    public function getAvailablePaymentMethods(float $amount, string $currency = 'KWD'): array
    {
        try {
            $paymentMethods = $this->initiatePayment($amount, $currency);
            $methods = $paymentMethods['PaymentMethods'] ?? [];
            
            // Log if no methods found (might indicate API issue)
            if (empty($methods)) {
                Log::warning('MyFatoorah: PaymentMethods array is empty', [
                    'amount' => $amount,
                    'currency' => $currency,
                    'response_keys' => array_keys($paymentMethods),
                    'api_token_set' => !empty($this->apiToken),
                    'base_url' => $this->baseUrl,
                    'mode' => $this->isLive ? 'live' : 'sandbox'
                ]);
            }
            
            return $methods;
        } catch (Exception $e) {
            Log::error('Failed to get payment methods', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'amount' => $amount,
                'currency' => $currency,
                'api_token_set' => !empty($this->apiToken),
                'base_url' => $this->baseUrl
            ]);
            return [];
        }
    }

    /**
     * Create payment link for Flutter app
     * 
     * @param array $orderData Order data
     * @param array $customerData Customer data
     * @return array Payment link response
     */
    public function createPaymentLink(array $orderData, array $customerData): array
    {
        $invoiceData = [
            'InvoiceValue' => $orderData['amount'],
            'CustomerName' => $customerData['name'],
            'CustomerEmail' => $customerData['email'],
            'CustomerMobile' => $customerData['phone'],
            'MobileCountryCode' => $customerData['country_code'] ?? '965',
            'NotificationOption' => 'LNK', // Link only for Flutter app
            'CallBackUrl' => $orderData['callback_url'],
            'ErrorUrl' => $orderData['error_url'],
            'Language' => 'EN',
            'CustomerReference' => $orderData['order_id'],
            'DisplayCurrencyIso' => $orderData['currency'] ?? 'KWD',
            'InvoiceItems' => $orderData['items'] ?? []
        ];

        return $this->createInvoice($invoiceData);
    }

    /**
     * Process payment with selected method for Flutter app
     * 
     * @param array $orderData Order data
     * @param array $customerData Customer data
     * @param int $paymentMethodId Selected payment method ID
     * @return array Payment execution response
     */
    public function processPaymentWithMethod(array $orderData, array $customerData, int $paymentMethodId): array
    {
        $paymentData = [
            'InvoiceValue' => $orderData['amount'],
            'PaymentMethodId' => $paymentMethodId,
            'CustomerName' => $customerData['name'],
            'CustomerEmail' => $customerData['email'],
            'CustomerMobile' => $customerData['phone'],
            'MobileCountryCode' => $customerData['country_code'] ?? '965',
            'CallBackUrl' => $orderData['callback_url'],
            'ErrorUrl' => $orderData['error_url'],
            'Language' => 'EN',
            'CustomerReference' => $orderData['order_id'],
            'DisplayCurrencyIso' => $orderData['currency'] ?? 'KWD',
            'InvoiceItems' => $orderData['items'] ?? []
        ];

        return $this->executePayment($paymentData);
    }
}
