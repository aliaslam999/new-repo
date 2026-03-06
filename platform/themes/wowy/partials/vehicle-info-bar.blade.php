@php
    $selectedVehicle = session('selected_vehicle');
@endphp

@if($selectedVehicle)
<div class="vehicle-selector-wrapper mb-4">
    <!-- Vehicle Info Bar -->
    <div class="vehicle-info-bar mb-4 p-3 border-left-red rounded shadow-sm bg-white d-flex align-items-center justify-content-between vehicle-info-bar-container">
        <div class="vehicle-details d-flex align-items-center">
            <div>
                <h4 class="mb-0 text-uppercase font-weight-bold" style="letter-spacing: 0.5px; font-size: 1.1rem;">
                    {{ $selectedVehicle['make_name'] }} {{ $selectedVehicle['model_name'] }} 
                    <span class="text-muted">({{ $selectedVehicle['year'] }})</span>
                </h4>
                <div class="small text-muted text-uppercase">
                    {{ __('Vehicle Selected') }}
                </div>
            </div>
        </div>
        <div class="vehicle-actions">
            <a href="#" class="btn btn-sm font-weight-600 mr-2 btn-change-vehicle" style="background-color: #007bff; color: #ffffff; border: none;">
                <i class="fa fa-sync-alt mr-1" style="color: #ffffff;"></i> {{ __('Change') }}
            </a>
            <a href="#" class="btn btn-sm font-weight-600 btn-cancel-vehicle-info" style="background-color: #007bff; color: #ffffff; border: none;">
                <i class="fa fa-times mr-1" style="color: #ffffff;"></i> {{ __('Cancel') }}
            </a>
        </div>
    </div>

    <!-- Vehicle Selector Hero (Hidden by default) -->
    <div class="vehicle-selector-hero-container" style="display: none;" data-hero-selector-scope="info-bar">
        {!! Theme::partial('vehicle-selector-hero') !!}
    </div>
</div>

