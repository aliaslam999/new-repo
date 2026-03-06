<?php

namespace Botble\FebestIntegration\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VpicApiService
{
    protected string $baseUrl = 'https://vpic.nhtsa.dot.gov/api/vehicles';
    protected int $timeout = 30;
    protected int $retryAttempts = 3;

    /**
     * Get all makes (brands) from vPIC API
     *
     * @return array
     */
    public function getAllMakes(): array
    {
        try {
            $url = $this->baseUrl . '/GetAllMakes?format=json';
            Log::info('[vPIC API] Fetching makes from: ' . $url);
            
            $response = Http::timeout($this->timeout)
                ->retry($this->retryAttempts, 1000)
                ->withoutVerifying() // Disable SSL verification for development
                ->get($url);

            $status = $response->status();
            $contentType = $response->header('Content-Type', '');
            $body = $response->body();
            
            Log::info('[vPIC API] Response received', [
                'status' => $status,
                'content_type' => $contentType,
                'body_length' => strlen($body),
                'body_preview' => substr($body, 0, 200),
            ]);

            if (!$response->successful()) {
                Log::warning('[vPIC API] Request failed', [
                    'status' => $status,
                    'content_type' => $contentType,
                    'body_preview' => substr($body, 0, 500),
                ]);
                return [];
            }

            // Check if response is actually JSON
            if (strpos($contentType, 'application/json') === false && strpos($contentType, 'json') === false) {
                Log::warning('[vPIC API] Response is not JSON', [
                    'content_type' => $contentType,
                    'body_preview' => substr($body, 0, 500),
                ]);
            }

            // Try to decode JSON - use raw body first to avoid HTTP client issues
            $data = null;
            
            // First try: decode from raw body (more reliable)
            $data = json_decode($body, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::warning('[vPIC API] JSON decode from body failed, trying response->json()', [
                    'json_error' => json_last_error_msg(),
                    'body_preview' => substr($body, 0, 500),
                ]);
                
                // Fallback: try response->json()
                try {
                    $data = $response->json();
                } catch (\Exception $e) {
                    Log::error('[vPIC API] Both JSON decode methods failed', [
                        'json_error' => json_last_error_msg(),
                        'exception' => $e->getMessage(),
                        'body_preview' => substr($body, 0, 500),
                    ]);
                    return [];
                }
            }

            if ($data === null || !is_array($data)) {
                Log::error('[vPIC API] Parsed data is null or not array', [
                    'data_type' => gettype($data),
                    'body_preview' => substr($body, 0, 500),
                ]);
                return [];
            }
            
            // Log response structure for debugging
            Log::info('[vPIC API] Response structure', [
                'data_type' => gettype($data),
                'is_array' => is_array($data),
                'data_keys' => is_array($data) ? array_keys($data) : 'not_array',
            ]);
            
            // API returns: {"Results": [{"Make_ID": ..., "Make_Name": ...}, ...]}
            if (isset($data['Results']) && is_array($data['Results'])) {
                $count = count($data['Results']);
                Log::info('[vPIC API] Found ' . $count . ' makes in Results array');
                
                // Verify first item structure
                if ($count > 0 && isset($data['Results'][0])) {
                    $firstItem = $data['Results'][0];
                    Log::info('[vPIC API] First make structure', [
                        'has_make_id' => isset($firstItem['Make_ID']),
                        'has_make_name' => isset($firstItem['Make_Name']),
                        'first_make' => $firstItem,
                    ]);
                    
                    // Validate structure
                    if (!isset($firstItem['Make_Name'])) {
                        Log::error('[vPIC API] Make_Name key not found in Results item', [
                            'first_item' => $firstItem,
                        ]);
                        return [];
                    }
                }
                
                return $data['Results'];
            } else {
                Log::warning('[vPIC API] Results key not found or not array', [
                    'data_keys' => array_keys($data),
                    'has_results' => isset($data['Results']),
                    'results_type' => isset($data['Results']) ? gettype($data['Results']) : 'N/A',
                    'data_preview' => substr(json_encode($data), 0, 1000),
                ]);
                return [];
            }
        } catch (\Exception $e) {
            Log::error('[vPIC API] Exception getting makes', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [];
        }
    }

    /**
     * Get models for a specific make
     *
     * @param string $make Make name (e.g., "Toyota")
     * @return array
     */
    public function getModelsForMake(string $make): array
    {
        try {
            $url = $this->baseUrl . '/GetModelsForMake/' . urlencode($make) . '?format=json';
            Log::info('[vPIC API] Fetching models for make: ' . $make, ['url' => $url]);
            
            $response = Http::timeout($this->timeout)
                ->retry($this->retryAttempts, 1000)
                ->withoutVerifying() // Disable SSL verification for development
                ->get($url);

            $status = $response->status();
            $contentType = $response->header('Content-Type', '');
            $body = $response->body();
            
            Log::info('[vPIC API] Models response received', [
                'make' => $make,
                'status' => $status,
                'content_type' => $contentType,
                'body_length' => strlen($body),
            ]);

            if (!$response->successful()) {
                Log::warning('[vPIC API] Request failed for models', [
                    'make' => $make,
                    'status' => $status,
                    'body_preview' => substr($body, 0, 500),
                ]);
                return [];
            }

            // Parse JSON
            $data = null;
            try {
                $data = $response->json();
            } catch (\Exception $e) {
                Log::error('[vPIC API] Failed to parse JSON for models', [
                    'make' => $make,
                    'error' => $e->getMessage(),
                    'body_preview' => substr($body, 0, 500),
                ]);
                
                $data = json_decode($body, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    Log::error('[vPIC API] JSON decode error: ' . json_last_error_msg());
                    return [];
                }
            }

            if ($data === null || !is_array($data)) {
                Log::error('[vPIC API] Parsed data is null or not array for models', [
                    'make' => $make,
                    'data_type' => gettype($data),
                ]);
                return [];
            }
            
            // API returns: {"Count": 57, "Results": [{"Make_ID": ..., "Model_ID": ..., "Model_Name": ...}, ...]}
            if (isset($data['Results']) && is_array($data['Results'])) {
                $count = count($data['Results']);
                Log::info('[vPIC API] Found ' . $count . ' models for make: ' . $make);
                
                // Validate structure
                if ($count > 0 && isset($data['Results'][0])) {
                    $firstItem = $data['Results'][0];
                    if (!isset($firstItem['Model_Name'])) {
                        Log::error('[vPIC API] Model_Name key not found in Results item', [
                            'first_item' => $firstItem,
                        ]);
                        return [];
                    }
                }
                
                return $data['Results'];
            } else {
                Log::warning('[vPIC API] Results key not found or not array for models', [
                    'make' => $make,
                    'data_keys' => array_keys($data),
                ]);
                return [];
            }
        } catch (\Exception $e) {
            Log::error('[vPIC API] Error getting models for make', [
                'make' => $make,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [];
        }
    }

    /**
     * Get models for a specific make ID
     *
     * @param int $makeId Make ID from vPIC
     * @return array
     */
    public function getModelsForMakeId(int $makeId): array
    {
        try {
            $url = $this->baseUrl . '/GetModelsForMakeId/' . $makeId . '?format=json';
            $response = Http::timeout($this->timeout)
                ->retry($this->retryAttempts, 1000)
                ->withoutVerifying() // Disable SSL verification for development
                ->get($url);

            if (!$response->successful()) {
                Log::warning('[vPIC API] Request failed for models by make ID', [
                    'make_id' => $makeId,
                    'status' => $response->status(),
                ]);
                return [];
            }

            $data = $response->json();
            
            if ($data === null || !is_array($data)) {
                Log::error('[vPIC API] Parsed data is null or not array for models by make ID', [
                    'make_id' => $makeId,
                ]);
                return [];
            }
            
            if (isset($data['Results']) && is_array($data['Results'])) {
                return $data['Results'];
            }

            Log::warning('[vPIC API] Results key not found for models by make ID', [
                'make_id' => $makeId,
                'data_keys' => array_keys($data),
            ]);

            return [];
        } catch (\Exception $e) {
            Log::error('[vPIC API] Error getting models for make ID', [
                'make_id' => $makeId,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Get years for a specific make and model
     *
     * @param int $makeId Make ID from vPIC
     * @param int $modelId Model ID from vPIC
     * @return array
     */
    public function getYearsForMakeIdModelId(int $makeId, int $modelId): array
    {
        try {
            $url = $this->baseUrl . '/GetYearsForMakeIdModelId/' . $makeId . '/' . $modelId . '?format=json';
            $response = Http::timeout($this->timeout)
                ->retry($this->retryAttempts, 1000)
                ->withoutVerifying() // Disable SSL verification for development
                ->get($url);

            if (!$response->successful()) {
                Log::warning('[vPIC API] Request failed for years', [
                    'make_id' => $makeId,
                    'model_id' => $modelId,
                    'status' => $response->status(),
                ]);
                return [];
            }

            $data = $response->json();
            
            if ($data === null || !is_array($data)) {
                Log::error('[vPIC API] Parsed data is null or not array for years', [
                    'make_id' => $makeId,
                    'model_id' => $modelId,
                ]);
                return [];
            }
            
            if (isset($data['Results']) && is_array($data['Results'])) {
                return $data['Results'];
            }

            Log::warning('[vPIC API] Results key not found for years', [
                'make_id' => $makeId,
                'model_id' => $modelId,
                'data_keys' => array_keys($data),
            ]);

            return [];
        } catch (\Exception $e) {
            Log::error('[vPIC API] Error getting years for make/model', [
                'make_id' => $makeId,
                'model_id' => $modelId,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Get years for make and model by name (convenience method)
     * 
     * Note: This requires first getting make ID and model ID
     *
     * @param string $make Make name
     * @param string $model Model name
     * @return array Array of years
     */
    public function getYearsForMakeModel(string $make, string $model): array
    {
        // First, get make ID
        $makes = $this->getAllMakes();
        $makeData = collect($makes)->firstWhere('Make_Name', $make);
        
        if (!$makeData || !isset($makeData['Make_ID'])) {
            Log::warning('[vPIC API] Make not found', ['make' => $make]);
            return [];
        }

        $makeId = $makeData['Make_ID'];

        // Get models for this make
        $models = $this->getModelsForMakeId($makeId);
        $modelData = collect($models)->firstWhere('Model_Name', $model);
        
        if (!$modelData || !isset($modelData['Model_ID'])) {
            Log::warning('[vPIC API] Model not found', [
                'make' => $make,
                'model' => $model,
            ]);
            return [];
        }

        $modelId = $modelData['Model_ID'];

        // Get years
        return $this->getYearsForMakeIdModelId($makeId, $modelId);
    }

    /**
     * Get all data for a specific make (makes, models, years)
     * Useful for incremental sync
     *
     * @param string $make Make name
     * @return array
     */
    public function getFullDataForMake(string $make): array
    {
        $result = [
            'make' => $make,
            'models' => [],
        ];

        // Get make ID
        $makes = $this->getAllMakes();
        $makeData = collect($makes)->firstWhere('Make_Name', $make);
        
        if (!$makeData || !isset($makeData['Make_ID'])) {
            return $result;
        }

        $makeId = $makeData['Make_ID'];
        $result['make_id'] = $makeId;

        // Get models
        $models = $this->getModelsForMakeId($makeId);
        
        foreach ($models as $modelData) {
            $modelName = $modelData['Model_Name'] ?? null;
            $modelId = $modelData['Model_ID'] ?? null;
            
            if (!$modelName || !$modelId) {
                continue;
            }

            // Get years for this model
            $years = $this->getYearsForMakeIdModelId($makeId, $modelId);
            $yearValues = collect($years)->pluck('Model_Year')->filter()->unique()->sort()->values()->toArray();

            $result['models'][] = [
                'name' => $modelName,
                'id' => $modelId,
                'years' => $yearValues,
            ];

            // Add delay to avoid rate limiting
            usleep(200000); // 200ms delay
        }

        return $result;
    }
}

