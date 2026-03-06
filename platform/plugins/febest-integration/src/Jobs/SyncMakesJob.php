<?php

namespace Botble\FebestIntegration\Jobs;

use Botble\Ecommerce\Models\CarMake;
use Botble\VehicleGarage\Models\Vehicle;
use Botble\FebestIntegration\Services\VpicApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SyncMakesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $makes;
    protected int $chunkIndex;
    protected int $totalChunks;
    protected ?int $userId;

    public $timeout = 600; // 10 minutes timeout

    public function __construct(array $makes, int $chunkIndex, int $totalChunks, ?int $userId = null)
    {
        $this->makes = $makes;
        $this->chunkIndex = $chunkIndex;
        $this->totalChunks = $totalChunks;
        $this->userId = $userId;
    }

    public function handle(): void
    {
        $results = [
            'created_ec_makes' => 0,
            'updated' => 0,
            'errors' => [],
        ];

        // Verify makes data is not empty
        if (empty($this->makes)) {
            Log::error("[vPIC Sync] Makes chunk {$this->chunkIndex}/{$this->totalChunks} is empty!");
            return;
        }

        Log::info("[vPIC Sync] Processing makes chunk {$this->chunkIndex}/{$this->totalChunks}", [
            'count' => count($this->makes),
            'user_id' => $this->userId,
            'first_make' => !empty($this->makes) ? ($this->makes[0]['Make_Name'] ?? 'N/A') : 'N/A',
            'makes_type' => gettype($this->makes),
            'is_array' => is_array($this->makes),
        ]);

        foreach ($this->makes as $index => $makeData) {
            $makeName = $makeData['Make_Name'] ?? null;
            $makeId = isset($makeData['Make_ID']) ? (int) $makeData['Make_ID'] : null;
            
            if (!$makeName) {
                Log::warning("[vPIC Sync] Make name is null or empty", ['index' => $index, 'data' => $makeData]);
                continue;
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
                        'name' => $makeName,
                        'slug' => $slug,
                        'logo' => null,
                        'order' => 0,
                        'status' => 'published',
                        'vpic_make_id' => $makeId,
                    ]);
                    
                    if ($carMake && $carMake->id) {
                        $results['created_ec_makes']++;
                        Log::debug("[vPIC Sync] Created car make: {$makeName} (ID: {$carMake->id}, vpic_make_id: {$makeId})");
                    } else {
                        throw new \Exception("CarMake created but no ID returned");
                    }
                } else {
                    // Update vpic_make_id if it's missing
                    if ($makeId && !$existingCarMake->vpic_make_id) {
                        $existingCarMake->vpic_make_id = $makeId;
                        $existingCarMake->save();
                        Log::debug("[vPIC Sync] Updated vpic_make_id for existing make: {$makeName}");
                    }
                    $results['updated']++;
                    Log::debug("[vPIC Sync] CarMake already exists: {$makeName} (vpic_make_id: {$existingCarMake->vpic_make_id})");
                }
            } catch (\Exception $e) {
                $errorMsg = "Failed to sync make: {$makeName} - " . $e->getMessage();
                $results['errors'][] = $errorMsg;
                Log::error('[vPIC Sync] ' . $errorMsg, [
                    'trace' => $e->getTraceAsString(),
                    'make_data' => $makeData,
                ]);
            }
        }

        Log::info("[vPIC Sync] Completed makes chunk {$this->chunkIndex}/{$this->totalChunks}", [
            'results' => $results,
            'summary' => [
                'total_processed' => count($this->makes),
                'car_makes_created' => $results['created_ec_makes'],
                'already_existed' => $results['updated'],
                'errors' => count($results['errors']),
            ],
        ]);
    }
}

