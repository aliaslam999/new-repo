<?php

return [
    'prefix' => 'ecommerce_',
    'display_big_money_in_million_billion' => env('DISPLAY_BIG_MONEY_IN_MILLION_BILLION', false),
    'bulk-import' => [
        'mime_types' => [
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/csv',
            'application/csv',
            'text/plain',
        ],
        'mimes' => [
            'xls',
            'xlsx',
            'csv',
        ],
    ],

    'enable_faq_in_product_details' => true,

    'digital_products' => [
        'allowed_mime_types' => env('DIGITAL_PRODUCT_ALLOWED_MIME_TYPES', []),
    ],

    'verification_expire_minutes' => env('ECOMMERCE_EMAIL_VERIFICATION_EXPIRE_MINUTES', 60),

    'product_sync' => [
        'api_url' => env('PRODUCT_SYNC_API_URL', ''),
        'api_key' => env('PRODUCT_SYNC_API_KEY', ''),
        'timeout' => env('PRODUCT_SYNC_TIMEOUT', 30),
    ],

    'febest' => [
        'api_url' => env('FEBEST_API_URL', 'https://ws.febest.eu'),
        'username' => env('FEBEST_USERNAME', ''),
        'password' => env('FEBEST_PASSWORD', ''),
        'api_key' => env('FEBEST_API_KEY', ''),
        'timeout' => env('FEBEST_TIMEOUT', 30),
    ],
];
