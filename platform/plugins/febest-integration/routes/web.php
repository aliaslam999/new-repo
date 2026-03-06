<?php

use Botble\Base\Facades\AdminHelper;
use Botble\FebestIntegration\Http\Controllers\FebestSkuController;
use Botble\FebestIntegration\Http\Controllers\ProductLocalController;
use Botble\FebestIntegration\Http\Controllers\ShopController;
use Botble\FebestIntegration\Http\Controllers\SkuFitmentController;
use Botble\FebestIntegration\Http\Controllers\SyncController;
use Botble\FebestIntegration\Http\Controllers\VpicSyncController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{slug}', [ShopController::class, 'show'])->name('shop.show');

// Public API routes for bundle products
Route::group([
    'prefix' => 'api/bundle-products',
    'middleware' => ['web'],
], function () {
    Route::get('filter', [\Botble\FebestIntegration\Http\Controllers\BundleProductController::class, 'getFiltered'])->name('febest-integration.bundle-products.filter');
});

// Public API routes for bundle products
Route::group([
    'prefix' => 'api/bundle-products',
    'middleware' => ['web'],
], function () {
    Route::get('filter', [\Botble\FebestIntegration\Http\Controllers\BundleProductController::class, 'getFiltered'])->name('febest-integration.bundle-products.filter');
});

// Admin routes
AdminHelper::registerRoutes(function (): void {
    Route::group([
        'namespace' => 'Botble\FebestIntegration\Http\Controllers',
        'prefix' => 'febest-integration',
        'middleware' => ['web', 'core'],
    ], function (): void {
        Route::get('settings', [
            'as' => 'febest-integration.settings',
            'uses' => 'Settings\FebestSettingController@edit',
        ]);

        Route::put('settings', [
            'as' => 'febest-integration.settings.update',
            'uses' => 'Settings\FebestSettingController@update',
        ]);

        Route::resource('skus', FebestSkuController::class)->names('febest-integration.skus');
        Route::get('skus/import', [FebestSkuController::class, 'import'])->name('febest-integration.skus.import');
        Route::post('skus/import', [FebestSkuController::class, 'storeImport'])->name('febest-integration.skus.import.store');
        Route::post('skus/sync-local', [FebestSkuController::class, 'syncLocal'])->name('febest-integration.skus.sync-local');
        Route::resource('products', ProductLocalController::class)->names('febest-integration.products');
        Route::resource('sku-fitments', SkuFitmentController::class)->names('febest-integration.sku-fitments');
        Route::resource('bundle-products', \Botble\FebestIntegration\Http\Controllers\BundleProductController::class)->names('febest-integration.bundle-products');
        Route::post('bundle-products/regenerate', [\Botble\FebestIntegration\Http\Controllers\BundleProductController::class, 'regenerate'])->name('febest-integration.bundle-products.regenerate');
        // Import route (redirect to index with tab for backward compatibility)
        Route::get('sku-fitments/import', function() {
            return redirect()->route('febest-integration.sku-fitments.index', ['tab' => 'import']);
        })->name('febest-integration.sku-fitments.import');
        Route::post('sku-fitments/import', [SkuFitmentController::class, 'storeImport'])->name('febest-integration.sku-fitments.import.store');
        Route::get('sku-fitments/import/template', [SkuFitmentController::class, 'downloadTemplate'])->name('febest-integration.sku-fitments.import.template');
        Route::get('sku-fitments/import/progress', [SkuFitmentController::class, 'checkImportProgress'])->name('febest-integration.sku-fitments.import.progress');
        Route::get('sku-fitments/export/unmapped', [SkuFitmentController::class, 'exportUnmapped'])->name('febest-integration.sku-fitments.export.unmapped');
        
        // Bulk mapping route (redirect to index with tab for backward compatibility)
        Route::get('sku-fitments/bulk-mapping', function() {
            return redirect()->route('febest-integration.sku-fitments.index', ['tab' => 'bulk']);
        })->name('febest-integration.sku-fitments.bulk-mapping');
        Route::get('sku-fitments/unmapped-products', [SkuFitmentController::class, 'getUnmappedProducts'])->name('febest-integration.sku-fitments.unmapped-products');
        Route::get('sku-fitments/search-vehicles', [SkuFitmentController::class, 'searchVehicles'])->name('febest-integration.sku-fitments.search-vehicles');
        Route::post('sku-fitments/batch-map', [SkuFitmentController::class, 'batchMapProducts'])->name('febest-integration.sku-fitments.batch-map');
        Route::get('sku-fitments/similar-mappings', [SkuFitmentController::class, 'getSimilarMappings'])->name('febest-integration.sku-fitments.similar-mappings');
        Route::post('sku-fitments/sync-to-ecommerce', [SkuFitmentController::class, 'syncToEcommerce'])->name('febest-integration.sku-fitments.sync-to-ecommerce');
        
        // Dashboard route
        Route::get('dashboard', [\Botble\FebestIntegration\Http\Controllers\DashboardController::class, 'index'])->name('febest-integration.dashboard');
        
        // Sync routes
        Route::get('sync', [SyncController::class, 'index'])->name('febest-integration.sync.index');
        Route::post('sync', [SyncController::class, 'sync'])->name('febest-integration.sync.process');
        
        // vPIC Car Data Sync routes
        Route::get('vpic-sync', [VpicSyncController::class, 'index'])->name('febest-integration.vpic-sync.index');
        Route::get('vpic-sync/makes', [VpicSyncController::class, 'listMakes'])->name('febest-integration.vpic-sync.list-makes');
        Route::get('vpic-sync/models', [VpicSyncController::class, 'listModels'])->name('febest-integration.vpic-sync.list-models');
        Route::post('vpic-sync/makes', [VpicSyncController::class, 'syncMakes'])->name('febest-integration.vpic-sync.makes');
        Route::post('vpic-sync/models', [VpicSyncController::class, 'syncModels'])->name('febest-integration.vpic-sync.models');
        Route::post('vpic-sync/years', [VpicSyncController::class, 'syncYears'])->name('febest-integration.vpic-sync.years');
        Route::post('vpic-sync/generate-years-from-vehicles', [VpicSyncController::class, 'generateYearsFromVehicles'])->name('febest-integration.vpic-sync.generate-years-from-vehicles');
        Route::post('vpic-sync/full', [VpicSyncController::class, 'fullSync'])->name('febest-integration.vpic-sync.full');
        Route::post('vpic-sync/make', [VpicSyncController::class, 'syncForMake'])->name('febest-integration.vpic-sync.make');
        Route::get('vpic-sync/test-api', [VpicSyncController::class, 'testApi'])->name('febest-integration.vpic-sync.test-api');
        
        // vPIC Years Import/Export routes
        Route::get('vpic-sync/export-vehicles-without-years', [VpicSyncController::class, 'exportVehiclesWithoutYears'])->name('febest-integration.vpic-sync.export-vehicles-without-years');
        Route::get('vpic-sync/download-import-template', [VpicSyncController::class, 'downloadImportTemplate'])->name('febest-integration.vpic-sync.download-import-template');
        Route::post('vpic-sync/import-years', [VpicSyncController::class, 'importYears'])->name('febest-integration.vpic-sync.import-years');
        
        // vPIC Export Makes and Models route
        Route::get('vpic-sync/export-makes-models', [VpicSyncController::class, 'exportMakesAndModels'])->name('febest-integration.vpic-sync.export-makes-models');
    });
});

