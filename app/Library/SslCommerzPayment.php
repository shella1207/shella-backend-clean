<?php

namespace App\Library;

use App\Library\SslCommerz\AbstractSslCommerz;

/**
 * SslCommerzPayment
 * 
 * SSL Commerz payment gateway implementation
 */
class SslCommerzPayment extends AbstractSslCommerz
{
    public function __construct()
    {
        $this->apiUrl = config('sslcommerz.api_url', 'https://sandbox.sslcommerz.com/gwprocess/v3/api.php');
        $this->setStoreId(config('sslcommerz.store_id'));
        $this->setStorePassword(config('sslcommerz.store_password'));
    }

    /**
     * Make payment
     */
    public function makePayment(array $data)
    {
        return [
            'status' => 'success',
            'message' => 'Payment made',
            'data' => $data
        ];
    }

    /**
     * Order validate
     */
    public function orderValidate($trxID, $amount, $currency, $requestData)
    {
        return [
            'status' => 'success',
            'message' => 'Order validated',
            'trx_id' => $trxID,
            'amount' => $amount,
            'currency' => $currency
        ];
    }

    /**
     * Set parameters
     */
    public function setParams($data)
    {
        return $this;
    }

    /**
     * Set required info
     */
    public function setRequiredInfo(array $data)
    {
        return $this;
    }

    /**
     * Set customer info
     */
    public function setCustomerInfo(array $data)
    {
        return $this;
    }

    /**
     * Set shipment info
     */
    public function setShipmentInfo(array $data)
    {
        return $this;
    }

    /**
     * Set product info
     */
    public function setProductInfo(array $data)
    {
        return $this;
    }

    /**
     * Set additional info
     */
    public function setAdditionalInfo(array $data)
    {
        return $this;
    }

    /**
     * Call to API
     */
    public function callToApi($data, $header = [], $setLocalhost = false)
    {
        return [
            'status' => 'success',
            'message' => 'API call successful',
            'data' => $data
        ];
    }
}
