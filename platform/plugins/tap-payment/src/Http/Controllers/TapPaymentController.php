<?php

namespace Botble\TapPayment\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Payment\Supports\PaymentHelper;
use Botble\TapPayment\Services\Gateways\TapPaymentService;
use Illuminate\Http\Request;

class TapPaymentController extends BaseController
{
    public function callback(Request $request, TapPaymentService $tapPaymentService, BaseHttpResponse $response)
    {
        // Handle Tap Payment callback
        $chargeId = $request->input('tap_id') ?? $request->input('id');
        
        if ($chargeId) {
            $paymentDetails = $tapPaymentService->getPaymentDetails($chargeId);
            
            if ($paymentDetails && isset($paymentDetails['status']) && $paymentDetails['status'] == 'CAPTURED') {
                // Payment successful
                return $response
                    ->setNextUrl(PaymentHelper::getRedirectURL())
                    ->setMessage(trans('plugins/payment::payment.checkout_success'));
            }
        }

        return $response
            ->setError()
            ->setNextUrl(PaymentHelper::getCancelURL())
            ->setMessage(trans('plugins/payment::payment.payment_failed'));
    }

    public function success(Request $request, BaseHttpResponse $response)
    {
        // Handle success redirect from Tap Payment
        return $response
            ->setNextUrl(PaymentHelper::getRedirectURL())
            ->setMessage(trans('plugins/payment::payment.checkout_success'));
    }
}

