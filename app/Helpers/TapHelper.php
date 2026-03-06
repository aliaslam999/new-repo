<?php
namespace App\Helpers;

use App\Models\TapResponse;
use Botble\Setting\Facades\Setting;
use Illuminate\Support\Facades\Http;

class TapHelper
{
	private $tap_status = "";
	private $tap_mode = "";
	private $tap_api_key = "";
	private $tap_merchant_id = "";
	private $tap_secret_key = "";
	private $tap_public_key = "";
	private $global_currency = "";
	
	public function __construct () {
        // Cek apakah menggunakan GlobalSettings model atau Botble Setting facade
        if (class_exists('App\Models\GlobalSettings')) {
            $tap_payment_method = \App\Models\GlobalSettings::where('key','tap')->first();
            $tap = (!empty($tap_payment_method)) ? json_decode($tap_payment_method->value,true) : [];
        } else {
            // Gunakan Botble Setting facade
            $tap = Setting::get('tap', []);
            if (is_string($tap)) {
                $tap = json_decode($tap, true) ?: [];
            }
        }

		$this->tap_status          = (!empty($tap)) ? ($tap['status'] ?? 0) : 0;
		$this->tap_mode            = (!empty($tap)) ? ($tap['mode'] ?? 'live') : 'live';
		$this->tap_api_key         = (!empty($tap)) ? ($tap['tap_api_key'] ?? '') : '';
		$this->tap_merchant_id     = (!empty($tap)) ? ($tap['tap_merchant_id'] ?? '') : '';
		$this->tap_test_secret_key = (!empty($tap)) ? ($tap['tap_test_secret_key'] ?? '') : '';
		$this->tap_test_public_key = (!empty($tap)) ? ($tap['tap_test_public_key'] ?? '') : '';
		$this->tap_secret_key      = (!empty($tap)) ? ($tap['tap_secret_key'] ?? '') : '';
		$this->tap_public_key      = (!empty($tap)) ? ($tap['tap_public_key'] ?? '') : '';

		if($this->tap_mode == 'test'){
			$this->tap_secret_key = $this->tap_test_secret_key;
			$this->tap_public_key = $this->tap_test_public_key;
		}

        // Get global currency
        if (class_exists('App\Models\GlobalSettings')) {
            $global_currency = \App\Models\GlobalSettings::where('key', 'system_currency')->first();
            $this->global_currency = $global_currency ? $global_currency->value : 'USD';
        } else {
            $this->global_currency = Setting::get('system_currency', 'USD');
        }
    }
	
	public function createCharge($requestData)
	{
		if(!empty($requestData)){
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->post("https://api.tap.company/v2/charges",$requestData);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			$tapResponse                = new TapResponse;
			$tapResponse->api_type      = 'createCharge';
			$tapResponse->post_request  = $requestData;
			$tapResponse->data_response = $payment_response;
			$tapResponse->save();
			
			return $payment_response;
		}
	}
	
	public function createSubscriptionCharge($requestData)
	{
		if(!empty($requestData)){
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->post("https://api.tap.company/v2/charges",$requestData);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			$tapResponse                = new TapResponse;
			$tapResponse->api_type      = 'createSubscriptionCharge';
			$tapResponse->post_request  = $requestData;
			$tapResponse->data_response = $payment_response;
			$tapResponse->save();
			
			return $payment_response;
		}
	}
	
	public function verifyCharge($tap_id)
	{
		if($tap_id != ''){
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->get("https://api.tap.company/v2/charges/".$tap_id);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			$tapResponse                = new TapResponse;
			$tapResponse->api_type      = 'verifyCharge';
			$tapResponse->post_request  = ['tap_id' => $tap_id];
			$tapResponse->data_response = $payment_response;
			$tapResponse->save();
			
			return $payment_response;
		}
	}
	
	public function createTapCustomer($requestData)
    {
		if(!empty($requestData)){
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->post("https://api.tap.company/v2/customers",$requestData);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			$tapResponse                = new TapResponse;
			$tapResponse->api_type      = 'createTapCustomer';
			$tapResponse->post_request  = $requestData;
			$tapResponse->data_response = $payment_response;
			$tapResponse->save();
			
			return $payment_response;
		}
	}
	
	public function getTapCustomer($customer_id)
    {
		if($customer_id != ''){
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->get("https://api.tap.company/v2/customers/".$customer_id);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			return $payment_response;
		}
	}
	
	public function saveCardToken($requestData,$customer_id)
	{
		if(!empty($requestData) && $customer_id != ''){
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->post("https://api.tap.company/v2/card/".$customer_id,$requestData);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			$tapResponse                  = new TapResponse;
			$tapResponse->api_type        = 'saveCardToken';
			$tapResponse->post_request    = $requestData;
			$tapResponse->data_response   = $payment_response;
			$tapResponse->tap_customer_id = $customer_id;
			$tapResponse->save();
			
			return $payment_response;
		}
	}
	
