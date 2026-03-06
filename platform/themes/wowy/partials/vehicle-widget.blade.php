@php
    $selectedVehicle = session('selected_vehicle');
    
    // Try to get from cookie if session is empty (for guest users)
    if (!$selectedVehicle && \Illuminate\Support\Facades\Cookie::has('selected_vehicle')) {
        $cookieData = \Illuminate\Support\Facades\Cookie::get('selected_vehicle');
        if ($cookieData) {
            $selectedVehicle = json_decode($cookieData, true);
            // Sync to session for faster access
            if ($selectedVehicle) {
                session(['selected_vehicle' => $selectedVehicle]);
            }
        }
    }
    
    $vehicleName = $selectedVehicle ? $selectedVehicle['make_name'] . ' ' . $selectedVehicle['model_name'] : __('Select Vehicle');
    $hasVehicle = !empty($selectedVehicle);
@endphp

<div class="header-action-icon-2 vehicle-widget">
    <a href="#" class="vehicle-selection-toggle" title="{{ __('My Vehicle') }}" style="display: flex !important; flex-direction: row !important; align-items: center !important; gap: 8px !important;">
        <span class="vehicle-icon-wrapper" style="display: inline-block !important; width: 1em !important; height: 1em !important; flex-shrink: 0 !important;">
            <img class="svgInject" alt="{{ __('My Vehicle') }}" src="{{ Theme::asset()->url('images/icons/vehicle-garage.svg') }}" width="30" height="30" style="display: block !important; width: 100% !important; height: 100% !important;">
        </span>
        <span class="view-vehicle-text" style="display: inline-block !important; white-space: nowrap !important;">{{ $vehicleName }}</span>
        @if($hasVehicle)
            <span class="pro-count green-checkmark"><i class="fa fa-check"></i></span>
        @endif
    </a>
    
    <div class="vehicle-dropdown-wrap cart-dropdown-wrap cart-dropdown-hm2">
        <!-- My Vehicle Section -->
        @if($hasVehicle)
        <div class="vehicle-detail-panel" id="vehicle-detail-panel">
            <div class="my-vehicle-section mb-3">
                <h6 class="mb-2 font-weight-bold">{{ __('My vehicle') }}</h6>
                <div class="current-vehicle-item d-flex align-items-center justify-content-between p-2 bg-light rounded">
                    <div class="vehicle-info flex-grow-1">
                        <div class="vehicle-name font-weight-bold">{{ $selectedVehicle['make_name'] }} {{ $selectedVehicle['model_name'] }} ({{ $selectedVehicle['year'] }})</div>
                        @if(isset($selectedVehicle['year_id']))
                        <div class="vehicle-details small text-muted">
                            {{ $selectedVehicle['make_name'] }} {{ $selectedVehicle['model_name'] }} ({{ $selectedVehicle['year'] }}) 
                            @if(isset($selectedVehicle['engine']))
                                {{ $selectedVehicle['engine'] }}
                            @endif
                        </div>
                        @endif
                    </div>
                    <div class="vehicle-checkmark">
                        <i class="fa fa-check-circle text-success" style="font-size: 20px;"></i>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary btn-block mt-2" id="btn-cancel-vehicle-detail">
                    {{ __('Cancel') }}
                </button>
            </div>
            
            <!-- My History Section -->
            <div class="my-history-section">
                <h6 class="mb-2 font-weight-bold">{{ __('My history') }}</h6>
                <div class="vehicle-history-list" id="vehicle-history-list">
                    <!-- History items will be loaded via JavaScript -->
                </div>
            </div>
        </div>
        @endif
        
        <!-- Vehicle Selector Panel (shown when no vehicle selected or when clicking to change) -->
        <div class="vehicle-selector-panel p-3" id="vehicle-selector-panel" style="{{ $hasVehicle ? 'display: none;' : '' }}">
            <h5 class="mb-3">{{ __('Select Your Vehicle') }}</h5>
            <div class="form-group mb-2">
                <div class="position-relative">
                    <i class="fa fa-search vehicle-search-icon" aria-hidden="true"></i>
                    <input type="text" class="form-control vehicle-combobox-input" id="select-make" 
                           data-url="{{ route('public.car-filter.makes') }}" 
                           data-search-url="{{ route('public.car-filter.makes.search') }}" 
                           placeholder="{{ __('Make') }}" 
                           aria-label="{{ __('Search Vehicle Make') }}" 
                           autocomplete="off" 
                           spellcheck="false">
                </div>
                <select class="form-control" id="select-make-hidden" data-url="{{ route('public.car-filter.makes') }}" style="display: none !important;">
                    <option value="">{{ __('Select Make') }}</option>
                </select>
            </div>
            <div class="form-group mb-2">
                <div class="position-relative">
                    <i class="fa fa-search vehicle-search-icon" aria-hidden="true"></i>
                    <input type="text" class="form-control vehicle-combobox-input" id="select-model" 
                           data-url="{{ route('public.car-filter.models') }}" 
                           data-search-url="{{ route('public.car-filter.models.search') }}" 
                           placeholder="{{ __('Model') }}" 
                           aria-label="{{ __('Search Vehicle Model') }}" 
                           autocomplete="off" 
                           spellcheck="false"
                           disabled>
                </div>
                <select class="form-control" id="select-model-hidden" data-url="{{ route('public.car-filter.models') }}" disabled style="display: none !important;">
                    <option value="">{{ __('Select Model') }}</option>
                </select>
            </div>
            <div class="form-group mb-3">
                <div class="position-relative">
                    <i class="fa fa-search vehicle-search-icon" aria-hidden="true"></i>
                    <input type="text" class="form-control vehicle-combobox-input" id="select-year" 
                           data-url="{{ route('public.car-filter.years') }}" 
                           placeholder="{{ __('Year') }}" 
                           aria-label="{{ __('Search Vehicle Year') }}" 
                           autocomplete="off" 
                           spellcheck="false"
                           disabled>
                </div>
                <select class="form-control" id="select-year-hidden" data-url="{{ route('public.car-filter.years') }}" disabled style="display: none !important;">
                    <option value="">{{ __('Select Year') }}</option>
                </select>
            </div>
            <button type="submit" class="btn btn-fill-out btn-block btn-sm" id="btn-save-vehicle" style="color: #ffffff !important;">{{ __('Apply Filter') }}</button>
            
            @if($hasVehicle)
                <hr>
                <a href="#" id="btn-clear-vehicle" class="text-danger small"><i class="fa fa-trash mr-1"></i> {{ __('Clear Selection') }}</a>
            @endif
        </div>
    </div>
