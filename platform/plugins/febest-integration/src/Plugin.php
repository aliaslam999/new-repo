<?php

namespace Botble\FebestIntegration;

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
        Schema::dropIfExists('febest_skus');
        Schema::dropIfExists('products_local');
        Schema::enableForeignKeyConstraints();
    }
}






