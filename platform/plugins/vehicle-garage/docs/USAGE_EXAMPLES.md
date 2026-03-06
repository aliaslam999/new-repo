# Usage Examples

This guide provides simple, practical examples for using the Vehicle Garage plugin features.

## What You Can Do

- Show products that fit a selected vehicle
- Search products by OEM part number
- Search products by analog/cross-reference number
- Display vehicle selection in header
- Use autocomplete for brands and part numbers

## Basic Examples

### Example 1: Show Products for Selected Vehicle

When a user selects their vehicle, you can filter products to show only compatible ones:

**Simple way:**
```php
use Botble\Ecommerce\Models\Product;
use Botble\VehicleGarage\Helpers\SelectedVehicle;

$products = Product::query()
    ->where('status', BaseStatusEnum::PUBLISHED)
    ->forVehicle(SelectedVehicle::id())
    ->get();
```

**What this does:**
- Gets the vehicle the user selected
- Shows only products that fit that vehicle
- Also shows universal products (if enabled in settings)

### Example 2: Show Products with Fitment Status

If you want to know which products fit directly vs. universally:

```php
use Botble\VehicleGarage\Helpers\BatchFitmentHelper;
use Botble\Ecommerce\Models\Product;

$vehicleId = SelectedVehicle::id();

$products = BatchFitmentHelper::getProductsWithFitment(
    Product::query()->where('status', BaseStatusEnum::PUBLISHED),
    $vehicleId,
    false, // strict mode
    true   // allow universal products
)->get();
```

**What you get:**
- Each product has `fits_direct` (1 if fits directly, 0 if not)
- Each product has `fits_universal` (1 if universal, 0 if not)
- Products are sorted: direct fit first, then universal, then others

### Example 3: Search by OEM Part Number

When a user searches by OEM number (like "4605C428"):

```php
use Botble\VehicleGarage\Models\OemRef;
use Botble\VehicleGarage\Helpers\PartNumberNormalizer;

$oemNumber = $request->input('oem_number');
$brand = $request->input('brand'); // optional

// Normalize the part number (removes spaces, converts to uppercase)
$normalized = PartNumberNormalizer::normalize($oemNumber);

// Find products with this OEM number
$oemRefs = OemRef::query();
if ($brand) {
    $oemRefs->byBrand($brand);
}
$productIds = $oemRefs->byOemNumber($normalized)->pluck('product_id');

// Get the products
$products = Product::whereIn('id', $productIds)->get();
```

**What this does:**
- Takes user input like " 4605 C428 " and converts it to "4605C428"
- Finds all products that have this OEM number
- Optionally filters by brand

### Example 4: Search by Analog/Cross-Reference Number

Similar to OEM search, but for analog numbers:

```php
use Botble\VehicleGarage\Models\CrossRef;
use Botble\VehicleGarage\Helpers\PartNumberNormalizer;

$refNumber = $request->input('ref_number');
$brand = $request->input('brand'); // optional

// Normalize the part number
$normalized = PartNumberNormalizer::normalize($refNumber);

// Find products with this analog number
$crossRefs = CrossRef::query();
if ($brand) {
    $crossRefs->byBrand($brand);
}
$productIds = $crossRefs->byRefNumber($normalized)->pluck('product_id');

// Get the products
$products = Product::whereIn('id', $productIds)->get();
```

## Frontend Examples

### Example 5: Brand Autocomplete

Help users find brands as they type:

```javascript
// When user types in brand field
fetch('/api/brands/oem?q=mi')
    .then(response => response.json())
    .then(brands => {
        // Show suggestions: ["MITSUBISHI", "MINI", ...]
        displayBrandSuggestions(brands);
    });
```

**What this does:**
- User types "mi"
- Shows brands starting with "mi" (like MITSUBISHI, MINI)
- Returns up to 20 suggestions

### Example 6: Part Number Suggestions

After user selects a brand, suggest part numbers:

```javascript
// User selected brand "MITSUBISHI" and typed "460"
fetch('/api/suggest/oem?brand=MITSUBISHI&q=460')
    .then(response => response.json())
    .then(suggestions => {
        // Shows: ["4605C428", "4605-C428", "4605C429", ...]
        displayPartNumberSuggestions(suggestions);
    });
```

**What this does:**
- User selects brand first
- As they type part number, shows matching suggestions
- All suggestions are normalized (no spaces, uppercase)

## Part Number Normalization

The plugin automatically normalizes part numbers to make searching easier:

**What normalization does:**
- Removes all spaces: `" 4605 C428 "` → `"4605C428"`
- Converts to uppercase: `"z51f"` → `"Z51F"`
- Keeps dashes: `"97-00399"` → `"97-00399"`
- Fixes multiple dashes: `"97--00399"` → `"97-00399"`

**Examples:**
- Input: `" 0 2 7 6 - z51f "` → Output: `"0276-Z51F"`
- Input: `" 4605 C428 "` → Output: `"4605C428"`
- Input: `"97 - 00399"` → Output: `"97-00399"`

**Why this matters:**
- Users can type part numbers in any format
- System finds matches even if format is different
- More reliable search results

## Complete Search Example

Here's a complete search function that handles all search types:

```php
public function search(Request $request)
{
    $mode = $request->input('mode', 'sku'); // 'sku', 'oem', or 'analog'
    $query = $request->input('q', '');
    $brand = $request->input('brand', '');
    
    $vehicleId = SelectedVehicle::id();
    
    $productIds = collect();
    
    if ($mode === 'oem' && !empty($query)) {
        // Search by OEM number
        $normalized = PartNumberNormalizer::normalize($query);
        $oemRefs = OemRef::query();
        if ($brand) {
            $oemRefs->byBrand($brand);
        }
        $productIds = $oemRefs->byOemNumber($normalized)->pluck('product_id');
        
    } elseif ($mode === 'analog' && !empty($query)) {
        // Search by analog number
        $normalized = PartNumberNormalizer::normalize($query);
        $crossRefs = CrossRef::query();
        if ($brand) {
            $crossRefs->byBrand($brand);
        }
        $productIds = $crossRefs->byRefNumber($normalized)->pluck('product_id');
        
    } else {
        // Search by SKU or part number
        $normalized = PartNumberNormalizer::normalize($query);
        $productIds = Product::where('sku', 'LIKE', '%' . $normalized . '%')
            ->orWhere('part_number', 'LIKE', '%' . $normalized . '%')
            ->pluck('id');
    }
    
    if ($productIds->isEmpty()) {
        return collect(); // No products found
    }
    
    // Get products with fitment information
    $products = BatchFitmentHelper::getProductsWithFitment(
        Product::query()
            ->where('status', BaseStatusEnum::PUBLISHED)
            ->where('is_variation', false)
            ->whereIn('id', $productIds),
        $vehicleId,
        false, // strict mode
        true   // allow universal
    )->get();
    
    return $products;
}
```

**What this does:**
- Handles three search modes: SKU, OEM, and Analog
- Normalizes all part numbers automatically
- Returns products with fitment status
- Shows which products fit the selected vehicle

## Tips

1. **Always normalize part numbers** - Use `PartNumberNormalizer::normalize()` before searching
2. **Use batch fitment helper** - Prevents slow queries when showing many products
3. **Enable autocomplete** - Makes it easier for users to find brands and part numbers
4. **Show fitment status** - Let users know which products fit their vehicle directly vs. universally

## Need More Help?

- See `AUTOCOMPLETE_GUIDE.md` for detailed autocomplete setup
- Check the main `README.md` for API endpoints and configuration
- Review the code in `src/Helpers/` for more advanced usage
