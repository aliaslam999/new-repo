<?php

namespace Botble\FebestIntegration\Jobs;

use Botble\FebestIntegration\Models\FebestSku;
use Botble\FebestIntegration\Models\SkuFitment;
use Botble\VehicleGarage\Models\Vehicle;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessSkuFitmentImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $filePath;
    protected int $startRow;
    protected int $endRow;
    protected string $sessionKey;
    protected array $normalizedHeaders;
    protected string $importMode;

    public $timeout = 3600; // 1 hour timeout

    public function __construct(
        string $filePath,
        int $startRow,
        int $endRow,
        string $sessionKey,
        array $normalizedHeaders,
        string $importMode = 'add_new'
    ) {
        $this->filePath = $filePath;
        $this->startRow = $startRow;
        $this->endRow = $endRow;
        $this->sessionKey = $sessionKey;
        $this->normalizedHeaders = $normalizedHeaders;
        $this->importMode = $importMode;
    }

    public function handle(): void
    {
        $results = [
            'success' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => 0,
            'error_details' => [],
        ];

        try {
            $rows = $this->readRowsFromFile($this->filePath, $this->startRow, $this->endRow);

            foreach ($rows as $rowIndex => $row) {
                $rowNumber = $this->startRow + $rowIndex + 1; // +1 for header

                // Skip empty rows
                if (empty(array_filter($row))) {
                    continue;
                }

                try {
                    // Map data from row to associative array
                    $rowData = [];
                    foreach ($this->normalizedHeaders as $colIndex => $normalizedHeader) {
                        $rowData[$normalizedHeader] = isset($row[$colIndex]) ? trim($row[$colIndex]) : null;
                    }

                    // Process fitment data
                    $result = $this->processFitmentData($rowData, $rowNumber);

                    if ($result['status'] === 'success') {
                        $results['success']++;
                    } elseif ($result['status'] === 'updated') {
                        $results['updated']++;
                    } elseif ($result['status'] === 'skipped') {
                        $results['skipped']++;
                    } else {
                        $results['errors']++;
                        $results['error_details'][] = [
                            'row' => $rowNumber,
                            'message' => $result['message'],
                        ];
                    }
                } catch (\Exception $e) {
                    $results['errors']++;
                    $results['error_details'][] = [
                        'row' => $rowNumber,
                        'message' => $e->getMessage(),
                    ];

                    Log::error('SKU Fitment import error at row ' . $rowNumber, [
                        'error' => $e->getMessage(),
                        'data' => $row,
                    ]);
                }
            }

            // Update session with results
            $this->updateSessionProgress($results);

        } catch (\Exception $e) {
            Log::error('ProcessSkuFitmentImportJob failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file_path' => $this->filePath,
                'start_row' => $this->startRow,
                'end_row' => $this->endRow,
            ]);

            $this->updateSessionProgress([
                'errors' => $this->endRow - $this->startRow,
                'error_details' => [[
                    'row' => $this->startRow,
                    'message' => 'Batch processing failed: ' . $e->getMessage(),
                ]],
            ]);
        }
    }

    protected function readRowsFromFile(string $filePath, int $startRow, int $endRow): array
    {
        $rows = [];
        
        if (!file_exists($filePath)) {
            throw new \Exception('File not found: ' . $filePath);
        }

        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            throw new \Exception('Failed to read file.');
        }

        // Skip header (row 0)
        fgetcsv($handle);

        // Skip rows before start
        for ($i = 0; $i < $startRow; $i++) {
            fgetcsv($handle);
        }

        // Read rows in range
        $currentRow = $startRow;
        while ($currentRow < $endRow && ($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
            $currentRow++;
        }

        fclose($handle);
        return $rows;
    }

    protected function processFitmentData(array $rowData, int $rowNumber): array
    {
        // Validate and get SKU
        $skuValue = $rowData['sku'] ?? $rowData['sku_code'] ?? $rowData['sku_id'] ?? $rowData['sku_febest'] ?? null;
        if (empty($skuValue)) {
            return [
                'status' => 'error',
                'message' => 'SKU cannot be empty. Use column: sku, sku_code, sku_id, or sku_febest.',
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
        $vehicleValue = $rowData['vehicle'] ?? $rowData['vehicle_id'] ?? $rowData['make'] ?? null;
        
        // If make is provided, try to find vehicle by make and model
        if (!empty($rowData['make']) && !empty($rowData['model'])) {
            $make = trim($rowData['make']);
            $model = trim($rowData['model']);
            
            $vehicle = Vehicle::where('make', $make)
                ->where('model', $model)
                ->first();
        } else {
            // Try vehicle ID or display name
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
                    $query = Vehicle::where('make', 'LIKE', '%' . $parts[0] . '%')
                        ->where('model', 'LIKE', '%' . $parts[1] . '%');
                    
                    if (count($parts) >= 3) {
                        $query->where('generation', 'LIKE', '%' . $parts[2] . '%');
                    }
                    
                    $vehicle = $query->first();
                }
                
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
                'message' => sprintf('Vehicle not found. Make: %s, Model: %s', $rowData['make'] ?? 'N/A', $rowData['model'] ?? 'N/A'),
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
            if ($this->importMode === 'overwrite') {
                // Update existing mapping
                $existingFitment->update([
                    'year_from' => $yearFrom,
                    'year_to' => $yearTo,
                    'position' => $position,
                    'notes' => $rowData['notes'] ?? null,
                ]);

                return [
                    'status' => 'updated',
                    'message' => null,
                ];
            } elseif ($this->importMode === 'skip') {
                // Skip existing mapping
                return [
                    'status' => 'skipped',
                    'message' => sprintf('Mapping already exists (ID: %d). Skipped.', $existingFitment->id),
                ];
            } else {
                // add_new mode: skip existing (default behavior)
                return [
                    'status' => 'skipped',
                    'message' => sprintf('Mapping already exists (ID: %d).', $existingFitment->id),
                ];
            }
        }

        // Create new fitment
        SkuFitment::create([
            'sku_id' => $sku->id,
            'vehicle_id' => $vehicle->id,
            'year_from' => $yearFrom,
            'year_to' => $yearTo,
            'position' => $position,
            'notes' => $rowData['notes'] ?? null,
        ]);

        return [
            'status' => 'success',
            'message' => null,
        ];
    }

    protected function updateSessionProgress(array $results): void
    {
        // Store results in cache/session for progress tracking
        $key = 'sku_fitment_import_' . $this->sessionKey;
        $existing = cache()->get($key, [
            'total_rows' => 0,
            'processed' => 0,
            'success' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => 0,
            'error_details' => [],
        ]);

        $existing['processed'] += ($this->endRow - $this->startRow);
        $existing['success'] += $results['success'];
        $existing['updated'] += $results['updated'];
        $existing['skipped'] += $results['skipped'];
        $existing['errors'] += $results['errors'];
        $existing['error_details'] = array_merge($existing['error_details'], $results['error_details']);

        cache()->put($key, $existing, 3600); // Store for 1 hour
    }
}

