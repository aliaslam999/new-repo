console.log('Vehicle Filter Simple: Script loaded');

(function ($) {
    'use strict';

    // Prevent multiple initializations
    if (window.__vehicleFilterSimpleInitialized) {
        console.log('Vehicle Filter Simple: Already initialized, skipping');
        return;
    }
    window.__vehicleFilterSimpleInitialized = true;

    // Check if vehicle-filter.js is already initialized
    if (window.__vehicleFilterInitialized) {
        console.log('Vehicle Filter Simple: vehicle-filter.js is active, skipping initialization');
        return;
    }

    $(document).ready(function () {
        console.log('Vehicle Filter Simple: DOM Ready');

        // Find all vehicle selector containers
        $('.vehicle-selector-hero-wrap, .vehicle-sidebar-filter').each(function () {
            const $container = $(this);
            
            // Skip if already initialized by vehicle-filter.js
            if ($container.data('vehicle-selector-initialized')) {
                console.log('Vehicle Filter Simple: Container already initialized by vehicle-filter.js, skipping');
                return;
            }
            
            // Mark as initialized to prevent duplicate initialization
            $container.data('vehicle-filter-simple-initialized', true);
            
            const $makeSelect = $container.find('.vehicle-make-select');
            const $modelSelect = $container.find('.vehicle-model-select');
            const $yearSelect = $container.find('.vehicle-year-select');

            console.log('Vehicle Filter Simple: Found container', $container[0]);
            console.log('Vehicle Filter Simple: Make select', $makeSelect.length, $makeSelect.data('url'));

            if ($makeSelect.length === 0) {
                console.warn('Vehicle Filter Simple: No make select found');
                return;
            }

            // Load Makes on page load
            const makeUrl = $makeSelect.data('url');
            if (makeUrl) {
                console.log('Vehicle Filter Simple: Loading makes from', makeUrl);
                $.ajax({
                    url: makeUrl,
                    method: 'GET',
                    data: { limit: 100 },
                    success: function (res) {
                        console.log('Vehicle Filter Simple: Makes loaded', res);
                        const data = Array.isArray(res.data) ? res.data : (Array.isArray(res) ? res : []);
                        if (data && data.length > 0) {
                            $makeSelect.empty().append('<option value="">Select Make</option>');
                            data.forEach(function (item) {
                                $makeSelect.append('<option value="' + item.id + '">' + item.name + '</option>');
                            });
                            console.log('Vehicle Filter Simple: Makes populated', data.length);
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error('Vehicle Filter Simple: Error loading makes', error, xhr.responseText);
                    }
                });
            }

            // When Make changes, load Models
            // Use namespaced event to prevent conflicts
            $makeSelect.off('change.vehicleFilterSimple').on('change.vehicleFilterSimple', function () {
                const makeId = $(this).val();
                console.log('Vehicle Filter Simple: Make changed to', makeId);

                // Reset model and year
                $modelSelect.empty().append('<option value="">Select Model</option>').prop('disabled', true);
                $yearSelect.empty().append('<option value="">Select Year</option>').prop('disabled', true);

                if (makeId) {
                    const modelUrl = $modelSelect.data('url');
                    if (modelUrl) {
                        console.log('Vehicle Filter Simple: Loading models from', modelUrl);
                        $.ajax({
                            url: modelUrl,
                            method: 'GET',
                            data: { make_id: makeId, limit: 100 },
                            success: function (res) {
                                console.log('Vehicle Filter Simple: Models loaded', res);
                                const data = Array.isArray(res.data) ? res.data : (Array.isArray(res) ? res : []);
                                if (data && data.length > 0) {
                                    $modelSelect.empty().append('<option value="">Select Model</option>');
                                    data.forEach(function (item) {
                                        $modelSelect.append('<option value="' + item.id + '">' + item.name + '</option>');
                                    });
                                    $modelSelect.prop('disabled', false);
                                    console.log('Vehicle Filter Simple: Models populated', data.length);
                                }
                            },
                            error: function (xhr, status, error) {
                                console.error('Vehicle Filter Simple: Error loading models', error);
                            }
                        });
                    }
                }
            });

            // When Model changes, load Years
            // Use namespaced event to prevent conflicts
            $modelSelect.off('change.vehicleFilterSimple').on('change.vehicleFilterSimple', function () {
                const makeId = $makeSelect.val();
                const modelId = $(this).val();
                console.log('Vehicle Filter Simple: Model changed to', modelId);

                // Reset year
                $yearSelect.empty().append('<option value="">Select Year</option>').prop('disabled', true);

                if (modelId) {
                    const yearUrl = $yearSelect.data('url');
                    if (yearUrl) {
                        console.log('Vehicle Filter Simple: Loading years from', yearUrl);
                        $.ajax({
                            url: yearUrl,
                            method: 'GET',
                            data: { make_id: makeId, model_id: modelId },
                            success: function (res) {
                                console.log('Vehicle Filter Simple: Years loaded', res);
                                const data = Array.isArray(res.data) ? res.data : (Array.isArray(res) ? res : []);
                                if (data && data.length > 0) {
                                    $yearSelect.empty().append('<option value="">Select Year</option>');
                                    data.forEach(function (item) {
                                        $yearSelect.append('<option value="' + item.id + '">' + (item.year || item.name) + '</option>');
                                    });
                                    $yearSelect.prop('disabled', false);
                                    console.log('Vehicle Filter Simple: Years populated', data.length);
                                }
                            },
                            error: function (xhr, status, error) {
                                console.error('Vehicle Filter Simple: Error loading years', error);
                            }
                        });
                    }
                }
            });

            // Search button click
            // Use namespaced event to prevent conflicts with vehicle-filter.js
            $container.find('.btn-search-hero').off('click.vehicleFilterSimple').on('click.vehicleFilterSimple', function (e) {
                e.preventDefault();
                const makeId = $makeSelect.val();
                const modelId = $modelSelect.val();
                const yearId = $yearSelect.val();

                if (!makeId || !modelId || !yearId) {
                    alert('Please select Make, Model, and Year');
                    return;
                }

                // Save selection and redirect
                $.ajax({
                    url: '/car-filter/save',
                    method: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        make_id: makeId,
                        model_id: modelId,
                        year_id: yearId,
                        make_name: $makeSelect.find(':selected').text(),
                        model_name: $modelSelect.find(':selected').text(),
                        year: $yearSelect.find(':selected').text()
                    },
                    success: function () {
                        window.location.href = '/products';
                    },
                    error: function () {
                        window.location.href = '/products';
                    }
                });
            });
        });
    });

})(jQuery);
