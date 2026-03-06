@php
    $params = array_merge(['take' => $config['number_display']], EcommerceHelper::withReviewsParams());

    $featuredProducts = get_featured_products($params);
@endphp

@if ($featuredProducts->isNotEmpty())
    <div class="sidebar-widget product-sidebar  mb-30 p-20 bg-grey border-radius-10">
        <div class="widget-header position-relative mb-20 pb-10">
            <h5 class="widget-title mb-10">{{ $config['name'] }}</h5>
            <div class="bt-1 border-color-1"></div>
        </div>
        @foreach($featuredProducts as $item)
            <div class="single-post clearfix">
                <div class="image">
                    <a href="{{ $item->url }}"><img src="{{ RvMedia::getImageUrl($item->image, 'thumb', false, RvMedia::getDefaultImage()) }}" alt="{{ $item->name }}"></a>
                </div>
                <div class="content pt-10">
                    <h5><a href="{{ $item->url }}">{{ $item->name }}</a></h5>
                    @include(EcommerceHelper::viewPath('includes.product-price'), [
                        'product' => $item,
                        'priceWrapperClassName' => 'price mb-0 mt-5',
                        'priceClassName' => '',
                        'priceOriginalWrapperClassName' => 'old-price',
                        'priceOriginalClassName' => 'old-price',
                        'price' => $item->price()->getPrice(),
                        'priceFormatted' => $item->price()->displayAsText(),
                    ])
                    @if (EcommerceHelper::isReviewEnabled())
                        <div class="rating_wrap">
                            <div class="rating">
                                <div class="product_rate" style="width: {{ $item->reviews_avg * 20 }}%"></div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
