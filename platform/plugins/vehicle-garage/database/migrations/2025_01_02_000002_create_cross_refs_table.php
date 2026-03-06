<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('febest_cross_refs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('ec_products')->onDelete('cascade');
            $table->string('sku_febest', 50)->nullable()->index();
            $table->string('ref_brand', 100)->index();
            $table->string('ref_number', 100);
            $table->string('ref_number_norm', 100)->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Composite index for fast brand + normalized number lookup
            $table->index(['ref_brand', 'ref_number_norm'], 'idx_brand_ref_norm');
            $table->index(['sku_febest'], 'idx_sku');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('febest_cross_refs');
    }
};

