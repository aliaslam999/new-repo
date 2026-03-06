@php
    $layout = theme_option('product_list_layout');

    $requestLayout = BaseHelper::stringify(request()->input('layout'));
    if ($requestLayout && in_array($requestLayout, array_keys(get_product_single_layouts()))) {
        $layout = $requestLayout;
    }

    $layout = ($layout && in_array($layout, array_keys(get_product_single_layouts()))) ? $layout : 'product-left-sidebar';

    // Force left sidebar layout untuk halaman produk dengan vehicle
    if ($selectedVehicle && !$showCategoryGrid) {
        $layout = 'product-left-sidebar';
    }

    Theme::layout($layout === 'product-left-sidebar' ? 'product-left-sidebar' : 'full-width');

    Theme::asset()->usePath()->add('jquery-ui-css', 'css/plugins/jquery-ui.css');
    Theme::asset()->container('footer')->usePath()->add('jquery-ui-js', 'js/plugins/jquery-ui.js');
    Theme::asset()->container('footer')->usePath()->add('jquery-ui-touch-punch-js', 'js/plugins/jquery.ui.touch-punch.min.js');

    // Optimasi query: eager load untuk hindari N+1
    $products->loadMissing([
        'categories:id,name,slug',
        'categories.slugable',
        'brand:id,name', // Brand tidak punya kolom slug langsung, gunakan slugable
        'brand.slugable',
        'tags:id,name', // Tags tidak punya kolom slug langsung, gunakan slugable
        'tags.slugable'
    ]);

    $selectedVehicle = session('selected_vehicle');
    $showCategoryGrid = $selectedVehicle && !isset($category) && !request()->has('q') && !request()->has('categories');
@endphp

@if ($layout === 'product-left-sidebar')
    {{-- Untuk layout product-left-sidebar, container dan row sudah di-handle oleh layout --}}
    {{-- Hanya render konten saja --}}
    <div class="mt-4">
        @if($selectedVehicle)
            {!! Theme::partial('vehicle-info-bar') !!}
        @endif

        @if($showCategoryGrid)
            {!! Theme::partial('vehicle-category-grid') !!}
        @else
            <div class="products-listing position-relative bb-product-items-wrapper">
                @include(Theme::getThemeNamespace() . '::views.ecommerce.includes.product-items', compact('products'))
            </div>
        @endif
    </div>
@else
<div class="container mb-30" style="{{ $showCategoryGrid ? 'padding-left: 0 !important;' : '' }}">
    <div class="row {{ $showCategoryGrid ? 'no-gutters' : '' }}" style="{{ $showCategoryGrid ? 'margin-left: 0 !important; margin-right: 0 !important;' : '' }}">
        @if ($layout === 'product-full-width')
            <div class="col-lg-12 m-auto mt-4">
                <a class="shop-filter-toggle mb-0" href="#">
                    <span class="fal fa-filter mr-5"></span>
                    <span class="title">{{ __('Filters') }}</span>
                    <i class="fal fa-angle-small-up angle-up"></i>
                    <i class="fal fa-angle-small-down angle-down"></i>
                </a>
                <form action="{{ URL::current() }}" method="GET" id="products-filter-ajax">
                    @include(Theme::getThemeNamespace() . '::views.ecommerce.includes.filters')
                </form>
            </div>

            <div class="mt-4">
                @if($selectedVehicle)
                    {!! Theme::partial('vehicle-info-bar') !!}
                @endif

                @if($showCategoryGrid)
                    {!! Theme::partial('vehicle-category-grid') !!}
                @else
                    <div class="products-listing position-relative">
                        @include(Theme::getThemeNamespace() . '::views.ecommerce.includes.product-items', compact('products'))
                    </div>
                @endif
            </div>
        @elseif($layout === 'product-right-sidebar')
            <div class="col-lg-9">
                <div class="mt-4">
                    @if($selectedVehicle)
                        {!! Theme::partial('vehicle-info-bar') !!}
                    @endif

                    @if($showCategoryGrid)
                        {!! Theme::partial('vehicle-category-grid') !!}
                    @else
                        <div class="products-listing position-relative bb-product-items-wrapper">
                            @include(Theme::getThemeNamespace() . '::views.ecommerce.includes.product-items', compact('products'))
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-xl-3 primary-sidebar mt-4">
                <div class="widget-area">
                    {!! Theme::partial('vehicle-sidebar-filter') !!}

                    @if($selectedVehicle)
                        <div class="widget mb-30 category-search-widget">
                            <h5 class="section-title style-1 mb-20">{{ __('Search Category') }}</h5>
                            <div class="category-search-box position-relative">
                                <input type="text" id="category-search-input" class="form-control" placeholder="{{ __('Type to filter categories...') }}">
                                <i class="fa fa-search position-absolute" style="right: 15px; top: 50%; transform: translateY(-50%); opacity: 0.5;"></i>
                            </div>
                        </div>
                    @endif

                    @include(Theme::getThemeNamespace('views.ecommerce.includes.filters'))
                </div>
            </div>
        @endif
    </div>
</div>
@endif