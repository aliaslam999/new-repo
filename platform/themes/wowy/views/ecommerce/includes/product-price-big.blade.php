@php
    $shouldShowProductPrice = (! EcommerceHelper::hideProductPrice() || EcommerceHelper::isCartEnabled())
        && (! EcommerceHelper::hideProductPriceWhenZero() || $product->price()->getPrice() > 0);
@endphp

@if ($shouldShowProductPrice)
    <div class="clearfix product-price-cover">
        <div class="product-price primary-color float-left">
            @include(EcommerceHelper::viewPath('includes.product-price'), [
                'product' => $product,
                'priceWrapperClassName' => 'd-inline-flex align-items-center',
                'priceClassName' => 'current-price text-brand',
                'priceOriginalWrapperClassName' => 'old-price font-md ml-15',
                'priceOriginalClassName' => 'old-price font-md',
                'price' => $product->price()->getPrice(),
                'priceFormatted' => $product->price()->displayAsText(),
            ])
            @if ($product->isOnSale())
                <span class="save-price font-md color3 ml-15">
                    <span class="percentage-off">{{ get_sale_percentage($product->price, $product->front_sale_price) }} {{ __('Off') }}</span>
                </span>
            @endif
        </div>
    </div>
@endif
