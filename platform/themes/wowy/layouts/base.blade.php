<!DOCTYPE html>
<html {!! Theme::htmlAttributes() !!}>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1" />

        <meta name="csrf-token" content="{{ csrf_token() }}">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        {!! BaseHelper::googleFonts('https://fonts.googleapis.com/css2?family=' . urlencode(theme_option('font_text', 'Poppins')) . ':ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap') !!}

        <style>
            :root {
                --font-text: {{ theme_option('font_text', 'Poppins') }}, sans-serif;
                --color-brand: {{ theme_option('color_brand', '#562E9C') }};
                --primary-color: {{ theme_option('color_brand', '#562E9C') }};
                --color-brand-2: {{ theme_option('color_brand_2', '#3F1F6F') }};
                --color-primary: {{ theme_option('color_primary', '#562E9C') }};
                --color-secondary: {{ theme_option('color_secondary', '#7C4DFF') }};
                --color-warning: {{ theme_option('color_warning', '#ffb300') }};
                --color-danger: {{ theme_option('color_danger', '#ff3551') }};
                --color-success: {{ theme_option('color_success', '#3ed092') }};
                --color-info: {{ theme_option('color_info', '#562E9C') }};
                --color-text: {{ theme_option('color_text', '#7E7E7E') }};
                --color-heading: {{ theme_option('color_heading', '#253D4E') }};
                --color-grey-1: {{ theme_option('color_grey_1', '#111111') }};
                --color-grey-2: {{ theme_option('color_grey_2', '#242424') }};
                --color-grey-4: {{ theme_option('color_grey_4', '#ADADAD') }};
                --color-grey-9: {{ theme_option('color_grey_9', '#F2F3F4') }};
                --color-muted: {{ theme_option('color_muted', '#B6B6B6') }};
                --color-body: {{ theme_option('color_body', '#7E7E7E') }};
                --link-color: {{ theme_option('link_color', '#562E9C') }};
                --link-hover-color: {{ theme_option('link_hover_color', '#3F1F6F') }};
            }
        </style>
        

        {!! Theme::header() !!}
    </head>
    @php
        $selectedVehicle = session('selected_vehicle');
        if (!$selectedVehicle && \Illuminate\Support\Facades\Cookie::has('selected_vehicle')) {
            $cookieData = \Illuminate\Support\Facades\Cookie::get('selected_vehicle');
            if ($cookieData) {
                $selectedVehicle = json_decode($cookieData, true);
                // Sync to session for faster access
                if ($selectedVehicle) {
                    session(['selected_vehicle' => $selectedVehicle]);
                }
            }
        }
        $selectedVehicleJson = $selectedVehicle ? json_encode($selectedVehicle, JSON_HEX_APOS | JSON_HEX_QUOT) : null;
    @endphp
    <body {!! Theme::bodyAttributes() !!} 
        class="@if (BaseHelper::isRtlEnabled()) rtl @endif header_full_true wowy-template css_scrollbar lazy_icons btnt4_style_2 zoom_tp_2 css_scrollbar template-index wowy_toolbar_true hover_img2 swatch_style_rounded swatch_list_size_small label_style_rounded wrapper_full_width header_full_true header_sticky_true hide_scrolld_true des_header_3 h_banner_true top_bar_true prs_bordered_grid_1 search_pos_canvas lazyload @if (Theme::get('bodyClass')) {{ Theme::get('bodyClass') }} @endif"
        @if($selectedVehicleJson) data-selected-vehicle='{{ $selectedVehicleJson }}' @endif>
        {!! apply_filters(THEME_FRONT_BODY, null) !!}
        <div id="alert-container"></div>

        {!! Theme::partial('preloader') !!}

        @section('header')
            {!! Theme::partial('header') !!}
        @show

        <main class="main" id="main-section">
            @yield('content')
        </main>

        @section('footer')
            {!! Theme::partial('footer') !!}
        @show

        <div class="modal fade custom-modal" id="quick-view-modal" tabindex="-1" aria-labelledby="quick-view-modal-label" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    <div class="modal-body">
                        <div class="half-circle-spinner loading-spinner">
                            <div class="circle circle-1"></div>
                            <div class="circle circle-2"></div>
                        </div>
                        <div class="quick-view-content"></div>
                    </div>
                </div>
            </div>
        </div>

        <div data-bb-toggle="quick-shop-modal" class="modal fade custom-modal" id="quick-shop-modal" tabindex="-1" aria-labelledby="quick-shop-modal-label" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    <div class="modal-body">
                        <div class="half-circle-spinner loading-spinner">
                            <div class="circle circle-1"></div>
                            <div class="circle circle-2"></div>
                        </div>
                        <div class="quick-shop-content"></div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            window.trans = {
                "Views": "{{ __('Views') }}",
                "Read more": "{{ __('Read more') }}",
                "days": "{{ __('days') }}",
                "hours": "{{ __('hours') }}",
                "mins": "{{ __('mins') }}",
                "sec": "{{ __('sec') }}",
                "No reviews!": "{{ __('No reviews!') }}"
            };

            window.siteUrl = "{{ route('public.index') }}";

            @if (is_plugin_active('ecommerce'))
                window.currencies = {!! json_encode(get_currencies_json()) !!};
            @endif
        </script>

        {!! Theme::footer() !!}

        {{-- Vehicle filter script sudah di-load via Theme::footer() dari config.php --}}
        {{-- <script src="{{ Theme::asset()->url('js/vehicle-filter.js') }}?v={{ get_cms_version() }}"></script> --}}

        @if (session()->has('success_msg') || session()->has('error_msg') || (isset($errors) && $errors->count() > 0) || isset($error_msg))
            <script type="text/javascript">
                window.onload = function () {
                    @if (session()->has('success_msg'))
                    window.showAlert('alert-success', '{{ session('success_msg') }}');
                    @endif

                    @if (session()->has('error_msg'))
                    window.showAlert('alert-danger', '{{ session('error_msg') }}');
                    @endif

                    @if (isset($error_msg))
                    window.showAlert('alert-danger', '{{ $error_msg }}');
                    @endif

                    @if (isset($errors))
                    @foreach ($errors->all() as $error)
                    window.showAlert('alert-danger', '{!! BaseHelper::clean($error) !!}');
                    @endforeach
                    @endif
                };
            </script>
        @endif

        <div id="scrollUp" aria-label="{{ __('Scroll to top') }}"><i class="fal fa-long-arrow-up"></i></div>
    </body>
</html>
