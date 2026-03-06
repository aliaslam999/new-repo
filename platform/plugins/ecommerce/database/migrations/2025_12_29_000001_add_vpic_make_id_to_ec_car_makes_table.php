<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('ec_car_makes')) {
            if (!Schema::hasColumn('ec_car_makes', 'vpic_make_id')) {
                Schema::table('ec_car_makes', function (Blueprint $table): void {
                    $table->integer('vpic_make_id')->nullable()->index()->after('id');
                    $table->index('vpic_make_id', 'idx_vpic_make_id');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ec_car_makes')) {
            if (Schema::hasColumn('ec_car_makes', 'vpic_make_id')) {
                Schema::table('ec_car_makes', function (Blueprint $table): void {
                    $table->dropIndex('idx_vpic_make_id');
                    $table->dropColumn('vpic_make_id');
                });
            }
        }
    }
};

