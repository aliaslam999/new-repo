<?php

namespace Botble\TapPayment\Providers;

use Botble\Base\Facades\DashboardMenu;
use Botble\Base\Supports\DashboardMenuItem;
use Botble\Base\Supports\ServiceProvider;
use Botble\Base\Traits\LoadAndPublishDataTrait;

class TapPaymentServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (! is_plugin_active('payment')) {
            return;
        }

        $this
            ->setNamespace('plugins/tap-payment')
            ->loadHelpers()
            ->loadRoutes()
            ->loadAndPublishViews()
            ->loadAndPublishTranslations()
            ->publishAssets();

        // Load constants
        $this->loadConstants();

        // Register admin menu
        $this->registerAdminMenu();

        // Register hook service provider
        $this->app->register(HookServiceProvider::class);
    }

    /**
     * Load constants file
     */
    protected function loadConstants(): void
    {
        $constantsPath = __DIR__ . '/../../helpers/constants.php';
        if (file_exists($constantsPath)) {
            require_once $constantsPath;
        }
    }

    /**
     * Register admin menu items
     */
    protected function registerAdminMenu(): void
    {
        DashboardMenu::default()->beforeRetrieving(function (): void {
            DashboardMenu::make()
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-tap-payment')
                        ->priority(200)
                        ->name('Tap Payment')
                        ->icon('ti ti-credit-card')
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-tap-payment-settings')
                        ->parentId('cms-plugins-tap-payment')
                        ->priority(10)
                        ->name('Settings')
                        ->icon('ti ti-settings')
                        ->route('tap-payment.settings')
                );
        });
    }
}

