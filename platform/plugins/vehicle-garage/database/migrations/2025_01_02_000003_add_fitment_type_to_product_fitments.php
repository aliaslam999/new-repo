<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_fitments', function (Blueprint $table) {
            $table->string('fitment_type', 20)->default('DIRECT')->after('vehicle_id')->index();
            // DIRECT = specific vehicle fitment
            // UNIVERSAL = fits all vehicles
        });
    }

    public function down(): void
    {
        Schema::table('product_fitments', function (Blueprint $table) {
            $table->dropColumn('fitment_type');
        });
    }
};

