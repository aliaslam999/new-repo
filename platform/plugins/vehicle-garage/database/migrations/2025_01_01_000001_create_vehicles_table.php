<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('make', 100)->index();
            $table->string('model', 100)->index();
            $table->string('generation', 100)->nullable()->index();
            $table->string('engine', 100)->nullable()->index();
            $table->integer('year_from')->nullable();
            $table->integer('year_to')->nullable();
            $table->string('body_type', 50)->nullable();
            $table->string('fuel_type', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Composite index for common queries
            $table->index(['make', 'model', 'generation', 'engine'], 'idx_vehicle_specs');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};

