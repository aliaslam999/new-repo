@php
    $selectedVehicle = session('selected_vehicle');
    $hasVehicle = !empty($selectedVehicle);
@endphp

<div class="col-lg-3 col-md-4 mb-lg-0 mb-md-5 mb-sm-5 widget-filter-item vehicle-sidebar-filter-widget">
    <h5 class="mb-20 widget__title" data-title="{{ __('My Vehicle') }}">
        {{ __('Vehicle Filter') }}
        @if($hasVehicle)
            <span class="badge bg-success ml-2" style="font-size: 10px;">{{ __('Applied') }}</span>
        @endif
    </h5>
    
    <div class="vehicle-sidebar-filter p-2 border rounded bg-light">
        @if($hasVehicle)
            <div class="current-vehicle-info mb-3 p-2 bg-white rounded border-success border">
                <div class="small font-weight-bold text-success"><i class="fa fa-car mr-1"></i> {{ __('Current Selection') }}</div>
                <div class="small">{{ $selectedVehicle['make_name'] }} {{ $selectedVehicle['model_name'] }} ({{ $selectedVehicle['year'] }})</div>
                <a href="#" id="btn-clear-vehicle" class="text-danger small"><i class="fa fa-times mr-1"></i> {{ __('Clear') }}</a>
            </div>
        @endif

        <div class="form-group mb-2">
            <select class="form-control form-control-sm vehicle-make-select" 
                    name="make_id"
                    data-url="{{ route('public.car-filter.makes') }}">
                <option value="">{{ __('Select Make') }}</option>
            </select>
        </div>
        <div class="form-group mb-2">
            <select class="form-control form-control-sm vehicle-model-select" 
                    name="model_id"
                    data-url="{{ route('public.car-filter.models') }}" 
                    disabled>
                <option value="">{{ __('Select Model') }}</option>
            </select>
        </div>
        <div class="form-group mb-2">
            <select class="form-control form-control-sm vehicle-year-select" 
                    name="year"
                    data-url="{{ route('public.car-filter.years') }}" 
                    disabled>
                <option value="">{{ __('Select Year') }}</option>
            </select>
        </div>
        <button type="button" class="btn btn-fill-out btn-block btn-sm btn-search-hero">
            {{ __('Apply') }}
        </button>
    </div>
</div>

<style>
    .vehicle-sidebar-filter-widget h5 {
        display: flex;
        align-items: center;
    }
    .vehicle-sidebar-filter .vehicle-combobox-input,
    .vehicle-sidebar-filter input[type="text"] {
        height: 35px;
        font-size: 12px;
        padding: 0 30px 0 10px;
        cursor: text;
    }
    
    .vehicle-sidebar-filter select {
        display: none !important;
    }
    .vehicle-sidebar-filter .btn-search-hero {
        padding: 5px 10px;
        font-size: 12px;
    }
</style>
