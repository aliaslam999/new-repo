@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
<h3>{{ $product->name }}</h3>

<p>
    AI Confidence:
    <strong>{{ $product->ai_confidence * 100 }}%</strong>
</p>

<h4>Vehicle Compatibility</h4>

<ul>
@foreach ($compatibility as $item)
    <li>
        Vehicle Variant ID: {{ $item->vehicle_variant_id }}
    </li>
@endforeach
</ul>

<a href="#" class="btn btn-success">Approve & Publish</a>
@endsection
