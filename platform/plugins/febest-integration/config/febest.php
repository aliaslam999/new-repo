<?php

return [
    /*
    |--------------------------------------------------------------------------
    | FEBEST API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for FEBEST API v2 integration
    | Settings are stored in database and can be managed from admin panel
    |
    */

    'base_url' => setting('febest_base_url', env('FEBEST_BASE_URL', 'https://sandbox-api.febest.eu/api-v2')),

    'user' => setting('febest_user', env('FEBEST_USER', '')),

    'password' => setting('febest_password', env('FEBEST_PASSWORD', '')),

    'enabled' => (bool) setting('febest_enabled', env('FEBEST_ENABLED', false)),

    'catalog_mode' => setting('febest_catalog_mode', env('FEBEST_CATALOG_MODE', 'db')), // 'db' | 'api'

    'price_enabled' => (bool) setting('febest_price_enabled', env('FEBEST_PRICE_ENABLED', true)),

    'inventory_enabled' => (bool) setting('febest_inventory_enabled', env('FEBEST_INVENTORY_ENABLED', true)),

    'warehouses_enabled' => array_filter(
        explode(',', setting('febest_warehouses', env('FEBEST_WAREHOUSES', 'EE,EE-Backorder')))
    ),

    'strategy_stock' => setting('febest_stock_strategy', env('FEBEST_STOCK_STRATEGY', 'priority')), // 'sum' | 'priority'

    'priority_warehouses' => array_filter(
        explode(',', setting('febest_priority_warehouses', env('FEBEST_PRIORITY_WAREHOUSES', 'EE,EE-Backorder')))
    ),

    'cache_ttl_price_minutes' => (int) setting('febest_cache_ttl_price_minutes', env('FEBEST_CACHE_TTL_PRICE_MINUTES', 30)),

    'cache_ttl_stock_minutes' => (int) setting('febest_cache_ttl_stock_minutes', env('FEBEST_CACHE_TTL_STOCK_MINUTES', 10)),

    'timeout' => (int) setting('febest_timeout', env('FEBEST_TIMEOUT', 30)),

    'retry_attempts' => (int) setting('febest_retry_attempts', env('FEBEST_RETRY_ATTEMPTS', 1)),
];

