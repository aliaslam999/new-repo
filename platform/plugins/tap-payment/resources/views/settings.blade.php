@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="widget">
        <div class="widget-body">
            <form action="{{ route('tap-payment.settings.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group mb-4">
                    <div class="form-check form-switch">
                        <input type="checkbox" class="form-check-input" id="status" name="status" 
                               value="1" {{ old('status', $config['status'] ?? 0) ? 'checked' : '' }}
                               onchange="toggleTapPaymentFields(this)"
                               style="width: 3rem; height: 1.5rem; cursor: pointer;">
                        <label class="form-check-label ms-3" for="status" style="cursor: pointer;">
                            <strong style="font-size: 1.1rem;">Enable Tap Payment Gateway</strong>
                        </label>
                    </div>
                    <div class="mt-2">
                        <small class="form-text text-muted">
                            <i class="ti ti-info-circle"></i> 
                            When enabled, Tap Payment will be the only payment method available at checkout. 
                            Tap Payment accepts all payment methods including Credit/Debit Cards, Apple Pay, Samsung Pay, and more.
                        </small>
                    </div>
                    @if(old('status', $config['status'] ?? 0))
                        <div class="alert alert-success mt-2 mb-0">
                            <i class="ti ti-check-circle"></i> 
                            <strong>Tap Payment is currently active</strong> - COD and Bank Transfer are automatically hidden from checkout.
                        </div>
                    @else
                        <div class="alert alert-warning mt-2 mb-0">
                            <i class="ti ti-alert-circle"></i> 
                            <strong>Tap Payment is currently disabled</strong> - Enable it to use Tap Payment Gateway at checkout.
                        </div>
                    @endif
                </div>

                <div class="form-group mb-3">
                    <label for="mode">Payment Mode <span class="text-danger">*</span></label>
                    <select class="form-control tap-payment-field" id="mode" name="mode" required>
                        <option value="test" {{ old('mode', $config['mode'] ?? 'test') === 'test' ? 'selected' : '' }}>Test Mode</option>
                        <option value="live" {{ old('mode', $config['mode'] ?? 'test') === 'live' ? 'selected' : '' }}>Live Mode</option>
                    </select>
                    <small class="form-text text-muted">Select test mode for testing or live mode for production</small>
                </div>

                <hr class="my-4">
                <h5 class="mb-3">API Credentials</h5>

                <div class="form-group mb-3">
                    <label for="tap_api_key">API Key <span class="text-danger">*</span></label>
                    <input type="text" class="form-control tap-payment-field" id="tap_api_key" name="tap_api_key" 
                           value="{{ old('tap_api_key', $config['tap_api_key'] ?? '') }}" 
                           placeholder="10tap21" required>
                    <small class="form-text text-muted">Tap Payment API Key</small>
                </div>

                <div class="form-group mb-3">
                    <label for="tap_merchant_id">Merchant ID <span class="text-danger">*</span></label>
                    <input type="text" class="form-control tap-payment-field" id="tap_merchant_id" name="tap_merchant_id" 
                           value="{{ old('tap_merchant_id', $config['tap_merchant_id'] ?? '') }}" 
                           placeholder="21179701" required>
                    <small class="form-text text-muted">Merchant ID from Tap Payment</small>
                </div>

                <hr class="my-4">
                <h5 class="mb-3">Test Mode Credentials</h5>

                <div class="form-group mb-3">
                    <label for="tap_test_secret_key">Test Secret Key <span class="text-danger">*</span></label>
                    <input type="password" class="form-control tap-payment-field" id="tap_test_secret_key" name="tap_test_secret_key" 
                           value="{{ old('tap_test_secret_key', $config['tap_test_secret_key'] ?? '') }}" 
                           placeholder="sk_test_..." required>
                    <small class="form-text text-muted">Secret key for test mode (starts with sk_test_)</small>
                </div>

                <div class="form-group mb-3">
                    <label for="tap_test_public_key">Test Public Key <span class="text-danger">*</span></label>
                    <input type="text" class="form-control tap-payment-field" id="tap_test_public_key" name="tap_test_public_key" 
                           value="{{ old('tap_test_public_key', $config['tap_test_public_key'] ?? '') }}" 
                           placeholder="pk_test_..." required>
                    <small class="form-text text-muted">Public key for test mode (starts with pk_test_)</small>
                </div>

                <hr class="my-4">
                <h5 class="mb-3">Live Mode Credentials</h5>

                <div class="form-group mb-3">
                    <label for="tap_secret_key">Live Secret Key <span class="text-danger">*</span></label>
                    <input type="password" class="form-control tap-payment-field" id="tap_secret_key" name="tap_secret_key" 
                           value="{{ old('tap_secret_key', $config['tap_secret_key'] ?? '') }}" 
                           placeholder="sk_live_..." required>
                    <small class="form-text text-muted">Secret key for live mode (starts with sk_live_)</small>
                </div>

                <div class="form-group mb-3">
                    <label for="tap_public_key">Live Public Key <span class="text-danger">*</span></label>
                    <input type="text" class="form-control tap-payment-field" id="tap_public_key" name="tap_public_key" 
                           value="{{ old('tap_public_key', $config['tap_public_key'] ?? '') }}" 
                           placeholder="pk_live_..." required>
                    <small class="form-text text-muted">Public key for live mode (starts with pk_live_)</small>
                </div>

                <div class="form-group mb-3">
                    <button type="submit" class="btn btn-primary tap-payment-field">
                        <i class="ti ti-device-floppy"></i> Save Settings
                    </button>
                    <a href="{{ route('payment.index') }}" class="btn btn-secondary">
                        <i class="ti ti-arrow-left"></i> Back
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleTapPaymentFields(checkbox) {
            const isEnabled = checkbox.checked;
            const fields = document.querySelectorAll('.tap-payment-field');
            const alertSuccess = document.querySelector('.alert-success');
            const alertWarning = document.querySelector('.alert-warning');
            
            fields.forEach(function(field) {
                field.disabled = !isEnabled;
                if (field.tagName === 'BUTTON') {
                    field.style.opacity = isEnabled ? '1' : '0.5';
                    field.style.cursor = isEnabled ? 'pointer' : 'not-allowed';
                }
            });

            // Update alert messages
            if (isEnabled) {
                if (alertWarning) {
                    alertWarning.style.display = 'none';
                }
                if (alertSuccess) {
                    alertSuccess.style.display = 'block';
                } else {
                    const newAlert = document.createElement('div');
                    newAlert.className = 'alert alert-success mt-2 mb-0';
                    newAlert.innerHTML = '<i class="ti ti-check-circle"></i> <strong>Tap Payment is currently active</strong> - COD and Bank Transfer are automatically hidden from checkout.';
                    checkbox.closest('.form-group').appendChild(newAlert);
                }
            } else {
                if (alertSuccess) {
                    alertSuccess.style.display = 'none';
                }
                if (alertWarning) {
                    alertWarning.style.display = 'block';
                } else {
                    const newAlert = document.createElement('div');
                    newAlert.className = 'alert alert-warning mt-2 mb-0';
                    newAlert.innerHTML = '<i class="ti ti-alert-circle"></i> <strong>Tap Payment is currently disabled</strong> - Enable it to use Tap Payment Gateway at checkout.';
                    checkbox.closest('.form-group').appendChild(newAlert);
                }
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const statusCheckbox = document.getElementById('status');
            if (statusCheckbox) {
                toggleTapPaymentFields(statusCheckbox);
            }
        });
    </script>
@endsection

