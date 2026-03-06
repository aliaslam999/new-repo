@php
    $limit = (int) ($shortcode->limit ?? 12);
    $columns = (int) ($shortcode->columns ?? 4);
    $categoryId = $shortcode->category_id ?? null;
    $brandId = $shortcode->brand_id ?? null;
    $orderBy = $shortcode->order_by ?? 'created_at';
    $order = $shortcode->order ?? 'desc';
    
    $vehicleId = \Botble\VehicleGarage\Helpers\SelectedVehicle::id();
    
    $products = \Botble\Ecommerce\Models\Product::query()
        ->where('status', \Botble\Base\Enums\BaseStatusEnum::PUBLISHED)
        ->where('is_variation', false);
    
    if ($categoryId) {
        $products->whereHas('categories', function($q) use ($categoryId) {
            $q->where('ec_product_categories.id', $categoryId);
        });
    }
    
    if ($brandId) {
        $products->where('brand_id', $brandId);
    }
    
    // Apply vehicle filter
    if ($vehicleId) {
        $products = $products->forVehicle($vehicleId);
    }
    
    $products = $products->orderBy($orderBy, $order)
        ->limit($limit)
        ->get();
@endphp

@if($products->count() > 0)
    <div class="products-by-vehicle shortcode-products">
        <div class="row">
            @foreach($products as $product)
                <div class="col-lg-{{ 12 / $columns }} col-md-6 col-sm-6 col-12 mb-4">
                    @include('plugins/ecommerce::themes.includes.product-item', [
                        'product' => $product
                    ])
                </div>
            @endforeach
        </div>
    </div>
@else
    <div class="alert alert-info">
        @if($vehicleId)
            {{ __('No products found for your selected vehicle.') }}
        @else
            {{ __('Please select a vehicle to see compatible products.') }}
        @endif
    </div>
@endif

