<?php

namespace Botble\TapPayment\Services\Gateways;

use Botble\Payment\Enums\PaymentStatusEnum;
use Botble\Payment\Supports\PaymentHelper;
use Botble\Setting\Facades\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TapPaymentService
{
    protected ?string $errorMessage = null;

    public function makePayment(array $data): ?string
    {
        try {
            // Get Tap settings
            $tap = setting('tap', []);
            if (is_string($tap)) {
                $tap = json_decode($tap, true) ?: [];
            }

            // Check if Tap Payment is enabled
            if (empty($tap['status']) || $tap['status'] != 1) {
                $this->setErrorMessage('Tap Payment is not enabled');
                return null;
            }

            // Get secret key based on mode
            $mode = $tap['mode'] ?? 'test';
            $secretKey = ($mode == 'test') 
                ? ($tap['tap_test_secret_key'] ?? '') 
                : ($tap['tap_secret_key'] ?? '');

            if (empty($secretKey)) {
                $this->setErrorMessage('Tap Payment secret key is not configured');
                return null;
            }

            $orderAmount = $data['amount'];
            $currency = strtoupper($data['currency'] ?? 'USD');
            $orderId = is_array($data['order_id']) ? $data['order_id'][0] : $data['order_id'];

            // Get customer data from data array or request
            $request = request();
            $customerEmail = Arr::get($data, 'customer.email', $request->input('email', ''));
            $customerName = Arr::get($data, 'customer.first_name', $request->input('name', 'Customer'));
            $customerPhone = Arr::get($data, 'customer.phone.number', $request->input('phone', ''));
            
            // If customer data is not in array format, get from request
            if (empty($customerEmail)) {
                $customerEmail = $request->input('email', '');
            }
            if (empty($customerName) || $customerName == 'Customer') {
                $customerName = $request->input('name', 'Customer');
            }
            if (empty($customerPhone)) {
                $customerPhone = $request->input('phone', '');
            }

            // Prepare charge request data according to Tap API documentation
            $requestData = [
                'amount' => $orderAmount,
                'currency' => $currency,
                'threeDSecure' => true,
                'save_card' => false,
                'description' => 'Order #' . $orderId,
                'statement_descriptor' => 'Order Payment',
                'metadata' => [
                    'udf1' => 'Order #' . $orderId,
                    'udf2' => json_encode($data['order_id']),
                ],
                'reference' => [
                    'transaction' => 'txn_' . time() . '_' . $orderId,
                    'order' => 'order_' . $orderId,
                ],
                'receipt' => [
                    'email' => true,
                    'sms' => false,
                ],
                'customer' => [
                    'first_name' => $customerName,
                    'last_name' => '',
                    'email' => $customerEmail,
                    'phone' => [
                        'country_code' => '973', // Bahrain default
                        'number' => preg_replace('/[^0-9]/', '', $customerPhone),
                    ],
                ],
                'merchant' => [
                    'id' => $tap['tap_merchant_id'] ?? '',
                ],
                'source' => [
                    'id' => 'src_all',
                ],
                'post' => [
                    'url' => route('payments.tap.callback'),
                ],
                'redirect' => [
                    'url' => route('payments.tap.success'),
                ],
            ];

            // Create charge using Tap API directly
            $response = Http::withOptions([
                'verify' => false, // Disable SSL verification for development
            ])->withHeaders([
                'Authorization' => 'Bearer ' . $secretKey,
                'Accept' => 'application/json',
            ])->post('https://api.tap.company/v2/charges', $requestData);

            $responseData = $response->json();

            if ($response->successful() && isset($responseData['transaction']['url'])) {
                return $responseData['transaction']['url'];
            }

            if (isset($responseData['errors'])) {
                $errorMessage = Arr::get($responseData, 'errors.0.description', 'Payment failed');
                $this->setErrorMessage($errorMessage);
                Log::error('Tap Payment API Error', ['response' => $responseData]);
            } else {
                $this->setErrorMessage('Failed to create payment');
                Log::error('Tap Payment Error', ['response' => $responseData, 'status' => $response->status()]);
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Tap Payment Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $this->setErrorMessage($e->getMessage());
            return null;
        }
    }

    public function getPaymentDetails(string $chargeId): ?array
    {
        try {
            // Get Tap settings
            $tap = setting('tap', []);
            if (is_string($tap)) {
                $tap = json_decode($tap, true) ?: [];
            }

            // Get secret key based on mode
            $mode = $tap['mode'] ?? 'test';
            $secretKey = ($mode == 'test') 
                ? ($tap['tap_test_secret_key'] ?? '') 
                : ($tap['tap_secret_key'] ?? '');

            if (empty($secretKey)) {
                return null;
            }

            // Retrieve charge from Tap API
            $response = Http::withOptions([
                'verify' => false, // Disable SSL verification for development
            ])->withHeaders([
                'Authorization' => 'Bearer ' . $secretKey,
                'Accept' => 'application/json',
            ])->get('https://api.tap.company/v2/charges/' . $chargeId);

            if ($response->successful()) {
                return $response->json();
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Tap Payment Verification Error: ' . $e->getMessage());
            return null;
        }
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    protected function setErrorMessage(string $message): void
    {
        $this->errorMessage = $message;
    }

    public function supportedCurrencyCodes(): array
    {
        return [
            'AED', 'BHD', 'EGP', 'EUR', 'GBP', 'JOD', 'KWD', 'LBP', 'OMR', 'QAR', 'SAR', 'USD',
        ];
    }
}

