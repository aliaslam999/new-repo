@php
    $headerStyle = theme_option('header_style') ?: '';
    $page = Theme::get('page');
    if ($page) {
        $headerStyle = $page->getMetaData('header_style', true) ?: $headerStyle;
    }
    $headerStyle = ($headerStyle && in_array($headerStyle, array_keys(get_layout_header_styles()))) ? $headerStyle : '';
@endphp

<style>
    .logo.logo-width-1 img {
        max-height: 60px;
        width: auto !important;
    }
    .header-middle-ptb-1 {
        padding: 15px 0 !important;
    }
    
    /* Mobile header scroll dengan scrollbar tersembunyi */
    @media (max-width: 991px) {
        .header-bottom {
            overflow: visible !important;
            padding-top: 5px !important;
            padding-bottom: 5px !important;
        }
        
        .header-bottom .header-wrap {
            overflow: visible !important;
            position: relative !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            padding-top: 5px !important;
            padding-bottom: 5px !important;
        }
        
        .header-bottom .header-wrap .logo {
            flex-shrink: 0 !important;
            max-width: 120px !important;
        }
        
        .header-action-right {
            overflow: visible !important;
            width: auto !important;
            min-width: 0 !important;
            flex: 1 1 0 !important;
            max-width: calc(100% - 140px) !important;
            position: relative !important;
            margin-left: 10px !important;
            display: flex !important;
            align-items: center !important;
            gap: 5px !important;
        }
        
        .header-action-right .header-action-2-mobile-scroll {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            overflow-x: auto !important;
            overflow-y: visible !important;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none; /* Firefox */
            -ms-overflow-style: none; /* IE and Edge */
            white-space: nowrap !important;
            flex: 1 1 0 !important;
            min-width: 0 !important;
            padding-right: 5px !important;
            padding-top: 5px !important;
            padding-bottom: 5px !important;
            margin-right: 0 !important;
            gap: 0 !important;
            height: 100% !important;
        }
        
        /* Hamburger menu selalu terlihat di luar scroll */
        .header-action-right .header-burger-menu {
            flex-shrink: 0 !important;
            flex-grow: 0 !important;
            margin-left: 5px !important;
            padding-top: 5px !important;
            padding-bottom: 5px !important;
            position: relative !important;
            z-index: 10 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        
        .header-action-right .header-burger-menu .burger-icon {
            width: 24px;
            height: 20px;
        }
        
        /* Pastikan elemen terakhir bisa terlihat saat di-scroll */
        .header-action-right .header-action-2-mobile-scroll .header-action-icon-2:last-child {
            margin-right: 0 !important;
            padding-right: 5px !important;
        }
        
        .header-action-right .header-action-2-mobile-scroll::-webkit-scrollbar {
            display: none !important; /* Chrome, Safari, Opera */
            width: 0 !important;
            height: 0 !important;
            background: transparent !important;
        }
        
        .header-action-right .header-action-2-mobile-scroll .header-action-icon-2 {
            flex-shrink: 0 !important;
            flex-grow: 0 !important;
            min-width: auto !important;
            width: auto !important;
            padding-top: 5px !important;
            padding-bottom: 5px !important;
        }
        
        .header-action-right .header-action-2-mobile-scroll .header-action-icon-2 > a {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 5px !important;
        }
        
        .header-action-right .header-action-2-mobile-scroll .header-action-icon-2 > a img {
            max-height: 100% !important;
            object-fit: contain !important;
        }
        
        /* Pastikan semua elemen bisa di-scroll termasuk vehicle widget */
        .header-action-right .header-action-2-mobile-scroll > * {
            flex-shrink: 0 !important;
            flex-grow: 0 !important;
        }
        
        /* Pastikan vehicle widget tidak terpotong */
        .header-action-right .vehicle-widget {
            flex-shrink: 0 !important;
            flex-grow: 0 !important;
        }
    }
</style>

<header class="header-area header-height-2 {{ $headerStyle }}">
    <div class="header-top header-top-ptb-1 d-none d-lg-block">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-xl-3 col-lg-4">
                    <div class="header-info">
                        <ul>
                            @if ($hotline = theme_option('hotline'))
                                <li><i class="fa fa-phone-alt mr-5"></i><a href="tel:{{ $hotline }}">{{ $hotline }}</a></li>
                            @endif

                            @if (is_plugin_active('ecommerce') && EcommerceHelper::isOrderTrackingEnabled())
                                <li><i class="far fa-anchor mr-5"></i><a href="{{ route('public.orders.tracking') }}">{{ __('Track Your Order') }}</a></li>
                            @endif
                        </ul>
                    </div>
                </div>

                <div class="col-xl-5 col-lg-4">
                    <div class="text-center">
                        @if (theme_option('header_messages') && $headerMessages = json_decode(theme_option('header_messages'), true))
                            <div id="news-flash" class="d-inline-block">
                                <ul>
                                    @foreach($headerMessages as $headerMessage)
                                        @if (count($headerMessage) == 4)
                                            <li>
                                                @if ($headerMessage[0]['value'])
                                                    {!! BaseHelper::renderIcon($headerMessage[0]['value'], null, ['class' => 'd-inline-block mr-5']) !!}
                                                @endif

                                                @if ($headerMessage[1]['value'])
                                                    <span class="d-inline-block">
                                                        {!! BaseHelper::clean($headerMessage[1]['value']) !!}
                                                    </span>
                                                @endif
                                                @if ($headerMessage[2]['value'] && $headerMessage[3]['value'])
                                                    &nbsp;<a class="active d-inline-block" href="{{ url($headerMessage[2]['value']) }}">{!! BaseHelper::clean($headerMessage[3]['value']) !!}</a>
                                                @endif
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>

                @php $currencies = is_plugin_active('ecommerce') ? get_all_currencies() : []; @endphp

                @if (is_plugin_active('ecommerce') || is_plugin_active('language'))
                    <div class="col-xl-4 col-lg-4">
                        <div class="header-info header-info-right">
                                <ul>
                                    @if (is_plugin_active('language'))
                                        {!! Theme::partial('language-switcher') !!}
                                    @endif

                                    @if (is_plugin_active('ecommerce'))
                                        @if (count($currencies) > 1)
                                            <li>
                                                <a class="language-dropdown-active" href="#"> <i class="fa fa-coins"></i> {{ get_application_currency()->title }} <i class="fa fa-chevron-down"></i></a>
                                                <ul class="language-dropdown">
                                                    @foreach ($currencies as $currency)
                                                        @if ($currency->id !== get_application_currency_id())
                                                            <li><a href="{{ route('public.change-currency', ['code' => $currency->title]) }}">{{ $currency->title }}</a></li>
                                                        @endif
                                                    @endforeach
                                                </ul>
                                            </li>
                                        @endif
                                        @if (auth('customer')->check())
                                            <li><a href="{{ route('customer.overview') }}">{{ auth('customer')->user()->name }}</a></li>
                                        @else
                                            <li><a href="{{ route('customer.login') }}">{{ __('Log In / Sign Up') }}</a></li>
                                        @endif
                                    @endif
                                </ul>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="header-middle header-middle-ptb-1 d-none d-lg-block">
        <div class="container">
            <div class="header-wrap header-space-between">
                <div class="logo logo-width-1">
                    @if (theme_option('logo'))
                        <a href="{{ BaseHelper::getHomepageUrl() }}"><img src="{{ RvMedia::getImageUrl(theme_option('logo')) }}" alt="{{ theme_option('site_title') }}"></a>
                    @else
                        <a href="{{ BaseHelper::getHomepageUrl() }}"><img src="{{ Theme::asset()->url('logo.png') }}" alt="{{ theme_option('site_title', 'b-Spareparts') }}"></a>
                    @endif
                </div>
                @if (is_plugin_active('ecommerce'))
                    <div class="search-style-2">
                        <form action="{{ route('public.products') }}" class="form--quick-search" data-ajax-url="{{ route('public.ajax.search-products') }}" method="get">
                            <div class="form-group--icon">
                                <div class="product-cat-label">{{ __('All Categories') }}</div>
                                <select class="product-category-select" id="product-category-select" name="categories[]">
                                    <option value="">{{ __('All Categories') }}</option>
                                    {!! ProductCategoryHelper::renderProductCategoriesSelect() !!}
                                </select>
                            </div>
                            <input type="text" name="q" class="input-search-product" placeholder="{{ __('Search for items…') }}" autocomplete="off" aria-label="{{ __('Search for products') }}">
                            <button type="submit" title="{{ __('Search') }}" aria-label="{{ __('Search') }}"> <i class="far fa-search"></i> </button>
                            <div class="panel--search-result"></div>
                        </form>
                    </div>
                    <div class="header-action-right">
                        <div class="header-action-2">
                            @if (EcommerceHelper::isCompareEnabled())
                                <div class="header-action-icon-2">
                                    <a href="{{ route('public.compare') }}" class="compare-count" aria-label="{{ __('Compare products') }}">
                                        <img class="svgInject" alt="{{ __('Compare') }}" src="{{ Theme::asset()->url('images/icons/icon-compare.svg') }}">
                                        <span class="pro-count blue"><span>{{ Cart::instance('compare')->count() }}</span></span>
                                    </a>
                                </div>
                            @endif
                            @if (EcommerceHelper::isWishlistEnabled())
                                <div class="header-action-icon-2">
                                    <a href="{{ route('public.wishlist') }}" class="wishlist-count" aria-label="{{ __('Wishlist') }}">
                                        <img class="svgInject" alt="{{ __('Wishlist') }}" src="{{ Theme::asset()->url('images/icons/icon-heart.svg') }}">
                                        <span class="pro-count blue">@if (auth('customer')->check())<span>{{ auth('customer')->user()->wishlist()->count() }}</span> @else <span>{{ Cart::instance('wishlist')->count() }}</span>@endif</span>
                                    </a>
                                </div>
                            @endif
                            <div class="header-action-icon-2">
                                <a class="mini-cart-icon" href="{{ route('public.cart') }}" aria-label="{{ __('View Cart') }}">
                                    <img alt="{{ __('Cart') }}" src="{{ Theme::asset()->url('images/icons/icon-cart.svg') }}">
                                    <span class="pro-count blue">{{ Cart::instance('cart')->count() }}</span>
                                </a>
                                <div class="cart-dropdown-wrap cart-dropdown-hm2">
                                    {!! Theme::partial('cart-panel') !!}
                                </div>
                            </div>
                            {!! Theme::partial('vehicle-widget') !!}
                            <div class="header-action-icon-2" style="padding-left: 10px;">
                                <a href="{{ route('customer.login') }}">
                                    <img alt="{{ __('Sign In') }}" src="{{ Theme::asset()->url('images/icons/icon-user.svg') }}">
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="header-bottom header-bottom-bg-color sticky-bar gray-bg sticky-blue-bg">
        <div class="container">
            <div class="header-wrap header-space-between position-relative main-nav">
                <div class="logo logo-width-1 d-block d-lg-none">
                    @if ($logo = theme_option('logo_light') ?: theme_option('logo'))
                        <a href="{{ BaseHelper::getHomepageUrl() }}"><img src="{{ RvMedia::getImageUrl($logo) }}" alt="{{ theme_option('site_title') }}"></a>
                    @else
                        <a href="{{ BaseHelper::getHomepageUrl() }}"><img src="{{ Theme::asset()->url('logo.png') }}" alt="{{ theme_option('site_title', 'b-Spareparts') }}"></a>
                    @endif
                </div>

                @if (is_plugin_active('ecommerce') && theme_option('enabled_browse_categories_on_header', 'yes') == 'yes')
                    @php
                        $openBrowse = $page && $page->template == 'homepage' && $page->getMetaData('expanding_product_categories_on_the_homepage', true) == 'yes';
                        $cantCloseBrowse = $openBrowse && $headerStyle == 'header-style-2';
                    @endphp
                    <div class="main-categories-wrap d-none d-lg-block">
                    <a class="categories-button-active @if ($openBrowse) open @endif @if ($cantCloseBrowse) cant-close @endif" href="#">
                        <span class="fa fa-list"></span> {{ __('Browse Categories') }} <i class="down far fa-chevron-down"></i> <i class="up far fa-chevron-up"></i>
                    </a>
                    @php
                        $categories = ProductCategoryHelper::getProductCategoriesWithUrl();
                    @endphp
                    <div class="categories-dropdown-wrap categories-dropdown-active-large @if ($openBrowse) default-open open @endif">
                        <ul>
                            {!! Theme::partial('product-categories-dropdown', ['categories' => $categories, 'more' => false]) !!}
                            @if (count($categories) > 10)
                                <li>
                                    <ul class="more_slide_open">
                                        {!! Theme::partial('product-categories-dropdown', ['categories' => $categories, 'more' => true]) !!}
                                    </ul>
                                </li>
                            @endif
                        </ul>

                        @if (count($categories) > 10)
                            <div class="more_categories">{{ __('Show more...') }}</div>
                        @endif
                    </div>
                </div>
                @endif
                <div class="main-menu main-menu-padding-1 main-menu-lh-2 d-none d-lg-block main-menu-light-white hover-boder hover-boder-white">
                    <nav>
                        {!!
                            Menu::renderMenuLocation('main-menu', [
                                'view' => 'main-menu',
                            ])
                        !!}
                    </nav>
                </div>

                @if ($hotline = theme_option('hotline'))
                    <div class="hotline d-none d-lg-block">
                        <p><i class="fa fa-phone-alt"></i><span>{{ __('Hotline') }}</span> <a href="tel:{{ $hotline }}" class="text-white">{{ $hotline }}</a></p>
                    </div>
                @endif

                @if (is_plugin_active('ecommerce'))
                    <div class="header-action-right d-block d-lg-none">
                        <div class="header-action-2 header-action-2-mobile-scroll">
                            @if (EcommerceHelper::isCompareEnabled())
                                <div class="header-action-icon-2">
                                    <a href="{{ route('public.compare') }}" class="compare-count">
                                        <img class="svgInject" alt="{{ __('Compare') }}" src="{{ Theme::asset()->url('images/icons/icon-compare-white.svg') }}">
                                        <span class="pro-count white"><span>{{ Cart::instance('compare')->count() }}</span></span>
                                    </a>
                                </div>
                            @endif
                            @if (EcommerceHelper::isWishlistEnabled())
                                <div class="header-action-icon-2">
                                    <a href="{{ route('public.wishlist') }}" class="wishlist-count">
                                        <img alt="b-Spareparts" src="{{ Theme::asset()->url('images/icons/icon-heart-white.svg') }}">
                                        <span class="pro-count white">@if (auth('customer')->check())<span>{{ auth('customer')->user()->wishlist()->count() }}</span> @else <span>{{ Cart::instance('wishlist')->count() }}</span>@endif</span>
                                    </a>
                                </div>
                            @endif
                            <div class="header-action-icon-2">
                                <a class="mini-cart-icon" href="{{ route('public.cart') }}">
                                    <img alt="cart" src="{{ Theme::asset()->url('images/icons/icon-cart-white.svg') }}">
                                    <span class="pro-count white">{{ Cart::instance('cart')->count() }}</span>
                                </a>
                                <div class="cart-dropdown-wrap cart-dropdown-hm2">
                                    {!! Theme::partial('cart-panel') !!}
                                </div>
                            </div>
                            {!! Theme::partial('vehicle-widget') !!}
                            <div class="header-action-icon-2">
                                <a href="{{ route('customer.login') }}">
                                    <img alt="b-Spareparts" src="{{ Theme::asset()->url('images/icons/icon-user-white.svg') }}">
                                </a>
                            </div>
                        </div>
                        <div class="header-action-icon-2 d-block d-lg-none header-burger-menu">
                            <div class="burger-icon burger-icon-white">
                                <span class="burger-icon-top"></span>
                                <span class="burger-icon-mid"></span>
                                <span class="burger-icon-bottom"></span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</header>
<div class="mobile-header-active mobile-header-wrapper-style">
    <div class="mobile-header-wrapper-inner">
        <div class="mobile-header-top">
            @if (theme_option('logo'))
                <div class="mobile-header-logo">
                    <a href="{{ BaseHelper::getHomepageUrl() }}"><img src="{{ RvMedia::getImageUrl(theme_option('logo')) }}" alt="{{ theme_option('site_title') }}"></a>
                </div>
            @else
                <div class="mobile-header-logo">
                    <a href="{{ BaseHelper::getHomepageUrl() }}"><img src="{{ Theme::asset()->url('logo.png') }}" alt="{{ theme_option('site_title', 'b-Spareparts') }}"></a>
                </div>
            @endif
            <div class="mobile-menu-close close-style-wrap close-style-position-inherit">
                <button class="close-style search-close">
                    <i class="icon-top"></i>
                    <i class="icon-bottom"></i>
                </button>
            </div>
        </div>
        @if (is_plugin_active('ecommerce'))
            @php $currencies = is_plugin_active('ecommerce') ? get_all_currencies() : []; @endphp
            <div class="mobile-header-content-area">
            <div class="mobile-search search-style-3 mobile-header-border">
                <form action="{{ route('public.products') }}" class="form--quick-search" data-ajax-url="{{ route('public.ajax.search-products') }}" method="get">
                    <input type="text" name="q" class="input-search-product" placeholder="{{ __('Search...') }}">
                    <button type="submit" title="search"> <i class="far fa-search"></i> </button>
                    <div class="panel--search-result"></div>
                </form>
            </div>
            <div class="mobile-menu-wrap mobile-header-border">
                <div class="main-categories-wrap mobile-header-border">
                    <a class="categories-button-active-2" href="#">
                        <span class="far fa-bars"></span> {{ __('Browse Categories') }} <i class="down far fa-chevron-down"></i>
                    </a>
                    <div class="categories-dropdown-wrap categories-dropdown-active-small">
                        <ul>
                            @php
                                if (! isset($categories)) {
                                    $categories = ProductCategoryHelper::getProductCategoriesWithUrl();
                                }

                                $groupedCategories = $categories->groupBy('parent_id');

                                $currentCategories = $groupedCategories->get(0);
                            @endphp

                            @if($currentCategories)
                                @foreach ($currentCategories as $category)
                                    @php
                                        $hasChildren = $groupedCategories->has($category->id);
                                    @endphp

                                    <li>
                                        <a href="{{ route('public.single', $category->url) }}">
                                            @if ($category->icon_image)
                                                <img src="{{ RvMedia::getImageUrl($category->icon_image) }}" alt="{{ $category->name }}" width="18" height="18">
                                            @elseif ($icon = $category->icon)
                                                {!! BaseHelper::renderIcon($icon) !!}
                                            @endif {{ $category->name }}

                                            @if ($hasChildren)
                                                <span class="menu-expand"><i class="down far fa-chevron-down"></i></span>
                                            @endif
                                        </a>
                                        @if ($hasChildren)
                                            <ul class="dropdown" style="display: none">
                                                @php
                                                    $currentCategories = $groupedCategories->get($category->id);
                                                @endphp
                                                @if($currentCategories)
                                                    @foreach ($currentCategories as $childCategory)
                                                        <li><a href="{{ route('public.single', $childCategory->url ) }}">{{ $childCategory->name }}</a></li>
                                                    @endforeach
                                                @endif
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            @endif
                        </ul>
                    </div>
                </div>
                <nav>
                    {!!
                        Menu::renderMenuLocation('main-menu', [
                            'options' => ['class' => 'mobile-menu'],
                            'view'    => 'mobile-menu',
                        ])
                    !!}
                </nav>
            </div>
            <div class="mobile-header-info-wrap mobile-header-border">
                @if (is_plugin_active('language'))
                    <div class="single-mobile-header-info">
                        <a class="mobile-language-active" href="#">{{ __('Language') }} <span><i class="far fa-angle-down"></i></span></a>
                        <div class="lang-curr-dropdown lang-dropdown-active">
                            <ul>
                                @php
                                    $showRelated = setting('language_show_default_item_if_current_version_not_existed', true);
                                @endphp

                                @foreach (Language::getSupportedLocales() as $localeCode => $properties)
                                    <li><a rel="alternate" hreflang="{{ $localeCode }}" href="{{ $showRelated ? Language::getLocalizedURL($localeCode) : url($localeCode) }}">{!! language_flag($properties['lang_flag'], $properties['lang_name']) !!} {{ $properties['lang_name'] }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                @if (count($currencies) > 1)
                    <div class="single-mobile-header-info">
                        <a class="mobile-language-active" href="#">{{ __('Currency') }} <span><i class="far fa-angle-down"></i></span></a>
                        <div class="lang-curr-dropdown lang-dropdown-active">
                            <ul>
                                @foreach ($currencies as $currency)
                                    <li><a href="{{ route('public.change-currency', ['code' => $currency->title]) }}">{{ $currency->title }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                @if (is_plugin_active('ecommerce'))
                    <div class="single-mobile-header-info">
                        @if (auth('customer')->check())
                            <a href="{{ route('customer.overview') }}">{{ auth('customer')->user()->name }}</a>
                        @else
                            <a href="{{ route('customer.login') }}">{{ __('Log In / Sign Up') }}</a>
                        @endif
                    </div>
                @endif

                @if ($hotline = theme_option('hotline'))
                    <div class="single-mobile-header-info">
                        <a href="tel:{{ $hotline }}">{{ $hotline }}</a>
                    </div>
                @endif
            </div>

            @if (($socialLinks = theme_option('social_links')) && $socialLinks = json_decode($socialLinks, true))
                <div class="mobile-social-icon">
                    @foreach($socialLinks as $socialLink)
                        @if (count($socialLink) == 4 && isset($socialLink[0]['value']) && isset($socialLink[1]['value']) && isset($socialLink[2]['value']) && isset($socialLink[3]['value']))
                            <a href="{{ $socialLink[2]['value'] }}"
                               title="{{ $socialLink[0]['value'] }}" style="background-color: {{ $socialLink[3]['value'] }}; border: 1px solid {{ $socialLink[3]['value'] }};">
                                {!! BaseHelper::renderIcon($socialLink[1]['value']) !!}
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
        @endif
    </div>
</div>
