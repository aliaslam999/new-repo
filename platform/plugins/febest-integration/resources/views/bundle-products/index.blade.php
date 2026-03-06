@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="widget">
        <div class="widget-body">
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="mb-1">
                                <i class="ti ti-package me-2"></i>
                                Bundle Products
                            </h2>
                            <p class="text-muted mb-0">Manage product bundles grouped by vehicle compatibility</p>
                        </div>
                        <div>
                            <form action="{{ route('febest-integration.bundle-products.regenerate') }}" method="POST" class="d-inline me-2">
                                @csrf
                                <button type="submit" class="btn btn-info" onclick="return confirm('Regenerate all bundle products from SKU fitments? This will update existing bundles.')">
                                    <i class="ti ti-refresh me-2"></i>
                                    Regenerate All
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            {!! $table->renderTable() !!}
        </div>
    </div>
@endsection






