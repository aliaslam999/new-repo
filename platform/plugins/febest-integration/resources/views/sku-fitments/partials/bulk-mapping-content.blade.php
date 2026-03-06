{{-- Statistics --}}
<div class="row mb-4">
    <div class="col-md-4">
        <x-core::card>
            <x-core::card.body>
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="avatar avatar-lg bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center">
                            <i class="ti ti-package fs-4"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-0 text-muted">Total Products</h6>
                        <h4 class="mb-0 fw-bold">{{ number_format($total_skus) }}</h4>
                    </div>
                </div>
            </x-core::card.body>
        </x-core::card>
    </div>
    <div class="col-md-4">
        <x-core::card>
            <x-core::card.body>
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="avatar avatar-lg bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center">
                            <i class="ti ti-check fs-4"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-0 text-muted">Mapped</h6>
                        <h4 class="mb-0 fw-bold">{{ number_format($mapped_count) }}</h4>
                        <small class="text-muted">{{ $total_skus > 0 ? round(($mapped_count / $total_skus) * 100, 1) : 0 }}%</small>
                    </div>
                </div>
            </x-core::card.body>
        </x-core::card>
    </div>
    <div class="col-md-4">
        <x-core::card>
            <x-core::card.body>
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="avatar avatar-lg bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center">
                            <i class="ti ti-alert-circle fs-4"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-0 text-muted">Unmapped</h6>
                        <h4 class="mb-0 fw-bold">{{ number_format($unmapped_count) }}</h4>
                        <small class="text-muted">{{ $total_skus > 0 ? round(($unmapped_count / $total_skus) * 100, 1) : 0 }}%</small>
                    </div>
                </div>
            </x-core::card.body>
        </x-core::card>
    </div>
</div>

{{-- Filters and Batch Actions --}}
<x-core::card class="mb-4">
    <x-core::card.body>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Search Products</label>
                <input type="text" 
                       class="form-control" 
                       id="productSearch" 
                       placeholder="Search by SKU or name...">
            </div>
            <div class="col-md-2">
                <label class="form-label">Per Page</label>
                <select class="form-select" id="perPage">
                    <option value="10">10</option>
                    <option value="20" selected>20</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
            <div class="col-md-6 d-flex align-items-end gap-2">
                <button type="button" class="btn btn-primary" id="selectAllBtn">
                    <i class="ti ti-check"></i> Select All
                </button>
                <button type="button" class="btn btn-secondary" id="deselectAllBtn">
                    <i class="ti ti-x"></i> Deselect All
                </button>
                <span class="ms-auto">
                    <strong id="selectedCount">0</strong> selected
                </span>
            </div>
        </div>
    </x-core::card.body>
</x-core::card>

{{-- Vehicle Selection Panel - Simplified --}}
<x-core::card class="mb-4" id="vehiclePanel" style="display: none;">
    <x-core::card.header>
        <x-core::card.title>
            <i class="ti ti-car me-2"></i>
            Select Vehicle
            <small class="text-muted ms-2" id="selectedProductsInfo">(<span id="selectedCountInfo">0</span> products selected)</small>
        </x-core::card.title>
    </x-core::card.header>
    <x-core::card.body>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Search Vehicle <small class="text-muted">(Make, Model, or both)</small></label>
                <div class="position-relative">
                    <input type="text" 
                           class="form-control form-control-lg" 
                           id="vehicleSearch" 
                           placeholder="e.g., Toyota Camry or just Toyota"
                           autocomplete="off">
                    <div id="vehicleResults" class="position-absolute w-100 mt-1" style="z-index: 1000; display: none;"></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Year From</label>
                        <input type="number" 
                               class="form-control" 
                               id="yearFrom" 
                               min="1900" 
                               max="2100"
                               placeholder="2020">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Year To</label>
                        <input type="number" 
                               class="form-control" 
                               id="yearTo" 
                               min="1900" 
                               max="2100"
                               placeholder="2023">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Position <small class="text-muted">(optional)</small></label>
                        <input type="text" 
                               class="form-control" 
                               id="position" 
                               placeholder="Front, Rear, etc.">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Notes <small class="text-muted">(optional)</small></label>
                        <input type="text" 
                               class="form-control" 
                               id="notes" 
                               placeholder="Optional notes">
                    </div>
                </div>
            </div>
        </div>
        <div class="mt-3 d-flex justify-content-between align-items-center">
            <div id="selectedVehicleInfo" class="text-muted" style="display: none;">
                <i class="ti ti-check-circle text-success"></i>
                <span id="selectedVehicleName"></span>
            </div>
            <button type="button" class="btn btn-success btn-lg" id="batchMapBtn" disabled>
                <i class="ti ti-link me-2"></i> Map Selected Products
            </button>
        </div>
    </x-core::card.body>
