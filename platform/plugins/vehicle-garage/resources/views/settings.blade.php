@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="widget">
        <div class="widget-title">
            <h4>
                <span>Vehicle Garage Settings</span>
            </h4>
        </div>
        <div class="widget-body">
            <form action="{{ route('vehicle-garage.settings.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group mb-4">
                    <div class="form-check form-switch">
                        <input type="checkbox" class="form-check-input" id="vehicle_filter_enabled" 
                               name="vehicle_filter_enabled" value="1" 
                               {{ old('vehicle_filter_enabled', $config['vehicle_filter_enabled']) ? 'checked' : '' }}>
                        <label class="form-check-label" for="vehicle_filter_enabled">
                            <strong>Show Products Based on Selected Vehicle</strong>
                        </label>
                        <p class="text-muted mt-2 mb-0">
                            <small>
                                When enabled, customers will only see products that work with their selected vehicle. 
                                When disabled, all products will be shown to everyone.
                            </small>
                        </p>
                    </div>
                </div>

                <div class="form-group mb-4">
                    <div class="form-check form-switch">
                        <input type="checkbox" class="form-check-input" id="strict_mode" 
                               name="strict_mode" value="1" 
                               {{ old('strict_mode', $config['strict_mode']) ? 'checked' : '' }}>
                        <label class="form-check-label" for="strict_mode">
                            <strong>Show Only Vehicle-Specific Products</strong>
                        </label>
                        <p class="text-muted mt-2 mb-0">
                            <small>
                                When enabled, customers will only see products that are specifically made for their vehicle. 
                                General products that work with any vehicle will be hidden.
                            </small>
                        </p>
                    </div>
                </div>

                <div class="form-group mb-4">
                    <div class="form-check form-switch">
                        <input type="checkbox" class="form-check-input" id="allow_universal_products" 
                               name="allow_universal_products" value="1" 
                               {{ old('allow_universal_products', $config['allow_universal_products']) ? 'checked' : '' }}>
                        <label class="form-check-label" for="allow_universal_products">
                            <strong>Show General Products Too</strong>
                        </label>
                        <p class="text-muted mt-2 mb-0">
                            <small>
                                When enabled, general products that work with any vehicle will still be shown 
                                even when a customer has selected a specific vehicle.
                            </small>
                        </p>
                    </div>
                </div>

                <hr class="my-4">

                <div class="form-group mb-4">
                    <div class="form-check form-switch">
                        <input type="checkbox" class="form-check-input" id="table_filter_enabled" 
                               name="table_filter_enabled" value="1" 
                               {{ old('table_filter_enabled', $config['table_filter_enabled']) ? 'checked' : '' }}>
                        <label class="form-check-label" for="table_filter_enabled">
                            <strong>Enable Filter & Sorting in Vehicles Table</strong>
                        </label>
                        <p class="text-muted mt-2 mb-0">
                            <small>
                                When enabled, you can filter and sort vehicles by Make, Model, Generation, Engine, Year, Body Type, and Fuel Type in the Vehicles table.
                            </small>
                        </p>
                    </div>
                </div>

                <div class="alert alert-info mt-4">
                    <i class="ti ti-info-circle"></i>
                    <strong>Recommended Settings:</strong> Turn on "Show Products Based on Selected Vehicle" and "Show General Products Too", 
                    then turn off "Show Only Vehicle-Specific Products". This way, customers will see products that fit their vehicle 
                    plus general products that work with any vehicle.
                </div>

                <div class="form-group mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="ti ti-device-floppy"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

