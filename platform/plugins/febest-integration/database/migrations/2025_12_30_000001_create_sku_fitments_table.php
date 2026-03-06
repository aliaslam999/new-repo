<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sku_fitments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sku_id')->constrained('febest_skus')->onDelete('cascade');
            $table->foreignId('vehicle_id')->constrained('vehicles')->onDelete('cascade');
            $table->integer('year_from')->nullable();
            $table->integer('year_to')->nullable();
            $table->string('position', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Prevent duplicate mappings (same SKU + Vehicle combination)
            $table->unique(['sku_id', 'vehicle_id'], 'unique_sku_vehicle');
            
            // Indexes for performance
            $table->index(['sku_id'], 'idx_sku');
            $table->index(['vehicle_id'], 'idx_vehicle');
            $table->index(['sku_id', 'vehicle_id'], 'idx_sku_vehicle');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sku_fitments');
    }
};