</x-core::card>

{{-- Products List --}}
<x-core::card>
    <x-core::card.header>
        <x-core::card.title>
            <i class="ti ti-list me-2"></i>
            Unmapped Products
        </x-core::card.title>
    </x-core::card.header>
    <x-core::card.body>
        <div id="productsContainer">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3 text-muted">Loading products...</p>
            </div>
        </div>
        <div id="paginationContainer" class="mt-4"></div>
    </x-core::card.body>
</x-core::card>

@push('footer')
    <script>
        // Ensure Ziggy is available before any scripts run
        if (typeof Ziggy === 'undefined') {
            window.Ziggy = {
                routes: {},
                route: function(name, params, absolute) {
                    console.warn('Ziggy.route called but Ziggy not fully loaded:', name);
                    return '#';
                }
            };
        }

        // Wrap in IIFE to avoid Ziggy dependency issues
        (function() {
            function initBulkMapping() {
                // Only initialize if bulk tab is active or elements exist
                const productsContainer = document.getElementById('productsContainer');
                if (!productsContainer) {
                    return; // Exit if bulk tab is not active
                }

                const productSearch = document.getElementById('productSearch');
                const perPage = document.getElementById('perPage');
                const paginationContainer = document.getElementById('paginationContainer');
                const vehiclePanel = document.getElementById('vehiclePanel');
                const selectAllBtn = document.getElementById('selectAllBtn');
                const deselectAllBtn = document.getElementById('deselectAllBtn');
                const selectedCount = document.getElementById('selectedCount');
                const batchMapBtn = document.getElementById('batchMapBtn');
                
                const vehicleSearch = document.getElementById('vehicleSearch');
                const yearFrom = document.getElementById('yearFrom');
                const yearTo = document.getElementById('yearTo');
                const position = document.getElementById('position');
                const notes = document.getElementById('notes');
                const vehicleResults = document.getElementById('vehicleResults');
                const selectedVehicleInfo = document.getElementById('selectedVehicleInfo');
                const selectedVehicleName = document.getElementById('selectedVehicleName');
                const selectedCountInfo = document.getElementById('selectedCountInfo');

                // Check if all required elements exist
                if (!productSearch || !perPage || !productsContainer) {
                    return;
                }

                let currentPage = 1;
                let selectedSkuIds = new Set();
                let selectedVehicleId = null;
                let makes = [];
                let models = [];

                // Load products
                loadProducts();

                // Event listeners
                if (productSearch) {
                    productSearch.addEventListener('input', debounce(() => {
                        currentPage = 1;
                        loadProducts();
                    }, 500));
                }

                if (perPage) {
                    perPage.addEventListener('change', () => {
                        currentPage = 1;
                        loadProducts();
                    });
                }

                if (selectAllBtn) {
                    selectAllBtn.addEventListener('click', () => {
                        document.querySelectorAll('.product-checkbox').forEach(cb => {
                            cb.checked = true;
                            selectedSkuIds.add(parseInt(cb.value));
                        });
                        updateSelection();
                    });
                }

                if (deselectAllBtn) {
                    deselectAllBtn.addEventListener('click', () => {
                        document.querySelectorAll('.product-checkbox').forEach(cb => {
                            cb.checked = false;
                        });
                        selectedSkuIds.clear();
                        updateSelection();
                    });
                }

                // Simplified vehicle search - single input
                if (vehicleSearch) {
                    vehicleSearch.addEventListener('input', debounce(() => {
                        const searchValue = vehicleSearch.value.trim();
                        
                        // If user is typing and it's different from selected vehicle, clear selection
                        if (selectedVehicleId && searchValue !== selectedVehicleName.textContent) {
                            selectedVehicleId = null;
                            selectedVehicleInfo.style.display = 'none';
                            updateBatchMapButton();
                        }
                        
                        if (searchValue.length >= 2) {
                            searchVehicles();
                        } else {
                            vehicleResults.innerHTML = '';
                            vehicleResults.style.display = 'none';
                        }
                    }, 400));
                    
                    // Handle focus - show results if there's a value but no selection
                    vehicleSearch.addEventListener('focus', () => {
                        if (vehicleSearch.value.length >= 2 && !selectedVehicleId) {
                            searchVehicles();
                        }
                    });
                    
                    // Clear selection when search is cleared
                    vehicleSearch.addEventListener('blur', () => {
                        // Don't clear if vehicle is selected - keep the value
                        if (!vehicleSearch.value && selectedVehicleId) {
                            setTimeout(() => {
                                if (!vehicleSearch.value) {
                                    selectedVehicleId = null;
                                    updateBatchMapButton();
                                    selectedVehicleInfo.style.display = 'none';
                                }
                            }, 200);
                        }
                    });
                }

            if (batchMapBtn) {
                batchMapBtn.addEventListener('click', () => {
                    if (selectedSkuIds.size === 0 || !selectedVehicleId) {
                        Botble.showError('Please select products and a vehicle');
                        return;
                    }

                    batchMapProducts();
                });
            }

                function searchVehicles() {
                    const params = new URLSearchParams();
                    if (vehicleSearch.value) {
                        params.append('search', vehicleSearch.value);
                    }

                    fetch(`{{ route('febest-integration.sku-fitments.search-vehicles') }}?${params}`)
                        .then(response => response.json())
                        .then(data => {
                            displayVehicleResults(data);
                        })
                        .catch(error => {
                            console.error('Error searching vehicles:', error);
                        });
                }

                function displayVehicleResults(vehicles) {
                    if (vehicles.length === 0) {
                        vehicleResults.innerHTML = '<div class="alert alert-info mb-0 py-2"><small>No vehicles found. Try a different search term.</small></div>';
                        vehicleResults.style.display = 'block';
                        return;
                    }

                    vehicleResults.style.display = 'block';
                    let html = '<div class="list-group list-group-flush shadow-sm" style="max-height: 300px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 0.375rem; background: white;">';
                    vehicles.slice(0, 15).forEach(vehicle => {
                        const yearRange = vehicle.year_from || vehicle.year_to 
                            ? `(${vehicle.year_from || '?'}-${vehicle.year_to || '?'})` 
                            : '';
                        html += `
                            <a href="#" class="list-group-item list-group-item-action vehicle-item ${selectedVehicleId === vehicle.id ? 'active' : ''}" 
                               data-vehicle-id="${vehicle.id}"
                               data-vehicle-name="${vehicle.display_name}"
                               data-year-from="${vehicle.year_from || ''}"
                               data-year-to="${vehicle.year_to || ''}">
                                <div class="d-flex w-100 justify-content-between align-items-center">
                                    <div>
                                        <strong class="d-block">${vehicle.display_name}</strong>
                                        <small class="text-muted">${vehicle.make} ${vehicle.model || ''} ${yearRange}</small>
                                    </div>
                                    ${selectedVehicleId === vehicle.id ? '<i class="ti ti-check-circle text-white"></i>' : ''}
                                </div>
                            </a>
                        `;
                    });
                    if (vehicles.length > 15) {
                        html += '<div class="list-group-item text-center text-muted"><small>Showing first 15 results. Refine your search for more specific results.</small></div>';
                    }
                    html += '</div>';

                    vehicleResults.innerHTML = html;

                    // Add click handlers
                    document.querySelectorAll('.vehicle-item').forEach(item => {
                        item.addEventListener('click', function(e) {
                            e.preventDefault();
                            document.querySelectorAll('.vehicle-item').forEach(i => i.classList.remove('active'));
                            this.classList.add('active');
                            selectedVehicleId = parseInt(this.dataset.vehicleId);
                            
                            // Update selected vehicle info
                            selectedVehicleName.textContent = this.dataset.vehicleName;
                            selectedVehicleInfo.style.display = 'block';
                            
                            // Set search field value to selected vehicle
                            vehicleSearch.value = this.dataset.vehicleName;
                            
                            // Hide vehicle results after selection
                            vehicleResults.innerHTML = '';
                            vehicleResults.style.display = 'none';
                            
                            // Auto-fill year fields if available
                            if (this.dataset.yearFrom) {
                                yearFrom.value = this.dataset.yearFrom;
                            }
                            if (this.dataset.yearTo) {
                                yearTo.value = this.dataset.yearTo;
                            }

                            updateBatchMapButton();
                        });
                    });
                }

                function loadProducts() {
                    if (!productsContainer || !perPage || !productSearch) {
                    return; // Exit if elements don't exist
                }

                const params = new URLSearchParams({
                    page: currentPage,
                    per_page: perPage.value,
                });

                if (productSearch.value) {
                    params.append('search', productSearch.value);
                }

                productsContainer.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary"></div><p class="mt-3">Loading...</p></div>';

                fetch(`{{ route('febest-integration.sku-fitments.unmapped-products') }}?${params}`)
                    .then(response => response.json())
                    .then(data => {
                        displayProducts(data.data);
                        displayPagination(data.pagination);
                    })
                    .catch(error => {
                        console.error('Error loading products:', error);
                        productsContainer.innerHTML = '<div class="alert alert-danger">Failed to load products</div>';
                    });
            }

                function displayProducts(products) {
                    if (products.length === 0) {
                    productsContainer.innerHTML = '<div class="alert alert-info text-center py-5">No unmapped products found. All products have been mapped.</div>';
                    return;
                }

                let html = '<div class="row g-3">';
                products.forEach(product => {
                    const isSelected = selectedSkuIds.has(product.id);
                    html += `
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 product-card ${isSelected ? 'border-primary' : ''}">
                                <div class="card-body">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input product-checkbox" 
                                               type="checkbox" 
                                               value="${product.id}" 
                                               id="sku_${product.id}"
                                               ${isSelected ? 'checked' : ''}>
                                        <label class="form-check-label fw-bold" for="sku_${product.id}">
                                            ${product.sku}
                                        </label>
                                    </div>
                                    <p class="text-muted mb-2 small">${product.name || product.sku}</p>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-outline-primary quick-map-btn" 
                                                data-sku-id="${product.id}"
                                                data-sku="${product.sku}"
                                                title="Quick map this product">
                                            <i class="ti ti-link"></i> Map
                                        </button>
                                        <button class="btn btn-sm btn-outline-info similar-btn" 
                                                data-sku-id="${product.id}"
                                                title="View similar mappings">
                                            <i class="ti ti-copy"></i> Similar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';

                productsContainer.innerHTML = html;

                // Add event listeners
                document.querySelectorAll('.product-checkbox').forEach(cb => {
                    cb.addEventListener('change', function() {
                        if (this.checked) {
                            selectedSkuIds.add(parseInt(this.value));
                        } else {
                            selectedSkuIds.delete(parseInt(this.value));
                        }
                        updateSelection();
                    });
                });

                document.querySelectorAll('.quick-map-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const skuId = parseInt(this.dataset.skuId);
                        selectedSkuIds.clear();
                        selectedSkuIds.add(skuId);
                        document.querySelectorAll('.product-checkbox').forEach(cb => {
                            cb.checked = cb.value == skuId;
                        });
                        updateSelection();
                        vehiclePanel.scrollIntoView({ behavior: 'smooth' });
                    });
                });

                document.querySelectorAll('.similar-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const skuId = parseInt(this.dataset.skuId);
                        loadSimilarMappings(skuId);
                    });
                });
            }

                function displayPagination(pagination) {
                    if (pagination.last_page <= 1) {
                    paginationContainer.innerHTML = '';
                    return;
                }

                let html = '<nav><ul class="pagination justify-content-center">';
                
                // Previous
                html += `<li class="page-item ${pagination.current_page === 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-page="${pagination.current_page - 1}">Previous</a>
                </li>`;

                // Page numbers
                for (let i = 1; i <= pagination.last_page; i++) {
                    if (i === 1 || i === pagination.last_page || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
                        html += `<li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                            <a class="page-link" href="#" data-page="${i}">${i}</a>
                        </li>`;
                    } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
                        html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    }
                }

                // Next
                html += `<li class="page-item ${pagination.current_page === pagination.last_page ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-page="${pagination.current_page + 1}">Next</a>
                </li>`;

                html += '</ul></nav>';
                paginationContainer.innerHTML = html;

                // Add click handlers
                paginationContainer.querySelectorAll('.page-link').forEach(link => {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        const page = parseInt(this.dataset.page);
                        if (page && page !== currentPage) {
                            currentPage = page;
                            loadProducts();
                        }
                    });
                });
            }

                function updateSelection() {
                    const count = selectedSkuIds.size;
                    selectedCount.textContent = count;
                    selectedCountInfo.textContent = count;
                    
                    if (count > 0) {
                        vehiclePanel.style.display = 'block';
                        // Don't auto-search, let user search manually
                    } else {
                        vehiclePanel.style.display = 'none';
                        selectedVehicleId = null;
                        selectedVehicleInfo.style.display = 'none';
                    }

                    updateBatchMapButton();
                }

                function updateBatchMapButton() {
                    const hasProducts = selectedSkuIds.size > 0;
                    const hasVehicle = selectedVehicleId !== null;
                    batchMapBtn.disabled = !hasProducts || !hasVehicle;
                    
                    if (hasProducts && hasVehicle) {
                        batchMapBtn.classList.remove('btn-secondary');
                        batchMapBtn.classList.add('btn-success');
                    } else {
                        batchMapBtn.classList.remove('btn-success');
                        batchMapBtn.classList.add('btn-secondary');
                    }
                }

                function batchMapProducts() {
                    if (selectedSkuIds.size === 0 || !selectedVehicleId) {
                        return;
                    }

                    batchMapBtn.disabled = true;
                    batchMapBtn.innerHTML = '<i class="ti ti-loader-2 spin me-2"></i> Mapping...';

                const data = {
                    sku_ids: Array.from(selectedSkuIds),
                    vehicle_id: selectedVehicleId,
                    year_from: yearFrom.value || null,
                    year_to: yearTo.value || null,
                    position: position.value || null,
                    notes: notes.value || null,
                };

                fetch('{{ route("febest-integration.sku-fitments.batch-map") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(data)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Botble.showSuccess(data.message);
                        selectedSkuIds.clear();
                        selectedVehicleId = null;
                        vehicleSearch.value = '';
                        yearFrom.value = '';
                        yearTo.value = '';
                        position.value = '';
                        notes.value = '';
                        vehicleResults.innerHTML = '';
                        selectedVehicleInfo.style.display = 'none';
                        document.querySelectorAll('.product-checkbox').forEach(cb => cb.checked = false);
                        updateSelection();
                        loadProducts(); // Reload to remove mapped products
                        
                        // Hide vehicle panel if no products selected
                        if (selectedSkuIds.size === 0) {
                            vehiclePanel.style.display = 'none';
                        }
                    } else {
                        Botble.showError(data.message || 'Mapping failed');
                    }
                })
                .catch(error => {
                    Botble.showError('Mapping failed: ' + error.message);
                })
                .finally(() => {
                    batchMapBtn.disabled = false;
                    batchMapBtn.innerHTML = '<i class="ti ti-link me-2"></i> Map Selected Products';
                });
            }

                function loadSimilarMappings(skuId) {
                    fetch(`{{ route('febest-integration.sku-fitments.similar-mappings') }}?sku_id=${skuId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.length > 0) {
                            showSimilarMappingsModal(data);
                        } else {
                            Botble.showInfo('No similar mappings found');
                        }
                    })
                    .catch(error => {
                        console.error('Error loading similar mappings:', error);
                    });
            }

                function showSimilarMappingsModal(mappings) {
                    let html = '<div class="table-responsive"><table class="table table-sm">';
                html += '<thead><tr><th>SKU</th><th>Vehicle</th><th>Years</th><th>Action</th></tr></thead><tbody>';
                mappings.forEach(mapping => {
                    const yearRange = mapping.year_from || mapping.year_to 
                        ? `${mapping.year_from || '?'}-${mapping.year_to || '?'}` 
                        : 'All';
                    html += `
                        <tr>
                            <td>${mapping.sku}</td>
                            <td>${mapping.vehicle_name}</td>
                            <td>${yearRange}</td>
                            <td>
                                <button class="btn btn-sm btn-primary copy-mapping-btn" 
                                        data-vehicle-id="${mapping.vehicle_id}"
                                        data-year-from="${mapping.year_from || ''}"
                                        data-year-to="${mapping.year_to || ''}"
                                        data-position="${mapping.position || ''}">
                                    <i class="ti ti-copy"></i> Copy
                                </button>
                            </td>
                        </tr>
                    `;
                });
                html += '</tbody></table></div>';

                // Show in alert/panel
                const panel = document.createElement('div');
                panel.className = 'alert alert-info mt-3';
                panel.innerHTML = `
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="mb-0"><i class="ti ti-info-circle"></i> Similar Mappings Found</h6>
                        <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
                    </div>
                    ${html}
                `;
                
                // Insert before vehicle results
                vehicleResults.parentElement.insertBefore(panel, vehicleResults);

                // Add copy handlers
                panel.querySelectorAll('.copy-mapping-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        selectedVehicleId = parseInt(this.dataset.vehicleId);
                        yearFrom.value = this.dataset.yearFrom || '';
                        yearTo.value = this.dataset.yearTo || '';
                        position.value = this.dataset.position || '';
                        
                        // Select the vehicle in results
                        searchVehicles();
                        
                        panel.remove();
                        Botble.showSuccess('Mapping details copied! Select products and click "Map Selected Products"');
                    });
                });
            }

                function debounce(func, wait) {
                    let timeout;
                    return function executedFunction(...args) {
                    const later = () => {
                        clearTimeout(timeout);
                        func(...args);
                    };
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                };
            }
            } // Close initBulkMapping function

            // Initialize when DOM is ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initBulkMapping);
            } else {
                // DOM already ready, wait a bit for Ziggy if needed
                setTimeout(initBulkMapping, 100);
            }
        })(); // Close IIFE
    </script>
    <style>
        .spin {
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .product-card {
            transition: all 0.2s;
        }
        .product-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .product-card.border-primary {
            border-width: 2px !important;
        }
        .vehicle-item.active {
            background-color: var(--bs-primary);
            color: white;
        }
        .vehicle-item:hover {
            background-color: var(--bs-primary-bg-subtle);
        }
        .vehicle-item.active:hover {
            background-color: var(--bs-primary);
        }
        #vehicleResults {
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            background: white;
        }
        #vehicleResults .list-group-item {
            border-left: none;
            border-right: none;
            cursor: pointer;
        }
        #vehicleResults .list-group-item:first-child {
            border-top: none;
        }
        #vehicleResults .list-group-item:last-child {
            border-bottom: none;
        }
        #vehicleResults .list-group-item:hover {
            background-color: #f8f9fa;
        }
        #vehicleResults .list-group-item.active:hover {
            background-color: var(--bs-primary);
        }
    </style>
@endpush

