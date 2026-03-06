@extends(BaseHelper::getAdminMasterLayoutTemplate())

@push('header')
    <script>
        // Ensure Ziggy is available before any scripts run (especially DataTable)
        if (typeof Ziggy === 'undefined') {
            window.Ziggy = {
                routes: {},
                route: function(name, params, absolute) {
                    // Return empty string to prevent errors, actual routes are handled server-side
                    return '';
                }
            };
        }
    </script>
@endpush

@section('content')
    <div class="widget">
        <div class="widget-body">
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="mb-1">
                                <i class="ti ti-link me-2"></i>
                                SKU Fitment Mapping
                            </h2>
                            <p class="text-muted mb-0">Manage product vehicle compatibility mappings</p>
                        </div>
                        <div>
                            <form action="{{ route('febest-integration.sku-fitments.sync-to-ecommerce') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-primary">
                                    <i class="ti ti-refresh me-2"></i>
                                    Sync to Ecommerce
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabs Navigation - MUST be rendered before renderTable() --}}
    <div class="card mb-4">
        <div class="card-header p-0">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a
                        class="nav-link {{ $activeTab === 'list' ? 'active' : '' }}"
                        id="list-tab"
                        data-bs-toggle="tab"
                        href="#list"
                        role="tab"
                        aria-controls="list"
                        aria-selected="{{ $activeTab === 'list' ? 'true' : 'false' }}"
                    >
                        <i class="ti ti-list me-2"></i>
                        {{ __('Mappings List') }}
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a
                        class="nav-link {{ $activeTab === 'bulk' ? 'active' : '' }}"
                        id="bulk-tab"
                        data-bs-toggle="tab"
                        href="#bulk"
                        role="tab"
                        aria-controls="bulk"
                        aria-selected="{{ $activeTab === 'bulk' ? 'true' : 'false' }}"
                    >
                        <i class="ti ti-list-check me-2"></i>
                        {{ __('Bulk Mapping') }}
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a
                        class="nav-link {{ $activeTab === 'import' ? 'active' : '' }}"
                        id="import-tab"
                        data-bs-toggle="tab"
                        href="#import"
                        role="tab"
                        aria-controls="import"
                        aria-selected="{{ $activeTab === 'import' ? 'true' : 'false' }}"
                    >
                        <i class="ti ti-upload me-2"></i>
                        {{ __('Import CSV') }}
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            {{-- Tab Content --}}
            <div class="tab-content">
                        {{-- Tab 1: Mappings List --}}
                        <div
                            class="tab-pane fade {{ $activeTab === 'list' ? 'show active' : '' }}"
                            id="list"
                            role="tabpanel"
                            aria-labelledby="list-tab"
                        >
                            {!! $table->renderTable() !!}
                        </div>

                {{-- Tab 2: Bulk Mapping --}}
                <div
                    class="tab-pane fade {{ $activeTab === 'bulk' ? 'show active' : '' }}"
                    id="bulk"
                    role="tabpanel"
                    aria-labelledby="bulk-tab"
                >
                    @include('plugins/febest-integration::sku-fitments.partials.bulk-mapping-content', [
                        'total_skus' => $total_skus,
                        'mapped_count' => $mapped_count,
                        'unmapped_count' => $unmapped_count,
                    ])
                </div>

                {{-- Tab 3: Import --}}
                <div
                    class="tab-pane fade {{ $activeTab === 'import' ? 'show active' : '' }}"
                    id="import"
                    role="tabpanel"
                    aria-labelledby="import-tab"
                >
                    @include('plugins/febest-integration::sku-fitments.import')
                </div>
            </div>
        </div>
    </div>

    @push('footer')
        <script>
            // Ensure Ziggy is available before DataTable initializes
            if (typeof Ziggy === 'undefined') {
                window.Ziggy = {
                    routes: {},
                    route: function(name, params, absolute) {
                        console.warn('Ziggy.route called but Ziggy not fully loaded:', name);
                        return '#';
                    }
                };
            }

            // Handle tab switching via URL
            // Wait for Ziggy to be ready if it exists
            (function() {
                function initTabs() {
                    const tabs = document.querySelectorAll('[data-bs-toggle="tab"]');
                    
                    tabs.forEach(tab => {
                        tab.addEventListener('shown.bs.tab', function(e) {
                            const tabId = e.target.getAttribute('href').substring(1);
                            const url = new URL(window.location);
                            url.searchParams.set('tab', tabId);
                            window.history.pushState({}, '', url);
                        });
                    });

                    // Restore tab from URL on page load
                    const urlParams = new URLSearchParams(window.location.search);
                    const tab = urlParams.get('tab');
                    if (tab && ['list', 'bulk', 'import'].includes(tab)) {
                        const tabElement = document.querySelector(`[href="#${tab}"]`);
                        if (tabElement) {
                            // Use Bootstrap 5 Tab API
                            if (typeof bootstrap !== 'undefined' && bootstrap.Tab) {
                                const tabTrigger = new bootstrap.Tab(tabElement);
                                tabTrigger.show();
                            } else if (typeof $ !== 'undefined') {
                                // Fallback for Bootstrap 4
                                $(tabElement).tab('show');
                            }
                        }
                    }
                }

                // Initialize when DOM is ready
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initTabs);
                } else {
                    // DOM already ready, but wait a bit for Ziggy if needed
                    setTimeout(initTabs, 100);
                }
            })();
        </script>
    @endpush
@endsection