	public function getCardToken($customer_id,$card_id)
	{
		if($customer_id != '' && $card_id != '')
		{
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->get("https://api.tap.company/v2/card/".$customer_id."/".$card_id);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			return $payment_response;
		}
	}
	
	public function getSavedCardToken($requestData)
	{
		if(!empty($requestData)){
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->post("https://api.tap.company/v2/tokens",$requestData);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			$tapResponse                  = new TapResponse;
			$tapResponse->api_type        = 'getSavedCardToken';
			$tapResponse->post_request    = $requestData;
			$tapResponse->data_response   = $payment_response;
			$tapResponse->save();
			
			return $payment_response;
		}
	}
	
	public function deleteCardToken($customer_id,$card_id)
	{
		if($customer_id != '' && $card_id != '')
		{
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->delete("https://api.tap.company/v2/card/".$customer_id."/".$card_id);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			$tapResponse                  = new TapResponse;
			$tapResponse->api_type        = 'deleteCardToken';
			$tapResponse->data_response   = $payment_response;
			$tapResponse->tap_customer_id = $customer_id;
			$tapResponse->tap_card_id     = $card_id;
			$tapResponse->save();
			
			return $payment_response;
		}
	}
	
	public function createSubscriptionCall($requestData)
	{
		if(!empty($requestData))
		{
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->post("https://api.tap.company/v2/subscription/v1",$requestData);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			$tapResponse                  = new TapResponse;
			$tapResponse->api_type        = 'createSubscriptionCall';
			$tapResponse->post_request    = $requestData;
			$tapResponse->data_response   = $payment_response;
			$tapResponse->save();
			
			return $payment_response;
		}
	}
	
	public function getSubscriptionDetails($subscription_id)
	{
		if($subscription_id != '')
		{
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->get("https://api.tap.company/v2/subscription/v1/".$subscription_id);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			return $payment_response;
		}
	}
	
	public function cancelSubscriptionCall($subscription_id)
	{
		if($subscription_id != '')
		{
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->delete("https://api.tap.company/v2/subscription/v1/".$subscription_id);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			$tapResponse                      = new TapResponse;
			$tapResponse->api_type            = 'cancelSubscriptionCall';
			$tapResponse->data_response       = $payment_response;
			$tapResponse->tap_subscription_id = $subscription_id;
			$tapResponse->save();
			
			return $payment_response;
		}
	}
	
	public function createPaymentAgreement($requestData)
	{
		if(!empty($requestData))
		{
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->post("https://api.tap.company/v2/payment-agreements",$requestData);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			$tapResponse                  = new TapResponse;
			$tapResponse->api_type        = 'createPaymentAgreement';
			$tapResponse->post_request    = $requestData;
			$tapResponse->data_response   = $payment_response;
			$tapResponse->save();
			
			return $payment_response;
		}
	}
	
	public function getPaymentAgreement($agreement_id)
	{
		if($agreement_id != '')
		{
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->get("https://api.tap.company/v2/payment-agreements/".$agreement_id);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			return $payment_response;
		}
	}
	
	public function deletePaymentAgreement($agreement_id)
	{
		if($agreement_id != '')
		{
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->delete("https://api.tap.company/v2/payment-agreements/".$agreement_id);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			$tapResponse                      = new TapResponse;
			$tapResponse->api_type            = 'deletePaymentAgreement';
			$tapResponse->data_response       = $payment_response;
			$tapResponse->tap_agreement_id    = $agreement_id;
			$tapResponse->save();
			
			return $payment_response;
		}
	}
	
	public function startSubscription($requestData)
	{
		if(!empty($requestData))
		{
			$tap_response = Http::withHeaders([
								'Authorization' => 'Bearer '.$this->tap_secret_key,
								'Accept'        => 'application/json',
							])->post("https://api.tap.company/v2/payment-agreements",$requestData);
			
			// Convert to json
			$payment_response = $tap_response->json();
			
			$tapResponse                  = new TapResponse;
			$tapResponse->api_type        = 'startSubscription';
			$tapResponse->post_request    = $requestData;
			$tapResponse->data_response   = $payment_response;
			$tapResponse->save();
			
			return $payment_response;
		}
	}

	// Getter methods untuk akses property
	public function getTapStatus()
	{
		return $this->tap_status;
	}

	public function getTapMode()
	{
		return $this->tap_mode;
	}

	public function getTapPublicKey()
	{
		return $this->tap_public_key;
	}

	public function getGlobalCurrency()
	{
		return $this->global_currency;
	}
}

