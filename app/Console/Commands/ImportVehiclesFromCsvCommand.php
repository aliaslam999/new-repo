<?php

namespace App\Console\Commands;

use Botble\VehicleGarage\Models\Vehicle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ImportVehiclesFromCsvCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vehicles:import-csv {file : Path to CSV file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import vehicles from CSV file (make, model, years)';

    /**
     * Execute the console command.
     */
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

        // Check required fields
        $requiredFields = ['make', 'model', 'years'];
        foreach ($requiredFields as $field) {
            if (!in_array($field, $headers)) {
                $this->error("Required field '{$field}' not found in CSV");
                $this->info("Found headers: " . implode(', ', $headers));
                fclose($handle);
                return Command::FAILURE;
            }
        }

        $this->info("CSV headers validated: " . implode(', ', $headers));
        $this->newLine();

        $rowCount = 0;
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $progressBar = $this->output->createProgressBar();
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');
        $progressBar->setMessage('Starting import...');

        // Count total rows first (for progress bar)
        $totalRows = 0;
        $tempHandle = fopen($filePath, 'r');
        fgetcsv($tempHandle); // Skip header
        while (fgetcsv($tempHandle) !== false) {
            $totalRows++;
        }
        fclose($tempHandle);

        $progressBar->setMaxSteps($totalRows);
        $progressBar->start();

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowCount++;

                if (count($row) < count($headers)) {
                    $skipped++;
                    $errors[] = "Row {$rowCount}: Insufficient columns";
                    $progressBar->advance();
                    continue;
                }

                // Map row data to headers
                $data = [];
                foreach ($headers as $index => $header) {
                    $data[$header] = isset($row[$index]) ? trim($row[$index]) : null;
                }

                $make = $data['make'] ?? null;
                $model = $data['model'] ?? null;
                $yearsStr = $data['years'] ?? null;

                // Validate required fields
                if (empty($make) || empty($model)) {
                    $skipped++;
                    $errors[] = "Row {$rowCount}: Missing make or model";
                    $progressBar->advance();
                    continue;
                }

                // Parse years
                $years = [];
                if (!empty($yearsStr)) {
                    // Remove quotes if present and split by comma
                    $yearsStr = trim($yearsStr, '"\'');
                    $yearsArray = explode(',', $yearsStr);
                    
                    foreach ($yearsArray as $year) {
                        $year = trim($year);
                        if (is_numeric($year) && $year > 1900 && $year < 2100) {
                            $years[] = (int) $year;
                        }
                    }
                }

                if (empty($years)) {
                    // No years provided, create vehicle without year range
                    $yearFrom = null;
                    $yearTo = null;
                } else {
                    $yearFrom = min($years);
                    $yearTo = max($years);
                }

                try {
                    // Use updateOrCreate to handle duplicates
                    $vehicle = Vehicle::updateOrCreate(
                        [
                            'make' => $make,
                            'model' => $model,
                        ],
                        [
                            'make' => $make,
                            'model' => $model,
                            'year_from' => $yearFrom,
                            'year_to' => $yearTo,
                            'generation' => null,
                            'engine' => null,
                        ]
                    );

                    if ($vehicle->wasRecentlyCreated) {
                        $created++;
                    } else {
                        $updated++;
                    }

                    $progressBar->setMessage("Processing: {$make} {$model}");
                } catch (\Exception $e) {
                    $skipped++;
                    $errors[] = "Row {$rowCount}: {$make} {$model} - " . $e->getMessage();
                }

                $progressBar->advance();
            }

            DB::commit();
            $progressBar->finish();
            $this->newLine(2);

            // Display results
            $this->info('Import completed!');
            $this->table(
                ['Status', 'Count'],
                [
                    ['Created', number_format($created, 0, ',', '.')],
                    ['Updated', number_format($updated, 0, ',', '.')],
                    ['Skipped', number_format($skipped, 0, ',', '.')],
                    ['Total Processed', number_format($rowCount, 0, ',', '.')],
                ]
            );

            if (!empty($errors) && $this->option('verbose')) {
                $this->warn('Errors encountered:');
                foreach (array_slice($errors, 0, 20) as $error) {
                    $this->line("  - {$error}");
                }
                if (count($errors) > 20) {
                    $this->line("  ... and " . (count($errors) - 20) . " more errors");
                }
            } elseif (!empty($errors)) {
                $this->warn(count($errors) . ' errors encountered. Use --verbose to see details.');
            }

            fclose($handle);
            return Command::SUCCESS;

        } catch (\Exception $e) {
            DB::rollBack();
            $progressBar->finish();
            $this->newLine(2);
            $this->error('Import failed: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            fclose($handle);
            return Command::FAILURE;
        }
    }
}

