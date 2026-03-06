@extends(Theme::getThemeNamespace('layouts.base'))

@section('content')
    @if (Theme::get('hasBreadcrumb', true))
        {!! Theme::partial('breadcrumb') !!}
    @endif

    <div class="container">
        {!! Theme::content() !!}
    </div>
@endsection
