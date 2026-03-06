@php
    if (!defined('TAP_PAYMENT_METHOD_NAME')) {
        define('TAP_PAYMENT_METHOD_NAME', 'tap');
    }
    $tapPaymentMethodName = TAP_PAYMENT_METHOD_NAME;
@endphp

@if (get_payment_setting('status', $tapPaymentMethodName) == 1)
    <x-plugins-payment::payment-method
        :name="$tapPaymentMethodName"
        paymentName="Tap Payment"
        description="Pay securely with any payment method you prefer. We accept Credit/Debit Cards, Apple Pay, Samsung Pay, Digital Wallets, and more through our secure Tap Payment Gateway."
        :supportedCurrencies="(new Botble\TapPayment\Services\Gateways\TapPaymentService)->supportedCurrencyCodes()"
    >
        <div class="mt-3">
            <div class="payment-methods-accepted">
                <p class="mb-3 fw-semibold d-flex align-items-center" style="font-size: 1rem; color: var(--color-heading, #222222);">
                    <i class="ti ti-shield-check me-2" style="font-size: 1.2rem; color: var(--color-success, #3ed092);"></i>
                    <span>Accepted Payment Methods:</span>
                </p>
                <div class="row g-2 mb-3">
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="border rounded p-2 text-center h-100 d-flex flex-column justify-content-center" style="min-height: 90px; background-color: var(--color-grey-9, #f4f5f9); border-color: var(--color-grey-4, #90908e) !important;">
                            <div class="d-flex align-items-center justify-content-center mb-1" style="gap: 4px;">
                                <i class="ti ti-credit-card" style="font-size: 1.5rem; color: var(--color-primary, #3f81eb);"></i>
                                <span style="font-size: 0.7rem; font-weight: bold; color: var(--color-primary, #3f81eb);">VISA</span>
                                <span style="font-size: 0.7rem; font-weight: bold; color: var(--color-primary, #3f81eb);">MC</span>
                            </div>
                            <small class="d-block fw-semibold" style="font-size: 0.875rem; color: var(--color-heading, #222222);">Credit Cards</small>
                            <small class="d-block" style="font-size: 0.75rem; color: var(--color-muted, #8e8e90); margin-top: 2px;">Visa, Mastercard, Amex</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="border rounded p-2 text-center h-100 d-flex flex-column justify-content-center" style="min-height: 90px; background-color: var(--color-grey-9, #f4f5f9); border-color: var(--color-grey-4, #90908e) !important;">
                            <div class="d-flex align-items-center justify-content-center mb-1">
                                <i class="ti ti-credit-card" style="font-size: 1.5rem; color: var(--color-primary, #3f81eb);"></i>
                                <i class="ti ti-building-bank ms-1" style="font-size: 1.2rem; color: var(--color-secondary, #41506b);"></i>
                            </div>
                            <small class="d-block fw-semibold" style="font-size: 0.875rem; color: var(--color-heading, #222222);">Debit Cards</small>
                            <small class="d-block" style="font-size: 0.75rem; color: var(--color-muted, #8e8e90); margin-top: 2px;">All major banks</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="border rounded p-2 text-center h-100 d-flex flex-column justify-content-center" style="min-height: 90px; background-color: var(--color-grey-9, #f4f5f9); border-color: var(--color-grey-4, #90908e) !important;">
                            <div class="d-flex align-items-center justify-content-center mb-1">
                                <i class="ti ti-device-mobile" style="font-size: 1.8rem; color: var(--color-heading, #222222);"></i>
                                <i class="ti ti-brand-apple ms-1" style="font-size: 1.3rem; color: var(--color-heading, #222222);"></i>
                            </div>
                            <small class="d-block fw-semibold" style="font-size: 0.875rem; color: var(--color-heading, #222222);">Apple Pay</small>
                            <small class="d-block" style="font-size: 0.75rem; color: var(--color-muted, #8e8e90); margin-top: 2px;">iOS & Mac devices</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="border rounded p-2 text-center h-100 d-flex flex-column justify-content-center" style="min-height: 90px; background-color: var(--color-grey-9, #f4f5f9); border-color: var(--color-grey-4, #90908e) !important;">
                            <div class="d-flex align-items-center justify-content-center mb-1">
                                <i class="ti ti-device-mobile" style="font-size: 1.8rem; color: #1428A0;"></i>
                                <i class="ti ti-brand-samsung ms-1" style="font-size: 1.3rem; color: #1428A0;"></i>
                            </div>
                            <small class="d-block fw-semibold" style="font-size: 0.875rem; color: var(--color-heading, #222222);">Samsung Pay</small>
                            <small class="d-block" style="font-size: 0.75rem; color: var(--color-muted, #8e8e90); margin-top: 2px;">Samsung devices</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="border rounded p-2 text-center h-100 d-flex flex-column justify-content-center" style="min-height: 90px; background-color: var(--color-grey-9, #f4f5f9); border-color: var(--color-grey-4, #90908e) !important;">
                            <div class="d-flex align-items-center justify-content-center mb-1" style="gap: 4px;">
                                <i class="ti ti-wallet" style="font-size: 1.8rem; color: var(--color-primary, #3f81eb);"></i>
                                <i class="ti ti-currency-dollar ms-1" style="font-size: 1.2rem; color: var(--color-primary, #3f81eb);"></i>
                            </div>
                            <small class="d-block fw-semibold" style="font-size: 0.875rem; color: var(--color-heading, #222222);">Digital Wallets</small>
                            <small class="d-block" style="font-size: 0.75rem; color: var(--color-muted, #8e8e90); margin-top: 2px;">Multiple options</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="border rounded p-2 text-center h-100 d-flex flex-column justify-content-center" style="min-height: 90px; background-color: var(--color-grey-9, #f4f5f9); border-color: var(--color-grey-4, #90908e) !important;">
                            <div class="d-flex align-items-center justify-content-center mb-1">
                                <i class="ti ti-world" style="font-size: 1.5rem; color: var(--color-primary, #3f81eb);"></i>
                                <i class="ti ti-dots ms-1" style="font-size: 1.2rem; color: var(--color-muted, #8e8e90);"></i>
                            </div>
                            <small class="d-block fw-semibold" style="font-size: 0.875rem; color: var(--color-heading, #222222);">More Options</small>
                            <small class="d-block" style="font-size: 0.75rem; color: var(--color-muted, #8e8e90); margin-top: 2px;">Available at checkout</small>
                        </div>
                    </div>
                </div>
                <div class="alert alert-light border mb-0" style="background-color: var(--color-grey-9, #f4f5f9); border-color: var(--color-grey-4, #90908e) !important;">
                    <p class="mb-0" style="font-size: 0.9rem; color: var(--color-text, #4f5d77); line-height: 1.5;">
                        <i class="ti ti-info-circle me-1" style="color: var(--color-info, #18a1b7);"></i>
                        <strong style="color: var(--color-heading, #222222);">Note:</strong> You will be redirected to Tap Payment Gateway to complete your payment. All payment methods will be available for you to choose from during checkout.
                    </p>
                </div>
            </div>

            <div class="mt-3 pt-3 border-top" style="border-color: var(--color-grey-4, #90908e) !important;">
                <div class="d-flex align-items-center" style="font-size: 0.9rem; color: var(--color-text, #4f5d77);">
                    <i class="ti ti-lock me-2" style="font-size: 1.1rem; color: var(--color-success, #3ed092);"></i>
                    <span style="line-height: 1.5;">
                        <strong style="color: var(--color-heading, #222222);">Secure Payment:</strong> Your payment information is encrypted and processed securely through Tap Payment Gateway.
                    </span>
                </div>
            </div>
        </div>
    </x-plugins-payment::payment-method>
@endif

