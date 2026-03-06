<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('auto_parts_ais')) {
            Schema::create('auto_parts_ais', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255);
                $table->string('status', 60)->default('draft');
                $table->text('description')->nullable();        // AI-generated SEO description
                $table->float('ai_confidence')->default(0);    // AI confidence score (0–1)
                $table->string('category')->nullable();        // Optional: category from AI
                $table->json('technical_specifications')->nullable(); // Optional: AI specs
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('auto_parts_ais_translations')) {
            Schema::create('auto_parts_ais_translations', function (Blueprint $table) {
                $table->string('lang_code');
                $table->foreignId('auto_parts_ais_id');
                $table->string('name', 255)->nullable();
                $table->primary(['lang_code', 'auto_parts_ais_id'], 'auto_parts_ais_translations_primary');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_parts_ais');
        Schema::dropIfExists('auto_parts_ais_translations');
    }
};
