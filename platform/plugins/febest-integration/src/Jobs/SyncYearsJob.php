<?php

namespace Botble\FebestIntegration\Jobs;

use Botble\Ecommerce\Models\CarMake;
use Botble\Ecommerce\Models\CarModel;
use Botble\Ecommerce\Models\CarYear;
use Botble\VehicleGarage\Models\Vehicle;
use Botble\FebestIntegration\Services\VpicApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SyncYearsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $vehicles;
    protected int $chunkIndex;
    protected int $totalChunks;
    protected ?int $userId;
    protected VpicApiService $vpicApi;

    public $timeout = 600; // 10 minutes timeout

    public function __construct(array $vehicles, int $chunkIndex, int $totalChunks, ?int $userId = null)
    {
        $this->vehicles = $vehicles;
        $this->chunkIndex = $chunkIndex;
        $this->totalChunks = $totalChunks;
        $this->userId = $userId;
    }

    public function handle(VpicApiService $vpicApi): void
    {
        $this->vpicApi = $vpicApi;
        
        $results = [
            'updated_vehicles' => 0,
            'created_ec_years' => 0,
            'errors' => [],
        ];

        Log::info("[vPIC Sync] Processing years chunk {$this->chunkIndex}/{$this->totalChunks}", [
            'count' => count($this->vehicles),
            'user_id' => $this->userId,
        ]);

        foreach ($this->vehicles as $modelData) {
            try {
                $make = $modelData['make'] ?? null;
                $model = $modelData['model'] ?? null;
                $carModelId = $modelData['id'] ?? null; // This is now CarModel ID
                $vpicMakeId = $modelData['vpic_make_id'] ?? null;
                $vpicModelId = $modelData['vpic_model_id'] ?? null;
                
                if (!$make || !$model) {
                    continue;
                }

                // Get years from vPIC API
                // Use direct ID method if available (more accurate and faster)
                // Otherwise fallback to name-based lookup
                $years = [];
                if ($vpicMakeId && $vpicModelId) {
                    $years = $this->vpicApi->getYearsForMakeIdModelId($vpicMakeId, $vpicModelId);
                    Log::debug("[vPIC Sync] Using ID method for {$make} {$model}", [
                        'vpic_make_id' => $vpicMakeId,
                        'vpic_model_id' => $vpicModelId,
                    ]);
                } else {
                    $years = $this->vpicApi->getYearsForMakeModel($make, $model);
                    Log::debug("[vPIC Sync] Using name-based method for {$make} {$model}");
                }
                
                if (empty($years)) {
                    Log::debug("[vPIC Sync] No years found for {$make} {$model}", [
                        'vpic_make_id' => $vpicMakeId,
                        'vpic_model_id' => $vpicModelId,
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

                // Sync to ec_car_years table using CarModel ID directly
                if ($carModelId) {
                    foreach ($yearValues as $year) {
                        $existingYear = CarYear::where('model_id', $carModelId)
                            ->where('year', $year)
                            ->first();
                        
                        if (!$existingYear) {
                            CarYear::create([
                                'model_id' => $carModelId,
                                'year' => $year,
                            ]);
                            $results['created_ec_years']++;
                        }
                    }
                }

                // Also update Vehicle table if exists (for year_from/year_to)
                // Always update years to ensure they're in sync
                $vehicle = Vehicle::where('make', $make)
                    ->where('model', $model)
                    ->first();
                
                if ($vehicle) {
                    $yearFrom = min($yearValues);
                    $yearTo = max($yearValues);
                    
                    // Always update years (even if they exist) to ensure sync
                    if ($vehicle->year_from !== $yearFrom || $vehicle->year_to !== $yearTo) {
                        $vehicle->year_from = $yearFrom;
                        $vehicle->year_to = $yearTo;
                        $vehicle->save();
                        $results['updated_vehicles']++;
                    }
                }

                // Add delay to avoid rate limiting
                usleep(200000); // 200ms delay
            } catch (\Exception $e) {
                $modelInfo = isset($modelData['make']) && isset($modelData['model']) 
                    ? "{$modelData['make']} {$modelData['model']}" 
                    : "ID {$modelData['id']}";
                $errorMsg = "Failed to sync years for {$modelInfo} - " . $e->getMessage();
                $results['errors'][] = $errorMsg;
                Log::error('[vPIC Sync] ' . $errorMsg);
            }
        }

        Log::info("[vPIC Sync] Completed years chunk {$this->chunkIndex}/{$this->totalChunks}", $results);
    }
}

