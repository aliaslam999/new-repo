<?php

namespace Botble\FebestIntegration\Console\Commands;

use Botble\FebestIntegration\Models\FebestSku;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ImportFebestSkus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'febest:import-skus {file : Path to CSV file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import FEBEST SKUs from CSV file';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filePath = $this->argument('file');

        // Check if file exists
        if (!Storage::exists($filePath) && !file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return 1;
        }

        // Read file
        $fullPath = Storage::exists($filePath) 
            ? Storage::path($filePath) 
            : $filePath;

        $handle = fopen($fullPath, 'r');
        if (!$handle) {
            $this->error("Cannot open file: {$filePath}");
            return 1;
        }

        // Read header
        $header = fgetcsv($handle);
        if (!$header) {
            $this->error("Invalid CSV file: empty or no header");
            fclose($handle);
            return 1;
        }

        // Normalize header (lowercase, trim)
        $header = array_map(function ($h) {
            return strtolower(trim($h));
        }, $header);

        $expectedColumns = ['sku', 'name', 'slug', 'image_url', 'is_active'];
        $missingColumns = array_diff($expectedColumns, $header);

        if (!empty($missingColumns)) {
            $this->warn("Missing columns: " . implode(', ', $missingColumns));
            $this->warn("Expected columns: " . implode(', ', $expectedColumns));
        }

        $imported = 0;
        $updated = 0;
        $errors = 0;

        $this->info("Starting import...");

        // Process rows
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($header)) {
                $errors++;
                continue;
            }

            $data = array_combine($header, $row);

            // Validate SKU
            if (empty($data['sku'])) {
                $errors++;
                continue;
            }

            // Prepare data
            $skuData = [
                'sku' => trim($data['sku']),
                'name' => $data['name'] ?? null,
                'slug' => $data['slug'] ?? null,
                'image_url' => $data['image_url'] ?? null,
                'description' => $data['description'] ?? null,
                'is_active' => isset($data['is_active']) 
                    ? filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) 
                    : true,
            ];

            // Remove null values
            $skuData = array_filter($skuData, function ($value) {
                return $value !== null;
            });

            try {
                $sku = FebestSku::updateOrCreate(
                    ['sku' => $skuData['sku']],
                    $skuData
                );

                if ($sku->wasRecentlyCreated) {
                    $imported++;
                } else {
                    $updated++;
                }
            } catch (\Exception $e) {
                $this->error("Error importing SKU {$skuData['sku']}: " . $e->getMessage());
                $errors++;
            }
        }

        fclose($handle);

        $this->info("Import completed!");
        $this->info("Imported: {$imported}");
        $this->info("Updated: {$updated}");
        $this->info("Errors: {$errors}");

        return 0;
    }
}














