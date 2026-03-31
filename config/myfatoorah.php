<?php

return [
    /*
    |--------------------------------------------------------------------------
    | MyFatoorah Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for MyFatoorah payment gateway integration
    |
    */

    'mode' => env('MYFATOORAH_MODE', 'sandbox'), // 'sandbox' or 'live'

    'sandbox_url' => env('MYFATOORAH_SANDBOX_URL', 'https://apitest.myfatoorah.com'),
    'live_url' => env('MYFATOORAH_LIVE_URL', 'https://api.myfatoorah.com'),

    'api_token' => env('MYFATOORAH_API_TOKEN', '9g01uVATE4WKaNN27yY-Tn9KnsxuzFWBBm2dcBUsMHT-LHdRfMq56ZyUkiPv_t8UzRTRtizyh3iroflrX9lGc9M6nbZEwWNLwqR9PAOeNVUazi-EEEI_nuUVtdA8lDbkmb8I7-cegYT_G2EWLjd0Pbu7waogJvkv4uy5e9nGPCtL7-K6CSi6XPP1GCbjvpDcqeq-WOo8_KkC6HFo-Af6VqUAMLIGL5caDSpClmxsD4oazM1ZtT5herDrhSB1V9FA2PqDSeBdvCKFBK7Oniorsr3uNNWavl-m9Dp1zwrX90ZaKVv8a4EeURgq2ypfGoQeQHAIaN7h3WCAGwpBTG_BrBWHwkVOZl4jpdLQDD8JcBcuzFa35BHzQ118pR5NXXo_ITGt6dMx6cHrc-PEPzZlHy4vYSq3_9lcagJxqbBjbq97QBe1Tb-mOHfxoXztkXufliO76V6d71iHQNKSQpmBX2KqBdkNt2j09TB5TDlAKXtNB70PC3xhXyA0-X2f0DLgVenpCQWfG7KRL013KswhFHa_oIJrZv_CSjM7sMZZeuiGwztbzr2Z29HIXFfz4q0ULszOLv_aJJQk-beRjpCW97z024Y3AlGEmVe1gX71SztfGtjXunLdS_-eLo9CPG98PyAcndYQhGOD-tlrN4PfxfAPbtkGgT_tosqWwcn80ACK4t-q04yj4qcstv5i5aP2iHm7roMWnBNJJzk9kFPSO6Q5wGrmj4VNmrth2qbFuc47KY4Y'),

    'webhook_secret' => env('MYFATOORAH_WEBHOOK_SECRET', 'your_webhook_secret_here'),

    'default_currency' => env('MYFATOORAH_DEFAULT_CURRENCY', 'KWD'),

    'supported_currencies' => [
        'KWD' => 'Kuwaiti Dinar',
        'SAR' => 'Saudi Riyal',
        'AED' => 'UAE Dirham',
        'BHD' => 'Bahraini Dinar',
        'OMR' => 'Omani Rial',
        'QAR' => 'Qatari Riyal',
        'EGP' => 'Egyptian Pound'
    ],

    'payment_methods' => [
        'KNET' => 'Kuwait local debit network',
        'VISA/MASTER' => 'International credit/debit cards',
        'AMEX' => 'American Express cards',
        'Benefit' => 'Bahrain local debit network',
        'MADA' => 'Saudi Arabia local card network',
        'UAE Debit Cards' => 'UAE local debit networks',
        'Qatar Debit Cards' => 'Qatar local debit payments',
        'Apple Pay' => 'Apple Pay digital wallet',
        'Google Pay' => 'Google Pay digital wallet',
        'STC Pay' => 'STC Pay mobile wallet',
        'Oman Net' => 'Oman local debit network',
        'Mobile Wallet (Egypt)' => 'Egyptian mobile wallets',
        'Meeza' => 'Egypt local card scheme'
    ],

    'timeout' => env('MYFATOORAH_TIMEOUT', 30),

    'retry_attempts' => env('MYFATOORAH_RETRY_ATTEMPTS', 3),

    'log_requests' => env('MYFATOORAH_LOG_REQUESTS', true),

    'callback_urls' => [
        'success' => env('MYFATOORAH_SUCCESS_URL', '/api/v1/payment/myfatoorah/success'),
        'error' => env('MYFATOORAH_ERROR_URL', '/api/v1/payment/myfatoorah/error'),
        'webhook' => env('MYFATOORAH_WEBHOOK_URL', '/api/v1/payment/myfatoorah/webhook')
    ]
];
