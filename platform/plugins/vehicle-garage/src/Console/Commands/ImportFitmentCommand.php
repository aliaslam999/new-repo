<?php

namespace Botble\VehicleGarage\Console\Commands;

use Botble\Ecommerce\Models\Product;
use Botble\VehicleGarage\Models\ProductFitment;
use Botble\VehicleGarage\Models\Vehicle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ImportFitmentCommand extends Command
{
    protected $signature = 'fitment:import {file : Path to CSV file}';

    protected $description = 'Import vehicle fitments from CSV file';

    public function handle(): int
    {
        $filePath = $this->argument('file');

        if (!File::exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return Command::FAILURE;
        }

        $this->info("Reading CSV file: {$filePath}");

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            $this->error("Cannot open file: {$filePath}");
            return Command::FAILURE;
        }

        // Read header
        $headers = fgetcsv($handle);
        if (!$headers) {
            $this->error("Cannot read CSV headers");
            fclose($handle);
            return Command::FAILURE;
        }

        // Normalize headers
        $headers = array_map('trim', $headers);
        $headers = array_map('strtolower', $headers);

        $requiredFields = ['sku_febest', 'make', 'model'];
        foreach ($requiredFields as $field) {
            if (!in_array($field, $headers)) {
                $this->error("Required field '{$field}' not found in CSV");
                fclose($handle);
                return Command::FAILURE;
            }
        }

        $this->info("CSV headers: " . implode(', ', $headers));

        $rowCount = 0;
        $processed = 0;
        $errors = 0;

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowCount++;

                if (count($row) !== count($headers)) {
                    $this->warn("Row {$rowCount}: Column count mismatch, skipping");
                    $errors++;
                    continue;
                }

                $data = array_combine($headers, $row);

                // Skip empty rows
                if (empty($data['sku_febest']) || empty($data['make']) || empty($data['model'])) {
                    continue;
                }

                try {
                    // Upsert vehicle
                    $vehicle = Vehicle::updateOrCreate(
                        [
                            'make' => trim($data['make']),
                            'model' => trim($data['model']),
                            'generation' => !empty($data['generation']) ? trim($data['generation']) : null,
                            'engine' => !empty($data['engine']) ? trim($data['engine']) : null,
                        ],
                        [
                            'year_from' => !empty($data['year_from']) ? (int) $data['year_from'] : null,
                            'year_to' => !empty($data['year_to']) ? (int) $data['year_to'] : null,
                            'body_type' => !empty($data['body_type']) ? trim($data['body_type']) : null,
                            'fuel_type' => !empty($data['fuel_type']) ? trim($data['fuel_type']) : null,
                            'notes' => !empty($data['notes']) ? trim($data['notes']) : null,
                        ]
                    );

                    // Find or create product by SKU
                    $sku = trim($data['sku_febest']);
                    
                    // Try to find product by sku_febest (if using febest-integration)
                    $product = null;
                    
                    // Check if ProductLocal exists (febest-integration)
                    if (class_exists(\Botble\FebestIntegration\Models\ProductLocal::class)) {
                        $productLocal = \Botble\FebestIntegration\Models\ProductLocal::where('sku_febest', $sku)->first();
                        if ($productLocal && $productLocal->product_id) {
                            $product = Product::find($productLocal->product_id);
                        }
                    }
                    
                    // If not found, try to find by SKU in ec_products
                    if (!$product) {
                        $product = Product::where('sku', $sku)->first();
                    }
                    
                    // If still not found, create a new product
                    if (!$product) {
                        $product = Product::create([
                            'name' => $sku . ' - ' . $vehicle->display_name,
                            'sku' => $sku,
                            'status' => \Botble\Base\Enums\BaseStatusEnum::DRAFT,
                            'is_variation' => false,
                        ]);
                        $this->info("Created new product for SKU: {$sku}");
                    }

                    // Upsert product fitment
                    ProductFitment::updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'vehicle_id' => $vehicle->id,
                        ],
                        [
                            'year_from' => !empty($data['year_from']) ? (int) $data['year_from'] : null,
                            'year_to' => !empty($data['year_to']) ? (int) $data['year_to'] : null,
                            'position' => !empty($data['position']) ? trim($data['position']) : null,
                            'notes' => !empty($data['notes']) ? trim($data['notes']) : null,
                        ]
                    );

                    $processed++;

                    if ($processed % 100 === 0) {
                        $this->info("Processed {$processed} rows...");
                    }
                } catch (\Exception $e) {
                    $this->warn("Row {$rowCount}: Error - " . $e->getMessage());
                    $errors++;
                }
            }

            DB::commit();

            $this->info("\nImport completed!");
            $this->info("Total rows: {$rowCount}");
            $this->info("Processed: {$processed}");
            $this->info("Errors: {$errors}");

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Import failed: " . $e->getMessage());
            fclose($handle);
            return Command::FAILURE;
        }

        fclose($handle);
        return Command::SUCCESS;
    }
}

