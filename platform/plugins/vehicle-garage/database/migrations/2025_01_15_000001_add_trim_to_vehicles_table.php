<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('trim', 100)->nullable()->after('generation')->index();
        });

        // Drop old composite index and create new one with trim
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex('idx_vehicle_specs');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->index(['make', 'model', 'generation', 'trim', 'engine'], 'idx_vehicle_specs');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex('idx_vehicle_specs');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('trim');
            // Restore old composite index
            $table->index(['make', 'model', 'generation', 'engine'], 'idx_vehicle_specs');
        });
    }
};
