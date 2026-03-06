@extends(Theme::getThemeNamespace('layouts.base'))

@section('content')
    {!! Theme::partial('vehicle-selector-hero') !!}
    {!! Theme::content() !!}
@endsection
