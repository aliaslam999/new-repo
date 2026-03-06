@php
    // Ensure results is an array
    $results = $results ?? [];
    $syncType = $syncType ?? 'unknown';
@endphp

<div class="sync-results">
    @if(empty($results))
        <div class="alert alert-warning">
            <i class="ti ti-alert-triangle me-2"></i>
            No sync results available.
        </div>
    @else
    {{-- Data Storage Location Info --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start">
                        <div class="flex-shrink-0 me-4">
                            <div class="rounded-circle bg-primary bg-opacity-20 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                                <i class="ti ti-database text-primary fs-2"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1">
                            <h5 class="mb-3 fw-bold text-dark">
                                <i class="ti ti-package me-2"></i>
                                Where is Your Data Stored?
                            </h5>
                            @if(isset($results['catalog_mode']))
                                <div class="mb-3">
                                    @if($results['catalog_mode'] === 'db')
                                        <p class="mb-2 lh-lg fs-6 text-dark">
                                            <strong>Storage Location:</strong> Product data is stored in <span class="badge bg-primary px-3 py-2 fs-6">Local Products</span> (Local database).
                                        </p>
                                        <p class="mb-0 text-muted lh-base" style="font-size: 14px;">
                                            You can view, edit, and manage all synced products from the Local Products menu in the admin panel.
                                        </p>
                                    @else
                                        <p class="mb-2 lh-lg fs-6 text-dark">
                                            <strong>Storage Location:</strong> Product data is stored in <span class="badge bg-info px-3 py-2 fs-6">SKU Management</span> (SKU list).
                                        </p>
                                        <p class="mb-0 text-muted lh-base" style="font-size: 14px;">
                                            You can view, edit, and manage all synced SKUs from the SKU Management menu in the admin panel.
                                        </p>
                                    @endif
                                </div>
                                @if(isset($results['menu_location']))
                                    <a href="{{ $results['catalog_mode'] === 'db' ? route('febest-integration.products.index') : route('febest-integration.skus.index') }}" 
                                       class="btn btn-primary btn-lg fw-semibold shadow-sm">
                                        <i class="ti ti-external-link me-2"></i>
                                        Open {{ $results['catalog_mode'] === 'db' ? 'Local Products' : 'SKU Management' }} Menu
                                    </a>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-core::tab>
        <x-core::tab.item
            :is-active="true"
            id="summary"
            label="Summary"
        />
        <x-core::tab.item
            id="logs"
            label="Process Logs"
        />
        <x-core::tab.item
            id="api-response"
            label="API Response"
        />
    </x-core::tab>

    <x-core::tab.content>
        <x-core::tab.pane
            id="summary"
            :is-active="true"
        >
            <div class="row mt-3">
                {{-- Statistics Cards --}}
                <div class="col-md-12 mb-5">
                    <div class="d-flex align-items-center mb-4">
                        <div class="flex-shrink-0 me-3">
                            <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="ti ti-chart-bar text-primary fs-5"></i>
                            </div>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-bold text-dark">Sync Statistics</h4>
                            <small class="text-muted">Overview of synchronization results</small>
                        </div>
                    </div>
                    <div class="row g-4">
                        @if(isset($results['total']))
                            <div class="col-md-3 col-sm-6">
                                <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0d6efd !important;">
                                    <div class="card-body text-center py-4 px-3">
                                        <div class="fs-1 fw-bold text-primary mb-2" style="font-size: 3rem !important;">{{ number_format($results['total']) }}</div>
                                        <div class="text-muted fw-semibold text-uppercase" style="font-size: 12px; letter-spacing: 0.5px;">Total SKU</div>
                                        <div class="mt-2">
                                            <small class="text-muted">Items processed</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if(isset($results['created']))
                            <div class="col-md-3 col-sm-6">
                                <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #198754 !important;">
                                    <div class="card-body text-center py-4 px-3">
                                        <div class="fs-1 fw-bold text-success mb-2" style="font-size: 3rem !important;">{{ number_format($results['created']) }}</div>
                                        <div class="text-muted fw-semibold text-uppercase" style="font-size: 12px; letter-spacing: 0.5px;">New Products</div>
                                        <div class="mt-2">
                                            <small class="text-muted">Created in catalog</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if(isset($results['updated']))
                            <div class="col-md-3 col-sm-6">
                                <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0dcaf0 !important;">
                                    <div class="card-body text-center py-4 px-3">
                                        <div class="fs-1 fw-bold text-info mb-2" style="font-size: 3rem !important;">{{ number_format($results['updated']) }}</div>
                                        <div class="text-muted fw-semibold text-uppercase" style="font-size: 12px; letter-spacing: 0.5px;">Updated</div>
                                        <div class="mt-2">
                                            <small class="text-muted">Existing items modified</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if(isset($results['synced']))
                            <div class="col-md-3 col-sm-6">
                                <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0d6efd !important;">
                                    <div class="card-body text-center py-4 px-3">
                                        <div class="fs-1 fw-bold text-primary mb-2" style="font-size: 3rem !important;">{{ number_format($results['synced']) }}</div>
                                        <div class="text-muted fw-semibold text-uppercase" style="font-size: 12px; letter-spacing: 0.5px;">Synced</div>
                                        <div class="mt-2">
                                            <small class="text-muted">Successfully synchronized</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Detailed Info --}}
                <div class="col-md-6">
                    <div class="d-flex align-items-center mb-3">
                        <div class="flex-shrink-0 me-2">
                            <div class="rounded-circle bg-info bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                <i class="ti ti-info-circle text-info"></i>
                            </div>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold text-dark">Detailed Information</h5>
                        </div>
                    </div>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <tbody>
                                        @if(isset($results['catalog_mode']))
                                            <tr>
                                                <td class="bg-light fw-bold text-dark" style="width: 45%; border: none; padding: 16px;">Catalog Mode:</td>
                                                <td style="border: none; padding: 16px;">
                                                    <span class="badge bg-primary px-3 py-2 fs-6">{{ $results['catalog_mode'] === 'db' ? 'Database (Local Products)' : 'API (SKU List)' }}</span>
                                                </td>
                                            </tr>
                                        @endif
                                        @if(isset($results['storage_location']))
                                            <tr>
                                                <td class="bg-light fw-bold text-dark" style="border: none; padding: 16px;">Storage Location:</td>
                                                <td style="border: none; padding: 16px;">
                                                    <span class="text-dark fw-medium">{{ $results['storage_location'] }}</span>
                                                </td>
                                            </tr>
                                        @endif
                                        @if(isset($results['skipped']) && $results['skipped'] > 0)
                                            <tr>
                                                <td class="bg-light fw-bold text-dark" style="border: none; padding: 16px;">Skipped Items:</td>
                                                <td style="border: none; padding: 16px;">
                                                    <span class="badge bg-warning text-dark px-3 py-2 fs-6">{{ number_format($results['skipped']) }}</span>
                                                </td>
                                            </tr>
                                        @endif
                                        @if(isset($results['api_duration_ms']))
                                            <tr>
                                                <td class="bg-light fw-bold text-dark" style="border: none; padding: 16px;">API Call Duration:</td>
                                                <td style="border: none; padding: 16px;">
                                                    <span class="fw-semibold text-dark">{{ number_format($results['api_duration_ms'], 2) }} <small class="text-muted">ms</small></span>
                                                </td>
                                            </tr>
                                        @endif
                                        @if(isset($results['total_duration_ms']))
                                            <tr>
                                                <td class="bg-light fw-bold text-dark" style="border: none; padding: 16px;">Total Processing Time:</td>
                                                <td style="border: none; padding: 16px;">
                                                    <span class="fw-semibold text-dark">{{ number_format($results['total_duration_ms'], 2) }} <small class="text-muted">ms</small></span>
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex align-items-center mb-3">
                        <div class="flex-shrink-0 me-2">
                            <div class="rounded-circle bg-danger bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                <i class="ti ti-alert-circle text-danger"></i>
                            </div>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold text-dark">Error Status</h5>
                        </div>
                    </div>
                    @if(!empty($results['errors']))
                        <div class="card border-danger border-2 shadow-sm">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-start">
                                    <div class="flex-shrink-0 me-3">
                                        <div class="rounded-circle bg-danger bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                            <i class="ti ti-alert-triangle text-danger fs-5"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-3 fw-bold text-danger">
                                            {{ count($results['errors']) }} Error(s) Occurred
                                        </h6>
                                        <details class="mt-2">
                                            <summary class="text-danger cursor-pointer fw-semibold mb-2" style="cursor: pointer;">View Error Details <i class="ti ti-chevron-down"></i></summary>
                                            <div class="mt-3 p-3 bg-light rounded">
                                                <ul class="mb-0 ps-3 lh-lg">
                                                    @foreach(array_slice($results['errors'], 0, 5) as $error)
                                                        <li class="mb-2 text-dark">{{ $error }}</li>
                                                    @endforeach
                                                    @if(count($results['errors']) > 5)
                                                        <li class="text-muted"><em>... and {{ count($results['errors']) - 5 }} more error(s)</em></li>
                                                    @endif
                                                </ul>
                                            </div>
                                        </details>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="card border-success border-2 shadow-sm">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0 me-3">
                                        <div class="rounded-circle bg-success bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                            <i class="ti ti-check-circle text-success fs-5"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <h6 class="mb-1 fw-bold text-success">Sync Successful!</h6>
                                        <p class="mb-0 text-muted small">No errors occurred during the sync process.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Quick Action Button --}}
                    @if(isset($results['menu_location']))
                        <div class="mt-4">
                            <a href="{{ $results['catalog_mode'] === 'db' ? route('febest-integration.products.index') : route('febest-integration.skus.index') }}" 
                               class="btn btn-primary btn-lg w-100 fw-semibold shadow-sm">
                                <i class="ti ti-package me-2"></i>
                                View Synced Products
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            @if(isset($results['skus']) || isset($results['prices']) || isset($results['stock']))
                <div class="mt-5 pt-4 border-top">
                    <div class="d-flex align-items-center mb-4">
                        <div class="flex-shrink-0 me-3">
                            <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="ti ti-list-details text-primary fs-5"></i>
                            </div>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-bold text-dark">Full Sync Breakdown</h4>
                            <small class="text-muted">Detailed statistics for each sync operation</small>
                        </div>
                    </div>
                    <div class="row g-4">
                        @if(isset($results['skus']))
                            <div class="col-md-4">
                                <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0d6efd !important;">
                                    <div class="card-body p-4">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                <i class="ti ti-package text-primary"></i>
                                            </div>
                                            <h6 class="mb-0 fw-bold text-dark">Product SKUs</h6>
                                        </div>
                                        <div class="mt-3">
                                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                                <span class="text-muted fw-medium">Total Processed:</span>
                                                <strong class="fs-4 text-primary">{{ number_format($results['skus']['total'] ?? 0) }}</strong>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                                <span class="text-muted fw-medium">Newly Created:</span>
                                                <span class="badge bg-success px-3 py-2 fs-6">{{ number_format($results['skus']['created'] ?? 0) }}</span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-muted fw-medium">Updated:</span>
                                                <span class="badge bg-info px-3 py-2 fs-6">{{ number_format($results['skus']['updated'] ?? 0) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if(isset($results['prices']))
                            <div class="col-md-4">
                                <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #198754 !important;">
                                    <div class="card-body p-4">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="rounded-circle bg-success bg-opacity-10 d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                <i class="ti ti-currency-dollar text-success"></i>
                                            </div>
                                            <h6 class="mb-0 fw-bold text-dark">Prices</h6>
                                        </div>
                                        <div class="mt-3">
                                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                                <span class="text-muted fw-medium">Total Processed:</span>
                                                <strong class="fs-4 text-success">{{ number_format($results['prices']['total'] ?? 0) }}</strong>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-muted fw-medium">Successfully Synced:</span>
                                                <span class="badge bg-success px-3 py-2 fs-6">{{ number_format($results['prices']['synced'] ?? 0) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if(isset($results['stock']))
                            <div class="col-md-4">
                                <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0dcaf0 !important;">
                                    <div class="card-body p-4">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="rounded-circle bg-info bg-opacity-10 d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                <i class="ti ti-box text-info"></i>
                                            </div>
                                            <h6 class="mb-0 fw-bold text-dark">Stock</h6>
                                        </div>
                                        <div class="mt-3">
                                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                                <span class="text-muted fw-medium">Total Processed:</span>
                                                <strong class="fs-4 text-info">{{ number_format($results['stock']['total'] ?? 0) }}</strong>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-muted fw-medium">Successfully Synced:</span>
                                                <span class="badge bg-info px-3 py-2 fs-6">{{ number_format($results['stock']['synced'] ?? 0) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </x-core::tab.pane>

        <x-core::tab.pane id="logs">
            @if(!empty($results['logs']))
                <div class="mt-3">
                    <div class="alert alert-info mb-4">
                        <i class="ti ti-info-circle me-2"></i>
                        <strong class="fw-semibold">Sync Process Logs</strong> - Detailed steps performed during the sync process.
                    </div>
                    <div class="timeline">
                        @foreach($results['logs'] as $index => $log)
                            <div class="timeline-item mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        @if($log['step'] === 'error')
                                            <span class="badge bg-danger rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="ti ti-x"></i>
                                            </span>
                                        @elseif($log['step'] === 'complete')
                                            <span class="badge bg-success rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="ti ti-check"></i>
                                            </span>
                                        @else
                                            <span class="badge bg-primary rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="ti ti-info-circle"></i>
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="card">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-3">
                                                    <h6 class="mb-0 fw-semibold lh-base">
                                                        @if($log['step'] === 'init')
                                                            <i class="ti ti-play me-2"></i>
                                                        @elseif($log['step'] === 'api_call')
                                                            <i class="ti ti-api me-2"></i>
                                                        @elseif($log['step'] === 'extract_skus')
                                                            <i class="ti ti-filter me-2"></i>
                                                        @elseif($log['step'] === 'complete')
                                                            <i class="ti ti-check me-2"></i>
                                                        @elseif($log['step'] === 'error')
                                                            <i class="ti ti-alert-circle me-2"></i>
                                                        @endif
                                                        {{ $log['message'] }}
                                                    </h6>
                                                    <small class="text-muted fw-medium">
                                                        {{ \Carbon\Carbon::parse($log['timestamp'])->format('H:i:s') }}
                                                    </small>
                                                </div>
                                                @if(isset($log['duration_ms']))
                                                    <div class="mb-3">
                                                        <span class="badge bg-info fs-6">
                                                            <i class="ti ti-clock me-1"></i>
                                                            Duration: {{ number_format($log['duration_ms'], 2) }} ms
                                                        </span>
                                                    </div>
                                                @endif
                                                @if(isset($log['error']))
                                                    <div class="alert alert-danger mt-2 mb-0">
                                                        <i class="ti ti-alert-triangle me-2"></i>
                                                        <span class="lh-base">{{ $log['error'] }}</span>
                                                    </div>
                                                @endif
                                                @if(isset($log['response_preview']))
                                                    <details class="mt-3">
                                                        <summary class="text-primary cursor-pointer fw-medium">
                                                            <i class="ti ti-eye me-1"></i>
                                                            View Response Preview
                                                        </summary>
                                                        <pre class="mt-3 p-3 bg-light rounded border" style="max-height: 250px; overflow-y: auto; font-size: 12px; line-height: 1.6; font-family: 'Courier New', monospace;">{{ json_encode($log['response_preview'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                                    </details>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="alert alert-info mt-3">
                    <i class="ti ti-info-circle me-2"></i>
                    No logs available.
                </div>
            @endif
        </x-core::tab.pane>

        <x-core::tab.pane id="api-response">
            @if(isset($results['api_response']))
                <div class="mt-3">
                    <div class="alert alert-warning mb-4">
                        <i class="ti ti-alert-triangle me-2"></i>
                        <strong class="fw-semibold">Technical Data</strong> - Complete response from FEBEST API. For debugging purposes only.
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0 fw-semibold">
                            <i class="ti ti-code me-2"></i>
                            API Response Data
                        </h5>
                        <button type="button" class="btn btn-sm btn-secondary fw-medium" onclick="copyApiResponse()">
                            <i class="ti ti-copy me-1"></i> Copy JSON
                        </button>
                    </div>
                    <div class="card">
                        <div class="card-body p-0">
                            <pre id="api-response-json" class="m-0 p-4 bg-light border" style="max-height: 600px; overflow-y: auto; font-size: 12px; line-height: 1.6; font-family: 'Courier New', monospace;">{{ json_encode($results['api_response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                        </div>
                    </div>
                </div>
            @else
                <div class="alert alert-info mt-3">
                    <i class="ti ti-info-circle me-2"></i>
                    No API response data available.
                </div>
            @endif
        </x-core::tab.pane>
    </x-core::tab.content>
    @endif
</div>

<script>
function copyApiResponse() {
    const text = document.getElementById('api-response-json').textContent;
    navigator.clipboard.writeText(text).then(function() {
        alert('API Response copied to clipboard!');
    });
}
</script>

<style>
.cursor-pointer {
    cursor: pointer;
}
</style>