</div>

<style>
    /* Search icon styling */
    .vehicle-search-icon {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #999;
        font-size: 14px;
        z-index: 2;
        pointer-events: none;
    }
    
    .vehicle-combobox-input {
        padding-left: 40px !important;
    }
    
    .header-action-icon-2.vehicle-widget {
        padding: 0 20px 0 14px !important;
        margin-right: 10px;
        display: flex !important;
        align-items: center !important;
    }
    .header-action-icon-2.vehicle-widget > a {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 8px !important;
        text-decoration: none;
        color: inherit;
        line-height: 1 !important;
        font-size: 30px;
        width: auto !important;
    }
    .header-action-icon-2.vehicle-widget .vehicle-icon-wrapper {
        display: inline-block !important;
        width: 1em !important;
        height: 1em !important;
        flex-shrink: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        vertical-align: middle !important;
    }
    .header-action-icon-2.vehicle-widget img {
        width: 100% !important;
        height: 100% !important;
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .header-action-icon-2.vehicle-widget .view-vehicle-text {
        font-size: 13px !important;
        font-weight: 600;
        color: #253D4E;
        white-space: nowrap;
        line-height: 1 !important;
        margin: 0 !important;
        padding: 0 !important;
        display: inline-block !important;
        float: none !important;
    }
    .header-action-icon-2.vehicle-widget:hover > a {
        color: #3BB77E;
    }
    .header-action-icon-2.vehicle-widget:hover .vehicle-dropdown-wrap,
    .header-action-icon-2.vehicle-widget.active .vehicle-dropdown-wrap {
        opacity: 1;
        visibility: visible;
        top: 100%;
    }
    .vehicle-dropdown-wrap {
        position: absolute;
        right: 0;
        top: 120%;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
        z-index: 999;
        min-width: 320px;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    .pro-count.green-checkmark {
        background-color: #3BB77E !important;
        color: #fff !important;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        margin-left: 4px;
    }
    .vehicle-detail-panel {
        padding: 15px;
    }
    .my-vehicle-section h6,
    .my-history-section h6 {
        color: #253D4E;
        font-size: 14px;
        margin-bottom: 10px;
    }
    .current-vehicle-item {
        border: 1px solid #e0e0e0;
        cursor: pointer;
        transition: all 0.2s;
    }
    .current-vehicle-item:hover {
        background-color: #f8f9fa !important;
        border-color: #3BB77E;
    }
    .vehicle-name {
        color: #253D4E;
        font-size: 13px;
    }
    .vehicle-details {
        font-size: 11px;
        margin-top: 2px;
    }
    .vehicle-history-list {
        max-height: 200px;
        overflow-y: auto;
    }
    .history-vehicle-item {
        padding: 10px;
        border-bottom: 1px solid #f0f0f0;
        cursor: pointer;
        transition: background 0.2s;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .history-vehicle-item:hover {
        background-color: #f8f9fa;
    }
    .history-vehicle-item:last-child {
        border-bottom: none;
    }
    .history-vehicle-name {
        font-size: 13px;
        color: #253D4E;
        flex-grow: 1;
    }
    .history-vehicle-arrow {
        color: #999;
        font-size: 14px;
    }
    .history-vehicle-item:hover .history-vehicle-arrow {
        color: #3BB77E;
    }
    /* Ensure button text is white */
    .vehicle-selector-panel .btn-fill-out,
    .vehicle-widget .btn-fill-out {
        color: #ffffff !important;
    }
    .vehicle-selector-panel .btn-fill-out:hover,
    .vehicle-widget .btn-fill-out:hover {
        color: #ffffff !important;
    }
    
    /* Mobile styles */
    @media (max-width: 991px) {
        .header-bottom .header-action-icon-2.vehicle-widget,
        .header-action-right .header-action-icon-2.vehicle-widget {
            padding: 0 8px !important;
            margin-right: 5px;
            flex-shrink: 0 !important;
        }
        
        .header-bottom .header-action-icon-2.vehicle-widget > a,
        .header-action-right .header-action-icon-2.vehicle-widget > a {
            font-size: 22px !important;
            gap: 6px !important;
            color: #fff !important;
            white-space: nowrap !important;
        }
        
        .header-bottom .header-action-icon-2.vehicle-widget .view-vehicle-text,
        .header-action-right .header-action-icon-2.vehicle-widget .view-vehicle-text {
            font-size: 11px !important;
            color: #fff !important;
            max-width: none !important;
            overflow: visible !important;
            text-overflow: clip !important;
            white-space: nowrap !important;
            display: inline-block !important;
            visibility: visible !important;
            opacity: 1 !important;
        }
        
        .header-bottom .header-action-icon-2.vehicle-widget .vehicle-icon-wrapper,
        .header-action-right .header-action-icon-2.vehicle-widget .vehicle-icon-wrapper {
            width: 0.8em !important;
            height: 0.8em !important;
        }
        
        .header-bottom .header-action-icon-2.vehicle-widget .pro-count.green-checkmark,
        .header-action-right .header-action-icon-2.vehicle-widget .pro-count.green-checkmark {
            width: 16px;
            height: 16px;
            font-size: 10px;
            margin-left: 2px;
        }
        
        .header-bottom .vehicle-dropdown-wrap,
        .header-action-right .vehicle-dropdown-wrap {
            min-width: 280px;
            right: -20px;
        }
    }
    
    @media (max-width: 576px) {
        .header-bottom .header-action-icon-2.vehicle-widget .view-vehicle-text,
        .header-action-right .header-action-icon-2.vehicle-widget .view-vehicle-text {
            font-size: 10px !important;
            max-width: none !important;
        }
        
        .header-bottom .header-action-icon-2.vehicle-widget,
        .header-action-right .header-action-icon-2.vehicle-widget {
            padding: 0 5px !important;
        }
    }
</style>

<script>
(function() {
    'use strict';
    
    // Wait for jQuery to be available
    function initVehicleWidget() {
        if (typeof jQuery === 'undefined' || typeof window.jQuery === 'undefined') {
            setTimeout(initVehicleWidget, 100);
            return;
        }
        
        // Use jQuery from window to ensure it's available
        const $ = window.jQuery || jQuery;
        
        // Ensure $ is available globally if not already set
        if (typeof window.$ === 'undefined') {
            window.$ = $;
        }
    
    // Vehicle History Management
    const VehicleHistory = {
        storageKey: 'vehicle_history',
        maxHistory: 10,
        
        // Get all history
        getAll: function() {
            try {
                const history = localStorage.getItem(this.storageKey);
                return history ? JSON.parse(history) : [];
            } catch(e) {
                return [];
            }
        },
        
        // Add vehicle to history
        add: function(vehicleData) {
            let history = this.getAll();
            
            // Remove if already exists
            history = history.filter(item => 
                !(item.make_id == vehicleData.make_id && 
                  item.model_id == vehicleData.model_id && 
                  item.year_id == vehicleData.year_id)
            );
            
            // Add to beginning
            history.unshift({
                make_id: vehicleData.make_id,
                model_id: vehicleData.model_id,
                year_id: vehicleData.year_id,
                make_name: vehicleData.make_name,
                model_name: vehicleData.model_name,
                year: vehicleData.year,
                timestamp: new Date().getTime()
            });
            
            // Limit to maxHistory
            history = history.slice(0, this.maxHistory);
            
            localStorage.setItem(this.storageKey, JSON.stringify(history));
        },
        
        // Remove from history
        remove: function(vehicleData) {
            let history = this.getAll();
            history = history.filter(item => 
                !(item.make_id == vehicleData.make_id && 
                  item.model_id == vehicleData.model_id && 
                  item.year_id == vehicleData.year_id)
            );
            localStorage.setItem(this.storageKey, JSON.stringify(history));
        }
    };
    
    // Update widget display
    function updateVehicleWidget(vehicleData) {
        if (typeof jQuery === 'undefined') {
            return;
        }
        const $ = jQuery;
        
        const $widget = $('.vehicle-widget');
        const $text = $widget.find('.view-vehicle-text');
        const $checkmark = $widget.find('.green-checkmark');
        const $dropdown = $widget.find('.vehicle-dropdown-wrap');
        
        if (vehicleData && vehicleData.make_name) {
            const vehicleName = vehicleData.make_name + ' ' + vehicleData.model_name;
            if ($text.length) {
                $text.text(vehicleName);
            }
            
            // Show checkmark if not exists
            if ($checkmark.length === 0) {
                $text.after('<span class="pro-count green-checkmark"><i class="fa fa-check"></i></span>');
            }
            
            // Update detail panel
            updateDetailPanel(vehicleData);
            
            // Add to history
            VehicleHistory.add(vehicleData);
        } else {
            // Clear vehicle selection
            if ($text.length) {
                $text.text('{{ __('Select Vehicle') }}');
            }
            $checkmark.remove();
        }
        
        // Reload history
        loadHistory();
    }
    
    // Update detail panel
    function updateDetailPanel(vehicleData) {
        if (typeof jQuery === 'undefined') return;
        const $ = jQuery;
        const $panel = $('#vehicle-detail-panel');
        if ($panel.length && vehicleData) {
            const vehicleName = vehicleData.make_name + ' ' + vehicleData.model_name + ' (' + vehicleData.year + ')';
            $panel.find('.vehicle-name').text(vehicleName);
            
            let details = vehicleData.make_name + ' ' + vehicleData.model_name + ' (' + vehicleData.year + ')';
            if (vehicleData.engine) {
                details += ' ' + vehicleData.engine;
            }
            $panel.find('.vehicle-details').text(details);
        }
    }
    
    // Load history to dropdown
    function loadHistory() {
        if (typeof jQuery === 'undefined') return;
        const $ = jQuery;
        const $historyList = $('#vehicle-history-list');
        if ($historyList.length === 0) return;
        
        const history = VehicleHistory.getAll();
        const currentVehicle = @json($selectedVehicle ?? null);
        
        // Filter out current vehicle from history
        const filteredHistory = history.filter(item => {
            if (!currentVehicle) return true;
            return !(item.make_id == currentVehicle.make_id && 
                     item.model_id == currentVehicle.model_id && 
                     item.year_id == currentVehicle.year_id);
        });
        
        if (filteredHistory.length === 0) {
            $historyList.html('<div class="text-muted small p-2">No history</div>');
            return;
        }
        
        let html = '';
        filteredHistory.forEach(function(item) {
            const vehicleName = item.make_name + ' ' + item.model_name + ' (' + item.year + ')';
            html += '<div class="history-vehicle-item" data-make-id="' + item.make_id + '" data-model-id="' + item.model_id + '" data-year-id="' + item.year_id + '">';
            html += '<span class="history-vehicle-name">' + vehicleName + '</span>';
            html += '<span class="history-vehicle-arrow">→</span>';
            html += '</div>';
        });
        
        $historyList.html(html);
        
        // Attach click handlers
        $historyList.find('.history-vehicle-item').on('click', function() {
            const makeId = $(this).data('make-id');
            const modelId = $(this).data('model-id');
            const yearId = $(this).data('year-id');
            
            // Find vehicle data from history
            const vehicleData = history.find(item => 
                item.make_id == makeId && 
                item.model_id == modelId && 
                item.year_id == yearId
            );
            
            if (vehicleData) {
                // Save selection
                $.ajax({
                    url: '/car-filter/save',
                    method: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        make_id: vehicleData.make_id,
                        model_id: vehicleData.model_id,
                        year_id: vehicleData.year_id,
                        make_name: vehicleData.make_name,
                        model_name: vehicleData.model_name,
                        year: vehicleData.year
                    },
                    success: function() {
                        location.reload();
                    }
                });
            }
        });
    }
    
    // Toggle dropdown panels
    function toggleDropdownPanels(showDetail) {
        if (typeof jQuery === 'undefined') return;
        const $ = jQuery;
        const $detailPanel = $('#vehicle-detail-panel');
        const $selectorPanel = $('#vehicle-selector-panel');
        
        if (showDetail && $detailPanel.length) {
            $detailPanel.show();
            $selectorPanel.hide();
        } else {
            $detailPanel.hide();
            $selectorPanel.show();
        }
    }
    
    // Initialize on DOM ready
    $(document).ready(function() {
        const $widget = $('.vehicle-widget');
        const $toggle = $widget.find('.vehicle-selection-toggle');
        const $dropdown = $widget.find('.vehicle-dropdown-wrap');
        const hasVehicle = {{ $hasVehicle ? 'true' : 'false' }};
        
        // Load history on page load
        if (hasVehicle) {
            loadHistory();
            
            // Show detail panel by default if vehicle exists
            toggleDropdownPanels(true);
        }
        
        // Toggle dropdown on click
        $toggle.on('click', function(e) {
            e.preventDefault();
            $widget.toggleClass('active');
            
            if ($widget.hasClass('active') && hasVehicle) {
                toggleDropdownPanels(true);
                loadHistory();
            }
        });
        
        // Cancel button - RESET pilihan kendaraan
        // Gunakan event delegation untuk memastikan handler terpasang
        function handleCancelClick(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            
            var $btn = $(e.target).closest('#btn-cancel-vehicle-detail');
            if ($btn.length === 0) {
                $btn = $('#btn-cancel-vehicle-detail');
            }
            
            var originalText = $btn.text();
            $btn.prop('disabled', true).text('{{ __('Clearing...') }}');
            
            // Update UI immediately FIRST (before AJAX call)
            updateVehicleWidget(null);
            toggleDropdownPanels(false);
            
            // Reset form inputs
            $('#select-make').val('').trigger('change');
            $('#select-model').val('').prop('disabled', true).val('');
            $('#select-year').val('').prop('disabled', true).val('');
            
            // Hapus pilihan kendaraan dari server (session & cookie)
            const csrfToken = $('meta[name="csrf-token"]').attr('content') || '';
            
            $.ajax({
                url: '/car-filter/clear',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                data: {
                    _token: csrfToken
                },
                success: function(response) {
                    // Clear localStorage history juga
                    try {
                        localStorage.removeItem('vehicle_history');
                    } catch(e) {}
                    
                    // UI sudah di-update di atas, tidak perlu reload
                    $btn.prop('disabled', false).text(originalText);
                    
                    // Close dropdown
                    $widget.removeClass('active');
                },
                error: function(xhr, status, error) {
                    // Clear localStorage anyway
                    try {
                        localStorage.removeItem('vehicle_history');
                    } catch(e) {}
                    
                    // UI sudah di-update di atas
                    $btn.prop('disabled', false).text(originalText);
                    $widget.removeClass('active');
                    
                    // Show user-friendly error if it's not a 400/404 (might be expected)
                    if (xhr.status !== 400 && xhr.status !== 404) {
                        alert('Error clearing vehicle selection. Please try again.');
                    }
                }
            });
            
            return false;
        }
        
        // Event delegation
        $(document).on('click', '#btn-cancel-vehicle-detail', handleCancelClick);
        
        // Juga attach langsung jika elemen sudah ada
        if ($('#btn-cancel-vehicle-detail').length > 0) {
            $('#btn-cancel-vehicle-detail').on('click', handleCancelClick);
        }
        
        // Re-attach setelah dropdown dibuka (jika elemen dibuat dinamis)
        $toggle.on('click', function() {
            setTimeout(function() {
                $('#btn-cancel-vehicle-detail').off('click').on('click', handleCancelClick);
            }, 100);
        });
        
        // Close dropdown when clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.vehicle-widget').length) {
                $widget.removeClass('active');
            }
        });
        
        // Listen for vehicle saved event (from hero selector)
        $(document).on('vehicleSaved', function(e, vehicleData) {
            updateVehicleWidget(vehicleData);
        });
        
        // Check if vehicle was just saved (from URL or session)
        @if($hasVehicle && $selectedVehicle)
        // Add current vehicle to history if not exists
        const currentVehicle = @json($selectedVehicle);
        VehicleHistory.add(currentVehicle);
        @endif
    });
    
    // Expose update function globally for hero selector
    window.updateVehicleWidget = updateVehicleWidget;
    
    } // End of initVehicleWidget function
    
    // Start initialization
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initVehicleWidget);
    } else {
        initVehicleWidget();
    }
})();

