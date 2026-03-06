@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    @php
        // Get from both passed variable and session
        $syncResults = $syncResults ?? session('sync_results');
        $syncType = $syncType ?? session('sync_type', 'unknown');
        $hasResults = !empty($syncResults) && is_array($syncResults);
        
        // Debug: Log to ensure data exists
        if (config('app.debug')) {
            \Log::info('[FEBEST Sync View]', [
                'has_syncResults_var' => isset($syncResults),
                'has_syncResults_session' => session()->has('sync_results'),
                'syncResults_type' => gettype($syncResults),
                'syncResults_is_array' => is_array($syncResults),
                'syncResults_keys' => is_array($syncResults) ? array_keys($syncResults) : [],
                'hasResults' => $hasResults,
            ]);
        }
    @endphp

    <div class="widget">
        <div class="widget-body">
            {{-- Success/Error Messages --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="ti ti-check-circle me-3 fs-4"></i>
                        <div class="flex-grow-1">
                            <strong class="fs-6">Sync Successful!</strong>
                            <div class="mt-1 lh-base">{{ session('success') }}</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="ti ti-alert-circle me-3 fs-4"></i>
                        <div class="flex-grow-1">
                            <strong class="fs-6">Sync Failed!</strong>
                            <div class="mt-1 lh-base">{{ session('error') }}</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            @endif

            {{-- Sync Results Card - Display at top if results exist --}}
            @if($hasResults)
                <div class="mb-4" id="sync-results-section">
                    <x-core::card class="border-success">
                        <x-core::card.header class="bg-success text-white">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <x-core::card.title class="text-white mb-1 fw-semibold">
                                        <i class="ti ti-check-circle me-2"></i>
                                        FEBEST Product Sync Results
                                    </x-core::card.title>
                                    <small class="text-white-50 d-block lh-base">Sync completed! Product data has been saved.</small>
                                </div>
                                <div>
                                    <span class="badge bg-light text-success fs-6 fw-semibold">
                                        <i class="ti ti-check me-1"></i>
                                        Completed
                                    </span>
                                </div>
                            </div>
                        </x-core::card.header>
                        <x-core::card.body>
                            @include('plugins/febest-integration::sync.results', [
                                'results' => $syncResults,
                                'syncType' => $syncType,
                            ])
                        </x-core::card.body>
                    </x-core::card>
                </div>
            @endif

            {{-- Sync Form --}}
            <div class="row">
                <div class="col-md-8">
                    <x-core::card>
                        <x-core::card.header>
                            <x-core::card.title class="fw-semibold">
                                <i class="ti ti-refresh me-2"></i>
                                Sync Products from FEBEST API
                            </x-core::card.title>
                        </x-core::card.header>
                        <x-core::card.body>
                            {!! $form->renderForm([], true, true, true) !!}
                        </x-core::card.body>
                    </x-core::card>
                </div>
                <div class="col-md-4">
                    @include('plugins/febest-integration::sync.info')
                </div>
            </div>
        </div>
    </div>

    @if($hasResults)
        <script>
            // Auto scroll to results after page load
            window.addEventListener('load', function() {
                setTimeout(function() {
                    const resultsSection = document.getElementById('sync-results-section');
                    if (resultsSection) {
                        resultsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }, 500);
            });
        </script>
    @endif
@endsection

