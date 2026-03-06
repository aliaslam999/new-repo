@php
    // Optimasi query: eager load slugable untuk hindari N+1
    $categories = Botble\Ecommerce\Models\ProductCategory::where('parent_id', 0)
        ->wherePublished()
        ->with(['slugable'])
        ->orderBy('order', 'asc')
        ->get();
@endphp

<div class="category-grid-container mt-4">
    <!-- Category Grid (Full width karena sidebar sudah di products.blade.php) -->
    <div class="section-title mb-4">
        <h3 class="font-weight-bold">{{ __('Spare parts for your car') }}</h3>
        <p class="text-muted small">{{ __('Select a category to find compatible parts') }}</p>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4" id="category-grid-wrapper">
                @foreach($categories as $category)
                    <div class="col mb-4 category-grid-item" data-category-name="{{ strtolower($category->name) }}">
                        <a href="{{ route('public.single', $category->url) }}" class="card h-100 category-card text-center border-0 shadow-sm transition-all">
                            <div class="card-body d-flex flex-column align-items-center justify-content-center p-4">
                                <div class="category-icon-wrapper mb-3">
                                    @if ($iconImage = $category->image)
                                        <img src="{{ RvMedia::getImageUrl($iconImage, 'thumb') }}" alt="{{ $category->name }}" class="img-fluid category-img">
                                    @elseif ($icon = $category->icon)
                                        <i class="{{ $icon }} fa-3x text-primary animate-icon"></i>
                                    @else
                                        <i class="fa fa-cog fa-3x text-muted opacity-50"></i>
                                    @endif
                                </div>
                                <h6 class="category-name mb-0 font-weight-bold">{{ $category->name }}</h6>
                            </div>
                        </a>
                    </div>
                @endforeach
    </div>
</div>

<style>
    /* Sticky Sidebar */
    .sticky-sidebar {
        position: sticky;
        top: 100px;
        max-height: calc(100vh - 120px);
        overflow-y: auto;
    }
    
    /* Category Sidebar */
    .category-sidebar .widget {
        background: #fff;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 20px;
    }
    
    .category-search-box {
        position: relative;
    }
    
    .category-search-box .form-control {
        padding-left: 40px;
        padding-right: 15px;
        height: 40px;
        border: 1px solid #ddd;
        border-radius: 6px;
    }
    
    .category-search-box .search-icon {
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #999;
        font-size: 14px;
        pointer-events: none;
    }
    
    .category-list-container {
        max-height: 500px;
        overflow-y: auto;
    }
    
    .category-list-vertical {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .category-list-item {
        margin-bottom: 5px;
    }
    
    .category-list-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 12px;
        border-radius: 6px;
        text-decoration: none;
        color: #333;
        transition: all 0.2s ease;
        border: 1px solid transparent;
    }
    
    .category-list-link:hover {
        background: #f8f9fa;
        border-color: #e0e0e0;
        color: #3BB77E;
    }
    
    .category-list-link:hover .category-arrow {
        color: #3BB77E;
        transform: translateX(3px);
    }
    
    /* Category List untuk sidebar di products.blade.php */
    .category-list-widget {
        margin-top: 0 !important;
        padding-top: 0 !important;
    }
    
    .category-list-widget .category-list-container {
        max-height: 500px;
        overflow-y: auto;
    }
    
    .category-list-widget .category-list-vertical {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .category-list-widget .category-list-item {
        margin-bottom: 5px;
    }
    
    .category-list-widget .category-list-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 12px;
        border-radius: 6px;
        text-decoration: none;
        color: #333;
        transition: all 0.2s ease;
        border: 1px solid transparent;
    }
    
    .category-list-widget .category-list-link:hover {
        background: #f8f9fa;
        border-color: #e0e0e0;
        color: #3BB77E;
    }
    
    .category-list-widget .category-list-link:hover .category-arrow {
        color: #3BB77E;
        transform: translateX(3px);
    }
    
    .category-list-name {
        font-size: 14px;
        font-weight: 500;
    }
    
    .category-arrow {
        font-size: 12px;
        color: #999;
        transition: all 0.2s ease;
    }
    
    /* Hide filtered items */
    .category-list-item.hidden,
    .category-grid-item.hidden {
        display: none !important;
    }
    
    /* Category Grid */
    .category-card {
        border-radius: 12px;
        background: #fdfdfd;
        border: 1px solid #f0f0f0 !important;
        transition: all 0.3s ease;
        text-decoration: none !important;
        color: inherit;
    }
    .category-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.08) !important;
        background: #fff;
        border-color: #3BB77E !important;
    }
    .category-card:hover .category-name {
        color: #3BB77E;
    }
    .category-icon-wrapper {
        height: 80px;
        width: 80px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f8f9fa;
        border-radius: 50%;
        transition: all 0.3s ease;
    }
    .category-card:hover .category-icon-wrapper {
        background: #f0f9f5;
    }
    .category-img {
        max-height: 50px;
        object-fit: contain;
    }
    .transition-all {
        transition: all 0.3s ease;
    }
    .animate-icon {
        transition: transform 0.3s ease;
    }
    .category-card:hover .animate-icon {
        transform: scale(1.1);
    }
    
    /* Responsive */
    @media (max-width: 991px) {
        .category-sidebar {
            margin-bottom: 30px;
        }
        .sticky-sidebar {
            position: relative;
            top: 0;
            max-height: none;
        }
    }
</style>
