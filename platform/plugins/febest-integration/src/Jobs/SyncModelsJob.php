<?php

namespace Botble\FebestIntegration\Jobs;

use Botble\Ecommerce\Models\CarMake;
use Botble\Ecommerce\Models\CarModel;
use Botble\VehicleGarage\Models\Vehicle;
use Botble\FebestIntegration\Services\VpicApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SyncModelsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $make;
    protected array $models;
    protected int $chunkIndex;
    protected int $totalChunks;
    protected ?int $userId;

    public $timeout = 600; // 10 minutes timeout

    public function __construct(string $make, array $models, int $chunkIndex, int $totalChunks, ?int $userId = null)
    {
        $this->make = $make;
        $this->models = $models;
        $this->chunkIndex = $chunkIndex;
        $this->totalChunks = $totalChunks;
        $this->userId = $userId;
    }

    public function handle(): void
    {
        $results = [
            'created_vehicles' => 0,
            'created_ec_models' => 0,
            'updated' => 0,
            'errors' => [],
        ];

        Log::info("[vPIC Sync] Processing models chunk {$this->chunkIndex}/{$this->totalChunks} for make: {$this->make}", [
            'count' => count($this->models),
            'user_id' => $this->userId,
        ]);

        // Get or create CarMake for ec_car_models
        $makeSlug = Str::slug($this->make);
        $carMake = CarMake::where('slug', $makeSlug)->first();
        
        if (!$carMake) {
            // Create make if not exists
            $carMake = CarMake::create([
                'name' => $this->make,
                'slug' => $makeSlug,
                'order' => 0,
                'status' => 'published',
            ]);
        }

        foreach ($this->models as $modelData) {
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
                        'make' => $this->make,
                        'model' => $modelName,
                    ],
                    [
                        'make' => $this->make,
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
                $errorMsg = "Failed to sync model: {$this->make} {$modelName} - " . $e->getMessage();
                $results['errors'][] = $errorMsg;
                Log::error('[vPIC Sync] ' . $errorMsg);
            }
        }

        Log::info("[vPIC Sync] Completed models chunk {$this->chunkIndex}/{$this->totalChunks} for make: {$this->make}", $results);
    }
}

