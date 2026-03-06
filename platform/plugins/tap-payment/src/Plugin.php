<?php

namespace Botble\TapPayment;

use Botble\PluginManagement\Abstracts\PluginOperationAbstract;

class Plugin extends PluginOperationAbstract
{
    public static function activated(): void
    {
        // Run migrations when plugin is activated (if needed)
    }

    public static function remove(): void
    {
        // Clean up when plugin is removed
    }
}

