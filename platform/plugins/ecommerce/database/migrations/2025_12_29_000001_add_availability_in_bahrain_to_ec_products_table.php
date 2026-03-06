<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('ec_products', 'available_in_bahrain')) {
            Schema::table('ec_products', function (Blueprint $table): void {
                $table->boolean('available_in_bahrain')->default(false)->after('quantity');
                $table->index('available_in_bahrain', 'idx_products_available_in_bahrain');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ec_products', 'available_in_bahrain')) {
            Schema::table('ec_products', function (Blueprint $table): void {
                $table->dropIndex('idx_products_available_in_bahrain');
                $table->dropColumn('available_in_bahrain');
            });
        }
    }
};

