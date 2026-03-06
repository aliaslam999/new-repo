@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
<div class="container-fluid">
    <h3>AI Enriched Products</h3>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Product</th>
                <th>Confidence</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
        @foreach ($products as $product)
            <tr>
                <td>{{ $product->name }}</td>
                <td>
                    <span class="badge bg-info">
                        {{ number_format($product->ai_confidence * 100, 0) }}%
                    </span>
                </td>
                <td>{{ $product->status }}</td>
                <td>
                    <a href="{{ route('auto-parts-ai.review', $product->id) }}"
                       class="btn btn-sm btn-primary">
                        Review
                    </a>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>

    {{ $products->links() }}
</div>
@endsection
