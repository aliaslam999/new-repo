<?php

namespace Botble\VehicleGarage\Providers;

use Botble\Base\Facades\DashboardMenu;
use Botble\Base\Supports\DashboardMenuItem;
use Botble\Base\Supports\ServiceProvider;
use Botble\Base\Traits\LoadAndPublishDataTrait;
use Botble\Base\Forms\FieldOptions\NumberFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\NumberField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Ecommerce\Models\Product;
use Botble\Ecommerce\Models\ProductCategory;
use Botble\Ecommerce\Models\Brand;
use Botble\Shortcode\Compilers\Shortcode;
use Botble\Shortcode\Forms\ShortcodeForm;
use Botble\VehicleGarage\Helpers\SelectedVehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class VehicleGarageServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;

    public function register(): void
    {
        // Register services if needed
    }

    public function boot(): void
    {
        $this
            ->setNamespace('plugins/vehicle-garage')
            ->loadHelpers()
            ->loadAndPublishConfigurations(['vehicle'])
            ->loadRoutes()
            ->loadAndPublishViews()
            ->loadAndPublishTranslations()
            ->loadMigrations()
            ->publishAssets();

        // Register Product scope
        $this->registerProductScope();

        // Register shortcode
        $this->registerShortcode();

        // Register admin menu
        $this->registerAdminMenu();

        // Share selected vehicle to all views
        $this->app['view']->composer('*', function ($view) {
            $view->with('selectedVehicle', SelectedVehicle::get());
        });
    }

    /**
     * Register Product scope for vehicle filtering
     */
    protected function registerProductScope(): void
    {
        // Register as macro so it can be called as forVehicle
        Builder::macro('forVehicle', function (?int $vehicleId = null) {
            $query = $this;
            // Read from database setting first, fallback to config
            $vehicleFilterEnabled = setting('vehicle_garage_vehicle_filter_enabled', 
                config('plugins.vehicle-garage.vehicle.vehicle_filter_enabled', true));
            
            if (!$vehicleFilterEnabled) {
                return $query;
            }

            $vehicleId = $vehicleId ?? SelectedVehicle::id();

            if ($vehicleId === null) {
                // If no vehicle selected and strict mode is off, show all products
                $strictMode = setting('vehicle_garage_strict_mode', 
                    config('plugins.vehicle-garage.vehicle.strict_mode', false));
                
                if (!$strictMode) {
                    return $query;
                }
                // If strict mode is on but no vehicle selected, show nothing
                return $query->whereRaw('1 = 0');
            }

            $strictMode = setting('vehicle_garage_strict_mode', 
                config('plugins.vehicle-garage.vehicle.strict_mode', false));
            $allowUniversal = setting('vehicle_garage_allow_universal_products', 
                config('plugins.vehicle-garage.vehicle.allow_universal_products', true));

            return $query->where(function ($q) use ($vehicleId, $strictMode, $allowUniversal) {
                // Products with fitments for this vehicle
                $q->whereExists(function ($subQuery) use ($vehicleId) {
                    $subQuery->select(DB::raw(1))
                        ->from('product_fitments')
                        ->whereColumn('product_fitments.product_id', 'ec_products.id')
                        ->where('product_fitments.vehicle_id', $vehicleId);
                });

                // If not strict mode and universal products allowed, include products without fitments
                if (!$strictMode && $allowUniversal) {
                    $q->orWhereNotExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))
                            ->from('product_fitments')
                            ->whereColumn('product_fitments.product_id', 'ec_products.id');
                    });
                }
            });
        });
    }

    /**
     * Register shortcode handler
     */
    protected function registerShortcode(): void
    {
        // Register shortcode using Botble's shortcode system
        $this->app->booted(function () {
            if (function_exists('add_shortcode') && is_plugin_active('ecommerce')) {
                add_shortcode(
                    'products_by_vehicle',
                    __('Products by Vehicle'),
                    __('Display products compatible with selected vehicle'),
                    function (Shortcode $shortcode) {
                        return view('plugins/vehicle-garage::shortcodes.products-by-vehicle', [
                            'shortcode' => $shortcode,
                        ])->render();
                    }
                );

                if (function_exists('shortcode')) {
                    shortcode()->setAdminConfig('products_by_vehicle', function (array $attributes) {
                        $categories = ProductCategory::query()
                            ->where('status', \Botble\Base\Enums\BaseStatusEnum::PUBLISHED)
                            ->pluck('name', 'id')
                            ->prepend(__('-- Select --'), '');

                        $brands = Brand::query()
                            ->where('status', \Botble\Base\Enums\BaseStatusEnum::PUBLISHED)
                            ->pluck('name', 'id')
                            ->prepend(__('-- Select --'), '');

                        return ShortcodeForm::createFromArray($attributes)
                            ->add(
                                'limit',
                                NumberField::class,
                                NumberFieldOption::make()
                                    ->label(__('Limit'))
                                    ->value($attributes['limit'] ?? 12)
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
                                'category_id',
                                SelectField::class,
                                SelectFieldOption::make()
                                    ->label(__('Category'))
                                    ->choices($categories)
                                    ->selected($attributes['category_id'] ?? '')
                            )
                            ->add(
                                'brand_id',
                                SelectField::class,
                                SelectFieldOption::make()
                                    ->label(__('Brand'))
                                    ->choices($brands)
                                    ->selected($attributes['brand_id'] ?? '')
                            )
                            ->add(
                                'order_by',
                                SelectField::class,
                                SelectFieldOption::make()
                                    ->label(__('Order By'))
                                    ->choices([
                                        'created_at' => __('Created Date'),
                                        'price' => __('Price'),
                                        'name' => __('Name'),
                                        'views' => __('Views'),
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

    /**
     * Register admin menu items
     */
    protected function registerAdminMenu(): void
    {
        DashboardMenu::default()->beforeRetrieving(function (): void {
            DashboardMenu::make()
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-vehicle-garage')
                        ->priority(200)
                        ->name('Vehicle Garage')
                        ->icon('ti ti-car')
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-vehicle-garage-vehicles')
                        ->parentId('cms-plugins-vehicle-garage')
                        ->priority(5)
                        ->name('Vehicles')
                        ->icon('ti ti-car')
                        ->route('vehicle-garage.vehicles.index')
                )
                ->registerItem(
                    DashboardMenuItem::make()
                        ->id('cms-plugins-vehicle-garage-settings')
                        ->parentId('cms-plugins-vehicle-garage')
                        ->priority(10)
                        ->name('Settings')
                        ->icon('ti ti-settings')
                        ->route('vehicle-garage.settings')
                );
        });
    }
}