// Fallback handler menggunakan vanilla JavaScript jika jQuery belum loaded
(function() {
    'use strict';
    
    function setupCancelButtonVanilla() {
        var cancelBtn = document.getElementById('btn-cancel-vehicle-detail');
        if (cancelBtn) {
            // Remove existing listeners untuk avoid duplicate
            var newBtn = cancelBtn.cloneNode(true);
            cancelBtn.parentNode.replaceChild(newBtn, cancelBtn);
            cancelBtn = newBtn;
            
            cancelBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                var btn = this;
                var originalText = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Clearing...';
                
                // Get CSRF token
                var csrfToken = document.querySelector('meta[name="csrf-token"]');
                var token = csrfToken ? csrfToken.getAttribute('content') : '';
                
                // Clear vehicle selection dari server
                fetch('/car-filter/clear', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        _token: token
                    })
                })
                .then(function(response) {
                    // Clear localStorage history juga
                    try {
                        localStorage.removeItem('vehicle_history');
                    } catch(e) {}
                    
                    // Reload untuk reset semua state
                    setTimeout(function() {
                        location.reload();
                    }, 300);
                })
                .catch(function(error) {
                    // Tetap clear localStorage dan reload
                    try {
                        localStorage.removeItem('vehicle_history');
                    } catch(e) {}
                    setTimeout(function() {
                        location.reload();
                    }, 300);
                });
                
                return false;
            });
        }
    }
    
    // Setup saat DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(setupCancelButtonVanilla, 100);
        });
    } else {
        setTimeout(setupCancelButtonVanilla, 100);
    }
    
    // Setup lagi setelah delay (untuk elemen yang dibuat dinamis)
    setTimeout(setupCancelButtonVanilla, 500);
    setTimeout(setupCancelButtonVanilla, 1000);
})();
</script>
