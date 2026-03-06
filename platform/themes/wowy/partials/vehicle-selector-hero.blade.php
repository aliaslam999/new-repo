@push('header')
    @if(!isset($vehicleComboboxCssLoaded))
        @php $vehicleComboboxCssLoaded = true; @endphp
        <link rel="stylesheet" href="{{ Theme::asset()->url('css/vehicle-combobox.css') }}?v={{ get_cms_version() }}">
    @endif
@endpush

<div class="vehicle-selector-hero-wrap mb-30">
    <div class="container">
        <div class="vehicle-selector-hero-card shadow-lg">
            <!-- Title Section -->
            <div class="selector-title-wrapper mb-4">
                <div class="selector-title">
                    <img src="{{ Theme::asset()->url('images/icons/vehicle-garage.svg') }}" alt="{{ __('Vehicle') }}" class="vehicle-icon-svg mr-2" width="24" height="24">
                    <h2>{{ __('Find Parts for Your Vehicle') }}</h2>
                </div>
            </div>
            
            <!-- Form Controls Section -->
            <div class="row align-items-end">
                <div class="col-lg-4 col-md-4 mb-3 mb-lg-0">
                    <label class="form-label text-white d-lg-none">{{ __('Select Make') }}</label>
                    <div class="custom-dropdown searchable" id="hero-make-dropdown" data-url="{{ route('public.car-filter.makes') }}">
                        <i class="fa fa-search hero-search-icon" aria-hidden="true"></i>
                        <input type="text" class="form-control dropdown-trigger" placeholder="{{ __('Make') }}" autocomplete="off">
                        <input type="hidden" name="make_id" class="selected-value">
                        <div class="dropdown-content">
                            <ul class="option-list">
                                <li class="loading-item">{{ __('Loading...') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4 mb-3 mb-lg-0">
                    <label class="form-label text-white d-lg-none">{{ __('Select Model') }}</label>
                    <div class="custom-dropdown searchable disabled" id="hero-model-dropdown" data-url="{{ route('public.car-filter.models') }}">
                        <i class="fa fa-search hero-search-icon" aria-hidden="true"></i>
                        <input type="text" class="form-control dropdown-trigger" placeholder="{{ __('Model') }}" disabled autocomplete="off">
                        <input type="hidden" name="model_id" class="selected-value">
                        <div class="dropdown-content">
                            <ul class="option-list">
                                <li class="empty-item">{{ __('Select Make first') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-3 mb-lg-0">
                    <label class="form-label text-white d-lg-none">{{ __('Select Year') }}</label>
                    <div class="custom-dropdown searchable disabled" id="hero-year-dropdown" data-url="{{ route('public.car-filter.years') }}">
                        <i class="fa fa-search hero-search-icon" aria-hidden="true"></i>
                        <input type="text" class="form-control dropdown-trigger" placeholder="{{ __('Year') }}" disabled autocomplete="off">
                        <input type="hidden" name="year_id" class="selected-value">
                        <div class="dropdown-content">
                            <ul class="option-list">
                                <li class="empty-item">{{ __('Select Model first') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-12">
                    <button type="button" class="btn btn-fill-out btn-block btn-search-hero w-100" title="{{ __('Search Parts') }}">
                        <i class="fa fa-search"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .vehicle-selector-hero-wrap {
        padding-top: 20px;
    }
    
    .vehicle-selector-hero-card {
        background: #fff;
        padding: 25px;
        border-radius: 15px;
        border: 1px solid #ececec;
        position: relative;
        z-index: 10;
    }
    
    .selector-title-wrapper {
        text-align: center;
    }
    
    .selector-title {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        font-size: 20px;
        font-weight: 700;
        color: #253D4E;
        margin: 0;
    }
    
    .selector-title h2 {
        font-size: 20px;
        font-weight: 700;
        color: #253D4E;
        margin: 0;
    }

    .custom-dropdown {
        position: relative;
    }
    
    /* Search icon styling for hero selector */
    .hero-search-icon {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #999;
        font-size: 14px;
        z-index: 2;
        pointer-events: none;
    }

    .custom-dropdown .dropdown-trigger {
        cursor: pointer !important;
        background-color: #fff !important;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e") !important;
        background-repeat: no-repeat !important;
        background-position: right 0.75rem center !important;
        background-size: 14px 10px !important;
        height: 48px !important;
        font-size: 14px !important;
        padding-right: 35px !important;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
    }

    /* Searchable dropdown - show dropdown arrow only (search icon via HTML) */
    .custom-dropdown.searchable .dropdown-trigger {
        cursor: text !important;
        padding-left: 40px !important;
    }
    
    /* Search button with icon */
    .btn-search-hero {
        height: 48px !important;
        width: 100% !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 0 15px !important;
    }
    
    .btn-search-hero i {
        font-size: 16px;
        color: #ffffff;
        margin: 0 auto;
    }

    .custom-dropdown.disabled .dropdown-trigger {
        background-color: #f5f5f5 !important;
        cursor: not-allowed !important;
        color: #999 !important;
    }

    .custom-dropdown.searchable.disabled .dropdown-trigger {
        cursor: not-allowed !important;
    }

    .dropdown-content {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 0 0 8px 8px;
        z-index: 9999;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        margin-top: 2px;
    }

    .custom-dropdown.active .dropdown-content {
        display: block;
    }

    .option-list {
        list-style: none;
        padding: 0;
        margin: 0;
        max-height: 250px;
        overflow-y: auto;
    }

    .option-list li {
        padding: 10px 15px;
        cursor: pointer;
        transition: all 0.15s;
        font-size: 14px;
        color: #333;
        border-bottom: 1px solid #f0f0f0;
    }

    .option-list li:last-child {
        border-bottom: none;
    }

    .option-list li:hover {
        background-color: #f0f7ff;
        color: #1976d2;
    }
    
    .option-list li.loading-item, 
    .option-list li.empty-item,
    .option-list li.no-results-item {
        color: #999;
        font-style: italic;
        cursor: default;
        padding: 15px;
        text-align: center;
    }
    
    .option-list li.loading-item:hover,
    .option-list li.empty-item:hover,
    .option-list li.no-results-item:hover {
        background: none;
        color: #999;
    }

    /* Highlight matched text in search results */
    .option-list li .highlight-match {
        color: #3BB77E;
        font-weight: 700;
        background-color: rgba(59, 183, 126, 0.1);
        padding: 0 2px;
        border-radius: 2px;
    }

    /* Focus state for keyboard navigation */
    .option-list li:focus {
        outline: none;
        background-color: #f0f7ff;
        color: #1976d2;
    }

    @media (max-width: 991px) {
        .vehicle-selector-hero-wrap {
            padding: 15px;
        }
        .vehicle-selector-hero-card {
            padding: 20px;
        }
        
        .btn-search-hero {
            width: 100% !important;
        }
    }
    
    /* Ensure button matches form field width on all screens */
    @media (min-width: 992px) {
        .btn-search-hero {
            width: 100% !important;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    'use strict';
    
    function setupHeroDropdown(id, nextDropdownId, type) {
        const wrapper = document.getElementById(id);
        if (!wrapper) {
            return;
        }
        
        const trigger = wrapper.querySelector('.dropdown-trigger');
        const input = wrapper.querySelector('.selected-value');
        const list = wrapper.querySelector('.option-list');
        const url = wrapper.getAttribute('data-url');
        
        let itemsData = [];
        let filteredData = [];
        let dataLoaded = false;
        let selectedItemText = '';
        let searchTimeout = null;

        // Helper function to get required parameters for loading data
        function getRequiredParams() {
            const params = {};
            
            // For model dropdown, we need make_id
            if (type === 'model') {
                const makeInput = document.querySelector('#hero-make-dropdown .selected-value');
                const makeValue = makeInput ? makeInput.value.trim() : '';
                if (makeValue) {
                    params.make_id = makeValue;
                }
            }
            
            // For year dropdown, we need both make_id and model_id
            if (type === 'year') {
                const makeInput = document.querySelector('#hero-make-dropdown .selected-value');
                const modelInput = document.querySelector('#hero-model-dropdown .selected-value');
                const makeValue = makeInput ? makeInput.value.trim() : '';
                const modelValue = modelInput ? modelInput.value.trim() : '';
                
                if (makeValue) {
                    params.make_id = makeValue;
                }
                if (modelValue) {
                    params.model_id = modelValue;
                }
            }
            
            return params;
        }

        // Focus event - open dropdown and show all items
        trigger.addEventListener('focus', function(e) {
            if (wrapper.classList.contains('disabled')) return;
            
            // Close other dropdowns
            document.querySelectorAll('.custom-dropdown').forEach(d => {
                if (d !== wrapper) d.classList.remove('active');
            });
            
            wrapper.classList.add('active');
            
            // Load data if not loaded yet
            if (!dataLoaded) {
                const requiredParams = getRequiredParams();
                loadData(requiredParams);
            } else {
                // Show all items when focused
                filteredData = [...itemsData];
                renderList(filteredData);
            }
        });

        // Click event - toggle dropdown
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            if (wrapper.classList.contains('disabled')) return;
            
            // Close other dropdowns
            document.querySelectorAll('.custom-dropdown').forEach(d => {
                if (d !== wrapper) d.classList.remove('active');
            });
            
            if (!wrapper.classList.contains('active')) {
                wrapper.classList.add('active');
                
                // Load data if not loaded yet
                if (!dataLoaded) {
                    const requiredParams = getRequiredParams();
                    loadData(requiredParams);
                } else {
                    // Show all items
                    filteredData = [...itemsData];
                    renderList(filteredData);
                }
            }
        });

        // Input event - filter items as user types
        trigger.addEventListener('input', function(e) {
            if (wrapper.classList.contains('disabled')) return;
            
            const searchTerm = trigger.value.toLowerCase().trim();
            const currentInputValue = input.value.trim();
            
            // Clear previous timeout
            if (searchTimeout) {
                clearTimeout(searchTimeout);
            }
            
            // Debounce search
            searchTimeout = setTimeout(function() {
                if (!dataLoaded) {
                    const requiredParams = getRequiredParams();
                    loadData(requiredParams);
                    return;
                }
                
                // Only clear selected value if user is typing something different
                // Don't clear if the typed value matches the current selected value
                const typedValueMatches = currentInputValue && 
                    (currentInputValue.toLowerCase() === searchTerm || 
                     selectedItemText.toLowerCase() === searchTerm);
                
                if (!typedValueMatches) {
                    // Clear selected value when user types something new
                    input.value = '';
                    selectedItemText = '';
                }
                
                // Filter items
                if (searchTerm === '') {
                    filteredData = [...itemsData];
                } else {
                    filteredData = itemsData.filter(item => {
                        const itemText = (item.name || item.year || item.year_name || '').toLowerCase();
                        return itemText.includes(searchTerm);
                    });
                    
                    // Sort: items starting with search term first
                    filteredData.sort((a, b) => {
                        const nameA = (a.name || a.year || a.year_name || '').toLowerCase();
                        const nameB = (b.name || b.year || b.year_name || '').toLowerCase();
                        const startsWithA = nameA.startsWith(searchTerm);
                        const startsWithB = nameB.startsWith(searchTerm);
                        
                        if (startsWithA && !startsWithB) return -1;
                        if (!startsWithA && startsWithB) return 1;
                        return nameA.localeCompare(nameB);
                    });
                }
                
                // Open dropdown if not already open
                if (!wrapper.classList.contains('active')) {
                    wrapper.classList.add('active');
                }
                
                renderList(filteredData, searchTerm);
            }, 150);
        });

        // Keyboard navigation
        trigger.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                wrapper.classList.remove('active');
                trigger.blur();
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                const firstItem = list.querySelector('li:not(.loading-item):not(.empty-item):not(.no-results-item)');
                if (firstItem) firstItem.focus();
            } else if (e.key === 'Enter' && !wrapper.classList.contains('active')) {
                // If Enter is pressed and dropdown is closed, try to match typed value
                syncTypedValue();
            }
        });

        // Blur event - sync typed value to hidden input if user typed but didn't select
        trigger.addEventListener('blur', function(e) {
            // Small delay to allow click events on dropdown items to fire first
            setTimeout(function() {
                syncTypedValue();
            }, 200);
        });

        // Function to sync typed value to hidden input
        function syncTypedValue() {
            // Helper function to clean value (remove special characters, trim)
            function cleanVal(val) {
                if (!val) return '';
                return val.toString().trim().replace(/^[Qq]\s*/, '').trim();
            }
            
            let typedValue = cleanVal(trigger.value);
            if (!typedValue) return;
            
            // If hidden input already has value, check if it matches
            const currentValue = cleanVal(input.value);
            if (currentValue && currentValue.toLowerCase() === typedValue.toLowerCase()) {
                return; // Already synced correctly
            }
            
            // Try to find exact match in itemsData
            if (dataLoaded && itemsData && itemsData.length > 0) {
                const exactMatch = itemsData.find(item => {
                    const itemText = cleanVal(item.name || item.year || item.year_name || '');
                    return itemText.toLowerCase() === typedValue.toLowerCase();
                });
                
                if (exactMatch) {
                    const itemValue = cleanVal(exactMatch.id || exactMatch.name || exactMatch.year || exactMatch.year_name || '');
                    input.value = itemValue;
                    selectedItemText = exactMatch.name || exactMatch.year || exactMatch.year_name || itemValue;
                    // Also update trigger to ensure consistency
                    trigger.value = selectedItemText;
                } else {
                    // No exact match found, but user typed something
                    // For make/model/year, ID = name, so use typed value as ID
                    input.value = typedValue;
                    selectedItemText = typedValue;
                }
            } else {
                // Data not loaded yet, but user typed something
                // Use typed value as ID (for make/model/year, ID = name)
                input.value = typedValue;
                selectedItemText = typedValue;
            }
        }

        function renderList(items, searchTerm = '') {
            list.innerHTML = '';
            
            if (!items || items.length === 0) {
                if (searchTerm) {
                    list.innerHTML = '<li class="no-results-item">{{ __("No results for") }} "' + escapeHtml(searchTerm) + '"</li>';
                } else {
                    list.innerHTML = '<li class="empty-item">{{ __("No data available") }}</li>';
                }
                return;
            }
            
            items.forEach(item => {
                const li = document.createElement('li');
                const itemText = item.name || item.year || item.year_name || '';
                
                // Highlight matching text
                if (searchTerm) {
                    const regex = new RegExp('(' + escapeRegex(searchTerm) + ')', 'gi');
                    li.innerHTML = escapeHtml(itemText).replace(regex, '<strong class="highlight-match">$1</strong>');
                } else {
                    li.textContent = itemText;
                }
                
                li.setAttribute('data-id', item.id);
                li.setAttribute('tabindex', '0');
                
                li.addEventListener('click', function(e) {
                    e.stopPropagation();
                    selectItem(item);
                });
                
                li.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        selectItem(item);
                    } else if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        if (li.nextElementSibling) li.nextElementSibling.focus();
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        if (li.previousElementSibling) {
                            li.previousElementSibling.focus();
                        } else {
                            trigger.focus();
                        }
                    }
                });
                
                list.appendChild(li);
            });
        }
        
        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }
        
        function escapeRegex(str) {
            return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }
        
        function selectItem(item) {
            const displayText = item.name || item.year || item.year_name || '';
            // Use item.id as the value (which is the name for make/model, year for year)
            const itemValue = item.id || item.name || item.year || item.year_name || '';
            trigger.value = displayText;
            input.value = itemValue;
            selectedItemText = displayText;
            wrapper.classList.remove('active');
            
            // Verify value was set correctly
            const verifyValue = input.value;
            
            // Double-check: ensure value is set
            if (!verifyValue && itemValue) {
                input.value = itemValue;
            }
            
            // Enable and load next dropdown
            if (nextDropdownId) {
                const nextWrapper = document.getElementById(nextDropdownId);
                if (nextWrapper) {
                    const nextTrigger = nextWrapper.querySelector('.dropdown-trigger');
                    
                    nextWrapper.classList.remove('disabled');
                    nextTrigger.disabled = false;
                    nextTrigger.value = '';
                    nextWrapper.querySelector('.selected-value').value = '';
                    
                    // Reset year dropdown if model changes
                    if (type === 'make') {
                        const yearWrapper = document.getElementById('hero-year-dropdown');
                        if (yearWrapper) {
                            yearWrapper.classList.add('disabled');
                            yearWrapper.querySelector('.dropdown-trigger').disabled = true;
                            yearWrapper.querySelector('.dropdown-trigger').value = '';
                            yearWrapper.querySelector('.selected-value').value = '';
                            // Reset year data
                            window['heroDropdownData_hero-year-dropdown'] = { loaded: false, items: [] };
                        }
                    }
                    
                    // Reset next dropdown data so it reloads
                    window['heroDropdownData_' + nextDropdownId] = { loaded: false, items: [] };
                    
                    // Pass the item value (which is the name) to loadNextData
                    loadNextData(nextDropdownId, itemValue, type);
                    
                    // Focus next dropdown
                    setTimeout(function() {
                        nextTrigger.focus();
                    }, 100);
                }
            }
        }
        
        function loadData(params = {}) {
            // For model/year, ensure required parameters are present
            if (type === 'model' && !params.make_id) {
                const makeInput = document.querySelector('#hero-make-dropdown .selected-value');
                const makeValue = makeInput ? makeInput.value.trim() : '';
                if (makeValue) {
                    params.make_id = makeValue;
                } else {
                    list.innerHTML = '<li class="empty-item">{{ __("Please select Make first") }}</li>';
                    return;
                }
            }
            
            if (type === 'year') {
                const makeInput = document.querySelector('#hero-make-dropdown .selected-value');
                const modelInput = document.querySelector('#hero-model-dropdown .selected-value');
                const makeValue = makeInput ? makeInput.value.trim() : '';
                const modelValue = modelInput ? modelInput.value.trim() : '';
                
                if (!params.make_id && makeValue) {
                    params.make_id = makeValue;
                }
                if (!params.model_id && modelValue) {
                    params.model_id = modelValue;
                }
                
                if (!params.make_id || !params.model_id) {
                    list.innerHTML = '<li class="empty-item">{{ __("Please select Make and Model first") }}</li>';
                    return;
                }
            }
            
            // Build URL with proper query string handling
            let fetchUrl;
            try {
                // Try to create URL object (works for absolute URLs)
                const urlObj = new URL(url, window.location.origin);
                urlObj.searchParams.set('limit', '500');
                
                if (params.make_id) {
                    urlObj.searchParams.set('make_id', params.make_id);
                }
                if (params.model_id) {
                    urlObj.searchParams.set('model_id', params.model_id);
                }
                
                fetchUrl = urlObj.toString();
            } catch (e) {
                // Fallback for relative URLs - build query string manually
                const separator = url.includes('?') ? '&' : '?';
                const queryParams = ['limit=500'];
                
                if (params.make_id) {
                    queryParams.push('make_id=' + encodeURIComponent(params.make_id));
                }
                if (params.model_id) {
                    queryParams.push('model_id=' + encodeURIComponent(params.model_id));
                }
                
                fetchUrl = url + separator + queryParams.join('&');
            }
            
            list.innerHTML = '<li class="loading-item">{{ __("Loading...") }}</li>';
            
            fetch(fetchUrl)
                .then(res => {
                    if (!res.ok) {
                        return res.text().then(text => {
                            throw new Error('HTTP ' + res.status + ': ' + text);
                        });
                    }
                    return res.json();
                })
                .then(data => {
                    itemsData = data.data || data || [];
                    filteredData = [...itemsData];
                    dataLoaded = true;
                    
                    // Store data globally for reset
                    window['heroDropdownData_' + id] = { loaded: true, items: itemsData };
                    
                    renderList(filteredData);
                })
                .catch(err => {
                    list.innerHTML = '<li class="empty-item">{{ __("Error loading data") }}</li>';
                });
        }
        
        // Expose functions globally
        window['loadHeroData_' + id] = function(params) {
            dataLoaded = false;
            itemsData = [];
            filteredData = [];
            loadData(params);
        };
        
        window['resetHeroDropdown_' + id] = function() {
            dataLoaded = false;
            itemsData = [];
            filteredData = [];
            trigger.value = '';
            input.value = '';
            selectedItemText = '';
        };
    }
    
    function loadNextData(targetId, parentId, parentType) {
        const makeInput = document.querySelector('#hero-make-dropdown .selected-value');
        const makeValue = makeInput ? makeInput.value.trim() : '';
        
        if (targetId === 'hero-model-dropdown') {
            // For model dropdown, parentId is the make name (not ID)
            if (!parentId) {
                return;
            }
            window['loadHeroData_hero-model-dropdown']({ make_id: parentId });
        } else if (targetId === 'hero-year-dropdown') {
            // For year dropdown, we need both make name and model name
            if (!makeValue || !parentId) {
                return;
            }
            window['loadHeroData_hero-year-dropdown']({ 
                make_id: makeValue,
                model_id: parentId 
            });
        }
    }

    // Initialize dropdowns
    setupHeroDropdown('hero-make-dropdown', 'hero-model-dropdown', 'make');
    setupHeroDropdown('hero-model-dropdown', 'hero-year-dropdown', 'model');
    setupHeroDropdown('hero-year-dropdown', null, 'year');

    // Helper function to clean value (remove special characters, trim)
    function cleanValue(val) {
        if (!val) return '';
        return val.toString().trim().replace(/^[Qq]\s*/, '').trim();
    }
    
    // Helper function to sync typed values to hidden inputs for all dropdowns
    function syncAllDropdownValues() {
        ['hero-make-dropdown', 'hero-model-dropdown', 'hero-year-dropdown'].forEach(function(dropdownId) {
            const wrapper = document.getElementById(dropdownId);
            if (!wrapper) return;
            
            const trigger = wrapper.querySelector('.dropdown-trigger');
            const input = wrapper.querySelector('.selected-value');
            if (!trigger || !input) return;
            
            let typedValue = cleanValue(trigger.value);
            if (!typedValue) return;
            
            // If hidden input already has a valid value, check if it matches typed value
            const currentValue = cleanValue(input.value);
            if (currentValue && currentValue.toLowerCase() === typedValue.toLowerCase()) {
                return; // Already synced correctly
            }
            
            // Try to find exact match in stored data
            const storedData = window['heroDropdownData_' + dropdownId];
            if (storedData && storedData.loaded && storedData.items && storedData.items.length > 0) {
                const exactMatch = storedData.items.find(item => {
                    const itemText = cleanValue(item.name || item.year || item.year_name || '');
                    return itemText.toLowerCase() === typedValue.toLowerCase();
                });
                
                if (exactMatch) {
                    const itemValue = cleanValue(exactMatch.id || exactMatch.name || exactMatch.year || exactMatch.year_name || '');
                    input.value = itemValue;
                    // Also update trigger to ensure consistency
                    trigger.value = exactMatch.name || exactMatch.year || exactMatch.year_name || itemValue;
                } else {
                    // No exact match found, but user typed something
                    // For make/model/year, ID = name, so use typed value as ID
                    input.value = typedValue;
                }
            } else {
                // Data not loaded yet, but user typed something
                // Use typed value as ID (for make/model/year, ID = name)
                input.value = typedValue;
            }
        });
    }

    // Close dropdowns on outside click
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.custom-dropdown')) {
            document.querySelectorAll('.custom-dropdown').forEach(d => d.classList.remove('active'));
            // Sync values when dropdowns are closed
            setTimeout(function() {
                syncAllDropdownValues();
            }, 100);
        }
    });
    
    // Load makes on page load
    setTimeout(function() {
        if (window['loadHeroData_hero-make-dropdown']) {
            window['loadHeroData_hero-make-dropdown']();
        }
    }, 100);

    // Search button handler
    // Always attach handler with high priority to ensure it works
    // This handler knows the exact structure of the hero selector
    function setupSearchButtonHandler(container) {
        // If container is provided, search within it, otherwise search all
        const searchBtns = container 
            ? container.querySelectorAll('.btn-search-hero')
            : document.querySelectorAll('.btn-search-hero');
        
        if (!searchBtns || searchBtns.length === 0) {
            console.log('Vehicle Selector Hero: Search button not found, will retry');
            return false;
        }
        
        // Attach handler to all buttons that don't have handler yet
        searchBtns.forEach(function(searchBtn) {
            // Skip if handler already attached
            if (searchBtn.getAttribute('data-hero-handler-attached') === 'true') {
                return;
            }
            
            // Use a flag to prevent double execution
            let isProcessing = false;
            
            // Mark button as having handler attached
            searchBtn.setAttribute('data-hero-handler-attached', 'true');
            
            // Attach handler with capture phase to run first
            searchBtn.addEventListener('click', function(e) {
            // Prevent double execution
            if (isProcessing) {
                console.log('Vehicle Selector Hero: Already processing, skipping');
                return;
            }
            
            e.preventDefault();
            e.stopImmediatePropagation(); // Prevent other handlers from firing
            
            isProcessing = true;
            console.log('Vehicle Selector Hero: Search button clicked');
            
            // Close all dropdowns first
            document.querySelectorAll('.custom-dropdown').forEach(d => d.classList.remove('active'));
            
            // Sync all typed values to hidden inputs before validation (multiple times to ensure it works)
            syncAllDropdownValues();
            setTimeout(function() {
                syncAllDropdownValues();
            }, 50);
            
            // Small delay to ensure sync completes
            setTimeout(function() {
                // One more sync just before validation
                syncAllDropdownValues();
                const makeInput = document.querySelector('#hero-make-dropdown .selected-value');
                const modelInput = document.querySelector('#hero-model-dropdown .selected-value');
                const yearInput = document.querySelector('#hero-year-dropdown .selected-value');
                
                const makeTrigger = document.querySelector('#hero-make-dropdown .dropdown-trigger');
                const modelTrigger = document.querySelector('#hero-model-dropdown .dropdown-trigger');
                const yearTrigger = document.querySelector('#hero-year-dropdown .dropdown-trigger');
                
                // Helper function to clean value (remove special characters, trim)
                function cleanValue(val) {
                    if (!val) return '';
                    return val.toString().trim().replace(/^[Qq]\s*/, '').trim();
                }
                
                // Get values from hidden inputs first
                let makeId = makeInput ? cleanValue(makeInput.value) : '';
                let modelId = modelInput ? cleanValue(modelInput.value) : '';
                let yearId = yearInput ? cleanValue(yearInput.value) : '';
                
                // Get display values from triggers
                let makeName = makeTrigger ? cleanValue(makeTrigger.value) : '';
                let modelName = modelTrigger ? cleanValue(modelTrigger.value) : '';
                let yearName = yearTrigger ? cleanValue(yearTrigger.value) : '';
                
                // Final fallback: if hidden input is empty but trigger has value, use trigger value as ID
                // This handles cases where sync didn't work for some reason
                if (!makeId && makeName) {
                    makeId = makeName;
                    if (makeInput) makeInput.value = makeName;
                }
                if (!modelId && modelName) {
                    modelId = modelName;
                    if (modelInput) modelInput.value = modelName;
                }
                if (!yearId && yearName) {
                    yearId = yearName;
                    if (yearInput) yearInput.value = yearName;
                }
                
                // Debug logging
                console.log('Vehicle Filter Validation:', {
                    makeId: makeId,
                    modelId: modelId,
                    yearId: yearId,
                    makeName: makeName,
                    modelName: modelName,
                    yearName: yearName,
                    makeInputValue: makeInput ? makeInput.value : 'NO INPUT',
                    modelInputValue: modelInput ? modelInput.value : 'NO INPUT',
                    yearInputValue: yearInput ? yearInput.value : 'NO INPUT',
                    makeTriggerValue: makeTrigger ? makeTrigger.value : 'NO TRIGGER',
                    modelTriggerValue: modelTrigger ? modelTrigger.value : 'NO TRIGGER',
                    yearTriggerValue: yearTrigger ? yearTrigger.value : 'NO TRIGGER'
                });

                // Final validation - check if all fields have values
                if (!makeId || !modelId || !yearId) {
                    console.error('Validation failed:', {
                        makeId: makeId || 'EMPTY',
                        modelId: modelId || 'EMPTY',
                        yearId: yearId || 'EMPTY',
                        makeInputValue: makeInput ? makeInput.value : 'NO INPUT',
                        modelInputValue: modelInput ? modelInput.value : 'NO INPUT',
                        yearInputValue: yearInput ? yearInput.value : 'NO INPUT',
                        makeTriggerValue: makeTrigger ? makeTrigger.value : 'NO TRIGGER',
                        modelTriggerValue: modelTrigger ? modelTrigger.value : 'NO TRIGGER',
                        yearTriggerValue: yearTrigger ? yearTrigger.value : 'NO TRIGGER'
                    });
                    alert('{{ __("Please select all fields") }}');
                    isProcessing = false; // Reset flag on error
                    return;
                }
                
                const csrfToken = document.querySelector('meta[name="csrf-token"]');
                if (!csrfToken) {
                    return;
                }

                fetch('/car-filter/save', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json', 
                        'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        make_id: makeId, 
                        model_id: modelId, 
                        year_id: yearId,
                        make_name: makeName, 
                        model_name: modelName, 
                        year: yearName
                    })
                })
                .then(res => res.json())
                .then(data => {
                    // Trigger event for widget update
                    if (typeof jQuery !== 'undefined') {
                        jQuery(document).trigger('vehicleSaved', [{
                            make_id: makeId,
                            model_id: modelId,
                            year_id: yearId,
                            make_name: makeName,
                            model_name: modelName,
                            year: yearName
                        }]);
                    }
                    
                    // Add to localStorage history
                    try {
                        let history = JSON.parse(localStorage.getItem('vehicle_history') || '[]');
                        history = history.filter(item => 
                            !(item.make_id == makeId && item.model_id == modelId && item.year_id == yearId)
                        );
                        history.unshift({
                            make_id: makeId,
                            model_id: modelId,
                            year_id: yearId,
                            make_name: makeName,
                            model_name: modelName,
                            year: yearName,
                            timestamp: new Date().getTime()
                        });
                        history = history.slice(0, 10);
                        localStorage.setItem('vehicle_history', JSON.stringify(history));
                    } catch(e) {}
                    
                    window.location.href = '/products';
                })
                .catch(err => {
                    // Fallback with query params
                    window.location.href = '/products?make=' + encodeURIComponent(makeId) + '&model=' + encodeURIComponent(modelId) + '&year=' + encodeURIComponent(yearId);
                });
            }, 50);
            
            // Reset processing flag after a delay
            setTimeout(function() {
                isProcessing = false;
            }, 1000);
            }, true); // Use capture: true to run before other handlers
        });
        
        console.log('Vehicle Selector Hero: Search button handler attached to', searchBtns.length, 'button(s)');
        return true;
    }
    
    // Expose function to global scope so it can be called from vehicle-info-bar
    window.setupSearchButtonHandler = setupSearchButtonHandler;
    
    // Try to setup handler immediately
    if (!setupSearchButtonHandler()) {
        // If button not found, wait for DOM ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                if (!setupSearchButtonHandler()) {
                    // Retry after a short delay
                    setTimeout(function() {
                        setupSearchButtonHandler();
                    }, 500);
                }
            });
        } else {
            // DOM already loaded, retry after short delay
            setTimeout(function() {
                setupSearchButtonHandler();
            }, 100);
        }
    }
    
    // Also try to setup after a delay to catch late-loading buttons
    setTimeout(function() {
        const btn = document.querySelector('.btn-search-hero');
        if (btn && !btn.hasAttribute('data-hero-handler-attached')) {
            console.log('Vehicle Selector Hero: Retrying handler setup');
            setupSearchButtonHandler();
        }
    }, 1000);
}); // Close DOMContentLoaded
</script>
