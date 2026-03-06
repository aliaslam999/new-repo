<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_user_garages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->string('session_id')->nullable()->index();
            $table->boolean('is_default')->default(false);
            $table->string('nickname', 100)->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['user_id', 'is_default'], 'idx_user_default');
            $table->index(['session_id'], 'idx_session');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_user_garages');
    }
};

