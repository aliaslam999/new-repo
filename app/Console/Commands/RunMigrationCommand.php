<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class RunMigrationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:run
                            {--path= : Path migration yang akan dijalankan (relative dari base_path)}
                            {--plugin= : Nama plugin yang migration-nya akan dijalankan}
                            {--force : Force migration di production}
                            {--fresh : Drop semua tabel dan re-run semua migration}
                            {--refresh : Rollback dan re-run semua migration}
                            {--step= : Jumlah batch migration yang akan dijalankan}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Jalankan migration dengan berbagai opsi (path, plugin, force, fresh, refresh)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $path = $this->option('path');
        $plugin = $this->option('plugin');
        $force = $this->option('force');
        $fresh = $this->option('fresh');
        $refresh = $this->option('refresh');
        $step = $this->option('step');

        $options = [];

        if ($force) {
            $options['--force'] = true;
        }

        if ($step) {
            $options['--step'] = (int) $step;
        }

        // Jika --fresh, jalankan migrate:fresh
        if ($fresh) {
            $this->info('Running migrate:fresh (drop all tables and re-run migrations)...');
            $this->call('migrate:fresh', $options);
            $this->info('Migration fresh completed!');
            return self::SUCCESS;
        }

        // Jika --refresh, jalankan migrate:refresh
        if ($refresh) {
            $this->info('Running migrate:refresh (rollback and re-run migrations)...');
            $this->call('migrate:refresh', $options);
            $this->info('Migration refresh completed!');
            return self::SUCCESS;
        }

        // Jika ada --path, jalankan migration dari path tersebut
        if ($path) {
            $fullPath = base_path($path);
            
            if (!File::exists($fullPath) && !File::isDirectory($fullPath)) {
                $this->error("Path tidak ditemukan: {$fullPath}");
                return self::FAILURE;
            }

            $this->info("Running migration from path: {$path}");
            $options['--path'] = $path;
            $this->call('migrate', $options);
            $this->info('Migration completed!');
            return self::SUCCESS;
        }

        // Jika ada --plugin, jalankan migration dari plugin tersebut
        if ($plugin) {
            $pluginPath = plugin_path($plugin . '/database/migrations');
            
            if (!File::exists($pluginPath) || !File::isDirectory($pluginPath)) {
                $this->error("Plugin migration path tidak ditemukan: {$pluginPath}");
                $this->warn("Pastikan plugin '{$plugin}' sudah terinstall dan memiliki folder database/migrations");
                return self::FAILURE;
            }

            $this->info("Running migration for plugin: {$plugin}");
            $options['--path'] = $pluginPath;
            $this->call('migrate', $options);
            $this->info("Migration untuk plugin '{$plugin}' completed!");
            return self::SUCCESS;
        }

        // Default: jalankan semua migration
        $this->info('Running all migrations...');
        $this->call('migrate', $options);
        $this->info('All migrations completed!');

        return self::SUCCESS;
    }
}

