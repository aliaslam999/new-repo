<div class="modal fade" id="vehicleSelectorModal" tabindex="-1" aria-labelledby="vehicleSelectorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="vehicleSelectorModalLabel">{{ __('Select Your Vehicle') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="vehicle-selector-steps">
                    <!-- Step 1: Make -->
                    <div class="step step-1 active" data-step="1">
                        <label class="form-label">{{ __('Make') }}</label>
                        <select class="form-select" id="vehicle-make" name="make">
                            <option value="">{{ __('Select Make') }}</option>
                        </select>
                    </div>

                    <!-- Step 2: Model -->
                    <div class="step step-2" data-step="2" style="display: none;">
                        <label class="form-label">{{ __('Model') }}</label>
                        <select class="form-select" id="vehicle-model" name="model">
                            <option value="">{{ __('Select Model') }}</option>
                        </select>
                    </div>

                    <!-- Step 3: Generation -->
                    <div class="step step-3" data-step="3" style="display: none;">
                        <label class="form-label">{{ __('Generation') }} <small class="text-muted">({{ __('Optional') }})</small></label>
                        <select class="form-select" id="vehicle-generation" name="generation">
                            <option value="">{{ __('Select Generation') }}</option>
                        </select>
                    </div>

                    <!-- Step 4: Trim -->
                    <div class="step step-4" data-step="4" style="display: none;">
                        <label class="form-label">{{ __('Trim') }} <small class="text-muted">({{ __('Optional') }})</small></label>
                        <select class="form-select" id="vehicle-trim" name="trim">
                            <option value="">{{ __('Select Trim') }}</option>
                        </select>
                    </div>

                    <!-- Step 5: Engine -->
                    <div class="step step-5" data-step="5" style="display: none;">
                        <label class="form-label">{{ __('Engine') }} <small class="text-muted">({{ __('Optional') }})</small></label>
                        <select class="form-select" id="vehicle-engine" name="engine">
                            <option value="">{{ __('Select Engine') }}</option>
                        </select>
                    </div>

                    <!-- Step 6: Vehicle Selection -->
                    <div class="step step-6" data-step="6" style="display: none;">
                        <label class="form-label">{{ __('Select Vehicle') }}</label>
                        <div id="vehicle-results" class="vehicle-results">
                            <div class="text-center">
                                <div class="spinner-border" role="status">
                                    <span class="visually-hidden">{{ __('Loading...') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="vehicle-selector-actions mt-3">
                    <button type="button" class="btn btn-secondary btn-prev" onclick="prevStep()" style="display: none;">
                        {{ __('Previous') }}
                    </button>
                    <button type="button" class="btn btn-primary btn-next" onclick="nextStep()" style="display: none;">
                        {{ __('Next') }}
                    </button>
                    <button type="button" class="btn btn-success btn-select" onclick="selectVehicle()" style="display: none;">
                        {{ __('Select Vehicle') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

