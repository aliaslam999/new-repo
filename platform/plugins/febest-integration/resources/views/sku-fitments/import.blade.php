{{-- Import Tab Content (used in tabs) --}}
<div class="import-tab-content">
    <div class="alert alert-info">
                <h5><i class="ti ti-info-circle"></i> Import Instructions</h5>
                <ul class="mb-0">
                    <li>Download the CSV template first to see the correct format</li>
                    <li>Supported file formats: CSV (.csv) or Excel (.xlsx, .xls)</li>
                    <li>Maximum file size: <strong>50MB</strong> (large files will be processed in background)</li>
                    <li><strong>Required</strong> columns: SKU, Make, Model</li>
                    <li><strong>Optional</strong> columns: Year From, Year To, Position, Notes</li>
                    <li>Choose import mode: <strong>Add New Only</strong> (skip existing), <strong>Overwrite Existing</strong> (update existing), or <strong>Skip Existing</strong></li>
                    <li>Large files (>5MB or >5000 rows) will be processed in background with progress tracking</li>
                </ul>
    </div>

    <div class="alert alert-warning">
                <h5><i class="ti ti-alert-triangle"></i> Column Format</h5>
                <ul class="mb-0">
                    <li><strong>SKU</strong>: SKU code (e.g., SKU001) or SKU ID (e.g., 1)</li>
                    <li><strong>Make</strong>: Car brand (e.g., Toyota, Honda, BMW) - <strong>Required</strong></li>
                    <li><strong>Model</strong>: Car model (e.g., Camry, Civic, X5) - <strong>Required</strong></li>
                    <li><strong>Year From</strong>: Starting year (optional, 1900-2100)</li>
                    <li><strong>Year To</strong>: Ending year (optional, 1900-2100, must be >= Year From)</li>
                    <li><strong>Position</strong>: Part position (optional, max 100 characters, e.g., Front, Rear)</li>
                    <li><strong>Notes</strong>: Additional notes (optional)</li>
                </ul>
    </div>

    {{-- Export Unmapped Products --}}
    <div class="alert alert-success mb-4">
                <h5><i class="ti ti-download"></i> Quick Start</h5>
                <p class="mb-2">Export all unmapped products to CSV, fill in the vehicle information, then import back.</p>
                <a href="{{ route('febest-integration.sku-fitments.export.unmapped') }}" class="btn btn-success btn-sm">
                    <i class="ti ti-download"></i> Export Unmapped Products
                </a>
    </div>

    <form action="{{ route('febest-integration.sku-fitments.import.store') }}" method="POST" enctype="multipart/form-data" id="importForm">
        @csrf
        <input type="hidden" name="use_queue" value="1">
        <input type="hidden" name="batch_size" value="1000">

        <div class="form-group mb-3">
                    <label for="import_mode">Import Mode <span class="text-danger">*</span></label>
                    <select name="import_mode" id="import_mode" class="form-control" required>
                        <option value="add_new" selected>Add New Only (Skip existing mappings)</option>
                        <option value="overwrite">Overwrite Existing (Update existing mappings)</option>
                        <option value="skip">Skip Existing (Skip existing mappings)</option>
                    </select>
                    <small class="form-text text-muted d-block mt-2">
                        <strong>Add New Only:</strong> Only create new mappings, skip if mapping already exists.<br>
                        <strong>Overwrite Existing:</strong> Update existing mappings with new data from CSV.<br>
                        <strong>Skip Existing:</strong> Skip existing mappings, only create new ones.
                    </small>
        </div>

        <div class="form-group mb-3">
                    <label for="file">File Import <span class="text-danger">*</span></label>
                    <div class="bb-file-upload-wrapper">
                        <input 
                            type="file" 
                            name="file" 
                            id="file" 
                            class="bb-file-input" 
                            accept=".csv,.xlsx,.xls"
                            required
                        >
                        <label for="file" class="bb-file-label">
                            <div class="bb-file-icon">
                                <i class="ti ti-cloud-upload"></i>
                            </div>
                            <div class="bb-file-text">
                                <span class="bb-file-placeholder">Select CSV or Excel file</span>
                                <span class="bb-file-name"></span>
                            </div>
                            <span class="bb-file-button">Browse</span>
                        </label>
                    </div>
                    @error('file')
                        <div class="text-danger mt-1">{{ $message }}</div>
                    @enderror
                    <small class="form-text text-muted d-block mt-2">
                        Supported formats: CSV, Excel (.xlsx, .xls). Maximum 50MB. Large files will be processed in background.
                    </small>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary" id="importBtn">
                <i class="ti ti-upload"></i> Import Data
            </button>
            <a href="{{ route('febest-integration.sku-fitments.import.template') }}" class="btn btn-info">
                <i class="ti ti-download"></i> Download Template CSV
            </a>
            <a href="{{ route('febest-integration.sku-fitments.index') }}" class="btn btn-secondary">
                <i class="ti ti-arrow-left"></i> Back
            </a>
        </div>
    </form>

    {{-- Progress Indicator --}}
    <div id="progressContainer" style="display: none;" class="mt-4">
                <x-core::card>
                    <x-core::card.header>
                        <x-core::card.title>
                            <i class="ti ti-loader-2 me-2 spin"></i>
                            Import Progress
                        </x-core::card.title>
                    </x-core::card.header>
                    <x-core::card.body>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Processing...</span>
                                <span id="progressPercentage">0%</span>
                            </div>
                            <div class="progress" style="height: 25px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                     role="progressbar" 
                                     id="progressBar"
                                     style="width: 0%"
                                     aria-valuenow="0" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100">
                                    <span id="progressText">0 / 0</span>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-2">
                                <strong>Total Rows:</strong> <span id="totalRows">0</span>
                            </div>
                            <div class="col-md-2">
                                <strong>Processed:</strong> <span id="processedRows">0</span>
                            </div>
                            <div class="col-md-2">
                                <strong>Created:</strong> <span id="successCount" class="text-success">0</span>
                            </div>
                            <div class="col-md-2">
                                <strong>Updated:</strong> <span id="updatedCount" class="text-info">0</span>
                            </div>
                            <div class="col-md-2">
                                <strong>Skipped:</strong> <span id="skippedCount" class="text-warning">0</span>
                            </div>
                            <div class="col-md-2">
                                <strong>Errors:</strong> <span id="errorCount" class="text-danger">0</span>
                            </div>
                        </div>
                        <div id="errorDetails" class="mt-3" style="display: none;">
                            <h6>Error Details (first 100):</h6>
                            <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Row</th>
                                            <th>Error</th>
                                        </tr>
                                    </thead>
                                    <tbody id="errorTableBody">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </x-core::card.body>
                </x-core::card>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
                const fileInput = document.getElementById('file');
                const fileName = document.querySelector('.bb-file-name');
                const importForm = document.getElementById('importForm');
                const importBtn = document.getElementById('importBtn');
                const progressContainer = document.getElementById('progressContainer');
                let progressInterval = null;
                let sessionKey = null;

                fileInput.addEventListener('change', function(e) {
                    if (e.target.files.length > 0) {
                        fileName.textContent = e.target.files[0].name;
                    } else {
                        fileName.textContent = '';
                    }
                });

                importForm.addEventListener('submit', function(e) {
                    const formData = new FormData(this);
                    
                    fetch(this.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.error) {
                            Botble.showError(data.message || 'Import failed');
                            return;
                        }

                        if (data.data && data.data.use_queue) {
                            // Queue processing
                            sessionKey = data.data.session_key;
                            progressContainer.style.display = 'block';
                            importBtn.disabled = true;
                            importBtn.innerHTML = '<i class="ti ti-loader-2 spin"></i> Processing...';
                            
                            // Start progress tracking
                            startProgressTracking(sessionKey);
                        } else {
                            // Synchronous processing - show results
                            showResults(data.data);
                        }
                    })
                    .catch(error => {
                        Botble.showError('Import failed: ' + error.message);
                    });
                });

                function startProgressTracking(key) {
                    sessionKey = key;
                    
                    progressInterval = setInterval(function() {
                        fetch('{{ route("febest-integration.sku-fitments.import.progress") }}?session_key=' + key)
                            .then(response => response.json())
                            .then(data => {
                                if (data.error) {
                                    clearInterval(progressInterval);
                                    Botble.showError(data.error);
                                    return;
                                }

                                updateProgress(data);

                                if (data.is_complete) {
                                    clearInterval(progressInterval);
                                    importBtn.disabled = false;
                                    importBtn.innerHTML = '<i class="ti ti-upload"></i> Import Data';
                                    showResults(data);
                                }
                            })
                            .catch(error => {
                                console.error('Progress check failed:', error);
                            });
                    }, 2000); // Check every 2 seconds
                }

                function updateProgress(data) {
                    document.getElementById('totalRows').textContent = data.total_rows || 0;
                    document.getElementById('processedRows').textContent = data.processed || 0;
                    document.getElementById('successCount').textContent = data.success || 0;
                    document.getElementById('updatedCount').textContent = data.updated || 0;
                    document.getElementById('skippedCount').textContent = data.skipped || 0;
                    document.getElementById('errorCount').textContent = data.errors || 0;
                    
                    const percentage = data.percentage || 0;
                    const progressBar = document.getElementById('progressBar');
                    const progressText = document.getElementById('progressText');
                    const progressPercentage = document.getElementById('progressPercentage');
                    
                    progressBar.style.width = percentage + '%';
                    progressBar.setAttribute('aria-valuenow', percentage);
                    progressText.textContent = (data.processed || 0) + ' / ' + (data.total_rows || 0);
                    progressPercentage.textContent = percentage.toFixed(1) + '%';

                    if (data.error_details && data.error_details.length > 0) {
                        const errorDetails = document.getElementById('errorDetails');
                        const errorTableBody = document.getElementById('errorTableBody');
                        errorDetails.style.display = 'block';
                        
                        errorTableBody.innerHTML = '';
                        data.error_details.slice(0, 100).forEach(error => {
                            const row = document.createElement('tr');
                            row.innerHTML = '<td>' + error.row + '</td><td>' + error.message + '</td>';
                            errorTableBody.appendChild(row);
                        });
                    }
                }

                function showResults(data) {
                    if (!data) return;

                    let message = 'Import completed! ';
                    message += 'Created: ' + (data.success_count || data.success || 0) + ', ';
                    message += 'Updated: ' + (data.updated_count || data.updated || 0) + ', ';
                    message += 'Skipped: ' + (data.skipped_count || data.skipped || 0) + ', ';
                    message += 'Failed: ' + (data.error_count || data.errors || 0);

                    if (data.errors && data.errors > 0) {
                        Botble.showWarning(message);
                    } else {
                        Botble.showSuccess(message);
                    }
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
