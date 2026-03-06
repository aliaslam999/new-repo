@extends(Theme::getThemeNamespace('layouts.base'))

@php
    Theme::asset()->container('footer')->usePath()->add('jquery.theia.sticky-js', 'js/plugins/jquery.theia.sticky.js');
@endphp

@section('content')
    @if (Theme::get('hasBreadcrumb', true))
        {!! Theme::partial('breadcrumb') !!}
    @endif

    <section class="mt-60 mb-60">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 primary-sidebar sticky-sidebar">
                    <div class="widget-area">
                        @php
                            // Cek apakah ini halaman products dengan vehicle (showCategoryGrid)
                            $selectedVehicle = session('selected_vehicle');
                            $isProductsPage = request()->routeIs('public.products') || request()->routeIs('public.product-category');
                            $showCategoryGrid = $selectedVehicle && $isProductsPage && !request()->has('q') && !request()->has('categories');
                        @endphp
                        
                        @if($selectedVehicle && $showCategoryGrid)
                            <!-- Categories List - Posisi paling atas -->
                            <div class="widget mb-30 category-list-widget" style="margin-top: 0 !important; padding-top: 0 !important;">
                                <h5 class="section-title style-1 mb-20">
                                    <i class="fa fa-list mr-2"></i>
                                    {{ __('Categories') }}
                                </h5>
                                
                                <!-- Search Box -->
                                <div class="category-search-box position-relative mb-3">
                                    <input type="text" 
                                           id="category-search-input-grid" 
                                           class="form-control" 
                                           placeholder="{{ __('Search for a category') }}"
                                           autocomplete="off">
                                    <i class="fa fa-search position-absolute search-icon" aria-hidden="true"></i>
                                </div>
                                
                                <!-- Categories List -->
                                <div class="category-list-container ps-custom-scrollbar" id="category-list-container">
                                    @php
                                        $sidebarCategories = Botble\Ecommerce\Models\ProductCategory::where('parent_id', 0)
                                            ->wherePublished()
                                            ->with(['slugable'])
                                            ->orderBy('order', 'asc')
                                            ->get();
                                    @endphp
                                    <ul class="ps-list--categories category-list-vertical">
                                        @foreach($sidebarCategories as $category)
                                            <li class="category-list-item" data-category-name="{{ strtolower($category->name) }}">
                                                <a href="{{ route('public.single', $category->url) }}" 
                                                   class="category-list-link d-flex align-items-center justify-content-between">
                                                    <span class="category-list-name">{{ $category->name }}</span>
                                                    <i class="fa fa-chevron-right category-arrow"></i>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                            
                            <style>
                                /* Hide SEMUA widget kecuali category-list-widget yang kita buat */
                                .widget-area > *:not(.category-list-widget),
                                .widget-area .widget:not(.category-list-widget),
                                .widget-area .sidebar-widget:not(.category-list-widget),
                                .widget-area .widget_categories,
                                .widget-area .sidebar-widget.widget_categories,
                                .widget-area .widget_featured_products,
                                .widget-area .sidebar-widget.widget_featured_products,
                                .widget-area [class*="featured"],
                                .primary-sidebar .widget:not(.category-list-widget),
                                .primary-sidebar .sidebar-widget:not(.category-list-widget),
                                .primary-sidebar .widget_categories,
                                .primary-sidebar .sidebar-widget.widget_categories,
                                .primary-sidebar .widget_featured_products,
                                .primary-sidebar .sidebar-widget.widget_featured_products,
                                .primary-sidebar [class*="featured"] {
                                    display: none !important;
                                    visibility: hidden !important;
                                    height: 0 !important;
                                    overflow: hidden !important;
                                    margin: 0 !important;
                                    padding: 0 !important;
                                }
                                
                                /* Pastikan hanya category-list-widget yang muncul dan di posisi paling atas */
                                .widget-area .category-list-widget {
                                    display: block !important;
                                    visibility: visible !important;
                                    margin-top: 0 !important;
                                    padding-top: 0 !important;
                                    order: -1 !important; /* Pindah ke posisi paling atas */
                                }
                                
                                /* Pastikan widget-area tidak ada padding/margin di atas */
                                .primary-sidebar .widget-area {
                                    padding-top: 0 !important;
                                    margin-top: 0 !important;
                                    padding-left: 0 !important;
                                    padding-right: 0 !important;
                                }
                                
                                /* Pastikan primary-sidebar tidak ada margin/padding */
                                .primary-sidebar {
                                    margin-top: 0 !important;
                                    padding-left: 0 !important;
                                    padding-right: 15px !important; /* Hanya padding kanan untuk spacing dengan content */
                                }
                                
                                /* Pastikan row tidak ada margin negatif yang menyebabkan spacing */
                                .row > .col-lg-3.primary-sidebar {
                                    padding-left: 0 !important;
                                }
                                
                                /* Pastikan container tidak ada padding kiri yang menyebabkan spacing */
                                .container {
                                    padding-left: 0 !important;
                                    padding-right: 15px !important;
                                }
                                
                                /* Pastikan row tidak offset dengan margin negatif */
                                .row {
                                    margin-left: 0 !important;
                                    margin-right: 0 !important;
                                }
                            </style>
                            <script>
                                // Hapus widget yang tidak diinginkan dengan JavaScript - lebih agresif
                                (function() {
                                    function removeUnwantedWidgets() {
                                        const widgetArea = document.querySelector('.primary-sidebar .widget-area, .widget-area');
                                        if (!widgetArea) return;
                                        
                                        // Hapus semua widget kecuali category-list-widget
                                        const widgets = Array.from(widgetArea.children);
                                        widgets.forEach(function(widget) {
                                            if (!widget.classList.contains('category-list-widget')) {
                                                const heading = widget.querySelector('h5');
                                                const headingText = heading ? heading.textContent.trim() : '';
                                                const widgetText = widget.textContent || '';
                                                const widgetClass = widget.className || '';
                                                
                                                // Hapus jika mengandung Categories (kecuali yang kita buat), Featured, atau Manufacturers
                                                if (headingText.includes('Categories') && !widget.classList.contains('category-list-widget') ||
                                                    headingText.includes('Featured Products') ||
                                                    headingText.includes('Featured') ||
                                                    headingText.includes('Manufacturers') ||
                                                    widgetText.includes('FEATURED') || 
                                                    widgetText.includes('Featured') ||
                                                    widgetClass.includes('featured') ||
                                                    widgetClass.includes('widget_categories') ||
                                                    widgetClass.includes('product-categories')) {
                                                    widget.style.display = 'none';
                                                    widget.remove();
                                                }
                                            }
                                        });
                                    }
                                    
                                    // Jalankan beberapa kali untuk memastikan
                                    if (document.readyState === 'loading') {
                                        document.addEventListener('DOMContentLoaded', function() {
                                            removeUnwantedWidgets();
                                            setTimeout(removeUnwantedWidgets, 100);
                                            setTimeout(removeUnwantedWidgets, 500);
                                        });
                                    } else {
                                        removeUnwantedWidgets();
                                        setTimeout(removeUnwantedWidgets, 100);
                                        setTimeout(removeUnwantedWidgets, 500);
                                    }
                                })();
                            </script>
                        @else
                            {!! dynamic_sidebar('product_sidebar') !!}
                        @endif
                    </div>
                </div>
                <div class="col-lg-9">
                    {!! Theme::content() !!}
                </div>
            </div>
        </div>
    </section>
@endsection