<style>
    .vehicle-info-bar {
        border: 1px solid #e0e0e0;
        border-left: 5px solid #ff6b35; /* Using theme orange */
        transition: all 0.3s ease-in-out;
    }
    .vehicle-details h4 {
        color: #333;
    }
    .btn-change-vehicle, .btn-cancel-vehicle-info {
        text-decoration: none !important;
        color: #ffffff !important;
    }
    .btn-change-vehicle:hover {
        background-color: #0056b3 !important;
        color: #ffffff !important;
    }
    .btn-change-vehicle:hover i {
        color: #ffffff !important;
    }
    .btn-cancel-vehicle-info:hover {
        background-color: #0056b3 !important;
        color: #ffffff !important;
    }
    .btn-cancel-vehicle-info:hover i {
        color: #ffffff !important;
    }
    .btn-change-vehicle i,
    .btn-cancel-vehicle-info i {
        color: #ffffff !important;
    }

    /* Smooth transition for vehicle selector */
    .vehicle-selector-wrapper {
        position: relative;
    }
    
    .vehicle-info-bar-container {
        transition: opacity 0.3s ease-in-out, transform 0.3s ease-in-out, max-height 0.3s ease-in-out;
        overflow: hidden;
    }
    
    .vehicle-info-bar-container.hide {
        opacity: 0;
        transform: translateY(-20px);
        max-height: 0;
        margin-bottom: 0;
        padding-top: 0;
        padding-bottom: 0;
        overflow: hidden;
    }
    
    .vehicle-selector-hero-container {
        opacity: 0;
        transform: translateY(-20px);
        height: 0;
        margin-bottom: 0;
        padding-top: 0;
        padding-bottom: 0;
        overflow: hidden;
        visibility: hidden;
        position: relative;
        z-index: 100;
        transition: opacity 0.4s cubic-bezier(0.4, 0, 0.2, 1), 
                    transform 0.4s cubic-bezier(0.4, 0, 0.2, 1), 
                    height 0.5s cubic-bezier(0.4, 0, 0.2, 1), 
                    margin-bottom 0.4s cubic-bezier(0.4, 0, 0.2, 1),
                    padding-top 0.4s cubic-bezier(0.4, 0, 0.2, 1),
                    padding-bottom 0.4s cubic-bezier(0.4, 0, 0.2, 1),
                    visibility 0s linear 0.4s;
    }
    
    .vehicle-selector-hero-container.show {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        transform: translateY(0) !important;
        height: auto !important;
        margin-bottom: 20px !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        transition: opacity 0.4s cubic-bezier(0.4, 0, 0.2, 1), 
                    transform 0.4s cubic-bezier(0.4, 0, 0.2, 1), 
                    height 0.5s cubic-bezier(0.4, 0, 0.2, 1), 
                    margin-bottom 0.4s cubic-bezier(0.4, 0, 0.2, 1),
                    padding-top 0.4s cubic-bezier(0.4, 0, 0.2, 1),
                    padding-bottom 0.4s cubic-bezier(0.4, 0, 0.2, 1),
                    visibility 0s linear 0s;
        animation: slideDown 0.4s ease-in-out;
    }
    
    /* Sticky positioning saat hero selector muncul */
    .vehicle-selector-hero-container.show .vehicle-selector-hero-wrap {
        position: relative;
        background: #fff;
        z-index: 100;
        animation: fadeInUp 0.4s ease-in-out;
    }
    
    /* Animasi untuk konten di bawah agar smooth bergeser */
    .vehicle-selector-wrapper + *,
    .vehicle-selector-wrapper ~ *,
    .vehicle-selector-wrapper + .vehicle-category-grid,
    .vehicle-selector-wrapper ~ .vehicle-category-grid,
    .vehicle-selector-wrapper + .products-listing,
    .vehicle-selector-wrapper ~ .products-listing {
        transition: transform 0.5s ease-in-out, 
                    margin-top 0.5s ease-in-out,
                    opacity 0.4s ease-in-out;
        will-change: transform, margin-top;
    }
    
    /* Smooth push down effect */
    .vehicle-selector-hero-container.show ~ *,
    .vehicle-selector-wrapper:has(.vehicle-selector-hero-container.show) + * {
        animation: pushDown 0.5s ease-in-out;
    }
    
    @keyframes pushDown {
        from {
            transform: translateY(0);
        }
        to {
            transform: translateY(0);
        }
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    /* Smooth scroll behavior */
    html {
        scroll-behavior: smooth;
    }
    
    @media (prefers-reduced-motion: reduce) {
        html {
            scroll-behavior: auto;
        }
    }
    
    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>

<script>
(function() {
    'use strict';
    
    // Wait for jQuery to be ready
    function waitForJQuery(callback) {
        if (typeof jQuery !== 'undefined' && typeof $ !== 'undefined') {
            callback();
        } else {
            setTimeout(function() {
                waitForJQuery(callback);
            }, 50);
        }
    }
    
    // Namespace untuk avoid conflict
    var VehicleInfoBar = {
        initialized: false,
        $wrapper: null,
        $infoBar: null,
        $heroSelector: null,
        selectedVehicle: @json($selectedVehicle ?? null),
        prefillTimeout: null,
        
        init: function() {
            if (this.initialized) return;
            
            var self = this;
            waitForJQuery(function() {
                self.initialized = true;
                
                self.$wrapper = $('.vehicle-selector-wrapper');
                self.$infoBar = self.$wrapper.find('.vehicle-info-bar-container');
                self.$heroSelector = self.$wrapper.find('.vehicle-selector-hero-container');
                
                // Bind events dengan namespace untuk easy cleanup
                $(document).off('click.vehicleInfoBar', '.btn-change-vehicle').on('click.vehicleInfoBar', '.btn-change-vehicle', self.handleChange.bind(self));
                $(document).off('click.vehicleInfoBar', '.btn-cancel-vehicle-info').on('click.vehicleInfoBar', '.btn-cancel-vehicle-info', self.handleCancel.bind(self));
                $(document).off('vehicleSaved.vehicleInfoBar').on('vehicleSaved.vehicleInfoBar', self.handleVehicleSaved.bind(self));
            });
        },
        
        handleChange: function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            if (!this.$heroSelector.length) return false;
            
            // Hide info bar
            this.$infoBar.addClass('hide');
            
            // Show hero selector dengan delay
            var self = this;
            setTimeout(function() {
                // Force remove inline style dan show
                var heroElement = self.$heroSelector[0];
                if (!heroElement) {
                    console.error('Hero selector element not found');
                    return;
                }
                
                // Remove all inline styles yang mungkin hide element
                heroElement.removeAttribute('style');
                
                // Hitung height sebenarnya dari content
                var tempHeight = heroElement.scrollHeight;
                
                // Set height awal untuk transition
                heroElement.style.height = '0px';
                heroElement.style.display = 'block';
                heroElement.style.visibility = 'visible';
                heroElement.style.overflow = 'hidden';
                
                // Trigger reflow
                heroElement.offsetHeight;
                
                // Add class show untuk trigger transition
                self.$heroSelector.addClass('show');
                
                // Set height ke nilai sebenarnya dengan animasi
                setTimeout(function() {
                    heroElement.style.height = tempHeight + 'px';
                    
                    // Setelah animasi selesai, set ke auto
                    setTimeout(function() {
                        heroElement.style.height = 'auto';
                        heroElement.style.overflow = 'visible';
                    }, 500);
                }, 10);
                
                console.log('Hero selector shown, calculated height:', tempHeight);
                
                // Double check element visible
                setTimeout(function() {
                    if (heroElement.offsetHeight === 0 || heroElement.offsetHeight < 10) {
                        console.warn('Hero selector still not visible, forcing again');
                        // Force show dengan important lagi
                        heroElement.style.cssText = 'display: block !important; visibility: visible !important; opacity: 1 !important; position: relative !important; height: auto !important;';
                        // Check inner content
                        var innerContent = heroElement.querySelector('.vehicle-selector-hero-wrap');
                        if (innerContent) {
                            console.log('Inner content found, height:', innerContent.offsetHeight);
                        }
                    }
                }, 100);
                
                // Initialize hero selector script jika belum
                self.initializeHeroSelector();
                
                // Trigger vehicle-filter.js re-initialization setelah hero selector muncul
                self.triggerVehicleFilterInit();
                
                // Setup search button handler untuk hero selector yang baru muncul
                setTimeout(function() {
                    var heroContainer = self.$heroSelector[0];
                    if (heroContainer && typeof window.setupSearchButtonHandler === 'function') {
                        // Pass container to setup handler for this specific hero selector
                        window.setupSearchButtonHandler(heroContainer);
                    } else {
                        // Try to find and call the function from vehicle-selector-hero
                        var heroScript = document.querySelector('script[data-hero-selector-script]');
                        if (!heroScript) {
                            // Function might be in scope, try calling it directly
                            try {
                                var searchBtn = self.$heroSelector.find('.btn-search-hero')[0];
                                if (searchBtn && !searchBtn.getAttribute('data-hero-handler-attached')) {
                                    // Manually trigger setup if function exists in global scope
                                    if (window.setupSearchButtonHandler) {
                                        window.setupSearchButtonHandler(heroContainer);
                                    }
                                }
                            } catch(e) {
                                console.warn('Could not setup search button handler:', e);
                            }
                        }
                    }
                }, 700);
                
                self.resetHeroSelector();
                
                // Pre-fill setelah reset
                self.prefillTimeout = setTimeout(function() {
                    self.prefillHeroSelector();
                }, 600);
                
                // Smooth scroll ke hero selector dengan offset yang tepat
                setTimeout(function() {
                    var heroTop = self.$heroSelector.offset().top;
                    var currentScroll = $(window).scrollTop();
                    var windowHeight = $(window).height();
                    var heroHeight = self.$heroSelector.outerHeight();
                    
                    // Hitung posisi scroll yang optimal
                    // Pastikan hero selector tidak terlalu dekat ke atas (biarkan space untuk header)
                    var headerOffset = 100; // Space untuk header/sticky elements
                    var targetScroll = heroTop - headerOffset;
                    
                    // Jangan scroll jika hero selector sudah cukup terlihat
                    var heroBottom = heroTop + heroHeight;
                    var viewportTop = currentScroll + headerOffset;
                    var viewportBottom = currentScroll + windowHeight;
                    
                    // Scroll hanya jika hero selector tidak sepenuhnya terlihat
                    if (heroTop < viewportTop || heroBottom > viewportBottom) {
                        // Smooth scroll dengan easing
                        $('html, body').stop(true, false).animate({
                            scrollTop: Math.max(0, targetScroll)
                        }, {
                            duration: 400,
                            easing: 'swing',
                            complete: function() {
                                // Pastikan hero selector tetap terlihat setelah scroll
                                var finalTop = self.$heroSelector.offset().top;
                                if (finalTop < headerOffset) {
                                    $('html, body').scrollTop(finalTop - headerOffset);
                                }
                            }
                        });
                    }
                }, 400);
            }, 200);
            
            return false;
        },
        
        initializeHeroSelector: function() {
            // Script hero selector sudah ter-include di partial
            // Tapi karena element hidden saat DOMContentLoaded, script mungkin tidak ter-initialize
            // Kita perlu manually trigger initialization untuk dropdown dalam container ini
            
            var self = this;
            var $container = this.$heroSelector;
            
            // Wait untuk memastikan element sudah visible dan script ready
            setTimeout(function() {
                // Get dropdowns dalam container ini (scoped)
                var makeDropdown = $container.find('#hero-make-dropdown')[0];
                
                if (!makeDropdown) {
                    console.warn('Hero selector dropdown not found');
                    return;
                }
                
                // Check jika script hero selector sudah ter-execute
                // Script hero selector menggunakan getElementById yang hanya ambil element pertama
                // Jadi kita perlu pastikan dropdown dalam container ini ter-initialize
                
                // Trigger manual initialization dengan memanggil setupHeroDropdown
                // Tapi karena script sudah ter-execute, kita perlu re-run setup untuk dropdown ini
                
                // Alternative: Trigger focus untuk force initialize
                var makeTrigger = makeDropdown.querySelector('.dropdown-trigger');
                if (makeTrigger) {
                    // Simulate click untuk trigger initialization
                    makeTrigger.click();
                    setTimeout(function() {
                        makeTrigger.blur();
                        // Close dropdown
                        makeDropdown.classList.remove('active');
                    }, 100);
                }
                
                // Load makes untuk dropdown ini
                if (window['loadHeroData_hero-make-dropdown']) {
                    setTimeout(function() {
                        window['loadHeroData_hero-make-dropdown']();
                    }, 500);
                } else {
                    console.warn('loadHeroData_hero-make-dropdown function not found');
                }
            }, 500);
        },
        
        triggerVehicleFilterInit: function() {
            // Trigger vehicle-filter.js re-initialization setelah hero selector muncul
            // Karena vehicle-filter.js mencari .vehicle-selector-hero-wrap saat DOMContentLoaded
            // Tapi hero selector di vehicle-info-bar hidden saat itu, jadi perlu re-initialize
            
            var self = this;
            setTimeout(function() {
                var $heroWrap = self.$heroSelector.find('.vehicle-selector-hero-wrap');
                
                if ($heroWrap.length) {
                    // Trigger custom event untuk vehicle-filter.js
                    $(document).trigger('vehicleSelectorShown', [$heroWrap]);
                    
                    // Atau langsung call initializeVehicleSelectors jika ada
                    if (typeof window.initializeVehicleSelectors === 'function') {
                        window.initializeVehicleSelectors();
                    }
                    
                    // Atau trigger manual initialization untuk container ini
                    if (typeof window.VehicleSelector !== 'undefined') {
                        // Re-initialize untuk container ini
                        $heroWrap.each(function() {
                            if (!$(this).data('vehicle-selector-initialized')) {
                                try {
                                    new window.VehicleSelector($(this));
                                } catch(e) {
                                    console.warn('VehicleSelector initialization failed:', e);
                                }
                            }
                        });
                    }
                }
            }, 600);
        },
        
        handleCancel: function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            var $btn = $(e.currentTarget);
            $btn.addClass('loading');
            
            $.ajax({
                url: '/car-filter/clear',
                method: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function() {
                    location.reload();
                },
                error: function() {
                    location.reload();
                }
            });
            
            return false;
        },
        
        resetHeroSelector: function() {
            // Clear timeout jika ada
            if (this.prefillTimeout) {
                clearTimeout(this.prefillTimeout);
                this.prefillTimeout = null;
            }
            
            // Scoped selector - hanya dalam container ini
            var $container = this.$heroSelector;
            
            // Reset make
            var makeWrapper = $container.find('#hero-make-dropdown')[0];
            if (makeWrapper && window['resetHeroDropdown_hero-make-dropdown']) {
                window['resetHeroDropdown_hero-make-dropdown']();
            }
            
            // Reset model
            var modelWrapper = $container.find('#hero-model-dropdown')[0];
            if (modelWrapper) {
                modelWrapper.classList.add('disabled');
                var modelTrigger = modelWrapper.querySelector('.dropdown-trigger');
                var modelInput = modelWrapper.querySelector('.selected-value');
                if (modelTrigger) {
                    modelTrigger.disabled = true;
                    modelTrigger.value = '';
                }
                if (modelInput) {
                    modelInput.value = '';
                }
                if (window['resetHeroDropdown_hero-model-dropdown']) {
                    window['resetHeroDropdown_hero-model-dropdown']();
                }
            }
            
            // Reset year
            var yearWrapper = $container.find('#hero-year-dropdown')[0];
            if (yearWrapper) {
                yearWrapper.classList.add('disabled');
                var yearTrigger = yearWrapper.querySelector('.dropdown-trigger');
                var yearInput = yearWrapper.querySelector('.selected-value');
                if (yearTrigger) {
                    yearTrigger.disabled = true;
                    yearTrigger.value = '';
                }
                if (yearInput) {
                    yearInput.value = '';
                }
                if (window['resetHeroDropdown_hero-year-dropdown']) {
                    window['resetHeroDropdown_hero-year-dropdown']();
                }
            }
        },
        
        prefillHeroSelector: function() {
            if (!this.selectedVehicle) return;
            
            var $container = this.$heroSelector;
            var vehicle = this.selectedVehicle;
            
            // Set make
            var makeTrigger = $container.find('#hero-make-dropdown .dropdown-trigger')[0];
            var makeInput = $container.find('#hero-make-dropdown .selected-value')[0];
            if (makeTrigger && makeInput) {
                makeTrigger.value = vehicle.make_name || '';
                makeInput.value = vehicle.make_id || vehicle.make_name || '';
            }
            
            // Load models
            var self = this;
            if (vehicle.make_id || vehicle.make_name) {
                if (window['loadHeroData_hero-model-dropdown']) {
                    window['loadHeroData_hero-model-dropdown']({ 
                        make_id: vehicle.make_id || vehicle.make_name 
                    });
                    
                    // Set model setelah delay untuk load data
                    setTimeout(function() {
                        var modelTrigger = $container.find('#hero-model-dropdown .dropdown-trigger')[0];
                        var modelInput = $container.find('#hero-model-dropdown .selected-value')[0];
                        var modelWrapper = $container.find('#hero-model-dropdown')[0];
                        
                        if (modelTrigger && modelInput && modelWrapper) {
                            modelTrigger.value = vehicle.model_name || '';
                            modelInput.value = vehicle.model_id || vehicle.model_name || '';
                            modelWrapper.classList.remove('disabled');
                            modelTrigger.disabled = false;
                        }
                        
                        // Load years
                        if (vehicle.model_id || vehicle.model_name) {
                            if (window['loadHeroData_hero-year-dropdown']) {
                                window['loadHeroData_hero-year-dropdown']({ 
                                    make_id: vehicle.make_id || vehicle.make_name,
                                    model_id: vehicle.model_id || vehicle.model_name
                                });
                                
                                // Set year setelah delay
                                setTimeout(function() {
                                    var yearTrigger = $container.find('#hero-year-dropdown .dropdown-trigger')[0];
                                    var yearInput = $container.find('#hero-year-dropdown .selected-value')[0];
                                    var yearWrapper = $container.find('#hero-year-dropdown')[0];
                                    
                                    if (yearTrigger && yearInput && yearWrapper) {
                                        yearTrigger.value = vehicle.year || '';
                                        yearInput.value = vehicle.year_id || vehicle.year || '';
                                        yearWrapper.classList.remove('disabled');
                                        yearTrigger.disabled = false;
                                    }
                                }, 500);
                            }
                        }
                    }, 500);
                }
            }
        },
        
        handleVehicleSaved: function(e, vehicleData) {
            // Hide hero selector
            this.$heroSelector.removeClass('show');
            
            // Show info bar setelah delay
            var self = this;
            setTimeout(function() {
                self.$infoBar.removeClass('hide');
                
                // Reload setelah transition
                setTimeout(function() {
                    location.reload();
                }, 300);
            }, 150);
        }
    };
    
    // Initialize saat DOM ready dengan jQuery check
    waitForJQuery(function() {
        $(document).ready(function() {
            VehicleInfoBar.init();
        });
    });
})();
</script>
@endif
