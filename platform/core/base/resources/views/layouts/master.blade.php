<x-core::layouts.base>
    @push('header')
        <style>
            /* Fix footer position - ensure it stays at bottom without excessive spacing */
            .page-wrapper {
                display: flex;
                flex-direction: column;
                min-height: calc(100vh - 60px);
            }

            .page-body {
                flex: 1 0 auto;
            }

            .footer {
                flex-shrink: 0;
                margin-top: auto;
            }
        </style>
    @endpush

    @include('core/base::layouts.' . AdminAppearance::getCurrentLayout() . '.partials.before-content')

    <div @class([
        'page-wrapper',
        'rv-media-integrate-wrapper' => Route::currentRouteName() === 'media.index',
    ])>
        @include('core/base::layouts.partials.page-header')

        <main class="page-body page-content">
            <div class="{{ AdminAppearance::getContainerWidth() }}">
                {!! apply_filters('core_layout_before_content', null) !!}

                @yield('content')

                {!! apply_filters('core_layout_after_content', null) !!}
            </div>
        </main>

        @include('core/base::layouts.partials.footer')
    </div>

    @include('core/base::layouts.' . AdminAppearance::getCurrentLayout() . '.partials.after-content')

    <x-slot:header-layout>
        @if (\Botble\Base\Supports\Core::make()->isSkippedLicenseReminder())
            @include('core/base::system.license-invalid', ['hidden' => false])
        @endif
    </x-slot:header-layout>

    <x-slot:footer>
        @include('core/base::global-search.form')
        @include('core/media::partials.media')

        {!! rescue(fn() => app(Tighten\Ziggy\BladeRouteGenerator::class)->generate(), report: false) !!}

        @if (App::hasDebugModeEnabled())
            <x-core::debug-badge />
        @endif
    </x-slot:footer>
</x-core::layouts.base>
