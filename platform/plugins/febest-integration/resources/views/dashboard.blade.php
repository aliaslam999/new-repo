@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="widget">
        <div class="widget-body">
            <div class="row">
                <div class="col-12">
                    <div class="mb-4">
                        <h2 class="mb-2">
                            <i class="ti ti-dashboard me-2"></i>
                            FEBEST Integration Dashboard
                        </h2>
                        <p class="text-muted">Manage spare parts products from FEBEST API easily. Follow the steps below.</p>
                    </div>
                </div>
            </div>

            {{-- Step-by-Step Guide --}}
            <div class="row mb-4">
                <div class="col-12">
                    <x-core::card>
                        <x-core::card.header>
                            <x-core::card.title class="fw-semibold">
                                <i class="ti ti-list-numbers me-2"></i>
                                Product Setup Guide (Step-by-Step)
                            </x-core::card.title>
                        </x-core::card.header>
                        <x-core::card.body>
                            <div class="steps-container">
                                {{-- Step 1 --}}
                                <div class="step-item mb-4 p-4 border rounded shadow-sm {{ session('step_completed_1') ? 'bg-light-success' : 'bg-white' }}">
                                    <div class="d-flex align-items-start">
                                        <div class="step-number me-4 flex-shrink-0">
                                            <span class="badge bg-{{ session('step_completed_1') ? 'success' : 'primary' }} rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 48px; height: 48px; font-size: 20px; color: #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                                @if(session('step_completed_1'))
                                                    <i class="ti ti-check" style="font-size: 24px;"></i>
                                                @else
                                                    1
                                                @endif
                                            </span>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="mb-3 fw-bold fs-5">
                                                <a href="{{ route('febest-integration.settings') }}" class="text-decoration-none text-dark">
                                                    Configure Settings
                                                    <i class="ti ti-external-link ms-1 text-primary"></i>
                                                </a>
                                            </h5>
                                            <p class="mb-3 text-muted fs-6">
                                                Make sure FEBEST API is configured correctly:
                                            </p>
                                            <ul class="mb-3 ps-3" style="line-height: 1.8;">
                                                <li class="mb-1">API Base URL (Production or Sandbox)</li>
                                                <li class="mb-1">Email and Password for authentication</li>
                                                <li class="mb-1">Enable FEBEST Integration</li>
                                            </ul>
                                            @if(config('plugins.febest-integration.febest.enabled'))
                                                <div class="alert alert-success mb-0 py-2">
                                                    <i class="ti ti-check-circle me-1"></i>
                                                    <strong>Status:</strong> FEBEST Integration is enabled
                                                </div>
                                            @else
                                                <div class="alert alert-warning mb-0 py-2">
                                                    <i class="ti ti-alert-triangle me-1"></i>
                                                    <strong>Status:</strong> FEBEST Integration is not enabled
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Step 2 --}}
                                <div class="step-item mb-4 p-4 border rounded shadow-sm {{ session('step_completed_2') ? 'bg-light-success' : 'bg-white' }}">
                                    <div class="d-flex align-items-start">
                                        <div class="step-number me-4 flex-shrink-0">
                                            <span class="badge bg-{{ session('step_completed_2') ? 'success' : 'primary' }} rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 48px; height: 48px; font-size: 20px; color: #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                                @if(session('step_completed_2'))
                                                    <i class="ti ti-check" style="font-size: 24px;"></i>
                                                @else
                                                    2
                                                @endif
                                            </span>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="mb-3 fw-bold fs-5">
                                                <a href="{{ route('febest-integration.sync.index') }}" class="text-decoration-none text-dark">
                                                    Sync Products from FEBEST API
                                                    <i class="ti ti-external-link ms-1 text-primary"></i>
                                                </a>
                                            </h5>
                                            <p class="mb-3 text-muted fs-6">
                                                Get product data (SKUs) from FEBEST API:
                                            </p>
                                            <ul class="mb-3 ps-3" style="line-height: 1.8;">
                                                <li class="mb-1"><strong>Sync SKUs:</strong> Get all SKUs that have stock in warehouse</li>
                                                <li class="mb-1"><strong>Sync Prices:</strong> Update product prices from API</li>
                                                <li class="mb-1"><strong>Sync Stock:</strong> Update product stock from warehouse</li>
                                                <li class="mb-1"><strong>Full Sync:</strong> Perform all sync operations at once</li>
                                            </ul>
                                            <div class="alert alert-info mb-0 py-2">
                                                <i class="ti ti-info-circle me-1"></i>
                                                <strong>Tip:</strong> Run Full Sync for the first time to get all product data
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Step 3 --}}
                                <div class="step-item mb-4 p-4 border rounded shadow-sm {{ session('step_completed_3') ? 'bg-light-success' : 'bg-white' }}">
                                    <div class="d-flex align-items-start">
                                        <div class="step-number me-4 flex-shrink-0">
                                            <span class="badge bg-{{ session('step_completed_3') ? 'success' : 'primary' }} rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 48px; height: 48px; font-size: 20px; color: #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                                @if(session('step_completed_3'))
                                                    <i class="ti ti-check" style="font-size: 24px;"></i>
                                                @else
                                                    3
                                                @endif
                                            </span>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="mb-3 fw-bold fs-5">
                                                <a href="{{ route('febest-integration.skus.index') }}" class="text-decoration-none text-dark">
                                                    Edit Products & Upload Images
                                                    <i class="ti ti-external-link ms-1 text-primary"></i>
                                                </a>
                                            </h5>
                                            <p class="mb-3 text-muted fs-6">
                                                Complete product information and upload images:
                                            </p>
                                            <ul class="mb-3 ps-3" style="line-height: 1.8;">
                                                <li class="mb-1"><strong>Product Name:</strong> Edit with more descriptive name</li>
                                                <li class="mb-1"><strong>Image:</strong> Upload product image (FEBEST API does not provide images)</li>
                                                <li class="mb-1"><strong>Description:</strong> Add product description</li>
                                                <li class="mb-1"><strong>Slug:</strong> URL-friendly identifier (auto-generated from name)</li>
                                            </ul>
                                            <div class="alert alert-warning mb-0 py-2">
                                                <i class="ti ti-alert-triangle me-1"></i>
                                                <strong>Important:</strong> Images must be uploaded manually as they are not available in FEBEST API
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Step 4 --}}
                                <div class="step-item mb-4 p-4 border rounded shadow-sm {{ session('step_completed_4') ? 'bg-light-success' : 'bg-white' }}">
                                    <div class="d-flex align-items-start">
                                        <div class="step-number me-4 flex-shrink-0">
                                            <span class="badge bg-{{ session('step_completed_4') ? 'success' : 'primary' }} rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 48px; height: 48px; font-size: 20px; color: #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                                @if(session('step_completed_4'))
                                                    <i class="ti ti-check" style="font-size: 24px;"></i>
                                                @else
                                                    4
                                                @endif
                                            </span>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="mb-3 fw-bold fs-5">
                                                <a href="{{ route('products.index') }}" class="text-decoration-none text-dark">
                                                    Set Featured Products for Homepage
                                                    <i class="ti ti-external-link ms-1 text-primary"></i>
                                                </a>
                                            </h5>
                                            <p class="mb-3 text-muted fs-6">
                                                Select products to display on homepage:
                                            </p>
                                            <ul class="mb-3 ps-3" style="line-height: 1.8;">
                                                <li class="mb-1">Go to <strong>Ecommerce → Products</strong> menu</li>
                                                <li class="mb-1">Find products that have been synced from FEBEST</li>
                                                <li class="mb-1">Edit product and check <strong>"Is Featured"</strong></li>
                                                <li class="mb-1">Products will automatically appear on homepage with <code>[featured-products]</code> shortcode</li>
                                            </ul>
                                            <div class="alert alert-info mb-0 py-2">
                                                <i class="ti ti-info-circle me-1"></i>
                                                <strong>Info:</strong> Products synced from FEBEST automatically go to standard Products table
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Step 5 --}}
                                <div class="step-item mb-4 p-4 border rounded shadow-sm {{ session('step_completed_5') ? 'bg-light-success' : 'bg-white' }}">
                                    <div class="d-flex align-items-start">
                                        <div class="step-number me-4 flex-shrink-0">
                                            <span class="badge bg-{{ session('step_completed_5') ? 'success' : 'primary' }} rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 48px; height: 48px; font-size: 20px; color: #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                                @if(session('step_completed_5'))
                                                    <i class="ti ti-check" style="font-size: 24px;"></i>
                                                @else
                                                    5
                                                @endif
                                            </span>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="mb-3 fw-bold fs-5">
                                                <a href="{{ route('febest-integration.sku-fitments.index') }}" class="text-decoration-none text-dark">
                                                    Map Vehicle Fitment (Optional)
                                                    <i class="ti ti-external-link ms-1 text-primary"></i>
                                                </a>
                                            </h5>
                                            <p class="mb-3 text-muted fs-6">
                                                Connect products with compatible vehicles:
                                            </p>
                                            <ul class="mb-3 ps-3" style="line-height: 1.8;">
                                                <li class="mb-1">Map SKU with Vehicle for automatic filtering</li>
                                                <li class="mb-1">If user selects a vehicle, compatible products will be filtered</li>
                                                <li class="mb-1">Can import via CSV for bulk mapping</li>
                                            </ul>
                                            <div class="alert alert-info mb-0 py-2">
                                                <i class="ti ti-info-circle me-1"></i>
                                                <strong>Info:</strong> This feature is optional, products can still be displayed without vehicle mapping
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </x-core::card.body>
                    </x-core::card>
                </div>
            </div>

            {{-- Info Banner --}}
            <div class="row mb-4">
                <div class="col-12">
                    <div class="alert alert-info border-0 shadow-sm mb-0">
                        <div class="d-flex align-items-start">
                            <i class="ti ti-info-circle fs-4 me-3 mt-1"></i>
                            <div>
                                <h6 class="alert-heading mb-2 fw-bold">Info: Vehicle Mapping (Optional)</h6>
                                <p class="mb-0">
                                    Vehicle mapping feature is optional. Products can still be displayed without vehicle mapping. 
                                    You can import mapping via CSV for bulk mapping.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Quick Stats --}}
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <x-core::card class="h-100 shadow-sm">
                        <x-core::card.body class="text-center p-4">
                            <div class="mb-3">
                                <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                                    <i class="ti ti-package fs-2 text-primary"></i>
                                </div>
                            </div>
                            <h2 class="mb-2 fw-bold text-dark" style="font-size: 2.5rem;">
                                {{ number_format($stats['total_skus'] ?? 0) }}
                            </h2>
                            <p class="text-muted mb-3 fw-semibold" style="font-size: 0.95rem;">Total SKUs</p>
                            <a href="{{ route('febest-integration.skus.index') }}" class="btn btn-sm btn-primary">
                                Manage SKUs <i class="ti ti-arrow-right ms-1"></i>
                            </a>
                        </x-core::card.body>
                    </x-core::card>
                </div>
                <div class="col-md-3">
                    <x-core::card class="h-100 shadow-sm">
                        <x-core::card.body class="text-center p-4">
                            <div class="mb-3">
                                <div class="bg-success bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                                    <i class="ti ti-checkbox fs-2 text-success"></i>
                                </div>
                            </div>
                            <h2 class="mb-2 fw-bold text-dark" style="font-size: 2.5rem;">
                                {{ number_format($stats['active_skus'] ?? 0) }}
                            </h2>
                            <p class="text-muted mb-0 fw-semibold" style="font-size: 0.95rem;">Active SKUs</p>
                        </x-core::card.body>
                    </x-core::card>
                </div>
                <div class="col-md-3">
                    <x-core::card class="h-100 shadow-sm">
                        <x-core::card.body class="text-center p-4">
                            <div class="mb-3">
                                <div class="bg-info bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                                    <i class="ti ti-photo fs-2 text-info"></i>
                                </div>
                            </div>
                            <h2 class="mb-2 fw-bold text-dark" style="font-size: 2.5rem;">
                                {{ number_format($stats['products_with_images'] ?? 0) }}
                            </h2>
                            <p class="text-muted mb-0 fw-semibold" style="font-size: 0.95rem;">Products with Images</p>
                        </x-core::card.body>
                    </x-core::card>
                </div>
                <div class="col-md-3">
                    <x-core::card class="h-100 shadow-sm">
                        <x-core::card.body class="text-center p-4">
                            <div class="mb-3">
                                <div class="bg-warning bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                                    <i class="ti ti-star fs-2 text-warning"></i>
                                </div>
                            </div>
                            <h2 class="mb-2 fw-bold text-dark" style="font-size: 2.5rem;">
                                {{ number_format($stats['featured_products'] ?? 0) }}
                            </h2>
                            <p class="text-muted mb-3 fw-semibold" style="font-size: 0.95rem;">Featured Products</p>
                            <a href="{{ route('products.index', ['filter_table_id' => 'products-table', 'filter_columns' => ['is_featured' => '1']]) }}" class="btn btn-sm btn-warning">
                                View Featured <i class="ti ti-arrow-right ms-1"></i>
                            </a>
                        </x-core::card.body>
                    </x-core::card>
                </div>
            </div>

            {{-- Quick Actions --}}
            <div class="row mt-4">
                <div class="col-12">
                    <x-core::card>
                        <x-core::card.header>
                            <x-core::card.title class="fw-semibold">
                                <i class="ti ti-bolt me-2"></i>
                                Quick Actions
                            </x-core::card.title>
                        </x-core::card.header>
                        <x-core::card.body>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <a href="{{ route('febest-integration.sync.index') }}" class="btn btn-primary w-100 d-flex align-items-center justify-content-center">
                                        <i class="ti ti-refresh me-2"></i>
                                        Sync Products from API
                                    </a>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <a href="{{ route('febest-integration.skus.index') }}" class="btn btn-info w-100 d-flex align-items-center justify-content-center">
                                        <i class="ti ti-package me-2"></i>
                                        Manage SKUs & Upload Images
                                    </a>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <a href="{{ route('products.index') }}" class="btn btn-success w-100 d-flex align-items-center justify-content-center">
                                        <i class="ti ti-star me-2"></i>
                                        Set Featured Products
                                    </a>
                                </div>
                            </div>
                        </x-core::card.body>
                    </x-core::card>
                </div>
            </div>
        </div>
    </div>
@endsection
