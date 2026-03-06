<?php

namespace Botble\FebestIntegration\Providers;

use Botble\Base\Facades\DashboardMenu;
use Botble\Base\Supports\DashboardMenuItem;
use Botble\Base\Supports\ServiceProvider;
use Botble\Base\Traits\LoadAndPublishDataTrait;
use Botble\FebestIntegration\Services\FebestAuth;
use Botble\FebestIntegration\Services\FebestClient;
use Botble\FebestIntegration\Services\FebestFacade;
use Botble\FebestIntegration\Services\FebestInventory;
use Botble\FebestIntegration\Services\FebestPrice;
use Botble\FebestIntegration\Services\FebestSyncService;
use Botble\FebestIntegration\Services\VpicApiService;
use Botble\FebestIntegration\Services\VpicSyncService;
use Botble\Shortcode\Compilers\Shortcode;
use Botble\Shortcode\Forms\ShortcodeForm;
use Botble\Base\Forms\FieldOptions\NumberFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\NumberField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Theme\Facades\Theme;
use Illuminate\Support\Facades\Event;

class FebestServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;

    public function register(): void
    {
        // Register FEBEST services as singletons
        $this->app->singleton(FebestAuth::class);
        $this->app->singleton(FebestClient::class);
        $this->app->singleton(FebestInventory::class);
        $this->app->singleton(FebestPrice::class);
        $this->app->singleton(FebestFacade::class);
        $this->app->singleton(FebestSyncService::class);
        
        // Register vPIC services as singletons
        $this->app->singleton(VpicApiService::class);
        $this->app->singleton(VpicSyncService::class);
    }

    public function boot(): void
    {
        $this
            ->setNamespace('plugins/febest-integration')
            ->loadHelpers()
            ->loadAndPublishConfigurations(['febest'])
            ->loadRoutes()
            ->loadAndPublishViews()
            ->loadAndPublishTranslations()
            ->loadMigrations()
            ->publishAssets();

        // Override config with database settings
        $this->overrideConfigFromDatabase();

        // Register admin menu
        $this->registerAdminMenu();

        // Register cart validation events if FEBEST is enabled
        if (config('plugins.febest-integration.febest.enabled', false) 
            && config('plugins.febest-integration.febest.inventory_enabled', true)) {
            $this->registerCartValidation();
        }

        // Register shortcodes
        $this->registerShortcodes();
    }

    /**
     * Override config values from database settings
     */
    protected function overrideConfigFromDatabase(): void
    {
        $this->app->booted(function () {
            $febestConfig = config('plugins.febest-integration.febest', []);
            
            // Override with database settings if available
            config()->set([
                'plugins.febest-integration.febest.base_url' => setting('febest_base_url', $febestConfig['base_url'] ?? ''),
                'plugins.febest-integration.febest.user' => setting('febest_user', $febestConfig['user'] ?? ''),
                'plugins.febest-integration.febest.password' => setting('febest_password', $febestConfig['password'] ?? ''),
                'plugins.febest-integration.febest.enabled' => (bool) setting('febest_enabled', $febestConfig['enabled'] ?? false),
                'plugins.febest-integration.febest.catalog_mode' => setting('febest_catalog_mode', $febestConfig['catalog_mode'] ?? 'db'),
                'plugins.febest-integration.febest.price_enabled' => (bool) setting('febest_price_enabled', $febestConfig['price_enabled'] ?? true),
                'plugins.febest-integration.febest.inventory_enabled' => (bool) setting('febest_inventory_enabled', $febestConfig['inventory_enabled'] ?? true),
                'plugins.febest-integration.febest.warehouses_enabled' => array_filter(
                    explode(',', setting('febest_warehouses', implode(',', $febestConfig['warehouses_enabled'] ?? [])))
                ),
                'plugins.febest-integration.febest.strategy_stock' => setting('febest_stock_strategy', $febestConfig['strategy_stock'] ?? 'priority'),
                'plugins.febest-integration.febest.priority_warehouses' => array_filter(
                    explode(',', setting('febest_priority_warehouses', implode(',', $febestConfig['priority_warehouses'] ?? [])))
                ),
                'plugins.febest-integration.febest.cache_ttl_price_minutes' => (int) setting('febest_cache_ttl_price_minutes', $febestConfig['cache_ttl_price_minutes'] ?? 30),
                'plugins.febest-integration.febest.cache_ttl_stock_minutes' => (int) setting('febest_cache_ttl_stock_minutes', $febestConfig['cache_ttl_stock_minutes'] ?? 10),
                'plugins.febest-integration.febest.timeout' => (int) setting('febest_timeout', $febestConfig['timeout'] ?? 30),
                'plugins.febest-integration.febest.retry_attempts' => (int) setting('febest_retry_attempts', $febestConfig['retry_attempts'] ?? 1),
            ]);
        });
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
                        ->id('cms-plugins-febest-integration')
                        ->priority(200)
                        ->name('FEBEST Integration')
                        ->icon('ti ti-api')
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-febest-integration-dashboard')
                        ->parentId('cms-plugins-febest-integration')
                        ->priority(5)
                        ->name('Dashboard')
                        ->icon('ti ti-dashboard')
                        ->route('febest-integration.dashboard')
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-febest-integration-settings')
                        ->parentId('cms-plugins-febest-integration')
                        ->priority(10)
                        ->name('Settings')
                        ->icon('ti ti-settings')
                        ->route('febest-integration.settings')
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-febest-integration-skus')
                        ->parentId('cms-plugins-febest-integration')
                        ->priority(20)
                        ->name('SKU Management')
                        ->icon('ti ti-list')
                        ->route('febest-integration.skus.index')
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-febest-integration-sku-fitments')
                        ->parentId('cms-plugins-febest-integration')
                        ->priority(25)
                        ->name('SKU Fitment Mapping')
                        ->icon('ti ti-link')
                        ->route('febest-integration.sku-fitments.index')
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-febest-integration-products')
                        ->parentId('cms-plugins-febest-integration')
                        ->priority(30)
                        ->name('Local Products')
                        ->icon('ti ti-package')
                        ->route('febest-integration.products.index')
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-febest-integration-bundle-products')
                        ->parentId('cms-plugins-febest-integration')
                        ->priority(35)
                        ->name('Bundle Products')
                        ->icon('ti ti-package-off')
                        ->route('febest-integration.bundle-products.index')
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-febest-integration-sync')
                        ->parentId('cms-plugins-febest-integration')
                        ->priority(40)
                        ->name('Sync Products')
                        ->icon('ti ti-refresh')
                        ->route('febest-integration.sync.index')
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-febest-integration-vpic-sync')
                        ->parentId('cms-plugins-febest-integration')
                        ->priority(45)
                        ->name('Sync Car Data (vPIC)')
                        ->icon('ti ti-car')
                        ->route('febest-integration.vpic-sync.index')
                );
        });
    }

    /**
     * Register cart validation hooks
     */
    protected function registerCartValidation(): void
    {
        // Hook for stock validation when adding to cart
        Event::listen('cart.added', function ($cartItem) {
            $this->validateCartItemStock($cartItem);
        });

        // Hook for stock validation when updating cart
        Event::listen('cart.updated', function ($cartItem) {
            $this->validateCartItemStock($cartItem);
        });

        // Hook for validation before checkout
        Event::listen('ecommerce_before_add_to_cart', function ($product) {
            $this->validateProductStock($product);
        });
    }

    /**
     * Validate cart item stock
     */
    protected function validateCartItemStock($cartItem): void
    {
        try {
            $sku = $this->extractSkuFromCartItem($cartItem);
            
            if (!$sku) {
                return;
            }

            $inventory = app(FebestInventory::class);
            $stockData = $inventory->getStockForSku($sku);
            
            $stockByWarehouse = [];
            foreach ($stockData as $warehouse => $warehouseStock) {
                if (isset($warehouseStock[$sku])) {
                    $stockByWarehouse[$warehouse] = (int) $warehouseStock[$sku];
                }
            }

            $stockTotal = \Botble\FebestIntegration\Helpers\FebestStockResolver::resolve($stockByWarehouse);
            $requestedQty = $cartItem->qty ?? 1;

            if ($stockTotal < $requestedQty) {
                throw new \Exception("Stock not enough. Available: {$stockTotal}, Requested: {$requestedQty}");
            }
        } catch (\Exception $e) {
            // Log error but don't break cart flow if validation fails
            \Log::warning('FEBEST cart validation failed', [
                'error' => $e->getMessage(),
                'cart_item' => $cartItem->id ?? null,
            ]);
        }
    }

    /**
     * Validate product stock before adding to cart
     */
    protected function validateProductStock($product): void
    {
        try {
            $sku = $this->extractSkuFromProduct($product);
            
            if (!$sku) {
                return;
            }

            $inventory = app(FebestInventory::class);
            $stockData = $inventory->getStockForSku($sku);
            
            $stockByWarehouse = [];
            foreach ($stockData as $warehouse => $warehouseStock) {
                if (isset($warehouseStock[$sku])) {
                    $stockByWarehouse[$warehouse] = (int) $warehouseStock[$sku];
                }
            }

            $stockTotal = \Botble\FebestIntegration\Helpers\FebestStockResolver::resolve($stockByWarehouse);

            if ($stockTotal <= 0) {
                throw new \Exception("Product is out of stock");
            }
        } catch (\Exception $e) {
            // Re-throw to be handled by cart controller
            throw $e;
        }
    }

    /**
     * Extract SKU from cart item
     */
    protected function extractSkuFromCartItem($cartItem): ?string
    {
        // Try to get SKU from cart item options
        if (isset($cartItem->options['sku'])) {
            return $cartItem->options['sku'];
        }

        // Try to get SKU from product model
        if (isset($cartItem->id)) {
            $catalogMode = config('plugins.febest-integration.febest.catalog_mode', 'db');
            
            if ($catalogMode === 'db') {
                $product = \Botble\FebestIntegration\Models\ProductLocal::find($cartItem->id);
                return $product?->sku_febest;
            } else {
                $product = \Botble\FebestIntegration\Models\FebestSku::find($cartItem->id);
                return $product?->sku;
            }
        }

        return null;
    }

    /**
     * Extract SKU from product model
     */
    protected function extractSkuFromProduct($product): ?string
    {
        if (!$product) {
            return null;
        }

        // Check if product has sku_febest (MODE_A_DB_CATALOG)
        if (isset($product->sku_febest)) {
            return $product->sku_febest;
        }

        // Check if product has sku (MODE_B_API_CATALOG)
        if (isset($product->sku)) {
            return $product->sku;
        }

        // Try to get from attributes
        if (method_exists($product, 'getAttribute')) {
            return $product->getAttribute('sku_febest') ?? $product->getAttribute('sku');
        }

        return null;
    }

    /**
     * Register shortcodes for bundle products
     */
    protected function registerShortcodes(): void
    {
        $this->app->booted(function () {
            if (function_exists('add_shortcode') && is_plugin_active('ecommerce')) {
                // Register bundle products shortcode
                add_shortcode(
                    'bundle-products',
                    __('Bundle Products'),
                    __('Display bundle products grouped by vehicle compatibility'),
                    function (Shortcode $shortcode) {
                        return view('plugins/febest-integration::shortcodes.bundle-products', [
                            'shortcode' => $shortcode,
                        ])->render();
                    }
                );

                if (function_exists('shortcode')) {
                    shortcode()->setAdminConfig('bundle-products', function (array $attributes) {
                        return ShortcodeForm::createFromArray($attributes)
                            ->add(
                                'title',
                                TextField::class,
                                TextFieldOption::make()
                                    ->label(__('Title'))
                                    ->value($attributes['title'] ?? __('Bundle Products'))
                            )
                            ->add(
                                'subtitle',
                                TextField::class,
                                TextFieldOption::make()
                                    ->label(__('Subtitle'))
                                    ->value($attributes['subtitle'] ?? '')
                            )
                            ->add(
                                'limit',
                                NumberField::class,
                                NumberFieldOption::make()
                                    ->label(__('Limit'))
                                    ->value($attributes['limit'] ?? 8)
                                    ->helperText(__('Number of bundle products to display'))
                            )
                            ->add(
                                'columns',
                                SelectField::class,
                                SelectFieldOption::make()
                                    ->label(__('Columns'))
                                    ->choices([
                                        '2' => '2',
                                        '3' => '3',
                                        '4' => '4',
                                        '6' => '6',
                                    ])
                                    ->selected($attributes['columns'] ?? '4')
                            )
                            ->add(
                                'order_by',
                                SelectField::class,
                                SelectFieldOption::make()
                                    ->label(__('Order By'))
                                    ->choices([
                                        'created_at' => __('Created Date'),
                                        'name' => __('Name'),
                                        'order' => __('Order'),
                                    ])
                                    ->selected($attributes['order_by'] ?? 'created_at')
                            )
                            ->add(
                                'order',
                                SelectField::class,
                                SelectFieldOption::make()
                                    ->label(__('Order'))
                                    ->choices([
                                        'desc' => __('Descending'),
                                        'asc' => __('Ascending'),
                                    ])
                                    ->selected($attributes['order'] ?? 'desc')
                            );
                    });
                }
            }
        });
    }
}


