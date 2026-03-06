<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // Table untuk Car Makes (Merk Mobil)
        if (!Schema::hasTable('ec_car_makes')) {
            Schema::create('ec_car_makes', function (Blueprint $table): void {
            $table->id();
            $table->string('name'); // Contoh: Toyota, Honda, BMW
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->integer('order')->unsigned()->default(0);
            $table->string('status', 60)->default('published');
            $table->timestamps();
            
            $table->index('slug');
            });
        }

        // Table untuk Car Models (Model Mobil)
        if (!Schema::hasTable('ec_car_models')) {
            Schema::create('ec_car_models', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('make_id')->constrained('ec_car_makes')->onDelete('cascade');
            $table->string('name'); // Contoh: Camry, Civic, X5
            $table->string('slug');
            $table->integer('order')->unsigned()->default(0);
            $table->string('status', 60)->default('published');
            $table->timestamps();
            
            $table->index(['make_id', 'slug']);
            });
        }

        // Table untuk Car Years (Tahun Produksi)
        if (!Schema::hasTable('ec_car_years')) {
            Schema::create('ec_car_years', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('model_id')->constrained('ec_car_models')->onDelete('cascade');
            $table->year('year'); // Contoh: 2020, 2021, 2022
            $table->timestamps();
            
            $table->unique(['model_id', 'year']);
            $table->index('year');
            });
        }

        // Table untuk relasi Product dengan Car (Many-to-Many)
        if (!Schema::hasTable('ec_product_car_compatibility')) {
            Schema::create('ec_product_car_compatibility', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('ec_products')->onDelete('cascade');
            $table->foreignId('car_make_id')->nullable()->constrained('ec_car_makes')->onDelete('cascade');
            $table->foreignId('car_model_id')->nullable()->constrained('ec_car_models')->onDelete('cascade');
            $table->foreignId('car_year_id')->nullable()->constrained('ec_car_years')->onDelete('cascade');
            $table->string('part_number')->nullable()->index(); // Part number dari API
            $table->string('oe_number')->nullable()->index(); // Original Equipment number
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['product_id', 'car_make_id', 'car_model_id', 'car_year_id'], 'idx_product_car');
            $table->index('part_number', 'idx_part_number');
            $table->index('oe_number', 'idx_oe_number');
            });
        }

        // Tambah kolom part_number ke table products (jika belum ada)
        if (!Schema::hasColumn('ec_products', 'part_number')) {
            Schema::table('ec_products', function (Blueprint $table): void {
                $table->string('part_number')->nullable()->index()->after('sku');
                $table->string('oe_number')->nullable()->index()->after('part_number');
                $table->string('external_id')->nullable()->index()->after('oe_number'); // ID dari API eksternal
                $table->timestamp('synced_at')->nullable()->after('external_id'); // Waktu terakhir sync
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ec_product_car_compatibility');
        Schema::dropIfExists('ec_car_years');
        Schema::dropIfExists('ec_car_models');
        Schema::dropIfExists('ec_car_makes');

        if (Schema::hasColumn('ec_products', 'part_number')) {
            Schema::table('ec_products', function (Blueprint $table): void {
                $table->dropColumn(['part_number', 'oe_number', 'external_id', 'synced_at']);
            });
        }
    }
};

