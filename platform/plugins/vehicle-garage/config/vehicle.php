<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Vehicle Filter Enabled
    |--------------------------------------------------------------------------
    |
    | Enable or disable vehicle-based product filtering globally.
    |
    */
    'vehicle_filter_enabled' => env('VEHICLE_FILTER_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Strict Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, only products with fitments matching the selected vehicle
    | will be shown. When disabled, universal products (without fitments)
    | will also be included.
    |
    */
    'strict_mode' => env('VEHICLE_STRICT_MODE', false),

    /*
    |--------------------------------------------------------------------------
    | Allow Universal Products
    |--------------------------------------------------------------------------
    |
    | When enabled, products without specific vehicle fitments (universal
    | products) will be shown even when a vehicle is selected.
    |
    */
    'allow_universal_products' => env('VEHICLE_ALLOW_UNIVERSAL', true),

    /*
    |--------------------------------------------------------------------------
    | Session Key
    |--------------------------------------------------------------------------
    |
    | The session key used to store the selected vehicle ID.
    |
    */
    'session_key' => 'selected_vehicle_id',

    /*
    |--------------------------------------------------------------------------
    | Cookie Name
    |--------------------------------------------------------------------------
    |
    | The cookie name used to store the selected vehicle ID for guests.
    |
    */
    'cookie_name' => 'selected_vehicle_id',

    /*
    |--------------------------------------------------------------------------
    | Cookie Lifetime
    |--------------------------------------------------------------------------
    |
    | Cookie lifetime in days for guest vehicle selection.
    |
    */
    'cookie_lifetime' => 30,

    /*
    |--------------------------------------------------------------------------
    | Table Filter Enabled
    |--------------------------------------------------------------------------
    |
    | Enable or disable filter and sorting functionality in the Vehicles table.
    | When enabled, users can filter vehicles by Make, Model, Generation, etc.
    |
    */
    'table_filter_enabled' => env('VEHICLE_TABLE_FILTER_ENABLED', true),
];

