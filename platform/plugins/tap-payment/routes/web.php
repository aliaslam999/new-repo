<?php

use Botble\Base\Facades\AdminHelper;
use Botble\TapPayment\Http\Controllers\Settings\TapPaymentSettingController;
use Botble\TapPayment\Http\Controllers\TapPaymentController;
use Botble\Theme\Facades\Theme;
use Illuminate\Support\Facades\Route;

// Admin routes
AdminHelper::registerRoutes(function (): void {
    Route::group([
        'namespace' => 'Botble\TapPayment\Http\Controllers',
        'prefix' => 'tap-payment',
        'middleware' => ['web', 'core'],
    ], function (): void {
        Route::get('settings', [
            'as' => 'tap-payment.settings',
            'uses' => 'Settings\TapPaymentSettingController@edit',
        ]);

        Route::put('settings', [
            'as' => 'tap-payment.settings.update',
            'uses' => 'Settings\TapPaymentSettingController@update',
        ]);
    });
});

// Payment routes
Theme::registerRoutes(function (): void {
    Route::prefix('payment/tap')
        ->name('payments.tap.')
        ->group(function (): void {
            Route::post('callback', [TapPaymentController::class, 'callback'])->name('callback');
            Route::get('success', [TapPaymentController::class, 'success'])->name('success');
        });
});

