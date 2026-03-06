<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('ec_car_models')) {
            if (!Schema::hasColumn('ec_car_models', 'vpic_model_id')) {
                Schema::table('ec_car_models', function (Blueprint $table): void {
                    $table->integer('vpic_model_id')->nullable()->index()->after('make_id');
                    $table->index('vpic_model_id', 'idx_vpic_model_id');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ec_car_models')) {
            if (Schema::hasColumn('ec_car_models', 'vpic_model_id')) {
                Schema::table('ec_car_models', function (Blueprint $table): void {
                    $table->dropIndex('idx_vpic_model_id');
                    $table->dropColumn('vpic_model_id');
                });
            }
        }
    }
};

