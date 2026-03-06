<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TruncateVehicleTablesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vehicles:truncate 
                            {--force : Force truncate without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Truncate semua tabel vehicle data (ec_car_years, ec_car_models, vehicles, ec_car_makes)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $tables = [
            'ec_car_years',
            'ec_car_models',
            'vehicles',
            'ec_car_makes',
        ];

        // Tampilkan informasi sebelum truncate
        $this->info('Tabel yang akan di-truncate:');
        $this->table(
            ['Tabel', 'Jumlah Record'],
            collect($tables)->map(function ($table) {
                $count = Schema::hasTable($table) ? DB::table($table)->count() : 0;
                return [$table, number_format($count, 0, ',', '.')];
            })->toArray()
        );

        // Konfirmasi jika tidak ada --force
        if (!$this->option('force')) {
            if (!$this->confirm('Apakah Anda yakin ingin truncate semua tabel di atas?', false)) {
                $this->warn('Operasi dibatalkan.');
                return self::FAILURE;
            }
        }

        try {
            // Disable foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS = 0');

            $this->info('Memulai truncate...');

            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    $count = DB::table($table)->count();
                    DB::table($table)->truncate();
                    $this->info("✓ Tabel '{$table}' berhasil di-truncate ({$count} records dihapus)");
                } else {
                    $this->warn("⚠ Tabel '{$table}' tidak ditemukan, dilewati");
                }
            }

            // Enable foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');

            $this->newLine();
            $this->info('✓ Semua tabel berhasil di-truncate!');

            // Tampilkan hasil setelah truncate
            $this->newLine();
            $this->info('Verifikasi hasil:');
            $this->table(
                ['Tabel', 'Jumlah Record (Setelah Truncate)'],
                collect($tables)->map(function ($table) {
                    $count = Schema::hasTable($table) ? DB::table($table)->count() : 0;
                    return [$table, number_format($count, 0, ',', '.')];
                })->toArray()
            );

            return self::SUCCESS;
        } catch (\Exception $e) {
            // Pastikan foreign key checks di-enable kembali jika terjadi error
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            
            $this->error('Error saat truncate: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return self::FAILURE;
        }
    }
}

