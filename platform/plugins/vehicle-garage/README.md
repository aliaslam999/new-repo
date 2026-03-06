# Vehicle Garage Plugin

Plugin for "My Vehicle / Garage" feature on automotive marketplace using Laravel + Botble/Wowy.

## Features

1. **Data Model & Migration**
   - `vehicles` - Vehicle data (make, model, generation, engine, year range)
   - `vehicle_user_garages` - Selected vehicle storage (guest & logged-in users)
   - `product_fitments` - Product-vehicle relationships with fitment types
   - `febest_oem_refs` - OEM part number references with normalized search
   - `febest_cross_refs` - Cross-reference/analog part number references

2. **Vehicle Selection UI**
   - Header component "My Vehicle" with Change/Remove buttons
   - Step-by-step modal selector (Make -> Model -> Generation -> Engine)
   - Session & cookie management for guests (30 days)
   - Database storage for logged-in users

3. **Filtering Logic**
   - Helper `SelectedVehicle::id()` to get current vehicle ID
   - Product scope `forVehicle()` for product filtering
   - Batch fitment computation (no N+1 queries)
   - Integrated with catalog, category, and search results

4. **Brand & Part Number Autocomplete**
   - OEM brand autocomplete endpoint
   - Analog brand autocomplete endpoint
   - Part number suggestions based on brand
   - Automatic part number normalization
   - Fast search with indexed normalized columns

5. **OEM/Analog Search**
   - Search products by OEM number
   - Search products by analog/cross-reference number
   - Normalized part number matching
   - Brand-filtered search

6. **Shortcode Integration**
   - Shortcode `[products_by_vehicle]` to display compatible products
   - Dynamic based on selected vehicle

7. **Import Tool**
   - Command: `php artisan fitment:import storage/app/fitment.csv`
   - CSV format: sku_febest, make, model, generation, engine, year_from, year_to

8. **Configuration**
   - `vehicle_filter_enabled` - Enable/disable filter
   - `strict_mode` - Show only products with fitments
   - `allow_universal_products` - Show universal products

## Installation

1. Plugin is located at `platform/plugins/vehicle-garage`

2. Activate the plugin through admin panel or run:
```bash
php artisan plugin:activate vehicle-garage
```

3. Run migrations:
```bash
php artisan migrate
```

## Usage

### 1. Display "My Vehicle" Header

Add to layout or view:
```blade
@include('plugins/vehicle-garage::components.my-vehicle-header')
@include('plugins/vehicle-garage::components.vehicle-selector-modal')
```

### 2. Filter Products in Controller

```php
use Botble\Ecommerce\Models\Product;
use Botble\VehicleGarage\Helpers\SelectedVehicle;

$products = Product::query()
    ->where('status', BaseStatusEnum::PUBLISHED)
    ->forVehicle(SelectedVehicle::id())
    ->get();
```

### 3. Using Shortcode

In admin panel, use shortcode:
```
[products_by_vehicle limit="12" columns="4" category_id="1"]
```

### 4. Import Fitment Data

Prepare CSV file with format:
```csv
sku_febest,make,model,generation,engine,year_from,year_to,position,notes
SKU001,Toyota,Camry,2020,2.5L,2020,2023,Front,Optional
```

Run command:
```bash
php artisan fitment:import storage/app/fitment.csv
```

## Configuration

Edit file `config/plugins/vehicle-garage/vehicle.php` or set environment variables:

```env
VEHICLE_FILTER_ENABLED=true
VEHICLE_STRICT_MODE=false
VEHICLE_ALLOW_UNIVERSAL=true
```

## API Endpoints

### Vehicle Selection
- `GET /api/vehicle/makes` - List of makes
- `GET /api/vehicle/models?make=Toyota` - List of models
- `GET /api/vehicle/generations?make=Toyota&model=Camry` - List of generations
- `GET /api/vehicle/engines?make=Toyota&model=Camry&generation=2020` - List of engines
- `GET /api/vehicle/vehicles?make=Toyota&model=Camry` - List of vehicles
- `POST /api/vehicle/select` - Set selected vehicle
- `GET /api/vehicle/selected` - Get selected vehicle
- `POST /api/vehicle/clear` - Clear selected vehicle

### Brand Autocomplete
- `GET /api/brands/oem?q=mi` - Get OEM brand suggestions
- `GET /api/brands/analog?q=rt` - Get analog brand suggestions

### Part Number Suggestions
- `GET /api/suggest/oem?brand=MITSUBISHI&q=460` - Get OEM number suggestions
- `GET /api/suggest/analog?brand=RTS&q=97-` - Get analog number suggestions

### Product Search
- `GET /api/search/products?mode=sku&q=SKU123` - Search by SKU
- `GET /api/search/products?mode=oem&q=4605C428&brand=MITSUBISHI` - Search by OEM
- `GET /api/search/products?mode=analog&q=97-00399&brand=RTS` - Search by analog

## File Structure

```
platform/plugins/vehicle-garage/
├── config/
│   └── vehicle.php
├── database/
│   └── migrations/
│       ├── 2025_01_01_000001_create_vehicles_table.php
│       ├── 2025_01_01_000002_create_vehicle_user_garages_table.php
│       └── 2025_01_01_000003_create_product_fitments_table.php
├── public/
│   ├── css/
│   │   └── vehicle-garage.css
│   └── js/
│       └── vehicle-garage.js
├── resources/
│   └── views/
│       ├── components/
│       │   ├── my-vehicle-header.blade.php
│       │   └── vehicle-selector-modal.blade.php
│       └── shortcodes/
│           ├── products-by-vehicle.blade.php
│           └── products-by-vehicle-admin-config.blade.php
├── routes/
│   └── web.php
├── src/
│   ├── Console/
│   │   └── Commands/
│   │       └── ImportFitmentCommand.php
│   ├── Helpers/
│   │   └── SelectedVehicle.php
│   ├── Http/
│   │   └── Controllers/
│   │       └── VehicleController.php
│   ├── Models/
│   │   ├── ProductFitment.php
│   │   ├── Vehicle.php
│   │   └── VehicleUserGarage.php
│   ├── Plugin.php
│   └── Providers/
│       └── VehicleGarageServiceProvider.php
└── plugin.json
```

## Batch Fitment Computation

To avoid N+1 queries, use `BatchFitmentHelper` for product listings:

```php
use Botble\VehicleGarage\Helpers\BatchFitmentHelper;
use Botble\Ecommerce\Models\Product;

$products = BatchFitmentHelper::getProductsWithFitment(
    Product::query()->where('status', BaseStatusEnum::PUBLISHED),
    $vehicleId,
    $strictMode,
    $allowUniversal
)->get();

// Each product has: fits_direct, fits_universal, fitment_sort
```

See `docs/USAGE_EXAMPLES.md` for more examples.

## Part Number Normalization

All part numbers are automatically normalized:
- Remove spaces and tabs
- Convert to uppercase
- Keep dashes
- Collapse multiple dashes

Examples:
- `" 0 2 7 6 - z51f "` → `"0276-Z51F"`
- `" 4605 C428 "` → `"4605C428"`

## Notes

- Plugin integrates with `febest-integration` if available
- Products without fitments are shown if `allow_universal_products = true` and `strict_mode = false`
- Vehicle selection stored in session (guest) and database (logged-in)
- Cookie for guests expires in 30 days (configurable)
- All autocomplete endpoints are cached for performance
- Batch fitment computation prevents N+1 queries

