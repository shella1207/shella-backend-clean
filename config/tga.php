<?php

return [
    'mode' => env('TGA_API_MODE', 'demo'), // Default Demo

    'base_urls' => [
        'demo' => env('TGA_API_DEMO_BASE_URL'),
        'live' => env('TGA_API_LIVE_BASE_URL'),
    ],

    'credential' => [
        'demo' => [
            'companyName' => 'shalafood',
            'password' => 'hiN14YQ62hNEPuK1nspBFAkaMm4UpCv0NgBKMEaLO2c4FWTqRDS87n71VAWOA2e0',
        ],
        'live' => [
            'companyName' => 'shalafood',
            'password' => 'hiN14YQ62hNEPuK1nspBFAkaMm4UpCv0NgBKMEaLO2c4FWTqRDS87n71VAWOA2e0',
        ],
    ],
];
