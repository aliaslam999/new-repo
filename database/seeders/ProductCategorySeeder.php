<?php

namespace Database\Seeders;

use Botble\Base\Supports\BaseSeeder;
use Botble\Ecommerce\Models\ProductCategory;
use Botble\Slug\Facades\SlugHelper;
use Illuminate\Support\Arr;

class ProductCategorySeeder extends BaseSeeder
{
    public function run(): void
    {
        $this->uploadFiles('product-categories');

        $categories = [
            [
                'name' => 'Brake System',
                'icon' => 'far fa-circle-stop',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Brake Pads'],
                    ['name' => 'Brake Discs'],
                    ['name' => 'Brake Calipers'],
                    ['name' => 'Brake Shoes'],
                    ['name' => 'Brake Drums'],
                    ['name' => 'Brake Hoses'],
                    ['name' => 'Brake Master Cylinder'],
                    ['name' => 'ABS Sensors'],
                ],
            ],
            [
                'name' => 'Filters',
                'icon' => 'far fa-filter',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Oil Filter'],
                    ['name' => 'Air Filter'],
                    ['name' => 'Cabin Air Filter'],
                    ['name' => 'Fuel Filter'],
                    ['name' => 'Hydraulic Filter'],
                ],
            ],
            [
                'name' => 'Engine Parts',
                'icon' => 'far fa-cog',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Engine Mount'],
                    ['name' => 'Gaskets'],
                    ['name' => 'Timing Belt'],
                    ['name' => 'Timing Chain'],
                    ['name' => 'Drive Belt'],
                    ['name' => 'Crankshaft Pulley'],
                    ['name' => 'Cylinder Head'],
                    ['name' => 'Pistons'],
                    ['name' => 'Valves'],
                ],
            ],
            [
                'name' => 'Fuel System',
                'icon' => 'far fa-gas-pump',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Fuel Pump'],
                    ['name' => 'Fuel Injector'],
                    ['name' => 'Fuel Pressure Regulator'],
                    ['name' => 'Fuel Tank'],
                    ['name' => 'Throttle Body'],
                    ['name' => 'Carburetor Parts'],
                ],
            ],
            [
                'name' => 'Exhaust System',
                'icon' => 'far fa-pipe-smoking',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Catalytic Converter'],
                    ['name' => 'Muffler'],
                    ['name' => 'Exhaust Pipe'],
                    ['name' => 'Exhaust Manifold'],
                    ['name' => 'Lambda Sensor'],
                    ['name' => 'DPF Filter'],
                ],
            ],
            [
                'name' => 'Suspension',
                'icon' => 'far fa-car-side',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Shock Absorber'],
                    ['name' => 'Coil Spring'],
                    ['name' => 'Control Arm'],
                    ['name' => 'Ball Joint'],
                    ['name' => 'Stabilizer Link'],
                    ['name' => 'Suspension Bushing'],
                    ['name' => 'Wheel Bearing'],
                ],
            ],
            [
                'name' => 'Steering',
                'icon' => 'far fa-steering-wheel',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Tie Rod End'],
                    ['name' => 'Steering Rack'],
                    ['name' => 'Power Steering Pump'],
                    ['name' => 'Steering Column'],
                    ['name' => 'Hydraulic Hose'],
                ],
            ],
            [
                'name' => 'Transmission & Clutch',
                'icon' => 'far fa-gears',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Clutch Kit'],
                    ['name' => 'Flywheel'],
                    ['name' => 'Clutch Master Cylinder'],
                    ['name' => 'Gearbox'],
                    ['name' => 'Automatic Transmission Parts'],
                    ['name' => 'Drive Shaft'],
                    ['name' => 'CV Joint'],
                ],
            ],
            [
                'name' => 'Engine Cooling',
                'icon' => 'far fa-temperature-high',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Radiator'],
                    ['name' => 'Thermostat'],
                    ['name' => 'Cooling Fan'],
                    ['name' => 'Water Pump'],
                    ['name' => 'Expansion Tank'],
                    ['name' => 'Coolant Hose'],
                ],
            ],
            [
                'name' => 'Heating & Ventilation',
                'icon' => 'far fa-wind',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Heater Core'],
                    ['name' => 'Blower Motor'],
                    ['name' => 'Cabin Fan Resistor'],
                    ['name' => 'AC Compressor'],
                    ['name' => 'AC Condenser'],
                ],
            ],
            [
                'name' => 'Electrical System',
                'icon' => 'far fa-bolt',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Alternator'],
                    ['name' => 'Starter Motor'],
                    ['name' => 'Battery'],
                    ['name' => 'Ignition Coil'],
                    ['name' => 'Spark Plug'],
                    ['name' => 'Sensors'],
                    ['name' => 'Relays'],
                    ['name' => 'Control Units (ECU)'],
                ],
            ],
            [
                'name' => 'Lighting',
                'icon' => 'far fa-lightbulb',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Headlight'],
                    ['name' => 'Taillight'],
                    ['name' => 'Fog Light'],
                    ['name' => 'Indicator Light'],
                    ['name' => 'Interior Light'],
                    ['name' => 'Bulbs'],
                ],
            ],
            [
                'name' => 'Wipers & Washers',
                'icon' => 'far fa-windshield-wiper',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Wiper Blades'],
                    ['name' => 'Wiper Motor'],
                    ['name' => 'Washer Pump'],
                    ['name' => 'Washer Nozzle'],
                    ['name' => 'Washer Reservoir'],
                ],
            ],
            [
                'name' => 'Car Body & Interior',
                'icon' => 'far fa-car',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Bumper'],
                    ['name' => 'Fender'],
                    ['name' => 'Hood'],
                    ['name' => 'Mirror'],
                    ['name' => 'Door Parts'],
                    ['name' => 'Window Regulator'],
                    ['name' => 'Interior Trim'],
                    ['name' => 'Seat Parts'],
                ],
            ],
            [
                'name' => 'Oils & Fluids',
                'icon' => 'far fa-oil-can',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Engine Oil'],
                    ['name' => 'Transmission Oil'],
                    ['name' => 'Brake Fluid'],
                    ['name' => 'Coolant'],
                    ['name' => 'Power Steering Fluid'],
                    ['name' => 'Additives'],
                ],
            ],
            [
                'name' => 'Accessories',
                'icon' => 'far fa-star',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Floor Mats'],
                    ['name' => 'Car Covers'],
                    ['name' => 'Roof Racks'],
                    ['name' => 'Phone Holders'],
                    ['name' => 'Dash Cameras'],
                    ['name' => 'Car Care Products'],
                ],
            ],
            [
                'name' => 'Tools & Equipment',
                'icon' => 'far fa-toolbox',
                'is_featured' => true,
                'children' => [
                    ['name' => 'Hand Tools'],
                    ['name' => 'Diagnostic Tools'],
                    ['name' => 'Workshop Equipment'],
                    ['name' => 'Jacks'],
                    ['name' => 'Battery Chargers'],
                ],
            ],
        ];

        ProductCategory::query()->truncate();

        foreach ($categories as $index => $item) {
            $this->createCategoryItem($index, $item);
        }
    }

    protected function createCategoryItem(int $index, array $category, int $parentId = 0): void
    {
        $category['parent_id'] = $parentId;
        $category['order'] = $index;

        if (Arr::has($category, 'children')) {
            $children = $category['children'];
            unset($category['children']);
        } else {
            $children = [];
        }

        $createdCategory = ProductCategory::query()->create($category);

        SlugHelper::createSlug($createdCategory);

        if ($children) {
            foreach ($children as $childIndex => $child) {
                $this->createCategoryItem($childIndex, $child, $createdCategory->id);
            }
        }
    }
}
