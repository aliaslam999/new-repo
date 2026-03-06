<div class="card">
    <div class="card-header">
        <h4 class="mb-0 fw-bold">
            <i class="ti ti-info-circle me-2"></i>
            Sync Guide
        </h4>
    </div>
    <div class="card-body">
        {{-- Quick Guide --}}
        <div class="alert alert-info mb-3">
            <h6 class="alert-heading mb-2 fw-bold">
                <i class="ti ti-lightbulb me-1"></i>
                Tips for Admin
            </h6>
            <p class="mb-0">
                <strong>First time syncing?</strong> Use <strong>"Full Sync (All)"</strong> to get all data at once.
            </p>
        </div>

        {{-- Sync Options --}}
        <div class="mb-3">
            <h6 class="mb-2 fw-semibold">
                <i class="ti ti-package me-1 text-primary"></i> 
                Sync SKUs Only
            </h6>
            <p class="text-muted mb-2 small">
                Get all SKUs that have stock from FEBEST API. New products will be created automatically in database.
            </p>
            <ul class="small text-muted mb-0">
                <li>Creates new entries in SKU table</li>
                <li>Syncs to standard Products table</li>
                <li>Only SKUs with stock</li>
            </ul>
        </div>

        <div class="mb-3">
            <h6 class="mb-2 fw-semibold">
                <i class="ti ti-currency-dollar me-1 text-success"></i> 
                Sync Prices Only
            </h6>
            <p class="text-muted mb-2 small">
                Update prices for existing products from FEBEST API.
            </p>
            <ul class="small text-muted mb-0">
                <li>Update customer price</li>
                <li>Update retail price (RRP)</li>
                <li>Only for existing products</li>
            </ul>
        </div>

        <div class="mb-3">
            <h6 class="mb-2 fw-semibold">
                <i class="ti ti-box me-1 text-info"></i> 
                Sync Stock Only
            </h6>
            <p class="text-muted mb-2 small">
                Update product stock from FEBEST warehouses.
            </p>
            <ul class="small text-muted mb-0">
                <li>Update stock per warehouse</li>
                <li>Update total stock</li>
                <li>Update stock status (in stock/out of stock)</li>
            </ul>
        </div>

        <div class="mb-3">
            <h6 class="mb-2 fw-semibold">
                <i class="ti ti-refresh me-1 text-warning"></i> 
                Full Sync (All)
            </h6>
            <p class="text-muted mb-2 small">
                Perform all sync operations at once: SKUs, Prices, and Stock.
            </p>
            <ul class="small text-muted mb-0">
                <li>Step 1: Sync SKUs</li>
                <li>Step 2: Sync Prices</li>
                <li>Step 3: Sync Stock</li>
            </ul>
        </div>

        <hr class="my-3">

        {{-- Important Notice --}}
        <div class="alert alert-warning mb-3">
            <h6 class="alert-heading mb-2 fw-bold">
                <i class="ti ti-alert-triangle me-1"></i>
                Before Syncing
            </h6>
            <ul class="mb-2 small">
                <li>Make sure FEBEST Integration is enabled in <a href="{{ route('febest-integration.settings') }}" target="_blank">Settings</a></li>
                <li>API Email and Password must be configured</li>
                <li>Internet connection must be stable</li>
            </ul>
        </div>

        {{-- Current Status --}}
        <div class="alert alert-light mb-0">
            <h6 class="mb-2 fw-semibold">Current Status:</h6>
            <div class="mb-1">
                <strong>FEBEST Enabled:</strong>
                <span class="badge bg-{{ config('plugins.febest-integration.febest.enabled') ? 'success' : 'danger' }} ms-1">
                    {{ config('plugins.febest-integration.febest.enabled') ? 'Yes' : 'No' }}
                </span>
            </div>
            <div class="mb-0">
                <strong>Catalog Mode:</strong>
                <span class="text-dark ms-1">
                    {{ config('plugins.febest-integration.febest.catalog_mode', 'db') === 'db' ? 'Database (Local Products)' : 'API (SKU List)' }}
                </span>
            </div>
        </div>

        {{-- Next Steps --}}
        <div class="mt-3">
            <h6 class="mb-2 fw-semibold">Next Steps:</h6>
            <ol class="small mb-0">
                <li>After syncing, edit products in <a href="{{ route('febest-integration.skus.index') }}">SKU Management</a></li>
                <li>Upload product images (required, as API does not provide images)</li>
                <li>Set products as Featured in <a href="{{ route('products.index') }}">Products</a></li>
            </ol>
        </div>
    </div>
</div>
