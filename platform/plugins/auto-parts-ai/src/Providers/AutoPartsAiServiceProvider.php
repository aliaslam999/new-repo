<?php

namespace Botble\AutoPartsAi\Providers;

use Botble\Base\Supports\ServiceProvider;
use Botble\Base\Traits\LoadAndPublishDataTrait;
use Botble\Base\Facades\DashboardMenu;
use Botble\AutoPartsAi\Models\AutoPartsAi;
use Illuminate\Support\Facades\Route;
use Botble\Base\Facades\Assets; 

class AutoPartsAiServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;

    public function boot(): void
    {
        $this
            ->setNamespace('plugins/auto-parts-ai')
            ->loadHelpers()
            ->loadAndPublishConfigurations(['permissions'])
            ->loadAndPublishTranslations()
            ->loadRoutes()
            ->loadAndPublishViews()
            ->loadMigrations();

        if (defined('LANGUAGE_ADVANCED_MODULE_SCREEN_NAME')) {
            \Botble\LanguageAdvanced\Supports\LanguageAdvancedManager::registerModule(AutoPartsAi::class, [
                'name',
            ]);
        }

        $this->app->booted(function () {
            add_action(BASE_ACTION_ENQUEUE_SCRIPTS, function () {
                if (! in_array(Route::currentRouteName(), ['auto-parts-ai.create', 'auto-parts-ai.edit'])) {
                    return;
                }

                Assets::addScriptsDirectly([
                    'vendor/core/plugins/auto-parts-ai/js/conditional-input.js',
                ]);
            }, 20);  // Priority 20 is common/default
        });

        $this->publishes([
            __DIR__ . '/../../resources/assets' => public_path('vendor/core/plugins/auto-parts-ai'),
        ], 'auto-parts-ai-public');

        DashboardMenu::default()->beforeRetrieving(function () {
            DashboardMenu::registerItem([
                'id' => 'cms-plugins-auto-parts-ai',  // no spaces
                'priority' => 5,
                'parent_id' => null,
                'name' => 'Auto Parts AI',  // no spaces
                'icon' => 'ti ti-box',
                'url' => route('auto-parts-ai.index'),
                'permissions' => ['auto-parts-ai.index'],
            ]);
        });
    }
}
