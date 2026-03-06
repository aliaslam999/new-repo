<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bundle_product_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_product_id')->constrained('bundle_products')->onDelete('cascade');
            $table->foreignId('sku_id')->constrained('febest_skus')->onDelete('cascade');
            $table->integer('quantity')->default(1);
            $table->integer('order')->default(0);
            $table->timestamps();

            $table->index('bundle_product_id');
            $table->index('sku_id');
            $table->unique(['bundle_product_id', 'sku_id'], 'bundle_sku_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bundle_product_items');
    }
};

