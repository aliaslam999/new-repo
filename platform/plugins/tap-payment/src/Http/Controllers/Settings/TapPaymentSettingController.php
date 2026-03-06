<?php

namespace Botble\TapPayment\Http\Controllers\Settings;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\Setting\Facades\Setting;
use Botble\Setting\Http\Controllers\SettingController;
use Illuminate\Http\Request;

class TapPaymentSettingController extends SettingController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add('Tap Payment Integration');
    }

    public function edit()
    {
        $this->pageTitle('Tap Payment Integration Settings');

        // Get current settings
        $tap = Setting::get('tap', []);
        if (is_string($tap)) {
            $tap = json_decode($tap, true) ?: [];
        }

        // Check status from both sources (tap settings and payment_tap_status)
        $statusFromTap = $tap['status'] ?? 0;
        $statusFromPayment = Setting::get('payment_tap_status', 0);
        $finalStatus = $statusFromTap ?: $statusFromPayment;

        $config = [
            'status' => $finalStatus,
            'mode' => $tap['mode'] ?? 'test',
            'tap_api_key' => $tap['tap_api_key'] ?? '',
            'tap_merchant_id' => $tap['tap_merchant_id'] ?? '',
            'tap_test_secret_key' => $tap['tap_test_secret_key'] ?? '',
            'tap_test_public_key' => $tap['tap_test_public_key'] ?? '',
            'tap_secret_key' => $tap['tap_secret_key'] ?? '',
            'tap_public_key' => $tap['tap_public_key'] ?? '',
        ];

        return view('plugins/tap-payment::settings', compact('config'));
    }

    public function update(Request $request): BaseHttpResponse
    {
        $response = $this->httpResponse();

        $isEnabled = $request->boolean('status');

        $settings = [
            'status' => $isEnabled ? 1 : 0,
            'mode' => $request->input('mode', 'test'),
            'tap_api_key' => $request->input('tap_api_key', ''),
            'tap_merchant_id' => $request->input('tap_merchant_id', ''),
            'tap_test_secret_key' => $request->input('tap_test_secret_key', ''),
            'tap_test_public_key' => $request->input('tap_test_public_key', ''),
            'tap_secret_key' => $request->input('tap_secret_key', ''),
            'tap_public_key' => $request->input('tap_public_key', ''),
        ];

        // Save as JSON string
        Setting::set('tap', json_encode($settings));
        
        // Also save status in standard payment format for consistency
        Setting::set('payment_tap_status', $isEnabled ? 1 : 0);
        
        Setting::save();

        $message = $isEnabled 
            ? 'Tap Payment has been enabled successfully. COD and Bank Transfer are now hidden from checkout.'
            : 'Tap Payment has been disabled successfully.';

        return $response
            ->setMessage($message)
            ->setNextRoute('tap-payment.settings');
    }
}

