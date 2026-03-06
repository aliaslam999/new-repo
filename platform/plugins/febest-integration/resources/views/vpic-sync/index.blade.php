@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="widget">
        <div class="widget-body">
            <div class="row">
                <div class="col-12">
                    <div class="mb-4">
                        <h2 class="mb-2">
                            <i class="ti ti-car me-2"></i>
                            vPIC Car Data Sync
                        </h2>
                        <p class="text-muted">Download and sync vehicle information (car brands, models, and production years) to enable product filtering by vehicle compatibility and sparepart mapping.</p>
                    </div>
                </div>
            </div>

            {{-- Statistics --}}
            <div class="row mb-4">
                <div class="col-md-3">
                    <x-core::card>
                        <x-core::card.body>
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avatar avatar-lg bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center">
                                        <i class="ti ti-car fs-4"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0 text-muted">Vehicles</h6>
                                    <h4 class="mb-0 fw-bold">{{ number_format($stats['vehicles_count']) }}</h4>
                                </div>
                            </div>
                        </x-core::card.body>
                    </x-core::card>
                </div>
                <div class="col-md-3">
                    <x-core::card>
                        <x-core::card.body>
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avatar avatar-lg bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center">
                                        <i class="ti ti-brand-apple fs-4"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0 text-muted">Car Makes</h6>
                                    <h4 class="mb-0 fw-bold">{{ number_format($stats['car_makes_count']) }}</h4>
                                </div>
                            </div>
                        </x-core::card.body>
                    </x-core::card>
                </div>
                <div class="col-md-3">
                    <x-core::card>
                        <x-core::card.body>
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avatar avatar-lg bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center">
                                        <i class="ti ti-car-suv fs-4"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0 text-muted">Car Models</h6>
                                    <h4 class="mb-0 fw-bold">{{ number_format($stats['car_models_count']) }}</h4>
                                </div>
                            </div>
                        </x-core::card.body>
                    </x-core::card>
                </div>
                <div class="col-md-3">
                    <x-core::card>
                        <x-core::card.body>
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avatar avatar-lg bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center">
                                        <i class="ti ti-calendar fs-4"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0 text-muted">Car Years</h6>
                                    <h4 class="mb-0 fw-bold">{{ number_format($stats['car_years_count']) }}</h4>
                                </div>
                            </div>
                        </x-core::card.body>
                    </x-core::card>
                </div>
            </div>

            {{-- Tabs Navigation --}}
            <div class="card mb-4">
                <div class="card-header p-0">
                    <ul class="nav nav-tabs card-header-tabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <a
                                class="nav-link {{ $activeTab === 'sync' ? 'active' : '' }}"
                                id="sync-tab"
                                data-bs-toggle="tab"
                                href="#sync"
                                role="tab"
                                aria-controls="sync"
                                aria-selected="{{ $activeTab === 'sync' ? 'true' : 'false' }}"
                            >
                                <i class="ti ti-refresh me-2"></i>
                                Sync Actions
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a
                                class="nav-link {{ $activeTab === 'makes' ? 'active' : '' }}"
                                id="makes-tab"
                                data-bs-toggle="tab"
                                href="#makes"
                                role="tab"
                                aria-controls="makes"
                                aria-selected="{{ $activeTab === 'makes' ? 'true' : 'false' }}"
                            >
                                <i class="ti ti-brand-apple me-2"></i>
                                Car Makes ({{ number_format($stats['car_makes_count']) }})
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a
                                class="nav-link {{ $activeTab === 'models' ? 'active' : '' }}"
                                id="models-tab"
                                data-bs-toggle="tab"
                                href="#models"
                                role="tab"
                                aria-controls="models"
                                aria-selected="{{ $activeTab === 'models' ? 'true' : 'false' }}"
                            >
                                <i class="ti ti-car-suv me-2"></i>
                                Car Models ({{ number_format($stats['car_models_count']) }})
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a
                                class="nav-link {{ $activeTab === 'years' ? 'active' : '' }}"
                                id="years-tab"
                                data-bs-toggle="tab"
                                href="#years"
                                role="tab"
                                aria-controls="years"
                                aria-selected="{{ $activeTab === 'years' ? 'true' : 'false' }}"
                            >
                                <i class="ti ti-calendar me-2"></i>
                                Car Years ({{ number_format($stats['car_years_count']) }})
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a
                                class="nav-link {{ $activeTab === 'import-export' ? 'active' : '' }}"
                                id="import-export-tab"
                                data-bs-toggle="tab"
                                href="#import-export"
                                role="tab"
                                aria-controls="import-export"
                                aria-selected="{{ $activeTab === 'import-export' ? 'true' : 'false' }}"
                            >
                                <i class="ti ti-file-import me-2"></i>
                                Import/Export Years
                                @if(isset($stats['vehicles_without_years_count']) && $stats['vehicles_without_years_count'] > 0)
                                    <span class="badge bg-warning ms-2">{{ number_format($stats['vehicles_without_years_count']) }}</span>
                                @endif
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    {{-- Tab Content --}}
                    <div class="tab-content">
                        {{-- Tab 1: Sync Actions --}}
                        <div
                            class="tab-pane fade {{ $activeTab === 'sync' ? 'show active' : '' }}"
                            id="sync"
                            role="tabpanel"
                            aria-labelledby="sync-tab"
                        >
                            {{-- Sync Actions --}}
                            <div class="row">
                                <div class="col-12">
                                    <x-core::card>
                                        <x-core::card.header>
                                            <x-core::card.title>
                                                <i class="ti ti-refresh me-2"></i>
                                                Sync Actions
                                            </x-core::card.title>
                                        </x-core::card.header>
                        <x-core::card.body>
                            <div class="alert alert-info mb-4">
                                <i class="ti ti-info-circle me-2"></i>
                                <strong>About vPIC Sync:</strong> This syncs vehicle data (car brands, models, and years) from the free NHTSA vPIC API. The data will be used for both sparepart compatibility mapping and ecommerce product filtering, so customers can find parts that fit their specific vehicle.
                            </div>

                            <div class="alert alert-info mb-4">
                                <i class="ti ti-info-circle me-2"></i>
                                <strong>Sync Mode:</strong> 
                                <ul class="mb-0 mt-2">
                                    <li><strong>Makes, Models, Years:</strong> Direct Sync - Data will be synced directly and saved immediately.</li>
                                    <li><strong>Full Sync:</strong> Queue Mode - Due to the large amount of data (can take hours), full sync uses background queue processing. You will be notified when it completes.</li>
                                </ul>
                            </div>

                            <div class="alert alert-info mb-4">
                                <i class="ti ti-info-circle me-2"></i>
                                <strong>Full Sync Info:</strong> Full sync berjalan otomatis di background menggunakan queue system. Proses ini dapat memakan waktu beberapa jam tergantung jumlah data. Silakan tunggu, Anda akan mendapat notifikasi ketika proses selesai.
                            </div>

                            {{-- Error Alert --}}
                            <div id="sync-error-alert" class="alert alert-danger alert-dismissible fade" role="alert" style="display: none;">
                                <i class="ti ti-alert-circle me-2"></i>
                                <span id="sync-error-message"></span>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>

                            <div class="row g-3">
                                {{-- Sync Makes --}}
                                <div class="col-md-6">
                                    <div class="border rounded p-4 h-100">
                                        <h5 class="mb-3">
                                            <i class="ti ti-brand-apple text-primary me-2"></i>
                                            Sync Car Brands
                                        </h5>
                                        <p class="text-muted mb-3">Download all car brands available in the system (e.g., Toyota, Honda, BMW, Ford). This is the first step to build your vehicle database.</p>
                                        <button type="button" class="btn btn-primary w-100 sync-btn" data-action="makes" data-url="{{ route('febest-integration.vpic-sync.makes') }}">
                                            <i class="ti ti-refresh me-2"></i>
                                            Sync Makes
                                        </button>
                                    </div>
                                </div>

                                {{-- Sync Models --}}
                                <div class="col-md-6">
                                    <div class="border rounded p-4 h-100">
                                        <h5 class="mb-3">
                                            <i class="ti ti-car-suv text-success me-2"></i>
                                            Sync Car Models
                                        </h5>
                                        <p class="text-muted mb-3">Download all car models for each brand (e.g., Camry for Toyota, Civic for Honda, X5 for BMW). Make sure to sync brands first before running this.</p>
                                        <button type="button" class="btn btn-success w-100 sync-btn" data-action="models" data-url="{{ route('febest-integration.vpic-sync.models') }}">
                                            <i class="ti ti-refresh me-2"></i>
                                            Sync Models
                                        </button>
                                    </div>
                                </div>

                                {{-- Sync Years --}}
                                <div class="col-md-6">
                                    <div class="border rounded p-4 h-100">
                                        <h5 class="mb-3">
                                            <i class="ti ti-calendar text-info me-2"></i>
                                            Sync Production Years
                                        </h5>
                                        <p class="text-muted mb-3">Download production years for each car model (e.g., 2020, 2021, 2022). This helps customers find parts that match their vehicle's year. <strong class="text-warning">Note: This process may take a while due to large amount of data!</strong></p>
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" id="forceFullSyncYearsCheck">
                                            <label class="form-check-label" for="forceFullSyncYearsCheck">
                                                Force full sync (sync all models, even if they already have years)
                                            </label>
                                        </div>
                                        <div class="d-grid gap-2">
                                            <button type="button" class="btn btn-info w-100 sync-btn" data-action="years" data-url="{{ route('febest-integration.vpic-sync.years') }}">
                                                <i class="ti ti-refresh me-2"></i>
                                                Sync Years from API
                                            </button>
                                            <button type="button" class="btn btn-success w-100 sync-btn" data-action="generate-years" data-url="{{ route('febest-integration.vpic-sync.generate-years-from-vehicles') }}">
                                                <i class="ti ti-database me-2"></i>
                                                Generate Years from Vehicles
                                            </button>
                                        </div>
                                        <small class="text-muted d-block mt-2">
                                            <i class="ti ti-info-circle me-1"></i>
                                            "Generate Years from Vehicles" creates years from existing vehicle data (year_from/year_to). Use this if ec_car_years is empty.
                                        </small>
                                    </div>
                                </div>

                                {{-- Full Sync --}}
                                <div class="col-md-6">
                                    <div class="border rounded p-4 h-100">
                                        <h5 class="mb-3">
                                            <i class="ti ti-download text-danger me-2"></i>
                                            Full Sync (All Data)
                                        </h5>
                                        <p class="text-muted mb-3">Download everything at once: all car brands, models, and production years. This is the complete vehicle database setup. <strong class="text-danger">Warning: This process can take a very long time (hours) due to thousands of API requests!</strong></p>
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" id="syncYearsCheck" checked>
                                            <label class="form-check-label" for="syncYearsCheck">
                                                Include years sync
                                            </label>
                                        </div>
                                        <button type="button" class="btn btn-danger w-100 sync-btn" data-action="full" data-url="{{ route('febest-integration.vpic-sync.full') }}">
                                            <i class="ti ti-refresh me-2"></i>
                                            Full Sync
                                        </button>
                                    </div>
                                </div>
                                </div>
                            </x-core::card.body>
                        </x-core::card>
                    </div>
                </div>

                            {{-- Sync Results --}}
                            <div class="row mt-4" id="sync-results" style="display: none;">
                                <div class="col-12">
                                    <x-core::card>
                                        <x-core::card.header>
                                            <x-core::card.title>
                                                <i class="ti ti-file-text me-2"></i>
                                                Sync Results
                                            </x-core::card.title>
                                        </x-core::card.header>
                                        <x-core::card.body>
                                            <div id="sync-results-content"></div>
                                        </x-core::card.body>
                                    </x-core::card>
                                </div>
                            </div>
                        </div>
                        {{-- End of Tab 1: Sync Actions --}}

                    {{-- Tab 2: Car Makes List (Server-side rendered) --}}
                    <div
                        class="tab-pane fade {{ $activeTab === 'makes' ? 'show active' : '' }}"
                        id="makes"
                        role="tabpanel"
                        aria-labelledby="makes-tab"
                    >
                        <x-core::card>
                            <x-core::card.header>
                                <div class="d-flex justify-content-between align-items-center w-100">
                                    <x-core::card.title>
                                        <i class="ti ti-brand-apple me-2"></i>
                                        Car Makes List ({{ $makes->total() }} total)
                                    </x-core::card.title>
                                    <div class="btn-group">
                                        <a href="{{ route('febest-integration.vpic-sync.export-makes-models', ['format' => 'excel']) }}" class="btn btn-success btn-sm">
                                            <i class="ti ti-file-excel me-2"></i>
                                            Excel
                                        </a>
                                        <a href="{{ route('febest-integration.vpic-sync.export-makes-models', ['format' => 'csv']) }}" class="btn btn-info btn-sm">
                                            <i class="ti ti-file-csv me-2"></i>
                                            CSV
                                        </a>
                                    </div>
                                </div>
                            </x-core::card.header>
                            <x-core::card.body>
                                {{-- Search Form --}}
                                <form method="GET" action="" class="mb-4">
                                    <input type="hidden" name="tab" value="makes">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="ti ti-search"></i></span>
                                                <input type="text" class="form-control" name="search_makes" 
                                                       value="{{ $searchMakes ?? '' }}" placeholder="Search makes by name...">
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <select class="form-select" name="per_page" onchange="this.form.submit()">
                                                <option value="25" {{ ($perPage ?? 50) == 25 ? 'selected' : '' }}>25/page</option>
                                                <option value="50" {{ ($perPage ?? 50) == 50 ? 'selected' : '' }}>50/page</option>
                                                <option value="100" {{ ($perPage ?? 50) == 100 ? 'selected' : '' }}>100/page</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="ti ti-search me-1"></i> Search
                                            </button>
                                        </div>
                                        @if($searchMakes ?? false)
                                        <div class="col-md-2">
                                            <a href="?tab=makes" class="btn btn-outline-secondary w-100">
                                                <i class="ti ti-x me-1"></i> Clear
                                            </a>
                                        </div>
                                        @endif
                                    </div>
                                </form>

                                @if($makes->count() > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover table-striped">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Name</th>
                                                    <th>Slug</th>
                                                    <th>Status</th>
                                                    <th>Created</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($makes as $make)
                                                    <tr>
                                                        <td>{{ $make->id }}</td>
                                                        <td><strong>{{ $make->name }}</strong></td>
                                                        <td><code>{{ $make->slug }}</code></td>
                                                        <td><span class="badge bg-{{ $make->status === 'published' ? 'success' : 'secondary' }}">{{ $make->status }}</span></td>
                                                        <td>{{ $make->created_at?->format('Y-m-d') ?? 'N/A' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex justify-content-center mt-3">
                                        {{ $makes->appends(['tab' => 'makes', 'search_makes' => $searchMakes, 'per_page' => $perPage])->links() }}
                                    </div>
                                @else
                                    <div class="alert alert-info text-center py-5">
                                        <i class="ti ti-info-circle fs-1 mb-3 d-block"></i>
                                        No makes found. Please run <strong>Sync Makes</strong> first.
                                    </div>
                                @endif
                            </x-core::card.body>
                        </x-core::card>
                    </div>

                    {{-- Tab 3: Car Models List (Server-side rendered) --}}
                    <div
                        class="tab-pane fade {{ $activeTab === 'models' ? 'show active' : '' }}"
                        id="models"
                        role="tabpanel"
                        aria-labelledby="models-tab"
                    >
                        <x-core::card>
                            <x-core::card.header>
                                <div class="d-flex justify-content-between align-items-center w-100">
                                    <x-core::card.title>
                                        <i class="ti ti-car-suv me-2"></i>
                                        Car Models List ({{ $models->total() }} total)
                                    </x-core::card.title>
                                    <div class="btn-group">
                                        <a href="{{ route('febest-integration.vpic-sync.export-makes-models', ['format' => 'excel']) }}" class="btn btn-success btn-sm">
                                            <i class="ti ti-file-excel me-2"></i>
                                            Excel
                                        </a>
                                        <a href="{{ route('febest-integration.vpic-sync.export-makes-models', ['format' => 'csv']) }}" class="btn btn-info btn-sm">
                                            <i class="ti ti-file-csv me-2"></i>
                                            CSV
                                        </a>
                                    </div>
                                </div>
                            </x-core::card.header>
                            <x-core::card.body>
                                {{-- Search Form --}}
                                <form method="GET" action="" class="mb-4">
                                    <input type="hidden" name="tab" value="models">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="ti ti-search"></i></span>
                                                <input type="text" class="form-control" name="search_models" 
                                                       value="{{ $searchModels ?? '' }}" placeholder="Search by make or model name...">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <select class="form-select" name="filter_make">
                                                <option value="">All Makes</option>
                                                @foreach($allMakes ?? [] as $makeName)
                                                    <option value="{{ $makeName }}" {{ ($filterMake ?? '') == $makeName ? 'selected' : '' }}>{{ $makeName }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <select class="form-select" name="per_page" onchange="this.form.submit()">
                                                <option value="25" {{ ($perPage ?? 50) == 25 ? 'selected' : '' }}>25/page</option>
                                                <option value="50" {{ ($perPage ?? 50) == 50 ? 'selected' : '' }}>50/page</option>
                                                <option value="100" {{ ($perPage ?? 50) == 100 ? 'selected' : '' }}>100/page</option>
                                            </select>
                                        </div>
                                        <div class="col-md-1">
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="ti ti-search"></i>
                                            </button>
                                        </div>
                                        @if(($searchModels ?? false) || ($filterMake ?? false))
                                        <div class="col-md-2">
                                            <a href="?tab=models" class="btn btn-outline-secondary w-100">
                                                <i class="ti ti-x me-1"></i> Clear
                                            </a>
                                        </div>
                                        @endif
                                    </div>
                                </form>

                                @if($models->count() > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover table-striped">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Make</th>
                                                    <th>Model</th>
                                                    <th>Slug</th>
                                                    <th>Status</th>
                                                    <th>Created</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($models as $model)
                                                    <tr>
                                                        <td>{{ $model->id }}</td>
                                                        <td><strong>{{ $model->make?->name ?? 'N/A' }}</strong></td>
                                                        <td>{{ $model->name }}</td>
                                                        <td><code>{{ $model->slug }}</code></td>
                                                        <td><span class="badge bg-{{ $model->status === 'published' ? 'success' : 'secondary' }}">{{ $model->status }}</span></td>
                                                        <td>{{ $model->created_at?->format('Y-m-d') ?? 'N/A' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex justify-content-center mt-3">
                                        {{ $models->appends(['tab' => 'models', 'search_models' => $searchModels, 'filter_make' => $filterMake, 'per_page' => $perPage])->links() }}
                                    </div>
                                @else
                                    <div class="alert alert-info text-center py-5">
                                        <i class="ti ti-info-circle fs-1 mb-3 d-block"></i>
                                        No models found. Please run <strong>Sync Models</strong> first.
                                    </div>
                                @endif
                            </x-core::card.body>
                        </x-core::card>
                    </div>

                    {{-- Tab 4: Car Years List (Server-side rendered) --}}
                    <div
                        class="tab-pane fade {{ $activeTab === 'years' ? 'show active' : '' }}"
                        id="years"
                        role="tabpanel"
                        aria-labelledby="years-tab"
                    >
                        <x-core::card>
                            <x-core::card.header>
                                <x-core::card.title>
                                    <i class="ti ti-calendar me-2"></i>
                                    Car Years List ({{ $years->total() }} total)
                                </x-core::card.title>
                            </x-core::card.header>
                            <x-core::card.body>
                                {{-- Search Form --}}
                                <form method="GET" action="" class="mb-4">
                                    <input type="hidden" name="tab" value="years">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="ti ti-search"></i></span>
                                                <input type="text" class="form-control" name="search_years" 
                                                       value="{{ $searchYears ?? '' }}" placeholder="Search by year, make, or model...">
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <select class="form-select" name="filter_year">
                                                <option value="">All Years</option>
                                                @foreach($availableYears ?? [] as $yr)
                                                    <option value="{{ $yr }}" {{ ($filterYear ?? '') == $yr ? 'selected' : '' }}>{{ $yr }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <select class="form-select" name="per_page" onchange="this.form.submit()">
                                                <option value="25" {{ ($perPage ?? 50) == 25 ? 'selected' : '' }}>25/page</option>
                                                <option value="50" {{ ($perPage ?? 50) == 50 ? 'selected' : '' }}>50/page</option>
                                                <option value="100" {{ ($perPage ?? 50) == 100 ? 'selected' : '' }}>100/page</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="ti ti-search me-1"></i> Search
                                            </button>
                                        </div>
                                        @if(($searchYears ?? false) || ($filterYear ?? false))
                                        <div class="col-md-2">
                                            <a href="?tab=years" class="btn btn-outline-secondary w-100">
                                                <i class="ti ti-x me-1"></i> Clear
                                            </a>
                                        </div>
                                        @endif
                                    </div>
                                </form>

                                @if($years->count() > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover table-striped">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Year</th>
                                                    <th>Make</th>
                                                    <th>Model</th>
                                                    <th>Created</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($years as $year)
                                                    <tr>
                                                        <td>{{ $year->id }}</td>
                                                        <td><strong class="text-primary">{{ $year->year }}</strong></td>
                                                        <td>{{ $year->model?->make?->name ?? 'N/A' }}</td>
                                                        <td>{{ $year->model?->name ?? 'N/A' }}</td>
                                                        <td>{{ $year->created_at?->format('Y-m-d') ?? 'N/A' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex justify-content-center mt-3">
                                        {{ $years->appends(['tab' => 'years', 'search_years' => $searchYears, 'filter_year' => $filterYear, 'per_page' => $perPage])->links() }}
                                    </div>
                                @else
                                    <div class="alert alert-warning text-center py-5">
                                        <i class="ti ti-alert-circle fs-1 mb-3 d-block"></i>
                                        <strong>No years found!</strong><br>
                                        Please run <strong>Sync Years</strong> to download production years for each car model.
                                    </div>
                                @endif
                            </x-core::card.body>
                        </x-core::card>
                    </div>

                    {{-- Tab 5: Import/Export Years --}}
                    <div
                        class="tab-pane fade {{ $activeTab === 'import-export' ? 'show active' : '' }}"
                        id="import-export"
                        role="tabpanel"
                        aria-labelledby="import-export-tab"
                    >
                        <x-core::card>
                            <x-core::card.header>
                                <x-core::card.title>
                                    <i class="ti ti-file-import me-2"></i>
                                    Import/Export Vehicle Years
                                </x-core::card.title>
                            </x-core::card.header>
                            <x-core::card.body>
                                <div class="alert alert-info mb-4">
                                    <i class="ti ti-info-circle me-2"></i>
                                    <strong>About Import/Export:</strong> Use this feature to bulk update vehicle years without using the API sync. Export vehicles without years, fill in the data manually, then import the updated file. This is especially useful for large datasets (30k+ records) where API sync may not be practical.
                                </div>

                                <div class="row g-4">
                                    {{-- Export Section --}}
                                    <div class="col-md-6">
                                        <x-core::card>
                                            <x-core::card.header>
                                                <x-core::card.title>
                                                    <i class="ti ti-download me-2"></i>
                                                    Export Vehicles Without Years
                                                </x-core::card.title>
                                            </x-core::card.header>
                                            <x-core::card.body>
                                                <p class="text-muted mb-3">
                                                    Export vehicles that are missing year information to a CSV file. You can then fill in the years manually and import the updated file.
                                                </p>

                                                @if(isset($stats['vehicles_without_years_count']) && $stats['vehicles_without_years_count'] > 0)
                                                    <div class="alert alert-warning mb-3">
                                                        <i class="ti ti-alert-triangle me-2"></i>
                                                        <strong>{{ number_format($stats['vehicles_without_years_count']) }} vehicles</strong> are missing year information.
                                                    </div>
                                                @else
                                                    <div class="alert alert-success mb-3">
                                                        <i class="ti ti-check me-2"></i>
                                                        All vehicles have year information.
                                                    </div>
                                                @endif

                                                <form method="GET" action="{{ route('febest-integration.vpic-sync.export-vehicles-without-years') }}" id="export-form">
                                                    <div class="mb-3">
                                                        <label for="export_make" class="form-label">Filter by Make (optional)</label>
                                                        <input type="text" class="form-control" id="export_make" name="make" placeholder="e.g., Toyota">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="export_model" class="form-label">Filter by Model (optional)</label>
                                                        <input type="text" class="form-control" id="export_model" name="model" placeholder="e.g., Camry">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="export_limit" class="form-label">Limit (optional, 0 = no limit)</label>
                                                        <input type="number" class="form-control" id="export_limit" name="limit" value="0" min="0" placeholder="0">
                                                        <small class="text-muted">Leave 0 to export all vehicles without years</small>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary w-100">
                                                        <i class="ti ti-download me-2"></i>
                                                        Export to CSV
                                                    </button>
                                                </form>
                                            </x-core::card.body>
                                        </x-core::card>
                                    </div>

                                    {{-- Import Section --}}
                                    <div class="col-md-6">
                                        <x-core::card>
                                            <x-core::card.header>
                                                <x-core::card.title>
                                                    <i class="ti ti-upload me-2"></i>
                                                    Import Years from File
                                                </x-core::card.title>
                                            </x-core::card.header>
                                            <x-core::card.body>
                                                <p class="text-muted mb-3">
                                                    Import vehicle years from a CSV or Excel file. The file should contain vehicle IDs or make+model combinations along with year_from and year_to values.
                                                </p>

                                                <div class="mb-3">
                                                    <a href="{{ route('febest-integration.vpic-sync.download-import-template') }}" class="btn btn-outline-secondary btn-sm">
                                                        <i class="ti ti-download me-2"></i>
                                                        Download Template
                                                    </a>
                                                </div>

                                                <form method="POST" action="{{ route('febest-integration.vpic-sync.import-years') }}" enctype="multipart/form-data" id="import-form">
                                                    @csrf
                                                    <div class="mb-3">
                                                        <label for="import_file" class="form-label">Select File (CSV or Excel)</label>
                                                        <input type="file" class="form-control" id="import_file" name="file" accept=".csv,.xlsx,.xls" required>
                                                        <small class="text-muted">Supported formats: CSV, Excel (.xlsx, .xls)</small>
                                                    </div>

                                                    <div class="alert alert-warning mb-3">
                                                        <i class="ti ti-alert-triangle me-2"></i>
                                                        <strong>File Format:</strong> The file must contain columns: <code>id</code> (or <code>make</code> + <code>model</code>), <code>year_from</code>, and <code>year_to</code>.
                                                    </div>

                                                    <button type="submit" class="btn btn-success w-100" id="import-btn">
                                                        <i class="ti ti-upload me-2"></i>
                                                        Import Years
                                                    </button>
                                                </form>

                                                {{-- Import Results --}}
                                                <div id="import-results" class="mt-4" style="display: none;">
                                                    <x-core::card>
                                                        <x-core::card.body>
                                                            <div id="import-results-content"></div>
                                                        </x-core::card.body>
                                                    </x-core::card>
                                                </div>
                                            </x-core::card.body>
                                        </x-core::card>
                                    </div>
                                </div>
                            </x-core::card.body>
                        </x-core::card>
                    </div>
                    {{-- End of Tab 5: Import/Export Years --}}
                </div>
            </div>
        </div>
    </div>

    @push('footer')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Handle tab switching via URL and persistence
                const tabs = document.querySelectorAll('[data-bs-toggle="tab"]');
                tabs.forEach(tab => {
                    tab.addEventListener('shown.bs.tab', function(e) {
                        const tabId = e.target.getAttribute('href').substring(1);
                        const url = new URL(window.location);
                        url.searchParams.set('tab', tabId);
                        window.history.pushState({}, '', url);
                    });
                });

                // Original sync functionality
                const syncButtons = document.querySelectorAll('.sync-btn');
                const resultsDiv = document.getElementById('sync-results');
                const resultsContent = document.getElementById('sync-results-content');

                syncButtons.forEach(button => {
                    button.addEventListener('click', function() {
                        const action = this.dataset.action;
                        const url = this.dataset.url;
                        const originalText = this.innerHTML;
                        const originalDisabled = this.disabled;

                        // Disable button and show loading
                        this.disabled = true;
                        this.innerHTML = '<i class="ti ti-loader-2 me-2 spin"></i>Syncing...';

                        // Prepare data
                        // For full sync, use queue mode (can take hours)
                        // For other syncs, use direct sync with timeout
                        let data = {};
                        if (action === 'full') {
                            // Full sync should use queue mode to avoid timeout
                            data.use_queue = true;
                            const syncYears = document.getElementById('syncYearsCheck').checked;
                            data.sync_years = syncYears;
                            data.chunk_size = 50;
                        } else if (action === 'years') {
                            // Sync years - use queue mode by default, but allow force full sync
                            data.use_queue = true;
                            const forceFullSync = document.getElementById('forceFullSyncYearsCheck')?.checked || false;
                            data.force_full_sync = forceFullSync;
                            data.chunk_size = 20;
                        } else if (action === 'generate-years') {
                            // Generate years from vehicles - direct mode (fast, no API calls)
                            data.use_queue = false;
                        } else {
                            // Other syncs use direct mode
                            data.use_queue = false;
                        }

                        // Create AbortController for timeout
                        const controller = new AbortController();
                        const timeoutId = setTimeout(() => {
                            controller.abort();
                        }, action === 'full' ? 30000 : 300000); // 30s for queue, 5min for direct sync

                        // Make request
                        fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(data),
                            signal: controller.signal
                        })
                        .then(async response => {
                            // Clear timeout since we got a response
                            clearTimeout(timeoutId);
                            
                            // Check if response is JSON
                            const contentType = response.headers.get('content-type');
                            if (!contentType || !contentType.includes('application/json')) {
                                // Try to get text response for debugging
                                const text = await response.text();
                                throw new Error('Server returned non-JSON response. Status: ' + response.status + '. Response: ' + text.substring(0, 200));
                            }
                            
                            // Check if response is ok
                            if (!response.ok) {
                                const errorData = await response.json().catch(() => ({ message: 'Unknown error occurred' }));
                                throw new Error(errorData.message || 'Request failed with status ' + response.status);
                            }
                            
                            return response.json();
                        })
                        .then(data => {
                            // Restore button
                            this.disabled = originalDisabled;
                            this.innerHTML = originalText;

                            // Hide error alert if exists
                            const errorAlert = document.getElementById('sync-error-alert');
                            if (errorAlert) {
                                errorAlert.style.display = 'none';
                                errorAlert.classList.remove('show');
                            }

                            // Show results
                            if (data.data) {
                                displayResults(data.data, action);
                            }

                            // Show message
                            if (data.message) {
                                if (data.error) {
                                    // Show error in alert box
                                    const errorMessage = document.getElementById('sync-error-message');
                                    if (errorAlert && errorMessage) {
                                        errorMessage.textContent = data.message;
                                        errorAlert.style.display = 'block';
                                        errorAlert.classList.add('show');
                                        errorAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                                    }
                                    
                                    if (typeof Botble !== 'undefined' && Botble.showError) {
                                        Botble.showError(data.message);
                                    }
                                } else {
                                    // Show success message
                                    if (typeof Botble !== 'undefined' && Botble.showSuccess) {
                                        Botble.showSuccess(data.message);
                                    }
                                    
                                    // If direct sync (not queue), reload page to update statistics
                                    const useQueue = data.data?.use_queue !== false && (data.data?.chunks_dispatched !== undefined);
                                    if (!useQueue) {
                                        // Direct sync completed, reload page after 2 seconds to update statistics
                                        setTimeout(() => {
                                            window.location.reload();
                                        }, 2000);
                                    } else {
                                        // Queue sync - show queue info
                                        if (data.data && (data.data.chunks_dispatched || data.data.message)) {
                                            const queueInfo = data.data.chunks_dispatched 
                                                ? `${data.data.chunks_dispatched} job(s) dispatched to queue. Processing in background...`
                                                : data.data.message || 'Sync jobs dispatched to queue';
                                            
                                            if (typeof Botble !== 'undefined' && Botble.showInfo) {
                                                Botble.showInfo(queueInfo);
                                            }
                                        }
                                    }
                                }
                            }
                        })
                        .catch(error => {
                            // Clear timeout
                            clearTimeout(timeoutId);
                            
                            // Restore button
                            this.disabled = originalDisabled;
                            this.innerHTML = originalText;

                            // Show error message
                            let errorMsg = error.message || 'Sync failed: Unknown error occurred';
                            
                            // Check if it's a timeout/abort error
                            if (error.name === 'AbortError' || error.name === 'TimeoutError') {
                                if (action === 'full') {
                                    errorMsg = 'Request timeout. Full sync is now processing in the background queue. You will be notified when it completes.';
                                } else {
                                    errorMsg = 'Request timeout. The sync process may still be running on the server. Please wait a moment and refresh the page to check the results.';
                                }
                            }
                            
                            // Show error in alert box
                            const errorAlert = document.getElementById('sync-error-alert');
                            const errorMessage = document.getElementById('sync-error-message');
                            if (errorAlert && errorMessage) {
                                errorMessage.textContent = errorMsg;
                                errorAlert.style.display = 'block';
                                errorAlert.classList.add('show');
                                
                                // Scroll to error
                                errorAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                            }
                            
                            // Also show toast notification
                            if (typeof Botble !== 'undefined' && Botble.showError) {
                                Botble.showError('Sync failed: ' + errorMsg);
                            }
                            
                            // Log to console for debugging
                            console.error('Sync error:', error);
                        });
                    });
                });

                function displayResults(results, action) {
                    let html = '<div class="table-responsive"><table class="table table-bordered">';
                    
                    // Check if this is a queue dispatch result
                    if (results.chunks_dispatched !== undefined) {
                        // Check if there are errors
                        if (results.errors && results.errors.length > 0) {
                            html += `
                                <tr>
                                    <th colspan="2" class="bg-danger text-white"><strong>Error</strong></th>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        <div class="alert alert-danger mb-0">
                                            ${results.errors.map(err => `<p class="mb-1">${err}</p>`).join('')}
                                            ${results.debug_info ? `
                                                <hr>
                                                <small>
                                                    <strong>Debug Info:</strong><br>
                                                    API URL: ${results.debug_info.api_url || 'N/A'}<br>
                                                    ${results.debug_info.suggestion || ''}
                                                </small>
                                            ` : ''}
                                        </div>
                                    </td>
                                </tr>
                            `;
                        } else {
                            html += `
                                <tr>
                                    <th colspan="2" class="bg-info text-white"><strong>Queue Status</strong></th>
                                </tr>
                                <tr>
                                    <th>Total Items</th>
                                    <td><strong>${results.total || 0}</strong></td>
                                </tr>
                                <tr>
                                    <th>Jobs Dispatched</th>
                                    <td><strong class="text-primary">${results.chunks_dispatched || 0}</strong></td>
                                </tr>
                                <tr>
                                    <th>Chunk Size</th>
                                    <td>${results.chunk_size || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Status</th>
                                    <td><span class="badge bg-warning">Processing in Background</span></td>
                                </tr>
                                <tr>
                                    <td colspan="2" class="text-muted">
                                        <i class="ti ti-info-circle me-2"></i>
                                        The sync is now processing in the background queue. You will be notified when all operations are completed.
                                        ${results.total === 0 ? '<br><br><strong class="text-warning">Warning: No data found from API. Please check your internet connection and API status.</strong>' : ''}
                                    </td>
                                </tr>
                            `;
                        }
                    } else if (action === 'makes') {
                        html += `
                            <tr>
                                <th>Total Brands Found</th>
                                <td><strong>${results.total || 0}</strong></td>
                            </tr>
                            <tr>
                                <th>New Brands Added</th>
                                <td><strong class="text-success">${(results.created_vehicles || 0) + (results.created_ec_makes || 0)}</strong></td>
                            </tr>
                            <tr>
                                <th>Already Existed</th>
                                <td>${results.updated || 0}</td>
                            </tr>
                        `;
                    } else if (action === 'models') {
                        html += `
                            <tr>
                                <th>Total Models Found</th>
                                <td><strong>${results.total || 0}</strong></td>
                            </tr>
                            <tr>
                                <th>New Models Added</th>
                                <td><strong class="text-success">${(results.created_vehicles || 0) + (results.created_ec_models || 0)}</strong></td>
                            </tr>
                            <tr>
                                <th>Already Existed</th>
                                <td>${results.updated || 0}</td>
                            </tr>
                        `;
                    } else if (action === 'years') {
                        html += `
                            <tr>
                                <th>Total Vehicles Processed</th>
                                <td><strong>${results.total || 0}</strong></td>
                            </tr>
                            <tr>
                                <th>Years Updated</th>
                                <td><strong class="text-success">${results.updated_vehicles || 0}</strong></td>
                            </tr>
                            <tr>
                                <th>New Year Records Added</th>
                                <td><strong class="text-success">${results.created_ec_years || 0}</strong></td>
                            </tr>
                        `;
                    } else if (action === 'full') {
                        html += `
                            <tr>
                                <th colspan="2" class="bg-light"><strong>Car Brands</strong></th>
                            </tr>
                            <tr>
                                <th>Total Brands Found</th>
                                <td><strong>${results.makes?.total || 0}</strong></td>
                            </tr>
                            <tr>
                                <th>New Brands Added</th>
                                <td><strong class="text-success">${(results.makes?.created_vehicles || 0) + (results.makes?.created_ec_makes || 0)}</strong></td>
                            </tr>
                            <tr>
                                <th colspan="2" class="bg-light"><strong>Car Models</strong></th>
                            </tr>
                            <tr>
                                <th>Total Models Found</th>
                                <td><strong>${results.models?.total || 0}</strong></td>
                            </tr>
                            <tr>
                                <th>New Models Added</th>
                                <td><strong class="text-success">${(results.models?.created_vehicles || 0) + (results.models?.created_ec_models || 0)}</strong></td>
                            </tr>
                        `;
                        if (results.years) {
                            html += `
                                <tr>
                                    <th colspan="2" class="bg-light"><strong>Production Years</strong></th>
                                </tr>
                                <tr>
                                    <th>Total Vehicles Processed</th>
                                    <td><strong>${results.years.total || 0}</strong></td>
                                </tr>
                                <tr>
                                    <th>Years Updated</th>
                                    <td><strong class="text-success">${results.years.updated_vehicles || 0}</strong></td>
                                </tr>
                                <tr>
                                    <th>New Year Records Added</th>
                                    <td><strong class="text-success">${results.years.created_ec_years || 0}</strong></td>
                                </tr>
                            `;
                        }
                    }

                    if (results.errors && results.errors.length > 0) {
                        html += `
                            <tr>
                                <th colspan="2" class="bg-danger text-white"><strong>Errors</strong></th>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <ul class="mb-0">
                                        ${results.errors.map(err => `<li>${err}</li>`).join('')}
                                    </ul>
                                </td>
                            </tr>
                        `;
                    }

                    html += '</table></div>';
                    resultsContent.innerHTML = html;
                    resultsDiv.style.display = 'block';
                    resultsDiv.scrollIntoView({ behavior: 'smooth' });
                }

                // Handle import form submission
                const importForm = document.getElementById('import-form');
                const importBtn = document.getElementById('import-btn');
                const importResults = document.getElementById('import-results');
                const importResultsContent = document.getElementById('import-results-content');

                if (importForm) {
                    importForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        
                        const formData = new FormData(this);
                        const originalText = importBtn.innerHTML;
                        
                        // Disable button and show loading
                        importBtn.disabled = true;
                        importBtn.innerHTML = '<i class="ti ti-loader-2 me-2 spin"></i>Importing...';
                        
                        // Hide previous results
                        importResults.style.display = 'none';
                        
                        fetch(this.action, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            },
                            body: formData
                        })
                        .then(async response => {
                            const contentType = response.headers.get('content-type');
                            if (!contentType || !contentType.includes('application/json')) {
                                const text = await response.text();
                                throw new Error('Server returned non-JSON response. Status: ' + response.status);
                            }
                            
                            return response.json();
                        })
                        .then(data => {
                            // Restore button
                            importBtn.disabled = false;
                            importBtn.innerHTML = originalText;
                            
                            // Show results
                            let html = '<h5 class="mb-3">Import Results</h5>';
                            
                            if (data.error) {
                                html += `<div class="alert alert-danger">
                                    <i class="ti ti-alert-circle me-2"></i>
                                    <strong>Error:</strong> ${data.message || 'Import failed'}
                                </div>`;
                            } else {
                                html += `<div class="alert alert-success">
                                    <i class="ti ti-check me-2"></i>
                                    <strong>Success:</strong> ${data.message || 'Import completed'}
                                </div>`;
                                
                                if (data.data) {
                                    html += '<div class="table-responsive"><table class="table table-bordered mt-3">';
                                    html += `<tr><th>Total Rows</th><td><strong>${data.data.total || 0}</strong></td></tr>`;
                                    html += `<tr><th>Updated Vehicles</th><td><strong class="text-success">${data.data.updated || 0}</strong></td></tr>`;
                                    html += `<tr><th>Skipped Rows</th><td><strong class="text-warning">${data.data.skipped || 0}</strong></td></tr>`;
                                    html += `<tr><th>Errors</th><td><strong class="text-danger">${data.data.errors?.length || 0}</strong></td></tr>`;
                                    html += '</table></div>';
                                    
                                    if (data.data.errors && data.data.errors.length > 0) {
                                        html += '<div class="mt-3"><h6>Error Details:</h6><ul class="list-unstyled">';
                                        data.data.errors.slice(0, 20).forEach(error => {
                                            html += `<li class="text-danger small">${error}</li>`;
                                        });
                                        if (data.data.errors.length > 20) {
                                            html += `<li class="text-muted small">... and ${data.data.errors.length - 20} more errors</li>`;
                                        }
                                        html += '</ul></div>';
                                    }
                                }
                            }
                            
                            importResultsContent.innerHTML = html;
                            importResults.style.display = 'block';
                            importResults.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                            
                            // Show toast notification
                            if (typeof Botble !== 'undefined') {
                                if (data.error && Botble.showError) {
                                    Botble.showError(data.message || 'Import failed');
                                } else if (!data.error && Botble.showSuccess) {
                                    Botble.showSuccess(data.message || 'Import completed successfully');
                                }
                            }
                            
                            // Reset form if successful
                            if (!data.error) {
                                importForm.reset();
                            }
                        })
                        .catch(error => {
                            // Restore button
                            importBtn.disabled = false;
                            importBtn.innerHTML = originalText;
                            
                            // Show error
                            importResultsContent.innerHTML = `
                                <div class="alert alert-danger">
                                    <i class="ti ti-alert-circle me-2"></i>
                                    <strong>Error:</strong> ${error.message || 'Import failed: Unknown error occurred'}
                                </div>
                            `;
                            importResults.style.display = 'block';
                            importResults.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                            
                            if (typeof Botble !== 'undefined' && Botble.showError) {
                                Botble.showError('Import failed: ' + (error.message || 'Unknown error occurred'));
                            }
                            
                            console.error('Import error:', error);
                        });
                    });
                }
            });
        </script>
        <style>
            .spin {
                animation: spin 1s linear infinite;
            }
            @keyframes spin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }
        </style>
    @endpush
@endsection

