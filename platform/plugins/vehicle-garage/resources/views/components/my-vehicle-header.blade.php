@php
    $selectedVehicle = \Botble\VehicleGarage\Helpers\SelectedVehicle::get();
@endphp

<div class="my-vehicle-header" id="my-vehicle-header">
    @if($selectedVehicle)
        <div class="selected-vehicle-display">
            <span class="vehicle-icon">
                <i class="ti ti-car"></i>
            </span>
            <span class="vehicle-info">
                <strong>{{ __('My Vehicle') }}:</strong>
                <span class="vehicle-name">{{ $selectedVehicle->display_name }}</span>
            </span>
            <div class="vehicle-actions">
                <button type="button" class="btn-change-vehicle" onclick="openVehicleSelector()">
                    {{ __('Change') }}
                </button>
                <button type="button" class="btn-remove-vehicle" onclick="clearSelectedVehicle()">
                    {{ __('Remove') }}
                </button>
            </div>
        </div>
    @else
        <div class="no-vehicle-display">
            <button type="button" class="btn-select-vehicle" onclick="openVehicleSelector()">
                <i class="ti ti-car"></i>
                {{ __('Select Your Vehicle') }}
            </button>
        </div>
    @endif
</div>

@push('header')
    <link rel="stylesheet" href="{{ asset('vendor/core/plugins/vehicle-garage/css/vehicle-garage.css') }}">
@endpush

@push('footer')
    <script src="{{ asset('vendor/core/plugins/vehicle-garage/js/vehicle-garage.js') }}"></script>
@endpush

