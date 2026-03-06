<?php

namespace Botble\VehicleGarage\Http\Controllers\Settings;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Illuminate\Http\Request;

class VehicleGarageSettingController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add('Vehicle Garage');
    }

    public function index()
    {
        $this->pageTitle('Vehicle Garage Settings');

        // Get settings from database first, fallback to config
        $config = [
            'vehicle_filter_enabled' => setting('vehicle_garage_vehicle_filter_enabled', config('plugins.vehicle-garage.vehicle.vehicle_filter_enabled', true)),
            'strict_mode' => setting('vehicle_garage_strict_mode', config('plugins.vehicle-garage.vehicle.strict_mode', false)),
            'allow_universal_products' => setting('vehicle_garage_allow_universal_products', config('plugins.vehicle-garage.vehicle.allow_universal_products', true)),
            'table_filter_enabled' => setting('vehicle_garage_table_filter_enabled', config('plugins.vehicle-garage.vehicle.table_filter_enabled', true)),
        ];

        return view('plugins/vehicle-garage::settings', compact('config'));
    }

    public function update(Request $request): BaseHttpResponse
    {
        $response = $this->httpResponse();

        $settings = [
            'vehicle_filter_enabled' => $request->boolean('vehicle_filter_enabled'),
            'strict_mode' => $request->boolean('strict_mode'),
            'allow_universal_products' => $request->boolean('allow_universal_products'),
            'table_filter_enabled' => $request->boolean('table_filter_enabled'),
        ];

        foreach ($settings as $key => $value) {
            setting()->set("vehicle_garage_{$key}", $value);
        }

        setting()->save();

        return $response
            ->setMessage('Settings saved successfully')
            ->setNextRoute('vehicle-garage.settings');
    }
}

