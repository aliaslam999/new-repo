<?php

namespace Botble\FebestIntegration\Http\Controllers;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\Breadcrumb;
use Botble\FebestIntegration\Forms\SkuFitmentForm;
use Botble\FebestIntegration\Http\Requests\SkuFitmentRequest;
use Botble\FebestIntegration\Http\Requests\SkuFitmentImportRequest;
use Botble\FebestIntegration\Jobs\ProcessSkuFitmentImportJob;
use Botble\FebestIntegration\Models\FebestSku;
use Botble\FebestIntegration\Models\SkuFitment;
use Botble\FebestIntegration\Services\BundleProductService;
use Botble\FebestIntegration\Services\FebestSyncService;
use Botble\FebestIntegration\Tables\SkuFitmentTable;
use Botble\VehicleGarage\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SkuFitmentController extends BaseController
{
    protected FebestSyncService $syncService;
    protected BundleProductService $bundleService;

    public function __construct(FebestSyncService $syncService, BundleProductService $bundleService)
    {
        $this->syncService = $syncService;
        $this->bundleService = $bundleService;
    }

    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add('FEBEST Integration', route('febest-integration.settings'))
            ->add('SKU Fitment Mapping', route('febest-integration.sku-fitments.index'));
    }

    public function index(Request $request, SkuFitmentTable $table)
    {
        $this->pageTitle('SKU Fitment Mapping');

        // Handle AJAX request from DataTable
        if ($request->ajax()) {
            return $table->ajax();
        }

        $activeTab = $request->input('tab', 'list'); // list, bulk, import

        // Get statistics for bulk mapping tab
        $totalSkus = FebestSku::where('is_active', true)->count();
        $mappedSkuIds = SkuFitment::distinct()->pluck('sku_id')->toArray();
        $mappedCount = count($mappedSkuIds);
        $unmappedCount = $totalSkus - $mappedCount;

        // Set ajaxUrl for DataTable
        $table->setAjaxUrl(route('febest-integration.sku-fitments.index'));

        return view('plugins/febest-integration::sku-fitments.index', [
            'table' => $table,
            'activeTab' => $activeTab,
            'total_skus' => $totalSkus,
            'mapped_count' => $mappedCount,
            'unmapped_count' => $unmappedCount,
        ]);
    }

    public function create()
    {
        $this->pageTitle('Create SKU Fitment Mapping');

        return SkuFitmentForm::create()->renderForm();
    }

    public function store(SkuFitmentRequest $request)
    {
        $form = SkuFitmentForm::create()->setRequest($request);
        $form->save();

        // Auto-generate bundle product
        $fitment = $form->getModel();
        if ($fitment && $fitment->vehicle) {
            $this->bundleService->generateFromFitment($fitment);
        }

        return $this
            ->httpResponse()
            ->setPreviousRoute('febest-integration.sku-fitments.index')
            ->setNextRoute('febest-integration.sku-fitments.edit', $form->getModel()->getKey())
            ->withCreatedSuccessMessage();
    }

    public function edit(SkuFitment $skuFitment)
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => 'SKU Fitment Mapping']));

        return SkuFitmentForm::createFromModel($skuFitment)->renderForm();
    }

    public function update(SkuFitment $skuFitment, SkuFitmentRequest $request)
    {
        SkuFitmentForm::createFromModel($skuFitment)->setRequest($request)->save();

        // Auto-update bundle product
        $skuFitment->refresh();
        if ($skuFitment->vehicle) {
            $this->bundleService->generateFromFitment($skuFitment);
        }

        return $this
            ->httpResponse()
            ->setPreviousRoute('febest-integration.sku-fitments.index')
            ->withUpdatedSuccessMessage();
    }

    public function destroy(SkuFitment $skuFitment)
    {
        return DeleteResourceAction::make($skuFitment)
            ->route('febest-integration.sku-fitments.destroy')
            ->permission('febest-integration.sku-fitments.destroy')
            ->successMessage(trans('core/base::notices.delete_success_message'));
    }

    public function import()
    {
        // Redirect to index with import tab
        return redirect()->route('febest-integration.sku-fitments.index', ['tab' => 'import']);
    }

    public function storeImport(SkuFitmentImportRequest $request)
    {
        try {
            $file = $request->file('file');
            $extension = strtolower($file->getClientOriginalExtension());
            $useQueue = $request->input('use_queue', true);
            $batchSize = (int) $request->input('batch_size', 1000);

            // Read file to get row count
            $rows = [];
            if ($extension === 'csv') {
                $rows = $this->readCsvFile($file);
            } elseif (in_array($extension, ['xlsx', 'xls'])) {
                $rows = $this->readExcelFile($file);
            } else {
                return $this
                    ->httpResponse()
                    ->setError()
                    ->setMessage('File format is not supported. Please use CSV or Excel (.xlsx, .xls) file.')
                    ->setPreviousRoute('febest-integration.sku-fitments.import');
            }

            if (empty($rows) || count($rows) < 2) {
                return $this
                    ->httpResponse()
                    ->setError()
                    ->setMessage('File is empty or contains no valid data. Please ensure the file has headers and at least 1 row of data.')
                    ->setPreviousRoute('febest-integration.sku-fitments.import');
            }

            // Get headers
            $headers = array_shift($rows);
            $headers = array_map('trim', $headers);
            
            // Normalize headers
            $normalizedHeaders = [];
            foreach ($headers as $index => $header) {
                $normalizedHeaders[$index] = strtolower(str_replace([' ', '-'], '_', $header));
            }

            $totalRows = count($rows);
            $fileSize = $file->getSize();
            $importMode = $request->input('import_mode', 'add_new'); // overwrite, add_new, skip

            // Use queue for large files (> 5MB or > 5000 rows)
            if ($useQueue && ($fileSize > 5 * 1024 * 1024 || $totalRows > 5000)) {
                return $this->processImportWithQueue($file, $rows, $normalizedHeaders, $totalRows, $batchSize, $importMode);
            }

            // Process synchronously for small files
            return $this->processImportSync($rows, $normalizedHeaders, $importMode);

        } catch (\Exception $e) {
            Log::error('SKU Fitment bulk import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this
                ->httpResponse()
                ->setError()
                ->setMessage('Import failed: ' . $e->getMessage())
                ->setPreviousRoute('febest-integration.sku-fitments.import');
        }
    }

    protected function processImportWithQueue($file, array $rows, array $normalizedHeaders, int $totalRows, int $batchSize, string $importMode = 'add_new')
    {
        // Save file to storage
        $fileName = 'imports/sku-fitments/' . Str::random(40) . '.' . $file->getClientOriginalExtension();
        $filePath = $file->storeAs('', $fileName, 'local');
        $fullPath = storage_path('app/' . $filePath);

        // Generate session key for progress tracking
        $sessionKey = Str::random(32);

        // Initialize progress tracking
        cache()->put('sku_fitment_import_' . $sessionKey, [
            'total_rows' => $totalRows,
            'processed' => 0,
            'success' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => 0,
            'error_details' => [],
            'status' => 'processing',
        ], 3600);

        // Dispatch jobs in batches
        $batches = [];
        for ($i = 0; $i < $totalRows; $i += $batchSize) {
            $endRow = min($i + $batchSize, $totalRows);
            $job = new ProcessSkuFitmentImportJob($fullPath, $i, $endRow, $sessionKey, $normalizedHeaders, $importMode);
            $batches[] = dispatch($job);
        }

        return $this
            ->httpResponse()
            ->setMessage('Import started! Processing ' . number_format($totalRows) . ' rows in background. You can check progress below.')
            ->setData([
                'session_key' => $sessionKey,
                'total_rows' => $totalRows,
                'use_queue' => true,
                'batch_count' => count($batches),
            ])
            ->setPreviousRoute('febest-integration.sku-fitments.import')
            ->setNextRoute('febest-integration.sku-fitments.import');
    }

    protected function processImportSync(array $rows, array $normalizedHeaders, string $importMode = 'add_new')
    {
        DB::beginTransaction();

        try {
            $successCount = 0;
            $updatedCount = 0;
            $errorCount = 0;
            $skippedCount = 0;
            $errors = [];

            foreach ($rows as $rowIndex => $row) {
                $rowNumber = $rowIndex + 2;

                if (empty(array_filter($row))) {
                    continue;
                }

                try {
                    $rowData = [];
                    foreach ($normalizedHeaders as $colIndex => $normalizedHeader) {
                        $rowData[$normalizedHeader] = isset($row[$colIndex]) ? trim($row[$colIndex]) : null;
                    }

                    $result = $this->processFitmentData($rowData, $rowNumber, $importMode);
                    
                    if ($result['status'] === 'success') {
                        $successCount++;
                    } elseif ($result['status'] === 'updated') {
                        $updatedCount++;
                    } elseif ($result['status'] === 'skipped') {
                        $skippedCount++;
                        if ($result['message']) {
                            $errors[] = [
                                'row' => $rowNumber,
                                'message' => $result['message'],
                            ];
                        }
                    } else {
                        $errorCount++;
                        $errors[] = [
                            'row' => $rowNumber,
                            'message' => $result['message'],
                        ];
                    }
                } catch (\Exception $e) {
                    $errorCount++;
                    $errors[] = [
                        'row' => $rowNumber,
                        'message' => $e->getMessage(),
                    ];

                    Log::error('SKU Fitment import error at row ' . $rowNumber, [
                        'error' => $e->getMessage(),
                        'data' => $row,
                    ]);
                }
            }

            DB::commit();

            $message = sprintf(
                'Import completed! Created: %d rows, Updated: %d rows, Skipped: %d rows, Failed: %d rows.',
                $successCount,
                $updatedCount,
                $skippedCount,
                $errorCount
            );

            if (!empty($errors) && $errorCount > 0) {
                $message .= ' Please check error details below.';
            }

            return $this
                ->httpResponse()
                ->setMessage($message)
                ->setData([
                    'success_count' => $successCount,
                    'updated_count' => $updatedCount,
                    'skipped_count' => $skippedCount,
                    'error_count' => $errorCount,
                    'errors' => array_slice($errors, 0, 100), // Limit to first 100 errors
                    'use_queue' => false,
                ])
                ->setPreviousRoute('febest-integration.sku-fitments.index')
                ->setNextRoute('febest-integration.sku-fitments.index');

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function checkImportProgress(Request $request)
    {
        $sessionKey = $request->input('session_key');
        
        if (!$sessionKey) {
            return response()->json([
                'error' => 'Session key is required',
            ], 400);
        }

        $progress = cache()->get('sku_fitment_import_' . $sessionKey);

        if (!$progress) {
            return response()->json([
                'error' => 'Import session not found',
            ], 404);
        }

        $percentage = $progress['total_rows'] > 0 
            ? round(($progress['processed'] / $progress['total_rows']) * 100, 2)
            : 0;

        return response()->json([
            'total_rows' => $progress['total_rows'],
            'processed' => $progress['processed'],
            'success' => $progress['success'],
            'updated' => $progress['updated'] ?? 0,
            'skipped' => $progress['skipped'],
            'errors' => $progress['errors'],
            'error_details' => array_slice($progress['error_details'], 0, 100),
            'percentage' => $percentage,
            'status' => $progress['status'] ?? 'processing',
            'is_complete' => $progress['processed'] >= $progress['total_rows'],
        ]);
    }

    protected function readCsvFile($file): array
    {
        $rows = [];
        $handle = fopen($file->getRealPath(), 'r');
        
        if ($handle === false) {
            throw new \Exception('Failed to read CSV file.');
        }

        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
        }

        fclose($handle);
        return $rows;
    }

    protected function readExcelFile($file): array
    {
        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $worksheet = $spreadsheet->getActiveSheet();
            return $worksheet->toArray();
        } catch (\Exception $e) {
            throw new \Exception('Failed to read Excel file: ' . $e->getMessage());
        }
    }

    protected function processFitmentData(array $rowData, int $rowNumber, string $importMode = 'add_new'): array
    {
        // Validate and get SKU
        $skuValue = $rowData['sku'] ?? $rowData['sku_code'] ?? $rowData['sku_id'] ?? null;
        if (empty($skuValue)) {
            return [
                'status' => 'error',
                'message' => 'SKU cannot be empty. Use column: sku, sku_code, or sku_id.',
            ];
        }

        $sku = null;
        if (is_numeric($skuValue)) {
            $sku = FebestSku::find($skuValue);
        } else {
            $sku = FebestSku::where('sku', $skuValue)->first();
        }

        if (!$sku) {
            return [
                'status' => 'error',
                'message' => sprintf('SKU "%s" not found in database.', $skuValue),
            ];
        }

        // Validate and get Vehicle
        // Support multiple formats: vehicle, vehicle_id, or make + model
        $vehicleValue = $rowData['vehicle'] ?? $rowData['vehicle_id'] ?? $rowData['vehicle_display_name'] ?? null;
        
        // If make and model are provided separately, use them
        if (!empty($rowData['make']) && !empty($rowData['model'])) {
            $make = trim($rowData['make']);
            $model = trim($rowData['model']);
            
            $vehicle = Vehicle::where('make', $make)
                ->where('model', $model)
                ->first();
        } else {
            // Use vehicle value
            if (empty($vehicleValue)) {
                return [
                    'status' => 'error',
                    'message' => 'Vehicle cannot be empty. Use column: vehicle, vehicle_id, or provide make and model.',
                ];
            }

            if (is_numeric($vehicleValue)) {
                $vehicle = Vehicle::find($vehicleValue);
            } else {
                // Search by make and model (common format: "Make Model" or "Make Model Generation")
                $parts = array_filter(explode(' ', trim($vehicleValue)));
                
                if (count($parts) >= 2) {
                    // Try to find with make and model
                    $query = Vehicle::where('make', 'LIKE', '%' . $parts[0] . '%')
                        ->where('model', 'LIKE', '%' . $parts[1] . '%');
                    
                    if (count($parts) >= 3) {
                        $query->where('generation', 'LIKE', '%' . $parts[2] . '%');
                    }
                    
                    $vehicle = $query->first();
                }
                
                // If not found, search with LIKE on make or model
                if (!$vehicle) {
                    $vehicle = Vehicle::where('make', 'LIKE', '%' . $vehicleValue . '%')
                        ->orWhere('model', 'LIKE', '%' . $vehicleValue . '%')
                        ->first();
                }
            }
        }

        if (!$vehicle) {
            return [
                'status' => 'error',
                'message' => sprintf('Vehicle "%s" not found in database.', $vehicleValue),
            ];
        }

        // Validate year_from and year_to
        $yearFrom = null;
        if (!empty($rowData['year_from'])) {
            $yearFrom = (int) $rowData['year_from'];
            if ($yearFrom < 1900 || $yearFrom > 2100) {
                return [
                    'status' => 'error',
                    'message' => sprintf('Year From "%s" is invalid. Must be between 1900-2100.', $rowData['year_from']),
                ];
            }
        }

        $yearTo = null;
        if (!empty($rowData['year_to'])) {
            $yearTo = (int) $rowData['year_to'];
            if ($yearTo < 1900 || $yearTo > 2100) {
                return [
                    'status' => 'error',
                    'message' => sprintf('Year To "%s" is invalid. Must be between 1900-2100.', $rowData['year_to']),
                ];
            }
        }

        if ($yearFrom && $yearTo && $yearTo < $yearFrom) {
            return [
                'status' => 'error',
                'message' => sprintf('Year To (%d) must be greater than or equal to Year From (%d).', $yearTo, $yearFrom),
            ];
        }

        // Validate position
        $position = $rowData['position'] ?? null;
        if ($position && strlen($position) > 100) {
            return [
                'status' => 'error',
                'message' => 'Position cannot exceed 100 characters.',
            ];
        }

        // Check if mapping already exists
        $existingFitment = SkuFitment::where('sku_id', $sku->id)
            ->where('vehicle_id', $vehicle->id)
            ->first();

        if ($existingFitment) {
            // Handle existing mapping based on import mode
            if ($importMode === 'overwrite') {
                // Update existing mapping
                $existingFitment->update([
                    'year_from' => $yearFrom,
                    'year_to' => $yearTo,
                    'position' => $position,
                    'notes' => $rowData['notes'] ?? null,
                ]);

                // Auto-update bundle product
                try {
                    $this->bundleService->generateFromFitment($existingFitment);
                } catch (\Exception $e) {
                    Log::warning('[Bundle Product] Failed to update from fitment during import', [
                        'fitment_id' => $existingFitment->id,
                        'error' => $e->getMessage(),
                    ]);
                }

                return [
                    'status' => 'updated',
                    'message' => null,
                ];
            } elseif ($importMode === 'skip') {
                // Skip existing mapping
                return [
                    'status' => 'skipped',
                    'message' => sprintf('Mapping SKU "%s" with Vehicle "%s" already exists (ID: %d). Skipped.', $sku->sku, $vehicle->display_name, $existingFitment->id),
                ];
            } else {
                // add_new mode: skip existing (default behavior)
                return [
                    'status' => 'skipped',
                    'message' => sprintf('Mapping SKU "%s" with Vehicle "%s" already exists (ID: %d).', $sku->sku, $vehicle->display_name, $existingFitment->id),
                ];
            }
        }

        // Create new fitment
        $fitment = SkuFitment::create([
            'sku_id' => $sku->id,
            'vehicle_id' => $vehicle->id,
            'year_from' => $yearFrom,
            'year_to' => $yearTo,
            'position' => $position,
            'notes' => $rowData['notes'] ?? null,
        ]);

        // Auto-generate bundle product
        try {
            $this->bundleService->generateFromFitment($fitment);
        } catch (\Exception $e) {
            // Log error but don't fail the import
            Log::warning('[Bundle Product] Failed to generate from fitment during import', [
                'fitment_id' => $fitment->id,
                'error' => $e->getMessage(),
            ]);
        }

        return [
            'status' => 'success',
            'message' => null,
        ];
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sku-fitment-import-template.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            
            // BOM for UTF-8 (so Excel can read it correctly)
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Header - Support multiple formats
            fputcsv($file, [
                'SKU',
                'Make',
                'Model',
                'Year From',
                'Year To',
                'Position',
                'Notes',
            ]);

            // Example data
            fputcsv($file, [
                'SKU001',
                'Toyota',
                'Camry',
                '2010',
                '2020',
                'Front',
                'Example mapping',
            ]);

            fputcsv($file, [
                'SKU002',
                'Honda',
                'Civic',
                '2015',
                '2023',
                'Rear',
                'All trims',
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportUnmapped()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="unmapped-products-' . date('Y-m-d') . '.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            
            // BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Header
            fputcsv($file, [
                'SKU',
                'Product Name',
                'Make',
                'Model',
                'Year From',
                'Year To',
                'Position',
                'Notes',
            ]);

            // Get unmapped SKUs
            $mappedSkuIds = SkuFitment::distinct()->pluck('sku_id')->toArray();
            $unmappedSkus = FebestSku::whereNotIn('id', $mappedSkuIds)
                ->where('is_active', true)
                ->orderBy('sku')
                ->get();

            foreach ($unmappedSkus as $sku) {
                fputcsv($file, [
                    $sku->sku,
                    $sku->name ?? $sku->sku,
                    '', // Make - to be filled
                    '', // Model - to be filled
                    '', // Year From - to be filled
                    '', // Year To - to be filled
                    '', // Position - to be filled
                    '', // Notes - to be filled
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }


    public function getUnmappedProducts(Request $request)
    {
        $perPage = (int) $request->input('per_page', 20);
        $page = (int) $request->input('page', 1);
        $search = $request->input('search', '');

        // Get mapped SKU IDs
        $mappedSkuIds = SkuFitment::distinct()->pluck('sku_id')->toArray();

        // Query unmapped SKUs
        $query = FebestSku::whereNotIn('id', $mappedSkuIds)
            ->where('is_active', true);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('sku', 'LIKE', '%' . $search . '%')
                  ->orWhere('name', 'LIKE', '%' . $search . '%');
            });
        }

        $skus = $query->orderBy('sku')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $skus->items(),
            'pagination' => [
                'current_page' => $skus->currentPage(),
                'last_page' => $skus->lastPage(),
                'per_page' => $skus->perPage(),
                'total' => $skus->total(),
            ],
        ]);
    }

    public function searchVehicles(Request $request)
    {
        $make = $request->input('make', '');
        $model = $request->input('model', '');
        $year = $request->input('year', '');
        $search = $request->input('search', '');

        // Allow both makes (model is null) and models (model is not null)
        // This way users can search for makes to see available models
        $query = Vehicle::whereNotNull('make');

        if ($make) {
            $query->where('make', 'LIKE', '%' . $make . '%');
        }

        if ($model) {
            // If model is specified, filter by model (model must not be null)
            $query->whereNotNull('model')
                  ->where('model', 'LIKE', '%' . $model . '%');
        } else {
            // If no model specified, prefer showing models over makes
            // But still allow makes to be shown if no model filter
            // We'll order by model null last so models appear first
            $query->orderByRaw('CASE WHEN model IS NULL THEN 1 ELSE 0 END');
        }

        if ($year) {
            $query->where(function ($q) use ($year) {
                $q->where(function ($q2) use ($year) {
                    $q2->where('year_from', '<=', $year)
                       ->where('year_to', '>=', $year);
                })
                ->orWhere(function ($q2) {
                    $q2->whereNull('year_from')
                       ->whereNull('year_to');
                });
            });
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('make', 'LIKE', '%' . $search . '%')
                  ->orWhere('model', 'LIKE', '%' . $search . '%');
            });
        }

        $vehicles = $query->limit(50)
            ->get()
            ->map(function ($vehicle) {
                // Generate display name properly handling null model
                $displayName = $vehicle->make;
                if ($vehicle->model) {
                    $displayName .= ' ' . $vehicle->model;
                }
                if ($vehicle->generation) {
                    $displayName .= ' ' . $vehicle->generation;
                }
                if ($vehicle->year_from || $vehicle->year_to) {
                    $yearRange = trim(($vehicle->year_from ?? '') . '-' . ($vehicle->year_to ?? ''));
                    if ($yearRange !== '-') {
                        $displayName .= ' (' . $yearRange . ')';
                    }
                }
                
                return [
                    'id' => $vehicle->id,
                    'display_name' => $displayName,
                    'make' => $vehicle->make,
                    'model' => $vehicle->model,
                    'year_from' => $vehicle->year_from,
                    'year_to' => $vehicle->year_to,
                ];
            });

        return response()->json($vehicles);
    }

    public function batchMapProducts(Request $request)
    {
        $request->validate([
            'sku_ids' => 'required|array',
            'sku_ids.*' => 'exists:febest_skus,id',
            'vehicle_id' => 'required|exists:vehicles,id',
            'year_from' => 'nullable|integer|min:1900|max:2100',
            'year_to' => 'nullable|integer|min:1900|max:2100|gte:year_from',
            'position' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $skuIds = $request->input('sku_ids');
        $vehicleId = $request->input('vehicle_id');
        $yearFrom = $request->input('year_from');
        $yearTo = $request->input('year_to');
        $position = $request->input('position');
        $notes = $request->input('notes');

        $successCount = 0;
        $skippedCount = 0;
        $errors = [];

        DB::beginTransaction();

        try {
            foreach ($skuIds as $skuId) {
                // Check if mapping already exists
                $existing = SkuFitment::where('sku_id', $skuId)
                    ->where('vehicle_id', $vehicleId)
                    ->first();

                if ($existing) {
                    $skippedCount++;
                    continue;
                }

                try {
                    $fitment = SkuFitment::create([
                        'sku_id' => $skuId,
                        'vehicle_id' => $vehicleId,
                        'year_from' => $yearFrom,
                        'year_to' => $yearTo,
                        'position' => $position,
                        'notes' => $notes,
                    ]);

                    $successCount++;
                } catch (\Exception $e) {
                    $errors[] = [
                        'sku_id' => $skuId,
                        'message' => $e->getMessage(),
                    ];
                }
            }

            DB::commit();

            // Auto-generate bundle product for the vehicle after batch mapping
            try {
                $vehicle = Vehicle::find($vehicleId);
                if ($vehicle && $successCount > 0) {
                    $this->bundleService->generateForVehicle($vehicle);
                }
            } catch (\Exception $e) {
                Log::warning('[Bundle Product] Failed to generate from batch mapping', [
                    'vehicle_id' => $vehicleId,
                    'error' => $e->getMessage(),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => sprintf('Mapped %d products successfully. %d skipped (already mapped).', $successCount, $skippedCount),
                'success_count' => $successCount,
                'skipped_count' => $skippedCount,
                'errors' => $errors,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Batch mapping failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getSimilarMappings(Request $request)
    {
        $skuId = $request->input('sku_id');

        if (!$skuId) {
            return response()->json([]);
        }

        $sku = FebestSku::find($skuId);
        if (!$sku) {
            return response()->json([]);
        }

        // Get mappings for similar SKUs (same prefix or similar name)
        $similarSkus = FebestSku::where('id', '!=', $skuId)
            ->where(function ($q) use ($sku) {
                // Match by SKU prefix (first 3-5 characters)
                if (strlen($sku->sku) >= 3) {
                    $prefix = substr($sku->sku, 0, 3);
                    $q->where('sku', 'LIKE', $prefix . '%');
                }
                // Or match by name similarity
                if ($sku->name) {
                    $q->orWhere('name', 'LIKE', '%' . substr($sku->name, 0, 5) . '%');
                }
            })
            ->limit(10)
            ->pluck('id')
            ->toArray();

        if (empty($similarSkus)) {
            return response()->json([]);
        }

        $mappings = SkuFitment::whereIn('sku_id', $similarSkus)
            ->with(['vehicle', 'sku'])
            ->limit(20)
            ->get()
            ->map(function ($fitment) {
                return [
                    'id' => $fitment->id,
                    'sku' => $fitment->sku->sku ?? '',
                    'sku_name' => $fitment->sku->name ?? '',
                    'vehicle_id' => $fitment->vehicle_id,
                    'vehicle_name' => $fitment->vehicle->display_name ?? '',
                    'make' => $fitment->vehicle->make ?? '',
                    'model' => $fitment->vehicle->model ?? '',
                    'year_from' => $fitment->year_from,
                    'year_to' => $fitment->year_to,
                    'position' => $fitment->position,
                ];
            });

        return response()->json($mappings);
    }

    /**
     * Sync fitments to ecommerce compatibility
     */
    public function syncToEcommerce(Request $request)
    {
        try {
            $force = $request->input('force', false);
            $skuId = $request->input('sku_id', null);
            
            $options = [
                'force' => $force,
            ];
            
            if ($skuId) {
                $options['sku_id'] = $skuId;
            }
            
            $results = $this->syncService->syncFitmentsToEcommerce($options);
            
            $message = sprintf(
                'Fitment to Ecommerce Compatibility Sync completed! Total: %d, Synced: %d, Skipped: %d.',
                $results['total'],
                $results['synced'],
                $results['skipped']
            );
            
            if (!empty($results['errors'])) {
                $errorCount = count($results['errors']);
                $message .= " However, {$errorCount} item(s) encountered issues.";
            }
            
            return $this
                ->httpResponse()
                ->setMessage($message)
                ->setPreviousRoute('febest-integration.sku-fitments.index');
        } catch (\Exception $e) {
            Log::error('Failed to sync fitments to ecommerce', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage('Failed to sync fitments to ecommerce: ' . $e->getMessage())
                ->setPreviousRoute('febest-integration.sku-fitments.index');
        }
    }
}

