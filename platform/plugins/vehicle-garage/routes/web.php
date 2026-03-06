<?php

use Botble\Base\Facades\AdminHelper;
use Botble\VehicleGarage\Http\Controllers\AutocompleteController;
use Botble\VehicleGarage\Http\Controllers\SearchController;
use Botble\VehicleGarage\Http\Controllers\VehicleAdminController;
use Botble\VehicleGarage\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

// Public API routes
Route::group([
    'prefix' => 'api/vehicle',
    'middleware' => ['web'],
], function () {
    Route::get('makes', [VehicleController::class, 'getMakes']);
    Route::get('makes/popular', [VehicleController::class, 'getPopularMakes']);
    Route::get('models', [VehicleController::class, 'getModels']);
    Route::get('generations', [VehicleController::class, 'getGenerations']);
    Route::get('trims', [VehicleController::class, 'getTrims']);
    Route::get('engines', [VehicleController::class, 'getEngines']);
    Route::get('vehicles', [VehicleController::class, 'getVehicles']);
    Route::post('select', [VehicleController::class, 'setSelected']);
    Route::get('selected', [VehicleController::class, 'getSelected']);
    Route::post('clear', [VehicleController::class, 'clearSelected']);
});

// Autocomplete endpoints
Route::group([
    'prefix' => 'api/brands',
    'middleware' => ['web'],
], function () {
    Route::get('oem', [AutocompleteController::class, 'getOemBrands']);
    Route::get('analog', [AutocompleteController::class, 'getAnalogBrands']);
});

Route::group([
    'prefix' => 'api/suggest',
    'middleware' => ['web'],
], function () {
    Route::get('oem', [AutocompleteController::class, 'getOemSuggestions']);
    Route::get('analog', [AutocompleteController::class, 'getAnalogSuggestions']);
});

// Search endpoint
Route::group([
    'prefix' => 'api/search',
    'middleware' => ['web'],
], function () {
    Route::get('products', [SearchController::class, 'search']);
});

// Admin routes
AdminHelper::registerRoutes(function (): void {
    Route::group([
        'namespace' => 'Botble\VehicleGarage\Http\Controllers',
        'prefix' => 'vehicle-garage',
        'middleware' => ['web', 'core'],
    ], function (): void {
        Route::get('settings', [
            'as' => 'vehicle-garage.settings',
            'uses' => 'Settings\VehicleGarageSettingController@index',
        ]);

        Route::put('settings', [
            'as' => 'vehicle-garage.settings.update',
            'uses' => 'Settings\VehicleGarageSettingController@update',
        ]);

        Route::resource('vehicles', VehicleAdminController::class)->names('vehicle-garage.vehicles');
        Route::get('vehicles/export', [VehicleAdminController::class, 'export'])->name('vehicle-garage.vehicles.export');
        Route::get('vehicles/import', [VehicleAdminController::class, 'import'])->name('vehicle-garage.vehicles.import');
        Route::post('vehicles/import', [VehicleAdminController::class, 'import'])->name('vehicle-garage.vehicles.import.store');
        Route::get('vehicles/import/template', [VehicleAdminController::class, 'downloadTemplate'])->name('vehicle-garage.vehicles.import.template');
    });
});

