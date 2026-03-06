<?php

namespace Botble\FebestIntegration\Services;

use Botble\VehicleGarage\Models\Vehicle;
use Botble\Ecommerce\Models\CarMake;
use Botble\Ecommerce\Models\CarModel;
use Botble\Ecommerce\Models\CarYear;
use Botble\FebestIntegration\Jobs\SyncMakesJob;
use Botble\FebestIntegration\Jobs\SyncModelsJob;
use Botble\FebestIntegration\Jobs\SyncYearsJob;
use Botble\FebestIntegration\Jobs\NotifySyncCompletionJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class VpicSyncService
{
    protected VpicApiService $vpicApi;

    public function __construct(VpicApiService $vpicApi)
    {
        $this->vpicApi = $vpicApi;
    }

    /**
     * Sync all makes from vPIC API
     * This will sync to ec_car_makes table only
     * Makes are not stored in vehicles table (model cannot be null)
     *
     * @return array
     */
    public function syncMakes(): array
    {
        $startTime = microtime(true);
        $results = [
            'total' => 0,
            'created_ec_makes' => 0,
            'updated' => 0,
            'errors' => [],
            'logs' => [],
        ];

        try {
            Log::info('[vPIC Sync] Starting makes sync');

            $makes = $this->vpicApi->getAllMakes();
            $results['total'] = count($makes);

            // Check if API returned empty result
            if (empty($makes)) {
                $errorMsg = 'No makes found from vPIC API. Please check API connection and logs.';
                $results['errors'][] = $errorMsg;
                Log::error('[vPIC Sync] ' . $errorMsg);
                
                $results['logs'][] = [
                    'step' => 'error',
                    'message' => $errorMsg,
                    'timestamp' => now()->toIso8601String(),
                ];
                
                return $results;
            }

            $results['logs'][] = [
                'step' => 'fetch',
                'message' => 'Fetched makes from vPIC API',
                'count' => $results['total'],
                'sample_makes' => array_slice(array_map(function($m) { return $m['Make_Name'] ?? 'N/A'; }, $makes), 0, 10),
                'last_makes' => array_slice(array_map(function($m) { return $m['Make_Name'] ?? 'N/A'; }, $makes), -10),
                'timestamp' => now()->toIso8601String(),
            ];
            
            Log::info('[vPIC Sync] Fetched makes from API', [
                'total' => $results['total'],
                'first_10' => array_slice(array_map(function($m) { return $m['Make_Name'] ?? 'N/A'; }, $makes), 0, 10),
                'last_10' => array_slice(array_map(function($m) { return $m['Make_Name'] ?? 'N/A'; }, $makes), -10),
            ]);

            $processedCount = 0;
            foreach ($makes as $index => $makeData) {
                $makeName = $makeData['Make_Name'] ?? null;
                $makeId = isset($makeData['Make_ID']) ? (int) $makeData['Make_ID'] : null;
                
                if (!$makeName || trim($makeName) === '') {
                    Log::warning('[vPIC Sync] Skipping make with empty name', [
                        'index' => $index,
                        'data' => $makeData,
                    ]);
                    continue;
                }

                $processedCount++;
                
                // Log progress every 50 makes
                if ($processedCount % 50 === 0) {
                    Log::info('[vPIC Sync] Processing makes progress', [
                        'processed' => $processedCount,
                        'total' => $results['total'],
                        'current_make' => $makeName,
                    ]);
                }

                try {
                    // Sync to ec_car_makes table only
                    // Makes should not be stored in vehicles table (model cannot be null)
                    $slug = Str::slug($makeName);
                    
                    // Check by vpic_make_id first (most accurate), then by slug and name
                    $existingCarMake = null;
                    if ($makeId) {
                        $existingCarMake = CarMake::where('vpic_make_id', $makeId)->first();
                    }
                    
                    if (!$existingCarMake) {
                        $existingCarMake = CarMake::where('slug', $slug)
                            ->orWhere('name', $makeName)
                            ->first();
                    }

                    if (!$existingCarMake) {
                        $carMake = CarMake::create([
                            'name' => trim($makeName),
                            'slug' => $slug,
                            'logo' => null,
                            'order' => 0,
                            'status' => 'published',
                            'vpic_make_id' => $makeId,
                        ]);
                        
                        if ($carMake && $carMake->id) {
                            $results['created_ec_makes']++;
                            Log::debug('[vPIC Sync] Created car make', [
                                'name' => $makeName,
                                'id' => $carMake->id,
                                'vpic_make_id' => $makeId,
                                'slug' => $slug,
                            ]);
                        } else {
                            throw new \Exception('CarMake created but no ID returned');
                        }
                    } else {
                        // Update vpic_make_id if it's missing
                        if ($makeId && !$existingCarMake->vpic_make_id) {
                            $existingCarMake->vpic_make_id = $makeId;
                            $existingCarMake->save();
                            Log::debug('[vPIC Sync] Updated vpic_make_id for existing make', [
                                'name' => $makeName,
                                'id' => $existingCarMake->id,
                                'vpic_make_id' => $makeId,
                            ]);
                        }
                        $results['updated']++;
                        Log::debug('[vPIC Sync] CarMake already exists', [
                            'name' => $makeName,
                            'id' => $existingCarMake->id,
                            'vpic_make_id' => $existingCarMake->vpic_make_id,
                        ]);
                    }
                } catch (\Exception $e) {
                    $errorMsg = "Failed to sync make: {$makeName} - " . $e->getMessage();
                    $results['errors'][] = $errorMsg;
                    Log::error('[vPIC Sync] ' . $errorMsg, [
                        'make_data' => $makeData,
                        'trace' => $e->getTraceAsString(),
                    ]);
                    // Continue processing other makes even if one fails
                }
            }
            
            Log::info('[vPIC Sync] Makes sync processing completed', [
                'total_from_api' => $results['total'],
                'processed' => $processedCount,
                'created' => $results['created_ec_makes'],
                'updated' => $results['updated'],
                'errors' => count($results['errors']),
            ]);

            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $results['duration_ms'] = $duration;
            $results['logs'][] = [
                'step' => 'complete',
                'message' => 'Makes sync completed',
                'duration_ms' => $duration,
                'timestamp' => now()->toIso8601String(),
            ];

            Log::info('[vPIC Sync] Makes sync completed', $results);

            return $results;
        } catch (\Exception $e) {
            $errorMsg = 'Makes sync failed: ' . $e->getMessage();
            $results['errors'][] = $errorMsg;
            Log::error('[vPIC Sync] ' . $errorMsg, [
                'trace' => $e->getTraceAsString(),
            ]);

            return $results;
        }
    }

    /**
     * Sync models for a specific make or all makes
     * This will sync to both vehicles table and ec_car_models table (hybrid approach)
     *
     * @param string|null $makeName Optional: sync only for this make
     * @return array
     */
    public function syncModels(?string $makeName = null): array
    {
        $startTime = microtime(true);
        $results = [
            'total' => 0,
            'created_vehicles' => 0,
            'created_ec_models' => 0,
            'updated' => 0,
            'errors' => [],
            'logs' => [],
        ];

        try {
            Log::info('[vPIC Sync] Starting models sync (hybrid)', ['make' => $makeName]);

            // Get makes to process
            $makesToProcess = [];
            
            if ($makeName) {
                $makesToProcess = [$makeName];
            } else {
                // Get all makes from ec_car_makes table (makes are stored here, not in vehicles table)
                $makesToProcess = CarMake::orderBy('name')
                    ->pluck('name')
                    ->toArray();
            }

            $results['logs'][] = [
                'step' => 'init',
                'message' => 'Starting models sync',
                'makes_count' => count($makesToProcess),
                'timestamp' => now()->toIso8601String(),
            ];

            foreach ($makesToProcess as $make) {
                // Get CarMake from database
                $makeSlug = Str::slug($make);
                $carMake = CarMake::where('slug', $makeSlug)
                    ->orWhere('name', $make)
                    ->first();
                
                if (!$carMake) {
                    Log::warning('[vPIC Sync] Make not found in database, skipping: ' . $make);
                    continue;
                }

                // Use GetModelsForMakeId if vpic_make_id is available (more accurate)
                // Otherwise fallback to GetModelsForMake (using name)
                if ($carMake->vpic_make_id) {
                    $models = $this->vpicApi->getModelsForMakeId($carMake->vpic_make_id);
                    Log::debug('[vPIC Sync] Using GetModelsForMakeId for make', [
                        'make' => $make,
                        'vpic_make_id' => $carMake->vpic_make_id,
                        'models_count' => count($models),
                    ]);
                } else {
                    // Fallback to name-based API call
                    $models = $this->vpicApi->getModelsForMake($make);
                    Log::debug('[vPIC Sync] Using GetModelsForMake (fallback) for make', [
                        'make' => $make,
                        'models_count' => count($models),
                    ]);
                }
                
                $results['total'] += count($models);

                foreach ($models as $modelData) {
                    $modelName = $modelData['Model_Name'] ?? null;
                    $modelId = isset($modelData['Model_ID']) ? (int) $modelData['Model_ID'] : null;
                    
                    if (!$modelName) {
                        continue;
                    }

                    try {
                        // Sync to vehicles table - replace/update existing data
                        // Use updateOrCreate to ensure no duplicates and always update
                        $vehicle = Vehicle::updateOrCreate(
                            [
                                'make' => $make,
                                'model' => $modelName,
                            ],
                            [
                                'make' => $make,
                                'model' => $modelName,
                                'generation' => null,
                                'engine' => null,
                                // Preserve year_from and year_to if they already exist
                                // Only set to null if vehicle is newly created
                            ]
                        );

                        if ($vehicle->wasRecentlyCreated) {
                            $results['created_vehicles']++;
                        } else {
                            $results['updated']++;
                        }

                        // Sync to ec_car_models table - replace/update existing data
                        // Use updateOrCreate to ensure no duplicates and always update
                        $modelSlug = Str::slug($modelName);
                        
                        // Check by vpic_model_id first (most accurate), then by make_id + slug
                        $existingCarModel = null;
                        if ($modelId) {
                            $existingCarModel = CarModel::where('vpic_model_id', $modelId)
                                ->where('make_id', $carMake->id)
                                ->first();
                        }
                        
                        if (!$existingCarModel) {
                            $existingCarModel = CarModel::where('make_id', $carMake->id)
                                ->where('slug', $modelSlug)
                                ->first();
                        }
                        
                        if (!$existingCarModel) {
                            $carModel = CarModel::create([
                                'make_id' => $carMake->id,
                                'name' => $modelName,
                                'slug' => $modelSlug,
                                'order' => 0,
                                'status' => 'published',
                                'vpic_model_id' => $modelId,
                            ]);
                            
                            $results['created_ec_models']++;
                        } else {
                            $carModel = $existingCarModel;
                            // Update vpic_model_id if it's missing
                            if ($modelId && !$carModel->vpic_model_id) {
                                $carModel->vpic_model_id = $modelId;
                                $carModel->save();
                            }
                            // Update name to ensure it's always current from API
                            if ($carModel->name !== $modelName) {
                                $carModel->name = $modelName;
                                $carModel->save();
                            }
                            $results['updated']++;
                        }
                    } catch (\Exception $e) {
                        $errorMsg = "Failed to sync model: {$make} {$modelName} - " . $e->getMessage();
                        $results['errors'][] = $errorMsg;
                        Log::error('[vPIC Sync] ' . $errorMsg);
                    }
                }

                // Add delay to avoid rate limiting
                usleep(300000); // 300ms delay between makes
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $results['duration_ms'] = $duration;
            $results['logs'][] = [
                'step' => 'complete',
                'message' => 'Models sync completed',
                'duration_ms' => $duration,
                'timestamp' => now()->toIso8601String(),
            ];

            Log::info('[vPIC Sync] Models sync completed', $results);

            return $results;
        } catch (\Exception $e) {
            $errorMsg = 'Models sync failed: ' . $e->getMessage();
            $results['errors'][] = $errorMsg;
            Log::error('[vPIC Sync] ' . $errorMsg, [
                'trace' => $e->getTraceAsString(),
            ]);

            return $results;
        }
    }

    /**
     * Sync years for vehicles
     * This will update year_from and year_to for existing vehicles
     * Also sync to ec_car_years table (hybrid approach)
     *
     * @param string|null $makeName Optional: sync only for this make
     * @param string|null $modelName Optional: sync only for this model
     * @return array
     */
    public function syncYears(?string $makeName = null, ?string $modelName = null): array
    {
        $startTime = microtime(true);
        $results = [
            'total' => 0,
            'updated_vehicles' => 0,
            'created_ec_years' => 0,
            'errors' => [],
            'logs' => [],
        ];

        try {
            Log::info('[vPIC Sync] Starting years sync (hybrid)', [
                'make' => $makeName,
                'model' => $modelName,
            ]);

            // Get all CarModels from database (primary source)
            // This is better because we can use Make ID and Model ID directly
            $carModelsQuery = CarModel::with('make')
                ->whereHas('make'); // Only models that have a make
            
            if ($makeName) {
                $carModelsQuery->whereHas('make', function ($q) use ($makeName) {
                    $q->where('name', $makeName);
                });
            }
            
            if ($modelName) {
                $carModelsQuery->where('name', 'LIKE', '%' . $modelName . '%');
            }
            
            $allCarModels = $carModelsQuery->get();
            
            // Separate into two groups:
            // 1. Models with vpic_make_id and vpic_model_id (use direct ID method - more accurate)
            // 2. Models without IDs (use name-based method - fallback)
            $carModelsWithIds = $allCarModels->filter(function ($carModel) {
                return $carModel->make && 
                       $carModel->make->vpic_make_id && 
                       $carModel->vpic_model_id;
            });
            
            $carModelsWithoutIds = $allCarModels->filter(function ($carModel) {
                return !$carModel->make || 
                       !$carModel->make->vpic_make_id || 
                       !$carModel->vpic_model_id;
            });
            
            $results['total'] = $carModelsWithIds->count() + $carModelsWithoutIds->count();
            
            Log::info('[vPIC Sync] Found CarModels for years sync', [
                'total' => $results['total'],
                'with_ids' => $carModelsWithIds->count(),
                'without_ids' => $carModelsWithoutIds->count(),
            ]);

            $results['logs'][] = [
                'step' => 'init',
                'message' => 'Starting years sync',
                'vehicles_count' => $results['total'],
                'timestamp' => now()->toIso8601String(),
            ];

            // Process CarModels with Make ID and Model ID (more accurate method - priority)
            foreach ($carModelsWithIds as $carModel) {
                if (!$carModel->make || !$carModel->make->vpic_make_id || !$carModel->vpic_model_id) {
                    continue;
                }
                
                try {
                    // Use GetYearsForMakeIdModelId directly (most accurate)
                    $years = $this->vpicApi->getYearsForMakeIdModelId(
                        $carModel->make->vpic_make_id,
                        $carModel->vpic_model_id
                    );
                    
                    if (empty($years)) {
                        Log::debug('[vPIC Sync] No years found for model', [
                            'make' => $carModel->make->name,
                            'model' => $carModel->name,
                            'vpic_make_id' => $carModel->make->vpic_make_id,
                            'vpic_model_id' => $carModel->vpic_model_id,
                        ]);
                        continue;
                    }

                    // Extract year values
                    $yearValues = collect($years)
                        ->pluck('Model_Year')
                        ->filter()
                        ->map(function ($year) {
                            if (is_numeric($year)) {
                                return (int) $year;
                            }
                            return null;
                        })
                        ->filter()
                        ->unique()
                        ->sort()
                        ->values()
                        ->toArray();

                    if (empty($yearValues)) {
                        continue;
                    }

                    // Update vehicle with year range if exists
                    $vehicle = Vehicle::where('make', $carModel->make->name)
                        ->where('model', $carModel->name)
                        ->first();
                    
                    if ($vehicle) {
                        $vehicle->year_from = min($yearValues);
                        $vehicle->year_to = max($yearValues);
                        $vehicle->save();
                        $results['updated_vehicles']++;
                    }

                    // Sync to ec_car_years table
                    foreach ($yearValues as $year) {
                        $existingYear = CarYear::where('model_id', $carModel->id)
                            ->where('year', $year)
                            ->first();
                        
                        if (!$existingYear) {
                            CarYear::create([
                                'model_id' => $carModel->id,
                                'year' => $year,
                            ]);
                            $results['created_ec_years']++;
                        }
                    }

                    // Add delay to avoid rate limiting
                    usleep(200000); // 200ms delay
                } catch (\Exception $e) {
                    $errorMsg = "Failed to sync years for {$carModel->make->name} {$carModel->name} - " . $e->getMessage();
                    $results['errors'][] = $errorMsg;
                    Log::error('[vPIC Sync] ' . $errorMsg, [
                        'vpic_make_id' => $carModel->make->vpic_make_id,
                        'vpic_model_id' => $carModel->vpic_model_id,
                    ]);
                }
            }
            
            // Process CarModels without IDs (fallback method - using name-based lookup)
            foreach ($carModelsWithoutIds as $carModel) {
                if (!$carModel->make) {
                    continue;
                }
                
                try {
                    // Get years from vPIC API using name (fallback method)
                    $years = $this->vpicApi->getYearsForMakeModel($carModel->make->name, $carModel->name);
                    
                    if (empty($years)) {
                        Log::debug('[vPIC Sync] No years found for model (name-based)', [
                            'make' => $carModel->make->name,
                            'model' => $carModel->name,
                        ]);
                        continue;
                    }

                    // Extract year values
                    $yearValues = collect($years)
                        ->pluck('Model_Year')
                        ->filter()
                        ->map(function ($year) {
                            if (is_numeric($year)) {
                                return (int) $year;
                            }
                            return null;
                        })
                        ->filter()
                        ->unique()
                        ->sort()
                        ->values()
                        ->toArray();

                    if (empty($yearValues)) {
                        continue;
                    }

                    // Update vehicle with year range if exists
                    $vehicle = Vehicle::where('make', $carModel->make->name)
                        ->where('model', $carModel->name)
                        ->first();
                    
                    if ($vehicle) {
                        $vehicle->year_from = min($yearValues);
                        $vehicle->year_to = max($yearValues);
                        $vehicle->save();
                        $results['updated_vehicles']++;
                    }

                    // Sync to ec_car_years table
                    foreach ($yearValues as $year) {
                        $existingYear = CarYear::where('model_id', $carModel->id)
                            ->where('year', $year)
                            ->first();
                        
                        if (!$existingYear) {
                            CarYear::create([
                                'model_id' => $carModel->id,
                                'year' => $year,
                            ]);
                            $results['created_ec_years']++;
                        }
                    }

                    // Add delay to avoid rate limiting
                    usleep(200000); // 200ms delay
                } catch (\Exception $e) {
                    $errorMsg = "Failed to sync years for {$carModel->make->name} {$carModel->name} - " . $e->getMessage();
                    $results['errors'][] = $errorMsg;
                    Log::error('[vPIC Sync] ' . $errorMsg);
                }
            }

            // After syncing years, generate/update vehicles from ecommerce data
            // This ensures vehicles table is always in sync with ec_car_makes + ec_car_models + ec_car_years
            try {
                Log::info('[vPIC Sync] Generating vehicles from ecommerce data after years sync');
                $vehicleResults = $this->generateVehiclesFromEcommerce($makeName);
                $results['vehicles_generated'] = $vehicleResults;
            } catch (\Exception $e) {
                $errorMsg = 'Vehicle generation after years sync failed: ' . $e->getMessage();
                $results['errors'][] = $errorMsg;
                Log::error('[vPIC Sync] ' . $errorMsg);
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $results['duration_ms'] = $duration;
            $results['logs'][] = [
                'step' => 'complete',
                'message' => 'Years sync completed',
                'duration_ms' => $duration,
                'timestamp' => now()->toIso8601String(),
            ];

            Log::info('[vPIC Sync] Years sync completed', $results);

            return $results;
        } catch (\Exception $e) {
            $errorMsg = 'Years sync failed: ' . $e->getMessage();
            $results['errors'][] = $errorMsg;
            Log::error('[vPIC Sync] ' . $errorMsg, [
                'trace' => $e->getTraceAsString(),
            ]);

            return $results;
        }
    }

    /**
     * Full sync: makes, models, and years
     *
     * @param bool $syncYears Whether to sync years (can be slow)
     * @return array
     */
    public function fullSync(bool $syncYears = true): array
    {
        $results = [
            'makes' => [],
            'models' => [],
            'years' => [],
            'errors' => [],
        ];

        try {
            // Step 1: Sync makes
            $results['makes'] = $this->syncMakes();
        } catch (\Exception $e) {
            $results['errors'][] = 'Makes sync failed: ' . $e->getMessage();
            Log::error('[vPIC Sync] Makes sync failed in full sync', [
                'error' => $e->getMessage(),
            ]);
        }

        try {
            // Step 2: Sync models
            $results['models'] = $this->syncModels();
        } catch (\Exception $e) {
            $results['errors'][] = 'Models sync failed: ' . $e->getMessage();
            Log::error('[vPIC Sync] Models sync failed in full sync', [
                'error' => $e->getMessage(),
            ]);
        }

        if ($syncYears) {
            try {
                // Step 3: Sync years (this can be slow)
                $results['years'] = $this->syncYears();
            } catch (\Exception $e) {
                $results['errors'][] = 'Years sync failed: ' . $e->getMessage();
                Log::error('[vPIC Sync] Years sync failed in full sync', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Step 4: Generate/Update vehicles from ecommerce data
        // This ensures vehicles table is always in sync with ec_car_makes + ec_car_models + ec_car_years
        // Vehicle = Make + Model + Years
        try {
            Log::info('[vPIC Sync] Generating vehicles from ecommerce data after full sync');
            $results['vehicles'] = $this->generateVehiclesFromEcommerce();
        } catch (\Exception $e) {
            $results['errors'][] = 'Vehicle generation failed: ' . $e->getMessage();
            Log::error('[vPIC Sync] Vehicle generation failed in full sync', [
                'error' => $e->getMessage(),
            ]);
        }

        return $results;
    }

    /**
     * Sync data for a specific make only (useful for incremental sync)
     *
     * @param string $makeName
     * @return array
     */
    public function syncForMake(string $makeName): array
    {
        $results = [
            'make' => $makeName,
            'models' => [],
            'years' => [],
            'errors' => [],
        ];

        try {
            // Sync models for this make
            $results['models'] = $this->syncModels($makeName);
        } catch (\Exception $e) {
            $results['errors'][] = 'Models sync failed: ' . $e->getMessage();
        }

        try {
            // Sync years for this make
            $results['years'] = $this->syncYears($makeName);
        } catch (\Exception $e) {
            $results['errors'][] = 'Years sync failed: ' . $e->getMessage();
        }

        // Generate/Update vehicles from ecommerce data for this make
        try {
            $results['vehicles'] = $this->generateVehiclesFromEcommerce($makeName);
        } catch (\Exception $e) {
            $results['errors'][] = 'Vehicle generation failed: ' . $e->getMessage();
        }

        return $results;
    }

    /**
     * Generate/Update vehicles from ecommerce data (ec_car_makes + ec_car_models + ec_car_years)
     * This ensures vehicles table is always in sync with ecommerce tables
     * Vehicle = Make + Model + Years (year_from and year_to calculated from ec_car_years)
     *
     * @param string|null $makeName Optional: generate only for this make
     * @return array
     */
    public function generateVehiclesFromEcommerce(?string $makeName = null): array
    {
        $startTime = microtime(true);
        $results = [
            'total_models' => 0,
            'vehicles_created' => 0,
            'vehicles_updated' => 0,
            'vehicles_with_years' => 0,
            'errors' => [],
            'logs' => [],
        ];

        try {
            Log::info('[vPIC Sync] Starting vehicle generation from ecommerce data', [
                'make' => $makeName,
            ]);

            // Get all CarModels with their makes
            $carModelsQuery = CarModel::with(['make', 'years']);
            
            if ($makeName) {
                $carModelsQuery->whereHas('make', function ($q) use ($makeName) {
                    $q->where('name', $makeName);
                });
            }
            
            $carModels = $carModelsQuery->get();
            $results['total_models'] = $carModels->count();

            $results['logs'][] = [
                'step' => 'init',
                'message' => 'Starting vehicle generation',
                'models_count' => $results['total_models'],
                'timestamp' => now()->toIso8601String(),
            ];

            foreach ($carModels as $carModel) {
                if (!$carModel->make) {
                    continue;
                }

                try {
                    // Get all years for this model
                    $years = $carModel->years()->pluck('year')->filter()->sort()->values()->toArray();
                    
                    // Calculate year_from and year_to from years
                    $yearFrom = !empty($years) ? min($years) : null;
                    $yearTo = !empty($years) ? max($years) : null;

                    // Create or update vehicle
                    // Use updateOrCreate to preserve existing fields (generation, engine, body_type, fuel_type, notes)
                    $vehicle = Vehicle::updateOrCreate(
                        [
                            'make' => $carModel->make->name,
                            'model' => $carModel->name,
                        ],
                        [
                            'make' => $carModel->make->name,
                            'model' => $carModel->name,
                            'year_from' => $yearFrom,
                            'year_to' => $yearTo,
                            // Don't overwrite generation, engine, body_type, fuel_type, notes if they exist
                            // Only set to null if vehicle is newly created
                        ]
                    );
                    
                    // Always update year_from and year_to (even for existing vehicles)
                    // This ensures years are always in sync with ec_car_years
                    if ($vehicle->year_from !== $yearFrom || $vehicle->year_to !== $yearTo) {
                        $vehicle->year_from = $yearFrom;
                        $vehicle->year_to = $yearTo;
                        $vehicle->save();
                    }

                    if ($vehicle->wasRecentlyCreated) {
                        $results['vehicles_created']++;
                    } else {
                        // Update years if they changed
                        if ($vehicle->year_from !== $yearFrom || $vehicle->year_to !== $yearTo) {
                            $vehicle->year_from = $yearFrom;
                            $vehicle->year_to = $yearTo;
                            $vehicle->save();
                            $results['vehicles_updated']++;
                        }
                    }

                    if ($yearFrom && $yearTo) {
                        $results['vehicles_with_years']++;
                    }
                } catch (\Exception $e) {
                    $errorMsg = "Failed to generate vehicle for {$carModel->make->name} {$carModel->name} - " . $e->getMessage();
                    $results['errors'][] = $errorMsg;
                    Log::error('[vPIC Sync] ' . $errorMsg);
                }
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $results['duration_ms'] = $duration;
            $results['logs'][] = [
                'step' => 'complete',
                'message' => 'Vehicle generation completed',
                'duration_ms' => $duration,
                'timestamp' => now()->toIso8601String(),
            ];

            Log::info('[vPIC Sync] Vehicle generation completed', $results);

            return $results;
        } catch (\Exception $e) {
            $errorMsg = 'Vehicle generation failed: ' . $e->getMessage();
            $results['errors'][] = $errorMsg;
            Log::error('[vPIC Sync] ' . $errorMsg, [
                'trace' => $e->getTraceAsString(),
            ]);

            return $results;
        }
    }

    /**
     * Sync makes using queue with chunking
     *
     * @param int $chunkSize Number of makes per chunk
     * @param int|null $userId User ID for notification
     * @return array
     */
    public function syncMakesQueue(int $chunkSize = 50, ?int $userId = null): array
    {
        try {
            Log::info('[vPIC Sync] Starting makes sync with queue', [
                'chunk_size' => $chunkSize,
                'user_id' => $userId,
            ]);

            $makes = $this->vpicApi->getAllMakes();
            
            // Log detailed info about API response
            Log::info('[vPIC Sync] API response received', [
                'makes_count' => count($makes),
                'is_empty' => empty($makes),
                'first_make' => !empty($makes) ? ($makes[0] ?? null) : null,
                'sample_makes' => array_slice($makes, 0, 3),
            ]);
            
            if (empty($makes)) {
                $errorMsg = 'No makes found from vPIC API. Please check API connection and logs. The API might be temporarily unavailable or there might be a network issue.';
                Log::error('[vPIC Sync] ' . $errorMsg, [
                    'api_url' => 'https://vpic.nhtsa.dot.gov/api/vehicles/GetAllMakes?format=json',
                    'makes_count' => count($makes),
                    'makes_type' => gettype($makes),
                ]);
                
                // Return error but don't throw exception so user can see the error
                return [
                    'total' => 0,
                    'chunks_dispatched' => 0,
                    'errors' => [$errorMsg],
                    'debug_info' => [
                        'api_url' => 'https://vpic.nhtsa.dot.gov/api/vehicles/GetAllMakes?format=json',
                        'suggestion' => 'Please check your internet connection and try again. You can also test the API directly in your browser.',
                    ],
                ];
            }

            $totalMakes = count($makes);
            $chunks = array_chunk($makes, $chunkSize);
            $totalChunks = count($chunks);

            Log::info('[vPIC Sync] Dispatching makes sync jobs', [
                'total_makes' => $totalMakes,
                'chunk_size' => $chunkSize,
                'total_chunks' => $totalChunks,
                'first_chunk_sample' => !empty($chunks[0]) ? array_slice(array_map(function($m) { return $m['Make_Name'] ?? 'N/A'; }, $chunks[0]), 0, 5) : [],
                'last_chunk_sample' => !empty($chunks[count($chunks)-1]) ? array_slice(array_map(function($m) { return $m['Make_Name'] ?? 'N/A'; }, $chunks[count($chunks)-1]), 0, 5) : [],
            ]);

            // Dispatch jobs for each chunk
            $dispatchedCount = 0;
            foreach ($chunks as $index => $chunk) {
                $chunkNumber = $index + 1;
                
                // Log chunk info
                if ($chunkNumber === 1 || $chunkNumber === $totalChunks || $chunkNumber % 10 === 0) {
                    Log::info("[vPIC Sync] Dispatching chunk {$chunkNumber}/{$totalChunks}", [
                        'chunk_size' => count($chunk),
                        'first_make' => !empty($chunk) ? ($chunk[0]['Make_Name'] ?? 'N/A') : 'N/A',
                        'last_make' => !empty($chunk) ? (end($chunk)['Make_Name'] ?? 'N/A') : 'N/A',
                    ]);
                }
                
                $job = new SyncMakesJob($chunk, $chunkNumber, $totalChunks, $userId);
                
                // If using sync queue, job will execute immediately
                // If using database/redis queue, job will be queued
                dispatch($job);
                $dispatchedCount++;
                
                // Log every chunk dispatch for debugging
                Log::debug("[vPIC Sync] Dispatched chunk {$chunkNumber}/{$totalChunks}", [
                    'chunk_size' => count($chunk),
                    'queue_connection' => config('queue.default'),
                    'dispatched_count' => $dispatchedCount,
                ]);
            }
            
            Log::info('[vPIC Sync] All chunks dispatched', [
                'total_chunks' => $totalChunks,
                'dispatched_count' => $dispatchedCount,
                'total_makes' => $totalMakes,
            ]);

            // Dispatch notification job (will run after all chunks complete)
            // Note: In a real scenario, you might want to use job batching or events
            // For now, we'll just log that jobs are dispatched

            return [
                'total' => $totalMakes,
                'chunks_dispatched' => $totalChunks,
                'chunk_size' => $chunkSize,
                'message' => "Dispatched {$totalChunks} job(s) to sync {$totalMakes} makes",
            ];
        } catch (\Exception $e) {
            $errorMsg = 'Failed to dispatch makes sync jobs: ' . $e->getMessage();
            Log::error('[vPIC Sync] ' . $errorMsg, [
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'total' => 0,
                'chunks_dispatched' => 0,
                'errors' => [$errorMsg],
            ];
        }
    }

    /**
     * Sync models using queue with chunking
     *
     * @param string|null $makeName Optional: sync only for this make
     * @param int $chunkSize Number of models per chunk
     * @param int|null $userId User ID for notification
     * @return array
     */
    public function syncModelsQueue(?string $makeName = null, int $chunkSize = 50, ?int $userId = null): array
    {
        try {
            Log::info('[vPIC Sync] Starting models sync with queue', [
                'make' => $makeName,
                'chunk_size' => $chunkSize,
                'user_id' => $userId,
            ]);

            // Get makes to process - use CarMake table (where makes are actually stored)
            $makesToProcess = [];
            
            if ($makeName) {
                $makesToProcess = [$makeName];
            } else {
                // Get makes from ec_car_makes table (not vehicles table)
                $makesToProcess = CarMake::orderBy('name')
                    ->pluck('name')
                    ->toArray();
            }

            // Check if we have makes to process
            if (empty($makesToProcess)) {
                $errorMsg = 'No makes found to sync models. Please sync makes first before syncing models.';
                Log::warning('[vPIC Sync] ' . $errorMsg);
                
                return [
                    'total' => 0,
                    'chunks_dispatched' => 0,
                    'errors' => [$errorMsg],
                    'suggestion' => 'Please run "Sync Makes" first to download car brands, then try syncing models again.',
                ];
            }

            $totalModels = 0;
            $totalChunks = 0;

            foreach ($makesToProcess as $make) {
                $models = $this->vpicApi->getModelsForMake($make);
                $totalModels += count($models);

                if (empty($models)) {
                    continue;
                }

                $chunks = array_chunk($models, $chunkSize);
                $chunkCount = count($chunks);

                foreach ($chunks as $index => $chunk) {
                    $job = new SyncModelsJob($make, $chunk, $index + 1, $chunkCount, $userId);
                    dispatch($job);
                    $totalChunks++;
                }

                // Add delay between makes to avoid rate limiting
                usleep(300000); // 300ms delay
            }

            return [
                'total' => $totalModels,
                'chunks_dispatched' => $totalChunks,
                'chunk_size' => $chunkSize,
                'makes_processed' => count($makesToProcess),
                'message' => "Dispatched {$totalChunks} job(s) to sync {$totalModels} models",
            ];
        } catch (\Exception $e) {
            $errorMsg = 'Failed to dispatch models sync jobs: ' . $e->getMessage();
            Log::error('[vPIC Sync] ' . $errorMsg, [
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'total' => 0,
                'chunks_dispatched' => 0,
                'errors' => [$errorMsg],
            ];
        }
    }

    /**
     * Sync years using queue with chunking
     *
     * @param string|null $makeName Optional: sync only for this make
     * @param string|null $modelName Optional: sync only for this model
     * @param int $chunkSize Number of vehicles per chunk
     * @param int|null $userId User ID for notification
     * @param bool $forceFullSync If true, sync all models even if they already have years
     * @return array
     */
    public function syncYearsQueue(?string $makeName = null, ?string $modelName = null, int $chunkSize = 20, ?int $userId = null, bool $forceFullSync = false): array
    {
        try {
            Log::info('[vPIC Sync] Starting years sync with queue', [
                'make' => $makeName,
                'model' => $modelName,
                'chunk_size' => $chunkSize,
                'user_id' => $userId,
                'force_full_sync' => $forceFullSync,
            ]);

            // Get CarModels to process (directly from ec_car_models, not vehicles table)
            // This ensures we sync years for all models, not just those with vehicle entries
            $modelsQuery = CarModel::with('make')
                ->whereHas('make'); // Only models that have a make

            // Only filter by whereDoesntHave('years') if not doing full sync
            if (!$forceFullSync) {
                $modelsQuery->whereDoesntHave('years'); // Only models without years synced yet
            }

            if ($makeName) {
                $modelsQuery->whereHas('make', function ($q) use ($makeName) {
                    $q->where('name', $makeName);
                });
            }

            if ($modelName) {
                $modelsQuery->where('name', 'LIKE', '%' . $modelName . '%');
            }

            $carModels = $modelsQuery->get();
            $totalModels = $carModels->count();

            if ($totalModels === 0) {
                return [
                    'total' => 0,
                    'chunks_dispatched' => 0,
                    'message' => $forceFullSync 
                        ? 'No car models found to sync. Please sync makes and models first.'
                        : 'No car models found that need year sync. Either all models already have years, or no models exist yet.',
                ];
            }

            // Convert to array for chunking - use CarModel data directly with vpic IDs
            $modelsArray = $carModels->map(function ($carModel) {
                return [
                    'id' => $carModel->id,
                    'make' => $carModel->make ? $carModel->make->name : null,
                    'model' => $carModel->name,
                    'make_id' => $carModel->make_id,
                    'vpic_make_id' => $carModel->make ? $carModel->make->vpic_make_id : null,
                    'vpic_model_id' => $carModel->vpic_model_id,
                ];
            })->filter(function ($item) {
                return $item['make'] !== null; // Filter out models without make
            })->values()->toArray();

            $chunks = array_chunk($modelsArray, $chunkSize);
            $totalChunks = count($chunks);

            Log::info('[vPIC Sync] Dispatching years sync jobs', [
                'total_models' => count($modelsArray),
                'chunk_size' => $chunkSize,
                'total_chunks' => $totalChunks,
            ]);

            foreach ($chunks as $index => $chunk) {
                $job = new SyncYearsJob($chunk, $index + 1, $totalChunks, $userId);
                dispatch($job);
            }

            return [
                'total' => count($modelsArray),
                'chunks_dispatched' => $totalChunks,
                'chunk_size' => $chunkSize,
                'message' => "Dispatched {$totalChunks} job(s) to sync years for " . count($modelsArray) . " car models",
            ];
        } catch (\Exception $e) {
            $errorMsg = 'Failed to dispatch years sync jobs: ' . $e->getMessage();
            Log::error('[vPIC Sync] ' . $errorMsg, [
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'total' => 0,
                'chunks_dispatched' => 0,
                'errors' => [$errorMsg],
            ];
        }
    }

    /**
     * Full sync using queue with chunking
     *
     * @param bool $syncYears Whether to sync years (can be slow)
     * @param int $chunkSize Chunk size for processing
     * @param int|null $userId User ID for notification
     * @return array
     */
    public function fullSyncQueue(bool $syncYears = true, int $chunkSize = 50, ?int $userId = null): array
    {
        $results = [
            'makes' => [],
            'models' => [],
            'years' => [],
            'errors' => [],
        ];

        try {
            // Step 1: Sync makes
            $results['makes'] = $this->syncMakesQueue($chunkSize, $userId);
        } catch (\Exception $e) {
            $results['errors'][] = 'Makes sync failed: ' . $e->getMessage();
            Log::error('[vPIC Sync] Makes sync failed in full sync queue', [
                'error' => $e->getMessage(),
            ]);
        }

        try {
            // Step 2: Sync models
            $results['models'] = $this->syncModelsQueue(null, $chunkSize, $userId);
        } catch (\Exception $e) {
            $results['errors'][] = 'Models sync failed: ' . $e->getMessage();
            Log::error('[vPIC Sync] Models sync failed in full sync queue', [
                'error' => $e->getMessage(),
            ]);
        }

        if ($syncYears) {
            try {
                // Step 3: Sync years (this can be slow)
                // Use forceFullSync=true to sync all models, not just those without years
                $results['years'] = $this->syncYearsQueue(null, null, 20, $userId, true);
            } catch (\Exception $e) {
                $results['errors'][] = 'Years sync failed: ' . $e->getMessage();
                Log::error('[vPIC Sync] Years sync failed in full sync queue', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Step 4: Generate/Update vehicles from ecommerce data
        // This ensures vehicles table is always in sync with ec_car_makes + ec_car_models + ec_car_years
        // Note: This runs synchronously after queue jobs complete
        // For queue mode, vehicles will be generated when sync completes
        try {
            Log::info('[vPIC Sync] Generating vehicles from ecommerce data after full sync queue');
            $results['vehicles'] = $this->generateVehiclesFromEcommerce();
        } catch (\Exception $e) {
            $results['errors'][] = 'Vehicle generation failed: ' . $e->getMessage();
            Log::error('[vPIC Sync] Vehicle generation failed in full sync queue', [
                'error' => $e->getMessage(),
            ]);
        }

        return $results;
    }

    /**
     * Generate ec_car_years from vehicles table
     * This method generates years from vehicles that already have year_from and year_to
     * Useful when ec_car_years is empty but vehicles table has year data
     *
     * @param string|null $makeName Optional: generate only for this make
     * @return array
     */
    public function generateYearsFromVehicles(?string $makeName = null): array
    {
        $startTime = microtime(true);
        $results = [
            'total_vehicles' => 0,
            'processed_vehicles' => 0,
            'created_ec_years' => 0,
            'skipped_vehicles' => 0,
            'errors' => [],
            'logs' => [],
        ];

        try {
            Log::info('[vPIC Sync] Starting generate years from vehicles', [
                'make' => $makeName,
            ]);

            // Get vehicles that have year_from and year_to
            $vehiclesQuery = Vehicle::whereNotNull('year_from')
                ->whereNotNull('year_to')
                ->where('year_from', '>', 0)
                ->where('year_to', '>', 0);

            if ($makeName) {
                $vehiclesQuery->where('make', $makeName);
            }

            $vehicles = $vehiclesQuery->get();
            $results['total_vehicles'] = $vehicles->count();

            $results['logs'][] = [
                'step' => 'init',
                'message' => 'Starting generate years from vehicles',
                'vehicles_count' => $results['total_vehicles'],
                'timestamp' => now()->toIso8601String(),
            ];

            Log::info('[vPIC Sync] Found vehicles with years', [
                'total' => $results['total_vehicles'],
            ]);

            foreach ($vehicles as $vehicle) {
                try {
                    // Find CarMake
                    $makeSlug = Str::slug($vehicle->make);
                    $carMake = CarMake::where('slug', $makeSlug)
                        ->orWhere('name', $vehicle->make)
                        ->first();

                    if (!$carMake) {
                        $results['skipped_vehicles']++;
                        Log::debug('[vPIC Sync] CarMake not found for vehicle', [
                            'make' => $vehicle->make,
                            'model' => $vehicle->model,
                        ]);
                        continue;
                    }

                    // Find CarModel
                    $modelSlug = Str::slug($vehicle->model);
                    $carModel = CarModel::where('make_id', $carMake->id)
                        ->where(function ($q) use ($modelSlug, $vehicle) {
                            $q->where('slug', $modelSlug)
                                ->orWhere('name', $vehicle->model);
                        })
                        ->first();

                    if (!$carModel) {
                        $results['skipped_vehicles']++;
                        Log::debug('[vPIC Sync] CarModel not found for vehicle', [
                            'make' => $vehicle->make,
                            'model' => $vehicle->model,
                        ]);
                        continue;
                    }

                    // Generate years from year_from to year_to
                    $yearFrom = (int) $vehicle->year_from;
                    $yearTo = (int) $vehicle->year_to;

                    // Validate year range
                    if ($yearFrom > $yearTo) {
                        // Swap if reversed
                        $temp = $yearFrom;
                        $yearFrom = $yearTo;
                        $yearTo = $temp;
                    }

                    // Limit year range to reasonable values (1900-2100)
                    $yearFrom = max(1900, min(2100, $yearFrom));
                    $yearTo = max(1900, min(2100, $yearTo));

                    $yearsCreated = 0;
                    for ($year = $yearFrom; $year <= $yearTo; $year++) {
                        // Check if year already exists
                        $existingYear = CarYear::where('model_id', $carModel->id)
                            ->where('year', $year)
                            ->first();

                        if (!$existingYear) {
                            CarYear::create([
                                'model_id' => $carModel->id,
                                'year' => $year,
                            ]);
                            $yearsCreated++;
                            $results['created_ec_years']++;
                        }
                    }

                    if ($yearsCreated > 0) {
                        $results['processed_vehicles']++;
                        Log::debug('[vPIC Sync] Generated years from vehicle', [
                            'make' => $vehicle->make,
                            'model' => $vehicle->model,
                            'year_from' => $yearFrom,
                            'year_to' => $yearTo,
                            'years_created' => $yearsCreated,
                        ]);
                    }
                } catch (\Exception $e) {
                    $errorMsg = "Failed to generate years for {$vehicle->make} {$vehicle->model} - " . $e->getMessage();
                    $results['errors'][] = $errorMsg;
                    Log::error('[vPIC Sync] ' . $errorMsg, [
                        'vehicle_id' => $vehicle->id,
                        'trace' => $e->getTraceAsString(),
                    ]);
                }
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $results['duration_ms'] = $duration;
            $results['logs'][] = [
                'step' => 'complete',
                'message' => 'Generate years from vehicles completed',
                'duration_ms' => $duration,
                'timestamp' => now()->toIso8601String(),
            ];

            Log::info('[vPIC Sync] Generate years from vehicles completed', $results);

            return $results;
        } catch (\Exception $e) {
            $errorMsg = 'Generate years from vehicles failed: ' . $e->getMessage();
            $results['errors'][] = $errorMsg;
            Log::error('[vPIC Sync] ' . $errorMsg, [
                'trace' => $e->getTraceAsString(),
            ]);

            return $results;
        }
    }
}

