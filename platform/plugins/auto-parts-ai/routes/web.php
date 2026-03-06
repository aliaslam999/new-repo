<?php

use Botble\Base\Facades\AdminHelper;
use Botble\AutoPartsAi\Http\Controllers\AutoPartsAiController;
use Illuminate\Support\Facades\Route;

AdminHelper::registerRoutes(function () {
    Route::group(['prefix' => 'auto-parts-ais', 'as' => 'auto-parts-ai.'], function () {
        Route::resource('', AutoPartsAiController::class)->parameters(['' => 'auto-parts-ai']);
    });
});
