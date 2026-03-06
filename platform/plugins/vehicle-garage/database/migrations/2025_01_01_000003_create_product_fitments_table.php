<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_fitments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('ec_products')->onDelete('cascade');
            $table->foreignId('vehicle_id')->constrained('vehicles')->onDelete('cascade');
            $table->integer('year_from')->nullable();
            $table->integer('year_to')->nullable();
            $table->string('position', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Critical indexes for performance
            $table->index(['vehicle_id', 'product_id'], 'idx_vehicle_product');
            $table->index(['product_id'], 'idx_product');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_fitments');
    }
};

