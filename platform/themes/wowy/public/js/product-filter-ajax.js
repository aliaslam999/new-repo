/**
 * Product Filter AJAX - Enhanced filtering dengan namespace untuk hindari konflik
 * Namespace: ProductFilterAjaxApp
 */
(function($) {
    'use strict';
    
    // Namespace untuk hindari konflik dengan EcommerceApp yang sudah ada
    window.ProductFilterAjaxApp = {
        filterAjax: null,
        isFiltering: false,
        
        init: function() {
            const self = this;
            
            // Initialize filter handlers
            $(document).ready(function() {
                self.setupFilterHandlers();
                self.setupSortHandlers();
                self.setupPaginationHandlers();
            });
            
            // Handle browser back/forward
            window.addEventListener('popstate', function(e) {
                if (e.state && e.state.filterData) {
                    self.applyFiltersFromState(e.state.filterData);
                }
            });
        },
        
        /**
         * Setup filter handlers (checkbox, radio, etc)
         */
        setupFilterHandlers: function() {
            const self = this;
            
            // Handle checkbox filter changes - gunakan namespace untuk hindari konflik
            $(document).off('change.productFilterAjax', '.bb-product-form-filter input[type="checkbox"], .bb-product-form-filter input[type="radio"]')
                .on('change.productFilterAjax', '.bb-product-form-filter input[type="checkbox"], .bb-product-form-filter input[type="radio"]', function() {
                    if (!self.isFiltering) {
                        // Jika EcommerceApp sudah handle, kita hanya trigger refresh
                        if (typeof window.EcommerceApp !== 'undefined' && window.EcommerceApp.filterAjax) {
                            // Biarkan EcommerceApp handle
                            return;
                        }
                        self.applyFilters();
                    }
                });
            
            // Handle price range slider
            $(document).off('change.productFilterAjax', '.bb-product-form-filter input[type="range"], .price-range-input')
                .on('change.productFilterAjax', '.bb-product-form-filter input[type="range"], .price-range-input', function() {
                    if (!self.isFiltering) {
                        // Debounce untuk price range
                        clearTimeout(self.priceTimeout);
                        self.priceTimeout = setTimeout(function() {
                            if (typeof window.EcommerceApp !== 'undefined' && window.EcommerceApp.filterAjax) {
                                return;
                            }
                            self.applyFilters();
                        }, 500);
                    }
                });
        },
        
        /**
         * Setup sort handlers
         */
        setupSortHandlers: function() {
            const self = this;
            
            // Handle sort dropdown clicks - hanya jika belum di-handle oleh EcommerceApp
            $(document).off('click.productFilterAjax', '.products_ajaxsortby a').on('click.productFilterAjax', '.products_ajaxsortby a', function(e) {
                // Check jika sudah di-handle oleh EcommerceApp
                if (typeof window.EcommerceApp !== 'undefined') {
                    // Biarkan EcommerceApp handle, tapi kita juga trigger filter
                    setTimeout(function() {
                        self.applyFilters();
                    }, 100);
                    return;
                }
                
                e.preventDefault();
                const $link = $(this);
                const paramName = $link.closest('.products_ajaxsortby').data('name');
                const paramValue = $link.data('value') || self.getParamFromUrl($link.attr('href'), paramName);
                
                if (paramValue) {
                    self.updateUrlParam(paramName, paramValue);
                    self.applyFilters();
                }
            });
        },
        
        /**
         * Setup pagination handlers
         */
        setupPaginationHandlers: function() {
            const self = this;
            
            // Handle pagination links (delegated untuk handle dynamic content)
            $(document).on('click', '.bb-product-items-wrapper .pagination a, .pagination a', function(e) {
                e.preventDefault();
                const $link = $(this);
                const href = $link.attr('href');
                
                if (href && !$link.hasClass('disabled')) {
                    self.loadPage(href);
                }
            });
        },
        
        /**
         * Apply filters via AJAX
         */
        applyFilters: function() {
            const self = this;
            
            if (self.isFiltering) {
                return;
            }
            
            const $form = $('.bb-product-form-filter');
            if (!$form.length) {
                return;
            }
            
            // Cancel previous request
            if (self.filterAjax) {
                self.filterAjax.abort();
            }
            
            self.isFiltering = true;
            self.showLoading();
            
            // Get form data
            const formData = $form.serialize();
            const url = $form.attr('action') || window.location.pathname;
            
            // Get additional params from hidden inputs
            const additionalParams = {};
            $('.bb-product-items-wrapper').closest('.products-listing, .bb-product-items-wrapper').find('input[type="hidden"]').each(function() {
                const $input = $(this);
                const name = $input.attr('name');
                const value = $input.val();
                if (name && value) {
                    additionalParams[name] = value;
                }
            });
            
            // Merge params
            const allParams = new URLSearchParams(formData);
            Object.keys(additionalParams).forEach(function(key) {
                if (additionalParams[key]) {
                    allParams.set(key, additionalParams[key]);
                }
            });
            
            // Add AJAX flag
            allParams.set('s', '1'); // AJAX flag
            
            const fullUrl = url + '?' + allParams.toString();
            
            // Make AJAX request
            self.filterAjax = $.ajax({
                url: url,
                type: 'GET',
                data: allParams.toString(),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(response) {
                    self.handleFilterSuccess(response, fullUrl);
                },
                error: function(xhr, status, error) {
                    self.handleFilterError(xhr, status, error);
                },
                complete: function() {
                    self.isFiltering = false;
                    self.hideLoading();
                    self.filterAjax = null;
                }
            });
        },
        
        /**
         * Load specific page
         */
        loadPage: function(url) {
            const self = this;
            
            if (self.isFiltering) {
                return;
            }
            
            if (self.filterAjax) {
                self.filterAjax.abort();
            }
            
            self.isFiltering = true;
            self.showLoading();
            
            // Parse URL dan tambah AJAX flag
            const urlObj = new URL(url, window.location.origin);
            urlObj.searchParams.set('s', '1');
            
            self.filterAjax = $.ajax({
                url: urlObj.toString(),
                type: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(response) {
                    self.handleFilterSuccess(response, urlObj.toString());
                },
                error: function(xhr, status, error) {
                    self.handleFilterError(xhr, status, error);
                },
                complete: function() {
                    self.isFiltering = false;
                    self.hideLoading();
                    self.filterAjax = null;
                }
            });
        },
        
        /**
         * Handle successful filter response
         */
        handleFilterSuccess: function(response, url) {
            const self = this;
            
            // Check if response is HTML or JSON
            let data = response;
            if (typeof response === 'string') {
                // HTML response
                const $wrapper = $('.bb-product-items-wrapper');
                if ($wrapper.length) {
                    $wrapper.html(response);
                    
                    // Update URL tanpa reload
                    window.history.pushState({filterData: url}, '', url);
                    
                    // Scroll to top
                    $('html, body').animate({
                        scrollTop: $wrapper.offset().top - 100
                    }, 300);
                    
                    // Trigger custom event
                    $(document).trigger('productFilterSuccess', [response]);
                }
            } else if (response.data) {
                // JSON response dengan data property
                const $wrapper = $('.bb-product-items-wrapper');
                if ($wrapper.length && response.data) {
                    $wrapper.html(response.data);
                    
                    window.history.pushState({filterData: url}, '', url);
                    
                    $('html, body').animate({
                        scrollTop: $wrapper.offset().top - 100
                    }, 300);
                    
                    $(document).trigger('productFilterSuccess', [response]);
                }
            }
            
            // Update lazy load images jika ada
            if (typeof EcommerceApp !== 'undefined' && EcommerceApp.updateLazyLoad) {
                EcommerceApp.updateLazyLoad();
            }
        },
        
        /**
         * Handle filter error
         */
        handleFilterError: function(xhr, status, error) {
            console.error('Product filter error:', error);
            
            // Show error message
            if (xhr.status !== 0) { // 0 = aborted
                alert('Error loading products. Please try again.');
            }
        },
        
        /**
         * Show loading indicator
         */
        showLoading: function() {
            const $wrapper = $('.bb-product-items-wrapper');
            if ($wrapper.length) {
                $wrapper.addClass('filtering');
                $wrapper.find('.list-content-loading').show();
            }
        },
        
        /**
         * Hide loading indicator
         */
        hideLoading: function() {
            const $wrapper = $('.bb-product-items-wrapper');
            if ($wrapper.length) {
                $wrapper.removeClass('filtering');
                $wrapper.find('.list-content-loading').hide();
            }
        },
        
        /**
         * Update URL parameter
         */
        updateUrlParam: function(paramName, paramValue) {
            const url = new URL(window.location.href);
            if (paramValue) {
                url.searchParams.set(paramName, paramValue);
            } else {
                url.searchParams.delete(paramName);
            }
            window.history.replaceState({}, '', url.toString());
        },
        
        /**
         * Get parameter value from URL
         */
        getParamFromUrl: function(url, paramName) {
            try {
                const urlObj = new URL(url, window.location.origin);
                return urlObj.searchParams.get(paramName);
            } catch(e) {
                return null;
            }
        },
        
        /**
         * Apply filters from state (for browser back/forward)
         */
        applyFiltersFromState: function(stateData) {
            // Reload page dengan state data
            if (stateData) {
                window.location.href = stateData;
            }
        }
    };
    
    // Initialize saat DOM ready
    $(document).ready(function() {
        ProductFilterAjaxApp.init();
    });
    
    // Integrate dengan EcommerceApp yang sudah ada (jika ada)
    if (typeof window.EcommerceApp !== 'undefined') {
        // Override atau extend method yang ada jika perlu
        // Tapi hindari konflik dengan menggunakan namespace terpisah
    }
    
})(jQuery);




