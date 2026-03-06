@php
    $limit = (int) ($shortcode->limit ?? 8);
    $columns = (int) ($shortcode->columns ?? 4);
    $orderBy = $shortcode->order_by ?? 'created_at';
    $order = $shortcode->order ?? 'desc';
    $title = $shortcode->title ?? __('Bundle Products');
    $subtitle = $shortcode->subtitle ?? '';
    
    // Initial load - show all or empty
    $bundles = collect([]);
@endphp

<section class="section-padding-60 bundle-products-section">
    <div class="container wow fadeIn animated">
        @if($title)
            <h3 class="section-title style-1 mb-30">{!! BaseHelper::clean($title) !!}</h3>
        @endif
        
        @if($subtitle)
            <p class="text-muted mb-30">{!! BaseHelper::clean($subtitle) !!}</p>
        @endif

        {{-- Vehicle Selection Dropdown --}}
        <div class="vehicle-selection-wrapper mb-4">
            <div class="row">
                <div class="col-lg-4 col-md-6 col-12 mb-3">
                    <label class="form-label fw-bold mb-2">{{ __('Select Vehicle Make') }}</label>
                    <div class="vehicle-make-list">
                        <div class="list-group" id="vehicle-make-list">
                            {{-- Will be populated by JavaScript --}}
                            <div class="text-center py-3">
                                <div class="spinner-border spinner-border-sm" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 col-12 mb-3" id="vehicle-model-wrapper" style="display: none;">
                    <label class="form-label fw-bold mb-2">{{ __('Select Vehicle Model') }}</label>
                    <div class="vehicle-model-list">
                        <div class="list-group" id="vehicle-model-list">
                            {{-- Will be populated by JavaScript --}}
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 col-12 mb-3" id="vehicle-vehicle-wrapper" style="display: none;">
                    <label class="form-label fw-bold mb-2">{{ __('Select Vehicle') }}</label>
                    <div class="vehicle-vehicle-list">
                        <div class="list-group" id="vehicle-vehicle-list">
                            {{-- Will be populated by JavaScript --}}
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Selected Vehicle Display --}}
            <div class="selected-vehicle-display mb-3" id="selected-vehicle-display" style="display: none;">
                <div class="alert alert-info d-flex justify-content-between align-items-center">
                    <div>
                        <strong>{{ __('Selected Vehicle') }}:</strong>
                        <span id="selected-vehicle-name"></span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="clear-vehicle-selection">
                        {{ __('Change') }}
                    </button>
                </div>
            </div>
        </div>

        {{-- Bundle Products Results --}}
        <div id="bundle-products-results">
            <div class="row" id="bundle-products-grid">
                {{-- Will be populated by JavaScript --}}
            </div>
            <div id="bundle-products-empty" class="text-center py-5" style="display: none;">
                <div class="alert alert-info">
                    {{ __('No bundle products available for the selected vehicle.') }}
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    .bundle-products-section {
        position: relative;
    }
    
    .vehicle-make-list,
    .vehicle-model-list,
    .vehicle-vehicle-list {
        max-height: 400px;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
    }
    
    .vehicle-make-list .list-group-item,
    .vehicle-model-list .list-group-item,
    .vehicle-vehicle-list .list-group-item {
        cursor: pointer;
        border: none;
        border-bottom: 1px solid #dee2e6;
        padding: 0.75rem 1rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: background-color 0.2s;
    }
    
    .vehicle-make-list .list-group-item:last-child,
    .vehicle-model-list .list-group-item:last-child,
    .vehicle-vehicle-list .list-group-item:last-child {
        border-bottom: none;
    }
    
    .vehicle-make-list .list-group-item:hover,
    .vehicle-model-list .list-group-item:hover,
    .vehicle-vehicle-list .list-group-item:hover {
        background-color: #f8f9fa;
    }
    
    .vehicle-make-list .list-group-item.active,
    .vehicle-model-list .list-group-item.active,
    .vehicle-vehicle-list .list-group-item.active {
        background-color: #0d6efd;
        color: white;
    }
    
    .vehicle-make-list .list-group-item .arrow,
    .vehicle-model-list .list-group-item .arrow,
    .vehicle-vehicle-list .list-group-item .arrow {
        font-size: 0.875rem;
        opacity: 0.7;
    }
    
    .bundle-product-card {
        transition: transform 0.2s, box-shadow 0.2s;
        height: 100%;
    }
    
    .bundle-product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    
    .bundle-items .badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
    }
</style>

