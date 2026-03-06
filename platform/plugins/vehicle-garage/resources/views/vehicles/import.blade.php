@extends(BaseHelper::getAdminMasterLayoutTemplate())

@push('header')
    @php
        $themeName = Theme::getThemeName() ?: 'wowy';
        $cssPath = "themes/{$themeName}/assets/css/vehicle-combobox.css";
        $jsPath = "themes/{$themeName}/assets/js/vehicle-filter.js";
    @endphp
    <link rel="stylesheet" href="{{ asset($cssPath) }}?v={{ get_cms_version() }}">
@endpush

@section('content')
    <div class="widget">
        <div class="widget-body">
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="mb-1">
                                <i class="ti ti-upload me-2"></i>
                                Import Vehicles
                            </h2>
                            <p class="text-muted mb-0">Import vehicles from CSV file</p>
                        </div>
                        <div>
                            <a href="{{ route('vehicle-garage.vehicles.index') }}" class="btn btn-secondary">
                                <i class="ti ti-arrow-left me-2"></i>
                                Back to Vehicles
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-8">
                            <form action="{{ route('vehicle-garage.vehicles.import.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                
                                <div class="mb-3">
                                    <label for="file" class="form-label">CSV File</label>
                                    <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file" accept=".csv,.txt" required>
                                    @error('file')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">
                                        <i class="ti ti-info-circle me-1"></i>
                                        Maximum file size: 10MB. File must be in CSV format.
                                    </div>
                                </div>

                                <div class="alert alert-info">
                                    <h5 class="alert-heading"><i class="ti ti-info-circle me-2"></i>CSV Format Requirements:</h5>
                                    <ul class="mb-0">
                                        <li><strong>Required columns:</strong> <code>make</code>, <code>model</code>, <code>years</code></li>
                                        <li><strong>Format:</strong> Years must be in comma-separated format (example: <code>1996,1997,1998,1999,2000</code>)</li>
                                        <li>First row must contain header: <code>make,model,years</code></li>
                                        <li>If vehicle already exists (same make + model), it will be updated with the latest year range</li>
                                        <li>Year range will be automatically calculated from min and max years provided</li>
                                    </ul>
                                </div>

                                <div class="alert alert-warning">
                                    <h6 class="alert-heading"><i class="ti ti-alert-triangle me-2"></i>Example Format:</h6>
                                    <pre class="mb-0" style="font-size: 12px;">make,model,years
AUDI,A4,"1996,1997,1998,1999,2000,2001,2002"
BMW,M3,"1996,1997,1998,1999,2001,2002,2003"
HONDA,Civic,"1996,1997,1998,1999,2000"</pre>
                                </div>

                                <div class="mb-3">
                                    <a href="{{ route('vehicle-garage.vehicles.import.template') }}" class="btn btn-sm btn-outline-success">
                                        <i class="ti ti-download me-1"></i>
                                        Download CSV Template
                                    </a>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="ti ti-upload me-2"></i>
                                        Import Vehicles
                                    </button>
                                    <a href="{{ route('vehicle-garage.vehicles.index') }}" class="btn btn-secondary">
                                        Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="ti ti-check-circle me-2"></i>
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="ti ti-alert-circle me-2"></i>
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('import_stats'))
                @php
                    $stats = session('import_stats');
                @endphp
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="ti ti-chart-bar me-2"></i>Import Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="text-center p-3 bg-success bg-opacity-10 rounded">
                                    <h3 class="text-success mb-1">{{ number_format($stats['created'], 0, ',', '.') }}</h3>
                                    <p class="mb-0 text-muted">Created</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center p-3 bg-info bg-opacity-10 rounded">
                                    <h3 class="text-info mb-1">{{ number_format($stats['updated'], 0, ',', '.') }}</h3>
                                    <p class="mb-0 text-muted">Updated</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center p-3 bg-warning bg-opacity-10 rounded">
                                    <h3 class="text-warning mb-1">{{ number_format($stats['skipped'], 0, ',', '.') }}</h3>
                                    <p class="mb-0 text-muted">Skipped</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center p-3 bg-secondary bg-opacity-10 rounded">
                                    <h3 class="text-secondary mb-1">{{ number_format($stats['total'], 0, ',', '.') }}</h3>
                                    <p class="mb-0 text-muted">Total Rows</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if(session('import_errors') && count(session('import_errors')) > 0)
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="ti ti-alert-triangle me-2"></i>Import Errors (showing first 50)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr>
                                        <th>Row</th>
                                        <th>Error Message</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach(session('import_errors') as $error)
                                        <tr>
                                            <td>{{ is_array($error) ? ($error['row'] ?? 'N/A') : 'N/A' }}</td>
                                            <td>{{ is_array($error) ? ($error['message'] ?? $error) : $error }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('footer')
    @php
        $themeName = Theme::getThemeName() ?: 'wowy';
        $jsPath = "themes/{$themeName}/assets/js/vehicle-filter.js";
    @endphp
    <script src="{{ asset($jsPath) }}?v={{ get_cms_version() }}"></script>
    <script>
        (function($) {
            'use strict';
            
            $(document).ready(function() {
                // Initialize vehicle combobox jika ada
                if (typeof initVehicleFilter === 'function') {
                    initVehicleFilter();
                } else if (window.initVehicleFilter) {
                    window.initVehicleFilter();
                }
            });
        })(jQuery);
    </script>
@endpush

