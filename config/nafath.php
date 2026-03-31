<?php

return [
    // Aziz: OG credentials for Shella/Qidha/Investor - keeping these babies separate for security stonks 🔐
    'thumb_print' => env('NAFATH_THUMBPRINT'),
    'account_id' => env('NAFATH_ACCOUNT_ID'),
    'base_url' => env('NAFATH_BASE_URL', 'https://apigw.sadq.sa'),
    
    // Aziz: Portal Logistics got its own Sadq account - different creds, same vibes 💼
    'portal_logistics_thumb_print' => env('NAFATH_PORTAL_LOGISTICS_THUMBPRINT'),
    'portal_logistics_account_id' => env('NAFATH_PORTAL_LOGISTICS_ACCOUNT_ID'),
];