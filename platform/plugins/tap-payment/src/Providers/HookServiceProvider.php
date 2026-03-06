<?php

namespace Botble\TapPayment\Providers;

use Botble\Base\Facades\Html;
use Botble\Payment\Enums\PaymentMethodEnum;
use Botble\Payment\Facades\PaymentMethods;
use Botble\Payment\Supports\PaymentFeeHelper;
use Botble\TapPayment\Services\Gateways\TapPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class HookServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        add_filter(PAYMENT_FILTER_ADDITIONAL_PAYMENT_METHODS, [$this, 'registerTapPaymentMethod'], 3, 2);

        $this->app->booted(function (): void {
            add_filter(PAYMENT_FILTER_AFTER_POST_CHECKOUT, [$this, 'checkoutWithTapPayment'], 3, 2);
        });

        // Exclude COD and Bank Transfer from checkout when Tap Payment is enabled
        add_filter('payment_methods_excluded', function ($excluded) {
            $tap = setting('tap', []);
            if (is_string($tap)) {
                $tap = json_decode($tap, true) ?: [];
            }

            $isEnabled = !empty($tap['status']) && $tap['status'] == 1;
            
            // Also check standard payment status format
            if (!$isEnabled) {
                $isEnabled = get_payment_setting('status', TAP_PAYMENT_METHOD_NAME) == 1;
            }

            // If Tap Payment is enabled, exclude COD and Bank Transfer
            if ($isEnabled) {
                $excluded = is_array($excluded) ? $excluded : [];
                $excluded[] = PaymentMethodEnum::COD;
                $excluded[] = PaymentMethodEnum::BANK_TRANSFER;
            }

            return $excluded;
        }, 10);

        add_filter(BASE_FILTER_ENUM_ARRAY, function ($values, $class) {
            if ($class == PaymentMethodEnum::class) {
                $values['TAP'] = TAP_PAYMENT_METHOD_NAME;
            }

            return $values;
        }, 3, 2);

        add_filter(BASE_FILTER_ENUM_LABEL, function ($value, $class) {
            if ($class == PaymentMethodEnum::class && $value == TAP_PAYMENT_METHOD_NAME) {
                $value = 'Tap Payment';
            }

            return $value;
        }, 3, 2);

        add_filter(BASE_FILTER_ENUM_HTML, function ($value, $class) {
            if ($class == PaymentMethodEnum::class && $value == TAP_PAYMENT_METHOD_NAME) {
                $value = Html::tag(
                    'span',
                    PaymentMethodEnum::getLabel($value),
                    ['class' => 'label-success status-label']
                )
                    ->toHtml();
            }

            return $value;
        }, 3, 2);

        add_filter(PAYMENT_FILTER_GET_SERVICE_CLASS, function ($data, $value) {
            if ($value == TAP_PAYMENT_METHOD_NAME) {
                $data = TapPaymentService::class;
            }

            return $data;
        }, 3, 2);
    }

    public function registerTapPaymentMethod(?string $html, array $data): string
    {
        // Check if Tap Payment is enabled from settings
        $tap = setting('tap', []);
        if (is_string($tap)) {
            $tap = json_decode($tap, true) ?: [];
        }
        
        $isEnabled = !empty($tap['status']) && $tap['status'] == 1;
        
        // Also check standard payment status format
        if (!$isEnabled) {
            $isEnabled = get_payment_setting('status', TAP_PAYMENT_METHOD_NAME) == 1;
        }

        // Only register Tap Payment if it's enabled
        if ($isEnabled) {
            PaymentMethods::method(TAP_PAYMENT_METHOD_NAME, [
                'html' => view('plugins/tap-payment::methods', $data)->render(),
                'priority' => 1, // High priority to show first
            ]);
        }

        return $html;
    }

    public function checkoutWithTapPayment(array $data, Request $request): array
    {
        if ($data['type'] !== TAP_PAYMENT_METHOD_NAME) {
            return $data;
        }

        $tapPaymentService = $this->app->make(TapPaymentService::class);

        $currentCurrency = get_application_currency();
        $paymentData = apply_filters(PAYMENT_FILTER_PAYMENT_DATA, [], $request);

        $orderAmount = $paymentData['amount'] ?? 0;
        $paymentFee = 0;
        if (is_plugin_active('payment')) {
            $paymentFee = PaymentFeeHelper::calculateFee(TAP_PAYMENT_METHOD_NAME, $orderAmount);
        }

        $paymentData['payment_fee'] = $paymentFee;

        if (! isset($paymentData['currency'])) {
            $paymentData['currency'] = get_application_currency()->title;
        }

        // Get customer data from request
        $paymentData['customer'] = [
            'first_name' => $request->input('name', 'Customer'),
            'last_name' => '',
            'email' => $request->input('email', ''),
            'phone' => [
                'country_code' => '973', // Bahrain default
                'number' => preg_replace('/[^0-9]/', '', $request->input('phone', '')),
            ],
        ];

        $supportedCurrencies = $tapPaymentService->supportedCurrencyCodes();

        if (! in_array($paymentData['currency'], $supportedCurrencies)) {
            $data['error'] = true;
            $data['message'] = trans(
                'plugins/payment::payment.currency_not_supported',
                [
                    'name' => 'Tap Payment',
                    'currency' => $paymentData['currency'],
                    'currencies' => implode(', ', $supportedCurrencies),
                ]
            );

            return $data;
        }

        $checkoutUrl = $tapPaymentService->makePayment($paymentData);

        if ($checkoutUrl) {
            $data['checkoutUrl'] = $checkoutUrl;
        } else {
            $data['error'] = true;
            $data['message'] = $tapPaymentService->getErrorMessage() ?: 'Failed to process payment';
        }

        return $data;
    }
}

