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
        Schema::create('tap_responses', function (Blueprint $table) {
            $table->id();
            $table->string('api_type', 100)->nullable()->index();
            $table->json('post_request')->nullable();
            $table->json('data_response')->nullable();
            $table->string('tap_customer_id', 100)->nullable()->index();
            $table->string('tap_card_id', 100)->nullable()->index();
            $table->string('tap_subscription_id', 100)->nullable()->index();
            $table->string('tap_agreement_id', 100)->nullable()->index();
            $table->timestamps();
            
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tap_responses');
    }
};
