<?php

namespace Botble\FebestIntegration\Http\Controllers\Settings;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\Setting\Http\Controllers\SettingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class FebestSettingController extends SettingController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add('FEBEST Integration');
    }

    public function edit()
    {
        $this->pageTitle('FEBEST Integration Settings');

        $config = config('plugins.febest-integration.febest', []);

        return view('plugins/febest-integration::settings', compact('config'));
    }

    public function update(Request $request): BaseHttpResponse
    {
        $response = $this->httpResponse();

        $settings = [
            'febest_base_url' => $request->input('base_url'),
            'febest_user' => $request->input('user'),
            'febest_enabled' => $request->boolean('enabled'),
            'febest_catalog_mode' => $request->input('catalog_mode'),
            'febest_price_enabled' => $request->boolean('price_enabled'),
            'febest_inventory_enabled' => $request->boolean('inventory_enabled'),
            'febest_warehouses' => $request->input('warehouses'),
            'febest_stock_strategy' => $request->input('strategy_stock'),
            'febest_priority_warehouses' => $request->input('priority_warehouses'),
            'febest_cache_ttl_price_minutes' => $request->input('cache_ttl_price_minutes'),
            'febest_cache_ttl_stock_minutes' => $request->input('cache_ttl_stock_minutes'),
            'febest_timeout' => $request->input('timeout', 30),
            'febest_retry_attempts' => $request->input('retry_attempts', 1),
        ];

        // Only update password if provided (not empty)
        if ($request->filled('password')) {
            $settings['febest_password'] = $request->input('password');
        }

        foreach ($settings as $key => $value) {
            setting()->set($key, $value);
        }

        setting()->save();

        // Clear config cache to ensure new settings are loaded
        try {
            Artisan::call('config:clear');
        } catch (\Exception $e) {
            // Ignore if config:clear fails
        }

        return $response
            ->setMessage('Settings updated successfully')
            ->setNextRoute('febest-integration.settings');
    }
}

