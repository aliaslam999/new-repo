@extends(Theme::getThemeNamespace('layouts.base'))

@section('content')
    @if (Theme::get('hasBreadcrumb', true))
        {!! Theme::partial('breadcrumb') !!}
    @endif

    {!! Theme::content() !!}
@endsection
