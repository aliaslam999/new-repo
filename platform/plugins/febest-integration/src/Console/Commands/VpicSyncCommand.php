<?php

namespace Botble\FebestIntegration\Console\Commands;

use Botble\FebestIntegration\Services\VpicSyncService;
use Illuminate\Console\Command;

class VpicSyncCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vpic:sync 
                            {--make-only : Sync makes only}
                            {--model-only : Sync models only}
                            {--year-only : Sync years only}
                            {--make= : Sync for specific make only}
                            {--full : Full sync (makes, models, years)}
                            {--skip-years : Skip years sync in full sync}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync vehicle data (makes, models, years) from vPIC API to vehicles table';

    protected VpicSyncService $syncService;

    public function __construct(VpicSyncService $syncService)
    {
        parent::__construct();
        $this->syncService = $syncService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting vPIC API sync...');
        $this->newLine();

        try {
            if ($this->option('make-only')) {
                return $this->syncMakes();
            }

            if ($this->option('model-only')) {
                $make = $this->option('make');
                return $this->syncModels($make);
            }

            if ($this->option('year-only')) {
                $make = $this->option('make');
                return $this->syncYears($make);
            }

            if ($this->option('make')) {
                return $this->syncForMake($this->option('make'));
            }

            // Default: full sync
            $skipYears = $this->option('skip-years');
            return $this->fullSync(!$skipYears);
        } catch (\Exception $e) {
            $this->error('Sync failed: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    protected function syncMakes(): int
    {
        $this->info('Syncing makes...');
        $results = $this->syncService->syncMakes();

        $this->displayResults('Makes', $results);
        return Command::SUCCESS;
    }

    protected function syncModels(?string $make = null): int
    {
        if ($make) {
            $this->info("Syncing models for make: {$make}...");
        } else {
            $this->info('Syncing models...');
        }

        $results = $this->syncService->syncModels($make);
        $this->displayResults('Models', $results);

        return Command::SUCCESS;
    }

    protected function syncYears(?string $make = null): int
    {
        if ($make) {
            $this->info("Syncing years for make: {$make}...");
        } else {
            $this->info('Syncing years...');
        }

        $results = $this->syncService->syncYears($make);
        $this->displayResults('Years', $results);

        return Command::SUCCESS;
    }

    protected function syncForMake(string $make): int
    {
        $this->info("Syncing all data for make: {$make}...");
        $results = $this->syncService->syncForMake($make);

        $this->newLine();
        $this->info("Results for {$make}:");
        
        if (!empty($results['models'])) {
            $this->displayResults('Models', $results['models']);
        }

        if (!empty($results['years'])) {
            $this->displayResults('Years', $results['years']);
        }

        if (!empty($results['errors'])) {
            $this->error('Errors:');
            foreach ($results['errors'] as $error) {
                $this->line("  - {$error}");
            }
        }

        return Command::SUCCESS;
    }

    protected function fullSync(bool $syncYears = true): int
    {
        $this->info('Starting full sync...');
        $this->newLine();

        // Step 1: Makes
        $this->info('Step 1/3: Syncing makes...');
        $makesResults = $this->syncService->syncMakes();
        $this->displayResults('Makes', $makesResults);
        $this->newLine();

        // Step 2: Models
        $this->info('Step 2/3: Syncing models...');
        $modelsResults = $this->syncService->syncModels();
        $this->displayResults('Models', $modelsResults);
        $this->newLine();

        if ($syncYears) {
            // Step 3: Years
            $this->info('Step 3/3: Syncing years (this may take a while)...');
            $yearsResults = $this->syncService->syncYears();
            $this->displayResults('Years', $yearsResults);
        } else {
            $this->info('Step 3/3: Skipping years sync (use --skip-years=false to include)');
        }

        $this->newLine();
        $this->info('Full sync completed!');

        return Command::SUCCESS;
    }

    protected function displayResults(string $type, array $results): void
    {
        $this->line("  Total: {$results['total']}");
        
        if (isset($results['created'])) {
            $this->line("  Created: {$results['created']}");
        }
        
        if (isset($results['updated'])) {
            $this->line("  Updated: {$results['updated']}");
        }

        if (isset($results['duration_ms'])) {
            $this->line("  Duration: {$results['duration_ms']}ms");
        }

        if (!empty($results['errors'])) {
            $this->warn("  Errors: " . count($results['errors']));
            foreach (array_slice($results['errors'], 0, 5) as $error) {
                $this->line("    - {$error}");
            }
            if (count($results['errors']) > 5) {
                $this->line("    ... and " . (count($results['errors']) - 5) . " more");
            }
        }
    }
}

