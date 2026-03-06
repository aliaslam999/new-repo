<?php

namespace Botble\AutoPartsAi;

use Illuminate\Support\Facades\Schema;
use Botble\PluginManagement\Abstracts\PluginOperationAbstract;

class Plugin extends PluginOperationAbstract
{
    public static function remove(): void
    {
        Schema::dropIfExists('Auto Parts Ais');
        Schema::dropIfExists('Auto Parts Ais_translations');
    }
}
