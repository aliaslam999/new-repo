<?php

namespace Botble\FebestIntegration\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\FebestIntegration\Services\VpicSyncService;
use Botble\VehicleGarage\Models\Vehicle;
use Botble\Ecommerce\Models\CarMake;
use Botble\Ecommerce\Models\CarModel;
use Botble\Ecommerce\Models\CarYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class VpicSyncController extends BaseController
{
    protected VpicSyncService $syncService;

    public function __construct(VpicSyncService $syncService)
    {
        $this->syncService = $syncService;
    }

    /**
     * Display sync page
     */
    public function index(Request $request)
    {
        page_title()->setTitle('vPIC Car Data Sync');

        $activeTab = $request->input('tab', 'sync'); // sync, makes, models, years, import-export
        $perPage = (int) $request->input('per_page', 50);
        
        // Search parameters
        $searchMakes = $request->input('search_makes', '');
        $searchModels = $request->input('search_models', '');
        $searchYears = $request->input('search_years', '');
        $filterMake = $request->input('filter_make', ''); // For models filter by make
        $filterYear = $request->input('filter_year', ''); // For years filter

        // Get statistics
        $stats = [
            'vehicles_count' => \Botble\VehicleGarage\Models\Vehicle::whereNotNull('make')->count(),
            'car_makes_count' => \Botble\Ecommerce\Models\CarMake::count(),
            'car_models_count' => \Botble\Ecommerce\Models\CarModel::count(),
            'car_years_count' => \Botble\Ecommerce\Models\CarYear::count(),
            'vehicles_makes_count' => \Botble\VehicleGarage\Models\Vehicle::whereNotNull('make')
                ->whereNull('model')
                ->distinct('make')
                ->count('make'),
            'vehicles_without_years_count' => \Botble\VehicleGarage\Models\Vehicle::whereNotNull('make')
                ->whereNotNull('model')
                ->where(function ($q) {
                    $q->whereNull('year_from')
                        ->orWhereNull('year_to');
                })
                ->count(),
        ];

        // Get paginated data for each tab (server-side rendering) - with search
        $makesQuery = \Botble\Ecommerce\Models\CarMake::orderBy('name');
        if ($searchMakes) {
            $makesQuery->where(function($q) use ($searchMakes) {
                $q->where('name', 'LIKE', "%{$searchMakes}%")
                  ->orWhere('slug', 'LIKE', "%" . \Illuminate\Support\Str::slug($searchMakes) . "%");
            });
        }
        $makes = $makesQuery->paginate($perPage, ['*'], 'makes_page');

        $modelsQuery = \Botble\Ecommerce\Models\CarModel::with('make')->orderBy('name');
        if ($searchModels) {
            $modelsQuery->where(function($q) use ($searchModels) {
                $q->where('name', 'LIKE', "%{$searchModels}%")
                  ->orWhere('slug', 'LIKE', "%" . \Illuminate\Support\Str::slug($searchModels) . "%")
                  ->orWhereHas('make', function($q2) use ($searchModels) {
                      $q2->where('name', 'LIKE', "%{$searchModels}%")
                        ->orWhere('slug', 'LIKE', "%" . \Illuminate\Support\Str::slug($searchModels) . "%");
                  });
            });
        }
        if ($filterMake) {
            $modelsQuery->whereHas('make', function($q) use ($filterMake) {
                $q->where('name', $filterMake);
            });
        }
        $models = $modelsQuery->paginate($perPage, ['*'], 'models_page');

        $yearsQuery = \Botble\Ecommerce\Models\CarYear::with('model.make')->orderBy('year', 'desc');
        if ($searchYears) {
            $yearsQuery->where(function($q) use ($searchYears) {
                $q->where('year', 'LIKE', "%{$searchYears}%")
                  ->orWhereHas('model', function($q2) use ($searchYears) {
                      $q2->where('name', 'LIKE', "%{$searchYears}%")
                        ->orWhere('slug', 'LIKE', "%" . \Illuminate\Support\Str::slug($searchYears) . "%");
                  })
                  ->orWhereHas('model.make', function($q3) use ($searchYears) {
                      $q3->where('name', 'LIKE', "%{$searchYears}%")
                        ->orWhere('slug', 'LIKE', "%" . \Illuminate\Support\Str::slug($searchYears) . "%");
                  });
            });
        }
        if ($filterYear) {
            $yearsQuery->where('year', $filterYear);
        }
        $years = $yearsQuery->paginate($perPage, ['*'], 'years_page');

        // Get available makes for filter dropdown
        $allMakes = \Botble\Ecommerce\Models\CarMake::orderBy('name')->pluck('name')->toArray();
        
        // Get available years for filter dropdown
        $availableYears = \Botble\Ecommerce\Models\CarYear::distinct()->orderBy('year', 'desc')->pluck('year')->toArray();

        return view('plugins/febest-integration::vpic-sync.index', compact(
            'stats', 'activeTab', 'makes', 'models', 'years', 'perPage',
            'searchMakes', 'searchModels', 'searchYears', 'filterMake', 'filterYear',
            'allMakes', 'availableYears'
        ));
    }

    /**
     * Get list of makes (for AJAX)
     */
    public function listMakes(Request $request)
    {
        $search = $request->input('search', '');
        $perPage = (int) $request->input('per_page', 50);
        $page = (int) $request->input('page', 1);

        $query = \Botble\Ecommerce\Models\CarMake::query();

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%')
                  ->orWhere('slug', 'LIKE', '%' . \Illuminate\Support\Str::slug($search) . '%');
            });
        }

        $makes = $query->orderBy('name')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $makes->items(),
            'pagination' => [
                'current_page' => $makes->currentPage(),
                'last_page' => $makes->lastPage(),
                'per_page' => $makes->perPage(),
                'total' => $makes->total(),
            ],
        ]);
    }

    /**
     * Get list of models (for AJAX)
     */
    public function listModels(Request $request)
    {
        $search = $request->input('search', '');
        $makeId = $request->input('make_id');
        $perPage = (int) $request->input('per_page', 50);
        $page = (int) $request->input('page', 1);

        $query = \Botble\Ecommerce\Models\CarModel::with('make');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%')
                  ->orWhere('slug', 'LIKE', '%' . \Illuminate\Support\Str::slug($search) . '%')
                  ->orWhereHas('make', function ($q2) use ($search) {
                      $q2->where('name', 'LIKE', '%' . $search . '%')
                        ->orWhere('slug', 'LIKE', '%' . \Illuminate\Support\Str::slug($search) . '%');
                  });
            });
        }

        if ($makeId) {
            $query->where('make_id', $makeId);
        }

        $models = $query->orderBy('name')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $models->items(),
            'pagination' => [
                'current_page' => $models->currentPage(),
                'last_page' => $models->lastPage(),
                'per_page' => $models->perPage(),
                'total' => $models->total(),
            ],
        ]);
    }

    /**
     * Sync makes using queue or direct sync
     */
    public function syncMakes(Request $request, BaseHttpResponse $response): BaseHttpResponse
    {
        try {
            $useQueue = $request->input('use_queue', true);
            
            // Direct sync (without queue)
            if (!$useQueue) {
                $results = $this->syncService->syncMakes();
                
                if (!empty($results['errors'])) {
                    return $response
                        ->setError()
                        ->setMessage(implode(' ', $results['errors']))
                        ->setData($results);
                }
                
                $message = sprintf(
                    'Makes sync completed! Created: %d car makes. Total: %d makes.',
                    $results['created_ec_makes'] ?? 0,
                    $results['total'] ?? 0
                );
                
                return $response
                    ->setMessage($message)
                    ->setData($results);
            }
            
            // Queue sync (default)
            $userId = auth()->id();
            $chunkSize = (int) $request->input('chunk_size', 50);
            $results = $this->syncService->syncMakesQueue($chunkSize, $userId);

            // Check if there are errors (like no data from API)
            if (!empty($results['errors'])) {
                return $response
                    ->setError()
                    ->setMessage(implode(' ', $results['errors']))
                    ->setData($results);
            }

            // Check if no chunks were dispatched (means no data)
            if (($results['chunks_dispatched'] ?? 0) === 0) {
                return $response
                    ->setError()
                    ->setMessage('No data found to sync. Please check API connection and try again.')
                    ->setData($results);
            }

            return $response
                ->setMessage('Makes sync jobs have been dispatched to the queue. The sync will process in the background.')
                ->setData($results);
        } catch (\Exception $e) {
            return $response
                ->setError()
                ->setMessage('Failed to sync makes: ' . $e->getMessage());
        }
    }

    /**
     * Sync models using queue or direct sync
     */
    public function syncModels(Request $request, BaseHttpResponse $response): BaseHttpResponse
    {
        try {
            $useQueue = $request->input('use_queue', true);
            
            // Direct sync (without queue)
            if (!$useQueue) {
                $make = $request->input('make');
                $results = $this->syncService->syncModels($make);
                
                if (!empty($results['errors'])) {
                    return $response
                        ->setError()
                        ->setMessage(implode(' ', $results['errors']))
                        ->setData($results);
                }
                
                $message = sprintf(
                    'Models sync completed! Created: %d vehicles, %d car models. Total: %d models.',
                    $results['created_vehicles'] ?? 0,
                    $results['created_ec_models'] ?? 0,
                    $results['total'] ?? 0
                );
                
                return $response
                    ->setMessage($message)
                    ->setData($results);
            }
            
            // Queue sync (default)
            $userId = auth()->id();
            $make = $request->input('make');
            $chunkSize = (int) $request->input('chunk_size', 50);
            $results = $this->syncService->syncModelsQueue($make, $chunkSize, $userId);

            // Check if there are errors (like no makes found)
            if (!empty($results['errors'])) {
                return $response
                    ->setError()
                    ->setMessage(implode(' ', $results['errors']))
                    ->setData($results);
            }

            // Check if no chunks were dispatched (means no data)
            if (($results['chunks_dispatched'] ?? 0) === 0) {
                return $response
                    ->setError()
                    ->setMessage($results['suggestion'] ?? 'No data found to sync. Please check if makes have been synced first.')
                    ->setData($results);
            }

            return $response
                ->setMessage('Models sync jobs have been dispatched to the queue. The sync will process in the background.')
                ->setData($results);
        } catch (\Exception $e) {
            return $response
                ->setError()
                ->setMessage('Failed to sync models: ' . $e->getMessage());
        }
    }

    /**
     * Sync years using queue or direct sync
     */
    public function syncYears(Request $request, BaseHttpResponse $response): BaseHttpResponse
    {
        try {
            $useQueue = $request->input('use_queue', true);
            
            // Direct sync (without queue)
            if (!$useQueue) {
                $make = $request->input('make');
                $model = $request->input('model');
                $results = $this->syncService->syncYears($make, $model);
                
                if (!empty($results['errors'])) {
                    return $response
                        ->setError()
                        ->setMessage(implode(' ', $results['errors']))
                        ->setData($results);
                }
                
                $message = sprintf(
                    'Years sync completed! Updated: %d vehicles, created: %d car years. Total: %d vehicles processed.',
                    $results['updated_vehicles'] ?? 0,
                    $results['created_ec_years'] ?? 0,
                    $results['total'] ?? 0
                );
                
                return $response
                    ->setMessage($message)
                    ->setData($results);
            }
            
            // Queue sync (default)
            $userId = auth()->id();
            $make = $request->input('make');
            $model = $request->input('model');
            $chunkSize = (int) $request->input('chunk_size', 20);
            $forceFullSync = $request->input('force_full_sync', false); // Allow force full sync
            $results = $this->syncService->syncYearsQueue($make, $model, $chunkSize, $userId, $forceFullSync);

            return $response
                ->setMessage('Years sync jobs have been dispatched to the queue. The sync will process in the background.')
                ->setData($results);
        } catch (\Exception $e) {
            return $response
                ->setError()
                ->setMessage('Failed to sync years: ' . $e->getMessage());
        }
    }

    /**
     * Generate ec_car_years from vehicles table
     * This generates years from vehicles that already have year_from and year_to
     */
    public function generateYearsFromVehicles(Request $request, BaseHttpResponse $response): BaseHttpResponse
    {
        try {
            $make = $request->input('make');
            $results = $this->syncService->generateYearsFromVehicles($make);

            if (!empty($results['errors'])) {
                return $response
                    ->setError()
                    ->setMessage(implode(' ', $results['errors']))
                    ->setData($results);
            }

            $message = sprintf(
                'Years generation completed! Processed: %d vehicles, created: %d car years. Skipped: %d vehicles.',
                $results['processed_vehicles'] ?? 0,
                $results['created_ec_years'] ?? 0,
                $results['skipped_vehicles'] ?? 0
            );

            return $response
                ->setMessage($message)
                ->setData($results);
        } catch (\Exception $e) {
            return $response
                ->setError()
                ->setMessage('Failed to generate years from vehicles: ' . $e->getMessage());
        }
    }

    /**
     * Full sync using queue or direct sync
     */
    public function fullSync(Request $request, BaseHttpResponse $response): BaseHttpResponse
    {
        try {
            $useQueue = $request->input('use_queue', true);
            
            // Direct sync (without queue)
            if (!$useQueue) {
                $syncYears = $request->input('sync_years', true);
                $results = $this->syncService->fullSync($syncYears);
                
                if (!empty($results['errors'])) {
                    return $response
                        ->setError()
                        ->setMessage('Some sync operations failed: ' . implode(' ', $results['errors']))
                        ->setData($results);
                }
                
                $makesCount = $results['makes']['created_ec_makes'] ?? 0;
                $modelsCount = ($results['models']['created_vehicles'] ?? 0) + ($results['models']['created_ec_models'] ?? 0);
                $yearsVehiclesUpdated = $results['years']['updated_vehicles'] ?? 0;
                $yearsCreated = $results['years']['created_ec_years'] ?? 0;
                
                $message = sprintf(
                    'Full sync completed! Makes: %d, Models: %d, Years: %d vehicles updated, %d car years created.',
                    $makesCount,
                    $modelsCount,
                    $yearsVehiclesUpdated,
                    $yearsCreated
                );
                
                return $response
                    ->setMessage($message)
                    ->setData($results);
            }
            
            // Queue sync (default)
            $userId = auth()->id();
            $syncYears = $request->input('sync_years', true);
            $chunkSize = (int) $request->input('chunk_size', 50);
            $results = $this->syncService->fullSyncQueue($syncYears, $chunkSize, $userId);

            return $response
                ->setMessage('Full sync jobs have been dispatched to the queue. The sync will process in the background. You will be notified when all sync operations are completed.')
                ->setData($results);
        } catch (\Exception $e) {
            return $response
                ->setError()
                ->setMessage('Failed to sync: ' . $e->getMessage());
        }
    }

    /**
     * Sync for specific make
     */
    public function syncForMake(Request $request, BaseHttpResponse $response): BaseHttpResponse
    {
        try {
            $make = $request->input('make');
            
            if (!$make) {
                return $response
                    ->setError()
                    ->setMessage('Make name is required');
            }

            $results = $this->syncService->syncForMake($make);

            return $response
                ->setMessage("Sync completed for make: {$make}")
                ->setData($results);
        } catch (\Exception $e) {
            return $response
                ->setError()
                ->setMessage('Sync failed: ' . $e->getMessage());
        }
    }

    /**
     * Test API connection
     */
    public function testApi(Request $request, BaseHttpResponse $response): BaseHttpResponse
    {
        try {
            $vpicApi = app(\Botble\FebestIntegration\Services\VpicApiService::class);
            $makes = $vpicApi->getAllMakes();
            
            // Check how many makes are already in database
            $vehiclesCount = \Botble\VehicleGarage\Models\Vehicle::whereNotNull('make')
                ->whereNull('model')
                ->count();
            $carMakesCount = \Botble\Ecommerce\Models\CarMake::count();
            
            // Test direct HTTP call for comparison
            $directResponse = \Illuminate\Support\Facades\Http::get('https://vpic.nhtsa.dot.gov/api/vehicles/GetAllMakes?format=json');
            $directData = $directResponse->json();
            $directMakesCount = isset($directData['Results']) ? count($directData['Results']) : 0;
            
            return $response
                ->setMessage('API test completed')
                ->setData([
                    'total_makes' => count($makes),
                    'api_working' => count($makes) > 0,
                    'first_make' => !empty($makes) ? $makes[0] : null,
                    'sample_makes' => array_slice($makes, 0, 5),
                    'database_status' => [
                        'vehicles_count' => $vehiclesCount,
                        'car_makes_count' => $carMakesCount,
                    ],
                    'direct_api_test' => [
                        'status' => $directResponse->status(),
                        'makes_count' => $directMakesCount,
                        'has_results' => isset($directData['Results']),
                    ],
                    'comparison' => [
                        'service_makes_count' => count($makes),
                        'direct_makes_count' => $directMakesCount,
                        'match' => count($makes) === $directMakesCount,
                    ],
                ]);
        } catch (\Exception $e) {
            return $response
                ->setError()
                ->setMessage('API test failed: ' . $e->getMessage());
        }
    }

    /**
     * Export vehicles without years to CSV
     */
    public function exportVehiclesWithoutYears(Request $request)
    {
        $make = $request->input('make');
        $model = $request->input('model');
        $limit = (int) $request->input('limit', 0); // 0 = no limit

        $query = Vehicle::whereNotNull('make')
            ->whereNotNull('model')
            ->where(function ($q) {
                $q->whereNull('year_from')
                    ->orWhereNull('year_to');
            });

        if ($make) {
            $query->where('make', 'LIKE', '%' . $make . '%');
        }

        if ($model) {
            $query->where('model', 'LIKE', '%' . $model . '%');
        }

        if ($limit > 0) {
            $query->limit($limit);
        }

        $vehicles = $query->orderBy('make')
            ->orderBy('model')
            ->get();

        $filename = 'vehicles-without-years-' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($vehicles) {
            $file = fopen('php://output', 'w');
            
            // BOM for UTF-8 (so Excel can read it correctly)
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Header
            fputcsv($file, [
                'id',
                'make',
                'model',
                'year_from',
                'year_to',
            ]);

            // Data rows
            foreach ($vehicles as $vehicle) {
                fputcsv($file, [
                    $vehicle->id,
                    $vehicle->make,
                    $vehicle->model,
                    $vehicle->year_from ?? '',
                    $vehicle->year_to ?? '',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Download import template for years
     */
    public function downloadImportTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="vehicle-years-import-template.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            
            // BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Header - Support both ID and make+model matching
            fputcsv($file, [
                'id',
                'make',
                'model',
                'year_from',
                'year_to',
            ]);

            // Example data
            fputcsv($file, [
                '1',
                'Toyota',
                'Camry',
                '2020',
                '2023',
            ]);

            fputcsv($file, [
                '',
                'Honda',
                'Civic',
                '2019',
                '2022',
            ]);

            fputcsv($file, [
                '3',
                '',
                '',
                '2018',
                '2021',
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Import years from CSV/Excel file
     */
    public function importYears(Request $request, BaseHttpResponse $response): BaseHttpResponse
    {
        try {
            $file = $request->file('file');
            
            if (!$file) {
                return $response
                    ->setError()
                    ->setMessage('Please select a file to upload.');
            }

            $extension = strtolower($file->getClientOriginalExtension());
            
            if (!in_array($extension, ['csv', 'xlsx', 'xls'])) {
                return $response
                    ->setError()
                    ->setMessage('File format is not supported. Please use CSV or Excel (.xlsx, .xls) file.');
            }

            // Read file
            $rows = [];
            if ($extension === 'csv') {
                $rows = $this->readCsvFile($file);
            } else {
                $rows = $this->readExcelFile($file);
            }

            if (empty($rows) || count($rows) < 2) {
                return $response
                    ->setError()
                    ->setMessage('File is empty or contains no valid data. Please ensure the file has headers and at least 1 row of data.');
            }

            // Get headers
            $headers = array_map('trim', array_map('strtolower', $rows[0]));
            $dataRows = array_slice($rows, 1);

            // Validate required columns
            $requiredColumns = ['year_from', 'year_to'];
            $hasId = in_array('id', $headers);
            $hasMakeModel = in_array('make', $headers) && in_array('model', $headers);

            if (!$hasId && !$hasMakeModel) {
                return $response
                    ->setError()
                    ->setMessage('File must contain either "id" column or both "make" and "model" columns for vehicle matching.');
            }

            $missingColumns = [];
            foreach ($requiredColumns as $col) {
                if (!in_array($col, $headers)) {
                    $missingColumns[] = $col;
                }
            }

            if (!empty($missingColumns)) {
                return $response
                    ->setError()
                    ->setMessage('Missing required columns: ' . implode(', ', $missingColumns));
            }

            // Process import
            $results = [
                'total' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => [],
            ];

            DB::beginTransaction();

            try {
                foreach ($dataRows as $rowIndex => $row) {
                    $rowNumber = $rowIndex + 2; // +2 because header is row 1, and array is 0-indexed
                    
                    // Skip empty rows
                    if (empty(array_filter($row))) {
                        continue;
                    }

                    $results['total']++;

                    // Map row data to associative array
                    $rowData = [];
                    foreach ($headers as $index => $header) {
                        $rowData[$header] = isset($row[$index]) ? trim($row[$index]) : '';
                    }

                    // Get year values
                    $yearFrom = !empty($rowData['year_from']) ? (int) $rowData['year_from'] : null;
                    $yearTo = !empty($rowData['year_to']) ? (int) $rowData['year_to'] : null;

                    // Validate years
                    if ($yearFrom === null && $yearTo === null) {
                        $results['skipped']++;
                        $results['errors'][] = "Row {$rowNumber}: Both year_from and year_to are empty. Skipped.";
                        continue;
                    }

                    if ($yearFrom !== null && $yearTo !== null && $yearFrom > $yearTo) {
                        $results['skipped']++;
                        $results['errors'][] = "Row {$rowNumber}: year_from ({$yearFrom}) is greater than year_to ({$yearTo}). Skipped.";
                        continue;
                    }

                    // Find vehicle
                    $vehicle = null;

                    if ($hasId && !empty($rowData['id'])) {
                        // Match by ID
                        $vehicle = Vehicle::find($rowData['id']);
                        if (!$vehicle) {
                            $results['skipped']++;
                            $results['errors'][] = "Row {$rowNumber}: Vehicle with ID {$rowData['id']} not found. Skipped.";
                            continue;
                        }
                    } elseif ($hasMakeModel && !empty($rowData['make']) && !empty($rowData['model'])) {
                        // Match by make and model
                        $vehicle = Vehicle::where('make', $rowData['make'])
                            ->where('model', $rowData['model'])
                            ->first();
                        
                        if (!$vehicle) {
                            $results['skipped']++;
                            $results['errors'][] = "Row {$rowNumber}: Vehicle '{$rowData['make']} {$rowData['model']}' not found. Skipped.";
                            continue;
                        }
                    } else {
                        $results['skipped']++;
                        $results['errors'][] = "Row {$rowNumber}: Insufficient data to match vehicle. Need either ID or both make and model. Skipped.";
                        continue;
                    }

                    // Update vehicle years
                    $vehicle->year_from = $yearFrom;
                    $vehicle->year_to = $yearTo;
                    $vehicle->save();

                    $results['updated']++;

                    // Also sync to ec_car_years if make/model exists in ecommerce tables
                    if ($yearFrom && $yearTo) {
                        $this->syncYearsToEcommerce($vehicle, $yearFrom, $yearTo);
                    }
                }

                DB::commit();

                $message = sprintf(
                    'Import completed! Updated: %d vehicles, Skipped: %d rows, Errors: %d',
                    $results['updated'],
                    $results['skipped'],
                    count($results['errors'])
                );

                return $response
                    ->setMessage($message)
                    ->setData($results);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            Log::error('[vPIC Sync] Years import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $response
                ->setError()
                ->setMessage('Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Sync years to ec_car_years table
     */
    protected function syncYearsToEcommerce(Vehicle $vehicle, int $yearFrom, int $yearTo): void
    {
        try {
            $makeSlug = Str::slug($vehicle->make);
            $modelSlug = Str::slug($vehicle->model);
            
            $carMake = CarMake::where('slug', $makeSlug)->first();
            if (!$carMake) {
                return;
            }

            $carModel = CarModel::where('make_id', $carMake->id)
                ->where('slug', $modelSlug)
                ->first();
            
            if (!$carModel) {
                return;
            }

            // Create year records for each year in range
            for ($year = $yearFrom; $year <= $yearTo; $year++) {
                $existingYear = CarYear::where('model_id', $carModel->id)
                    ->where('year', $year)
                    ->first();
                
                if (!$existingYear) {
                    CarYear::create([
                        'model_id' => $carModel->id,
                        'year' => $year,
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::warning('[vPIC Sync] Failed to sync years to ecommerce', [
                'vehicle_id' => $vehicle->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Read CSV file
     */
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

    /**
     * Read Excel file
     */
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

    /**
     * Export car makes and models to Excel or CSV
     */
    public function exportMakesAndModels(Request $request)
    {
        $format = strtolower($request->input('format', 'excel')); // excel or csv
        
        if ($format === 'csv') {
            return $this->exportMakesAndModelsCsv();
        }
        
        return $this->exportMakesAndModelsExcel();
    }

    /**
     * Export car makes and models to Excel
     */
    protected function exportMakesAndModelsExcel()
    {
        try {
            // Create new Spreadsheet
            $spreadsheet = new Spreadsheet();
            
            // Get all car makes
            $makes = CarMake::orderBy('name')->get();
            
            // Get all car models with their makes
            $models = CarModel::with('make')->orderBy('name')->get();
            
            // Create "Car Makes" sheet
            $makesSheet = $spreadsheet->getActiveSheet();
            $makesSheet->setTitle('Car Makes');
            
            // Set headers for Makes sheet
            $makesSheet->setCellValue('A1', 'ID');
            $makesSheet->setCellValue('B1', 'vPIC Make ID');
            $makesSheet->setCellValue('C1', 'Name');
            $makesSheet->setCellValue('D1', 'Slug');
            $makesSheet->setCellValue('E1', 'Status');
            $makesSheet->setCellValue('F1', 'Order');
            $makesSheet->setCellValue('G1', 'Created At');
            
            // Style header row
            $makesSheet->getStyle('A1:G1')->getFont()->setBold(true);
            $makesSheet->getStyle('A1:G1')->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE0E0E0');
            
            // Add makes data
            $row = 2;
            foreach ($makes as $make) {
                $makesSheet->setCellValue('A' . $row, $make->id);
                $makesSheet->setCellValue('B' . $row, $make->vpic_make_id ?? '');
                $makesSheet->setCellValue('C' . $row, $make->name);
                $makesSheet->setCellValue('D' . $row, $make->slug);
                $makesSheet->setCellValue('E' . $row, $make->status);
                $makesSheet->setCellValue('F' . $row, $make->order);
                $makesSheet->setCellValue('G' . $row, $make->created_at?->format('Y-m-d H:i:s') ?? '');
                $row++;
            }
            
            // Auto-size columns for Makes sheet
            foreach (range('A', 'G') as $col) {
                $makesSheet->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Create "Car Models" sheet
            $modelsSheet = $spreadsheet->createSheet();
            $modelsSheet->setTitle('Car Models');
            
            // Set headers for Models sheet
            $modelsSheet->setCellValue('A1', 'ID');
            $modelsSheet->setCellValue('B1', 'vPIC Model ID');
            $modelsSheet->setCellValue('C1', 'Make ID');
            $modelsSheet->setCellValue('D1', 'vPIC Make ID');
            $modelsSheet->setCellValue('E1', 'Make Name');
            $modelsSheet->setCellValue('F1', 'Model Name');
            $modelsSheet->setCellValue('G1', 'Slug');
            $modelsSheet->setCellValue('H1', 'Status');
            $modelsSheet->setCellValue('I1', 'Order');
            $modelsSheet->setCellValue('J1', 'Created At');
            
            // Style header row
            $modelsSheet->getStyle('A1:J1')->getFont()->setBold(true);
            $modelsSheet->getStyle('A1:J1')->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE0E0E0');
            
            // Add models data
            $row = 2;
            foreach ($models as $model) {
                $modelsSheet->setCellValue('A' . $row, $model->id);
                $modelsSheet->setCellValue('B' . $row, $model->vpic_model_id ?? '');
                $modelsSheet->setCellValue('C' . $row, $model->make_id);
                $modelsSheet->setCellValue('D' . $row, $model->make?->vpic_make_id ?? '');
                $modelsSheet->setCellValue('E' . $row, $model->make?->name ?? 'N/A');
                $modelsSheet->setCellValue('F' . $row, $model->name);
                $modelsSheet->setCellValue('G' . $row, $model->slug);
                $modelsSheet->setCellValue('H' . $row, $model->status);
                $modelsSheet->setCellValue('I' . $row, $model->order);
                $modelsSheet->setCellValue('J' . $row, $model->created_at?->format('Y-m-d H:i:s') ?? '');
                $row++;
            }
            
            // Auto-size columns for Models sheet
            foreach (range('A', 'J') as $col) {
                $modelsSheet->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Set active sheet back to Makes
            $spreadsheet->setActiveSheetIndex(0);
            
            // Generate filename
            $filename = 'car-makes-and-models-' . date('Y-m-d') . '.xlsx';
            
            // Create writer and return as download
            $writer = new Xlsx($spreadsheet);
            
            return response()->streamDownload(function () use ($writer) {
                $writer->save('php://output');
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
            
        } catch (\Exception $e) {
            Log::error('[vPIC Sync] Export makes and models to Excel failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return redirect()->back()
                ->with('error', 'Export failed: ' . $e->getMessage());
        }
    }

    /**
     * Export car makes and models to CSV
     */
    protected function exportMakesAndModelsCsv()
    {
        try {
            // Get all car makes
            $makes = CarMake::orderBy('name')->get();
            
            // Get all car models with their makes
            $models = CarModel::with('make')->orderBy('name')->get();
            
            $filename = 'car-makes-and-models-' . date('Y-m-d') . '.csv';
            
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ];
            
            $callback = function () use ($makes, $models) {
                $file = fopen('php://output', 'w');
                
                // BOM for UTF-8 (so Excel can read it correctly)
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
                
                // Car Makes Section
                fputcsv($file, ['=== CAR MAKES ===']);
                fputcsv($file, [
                    'ID',
                    'vPIC Make ID',
                    'Name',
                    'Slug',
                    'Status',
                    'Order',
                    'Created At',
                ]);
                
                foreach ($makes as $make) {
                    fputcsv($file, [
                        $make->id,
                        $make->vpic_make_id ?? '',
                        $make->name,
                        $make->slug,
                        $make->status,
                        $make->order,
                        $make->created_at?->format('Y-m-d H:i:s') ?? '',
                    ]);
                }
                
                // Empty row separator
                fputcsv($file, []);
                
                // Car Models Section
                fputcsv($file, ['=== CAR MODELS ===']);
                fputcsv($file, [
                    'ID',
                    'vPIC Model ID',
                    'Make ID',
                    'vPIC Make ID',
                    'Make Name',
                    'Model Name',
                    'Slug',
                    'Status',
                    'Order',
                    'Created At',
                ]);
                
                foreach ($models as $model) {
                    fputcsv($file, [
                        $model->id,
                        $model->vpic_model_id ?? '',
                        $model->make_id,
                        $model->make?->vpic_make_id ?? '',
                        $model->make?->name ?? 'N/A',
                        $model->name,
                        $model->slug,
                        $model->status,
                        $model->order,
                        $model->created_at?->format('Y-m-d H:i:s') ?? '',
                    ]);
                }
                
                fclose($file);
            };
            
            return response()->stream($callback, 200, $headers);
            
        } catch (\Exception $e) {
            Log::error('[vPIC Sync] Export makes and models to CSV failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return redirect()->back()
                ->with('error', 'Export failed: ' . $e->getMessage());
        }
    }
}