<script>
(function() {
    'use strict';
    
    const apiBase = '/api/vehicle';
    const bundleApiBase = '/api/bundle-products';
    const columns = {{ $columns }};
    const limit = {{ $limit }};
    const orderBy = '{{ $orderBy }}';
    const order = '{{ $order }}';
    
    let selectedMake = null;
    let selectedModel = null;
    let selectedVehicleId = null;
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        loadPopularMakes();
        setupEventListeners();
    });
    
    function setupEventListeners() {
        // Clear vehicle selection
        const clearBtn = document.getElementById('clear-vehicle-selection');
        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                clearSelection();
            });
        }
    }
    
    function loadPopularMakes() {
        fetch(`${apiBase}/makes/popular`)
            .then(response => response.json())
            .then(data => {
                const makeList = document.getElementById('vehicle-make-list');
                if (makeList) {
                    makeList.innerHTML = '';
                    data.forEach(make => {
                        const item = document.createElement('div');
                        item.className = 'list-group-item';
                        item.textContent = make;
                        item.innerHTML = `${make} <span class="arrow">→</span>`;
                        item.addEventListener('click', function() {
                            selectMake(make, item);
                        });
                        makeList.appendChild(item);
                    });
                }
            })
            .catch(error => {
                console.error('Error loading popular makes:', error);
                document.getElementById('vehicle-make-list').innerHTML = 
                    '<div class="list-group-item text-danger">Error loading makes</div>';
            });
    }
    
    function selectMake(make, element) {
        // Remove active class from all items
        document.querySelectorAll('#vehicle-make-list .list-group-item').forEach(item => {
            item.classList.remove('active');
        });
        
        // Add active class to selected item
        element.classList.add('active');
        
        selectedMake = make;
        selectedModel = null;
        selectedVehicleId = null;
        
        // Show model wrapper and load models
        const modelWrapper = document.getElementById('vehicle-model-wrapper');
        if (modelWrapper) {
            modelWrapper.style.display = 'block';
        }
        
        // Hide vehicle wrapper
        const vehicleWrapper = document.getElementById('vehicle-vehicle-wrapper');
        if (vehicleWrapper) {
            vehicleWrapper.style.display = 'none';
        }
        
        // Hide selected vehicle display
        const selectedDisplay = document.getElementById('selected-vehicle-display');
        if (selectedDisplay) {
            selectedDisplay.style.display = 'none';
        }
        
        loadModels(make);
    }
    
    function loadModels(make) {
        fetch(`${apiBase}/models?make=${encodeURIComponent(make)}`)
            .then(response => response.json())
            .then(data => {
                const modelList = document.getElementById('vehicle-model-list');
                if (modelList) {
                    modelList.innerHTML = '';
                    if (data.length === 0) {
                        modelList.innerHTML = '<div class="list-group-item text-muted">No models found</div>';
                        return;
                    }
                    data.forEach(model => {
                        const item = document.createElement('div');
                        item.className = 'list-group-item';
                        item.textContent = model;
                        item.innerHTML = `${model} <span class="arrow">→</span>`;
                        item.addEventListener('click', function() {
                            selectModel(model, item);
                        });
                        modelList.appendChild(item);
                    });
                }
            })
            .catch(error => {
                console.error('Error loading models:', error);
                document.getElementById('vehicle-model-list').innerHTML = 
                    '<div class="list-group-item text-danger">Error loading models</div>';
            });
    }
    
    function selectModel(model, element) {
        // Remove active class from all items
        document.querySelectorAll('#vehicle-model-list .list-group-item').forEach(item => {
            item.classList.remove('active');
        });
        
        // Add active class to selected item
        element.classList.add('active');
        
        selectedModel = model;
        selectedVehicleId = null;
        
        // Show vehicle wrapper and load vehicles
        const vehicleWrapper = document.getElementById('vehicle-vehicle-wrapper');
        if (vehicleWrapper) {
            vehicleWrapper.style.display = 'block';
        }
        
        // Hide selected vehicle display
        const selectedDisplay = document.getElementById('selected-vehicle-display');
        if (selectedDisplay) {
            selectedDisplay.style.display = 'none';
        }
        
        loadVehicles(selectedMake, model);
    }
    
    function loadVehicles(make, model) {
        fetch(`${apiBase}/vehicles?make=${encodeURIComponent(make)}&model=${encodeURIComponent(model)}`)
            .then(response => response.json())
            .then(data => {
                const vehicleList = document.getElementById('vehicle-vehicle-list');
                if (vehicleList) {
                    vehicleList.innerHTML = '';
                    if (data.length === 0) {
                        vehicleList.innerHTML = '<div class="list-group-item text-muted">No vehicles found</div>';
                        return;
                    }
                    data.forEach(vehicle => {
                        const item = document.createElement('div');
                        item.className = 'list-group-item';
                        item.textContent = vehicle.display_name;
                        item.innerHTML = `${vehicle.display_name} <span class="arrow">→</span>`;
                        item.addEventListener('click', function() {
                            selectVehicle(vehicle.id, vehicle.display_name, item);
                        });
                        vehicleList.appendChild(item);
                    });
                }
            })
            .catch(error => {
                console.error('Error loading vehicles:', error);
                document.getElementById('vehicle-vehicle-list').innerHTML = 
                    '<div class="list-group-item text-danger">Error loading vehicles</div>';
            });
    }
    
    function selectVehicle(vehicleId, vehicleName, element) {
        // Remove active class from all items
        document.querySelectorAll('#vehicle-vehicle-list .list-group-item').forEach(item => {
            item.classList.remove('active');
        });
        
        // Add active class to selected item
        element.classList.add('active');
        
        selectedVehicleId = vehicleId;
        
        // Show selected vehicle display
        const selectedDisplay = document.getElementById('selected-vehicle-display');
        const selectedName = document.getElementById('selected-vehicle-name');
        if (selectedDisplay && selectedName) {
            selectedName.textContent = vehicleName;
            selectedDisplay.style.display = 'block';
        }
        
        // Hide vehicle selection dropdowns
        const vehicleWrapper = document.getElementById('vehicle-vehicle-wrapper');
        if (vehicleWrapper) {
            vehicleWrapper.style.display = 'none';
        }
        
        // Load bundle products
        loadBundleProducts(vehicleId);
    }
    
    function loadBundleProducts(vehicleId) {
        const grid = document.getElementById('bundle-products-grid');
        const empty = document.getElementById('bundle-products-empty');
        
        // Show loading
        grid.innerHTML = '<div class="col-12 text-center py-5"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>';
        empty.style.display = 'none';
        
        fetch(`${bundleApiBase}/filter?vehicle_id=${vehicleId}&limit=${limit}&columns=${columns}&order_by=${orderBy}&order=${order}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data && data.data.length > 0) {
                    renderBundleProducts(data.data);
                    empty.style.display = 'none';
                } else {
                    grid.innerHTML = '';
                    empty.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error loading bundle products:', error);
                grid.innerHTML = '<div class="col-12 text-center py-5 text-danger">Error loading bundle products</div>';
                empty.style.display = 'none';
            });
    }
    
    function renderBundleProducts(bundles) {
        const grid = document.getElementById('bundle-products-grid');
        grid.innerHTML = '';
        
        const colClass = `col-lg-${12 / columns} col-md-6 col-sm-6 col-12`;
        
        bundles.forEach(bundle => {
            const col = document.createElement('div');
            col.className = `${colClass} mb-4`;
            
            let itemsHtml = '';
            if (bundle.items && bundle.items.length > 0) {
                bundle.items.slice(0, 5).forEach(item => {
                    itemsHtml += `<span class="badge bg-secondary small">${item.sku}</span>`;
                });
                if (bundle.items_count > 5) {
                    itemsHtml += `<span class="badge bg-light text-dark small">+${bundle.items_count - 5} {{ __('more') }}</span>`;
                }
            }
            
            col.innerHTML = `
                <div class="card h-100 bundle-product-card">
                    <div class="card-body">
                        <h5 class="card-title mb-2">
                            <a href="#" class="text-decoration-none">${bundle.name || 'Bundle Product'}</a>
                        </h5>
                        ${bundle.vehicle ? `
                            <p class="text-muted small mb-2">
                                <i class="ti ti-car me-1"></i>
                                ${bundle.vehicle.display_name}
                            </p>
                        ` : ''}
                        ${bundle.description ? `
                            <p class="card-text small text-muted mb-3">
                                ${bundle.description.length > 100 ? bundle.description.substring(0, 100) + '...' : bundle.description}
                            </p>
                        ` : ''}
                        <div class="bundle-items mb-3">
                            <small class="text-muted d-block mb-2">
                                <strong>${bundle.items_count || 0}</strong> {{ __('SKU(s) in bundle') }}:
                            </small>
                            <div class="d-flex flex-wrap gap-1">
                                ${itemsHtml}
                            </div>
                        </div>
                        <a href="#" class="btn btn-primary btn-sm w-100">
                            {{ __('View Bundle') }}
                        </a>
                    </div>
                </div>
            `;
            
            grid.appendChild(col);
        });
    }
    
    function clearSelection() {
        selectedMake = null;
        selectedModel = null;
        selectedVehicleId = null;
        
        // Clear active classes
        document.querySelectorAll('.list-group-item.active').forEach(item => {
            item.classList.remove('active');
        });
        
        // Hide wrappers
        document.getElementById('vehicle-model-wrapper').style.display = 'none';
        document.getElementById('vehicle-vehicle-wrapper').style.display = 'none';
        document.getElementById('selected-vehicle-display').style.display = 'none';
        
        // Clear results
        document.getElementById('bundle-products-grid').innerHTML = '';
        document.getElementById('bundle-products-empty').style.display = 'none';
    }
})();
</script>
