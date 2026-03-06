<?php

namespace Botble\VehicleGarage;

use Botble\PluginManagement\Abstracts\PluginOperationAbstract;
use Illuminate\Support\Facades\Schema;

class Plugin extends PluginOperationAbstract
{
    public static function activated(): void
    {
        // Run migrations when plugin is activated
    }

    public static function remove(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('product_fitments');
        Schema::dropIfExists('vehicle_user_garages');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('febest_oem_refs');
        Schema::dropIfExists('febest_cross_refs');
        Schema::enableForeignKeyConstraints();
    }
}

