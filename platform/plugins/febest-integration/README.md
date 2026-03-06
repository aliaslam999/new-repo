# FEBEST Integration Plugin

FEBEST API v2 integration for product catalog, pricing, and inventory management.

## Features

- **Dual Catalog Modes**:
  - **DB Mode**: Products from local database with optional FEBEST price/stock enrichment
  - **API Mode**: Products from managed SKU list with FEBEST price/stock data

- **Price & Inventory Sync**: Real-time price and stock availability from FEBEST API
- **Stock Strategy**: Configurable stock calculation (sum or priority-based)
- **Cart Validation**: Automatic stock validation when adding items to cart
- **Caching**: Configurable cache TTL for price and inventory data
- **Admin Interface**: Manage settings, SKUs, and local products from admin panel

## Installation

1. The plugin is located in `platform/plugins/febest-integration/`
2. Activate the plugin from Admin Panel → Plugins
3. Run migrations: `php artisan migrate`

## Configuration

### Environment Variables

Add these to your `.env` file:

```env
FEBEST_BASE_URL=https://sandbox-api.febest.eu/api-v2
FEBEST_USER=your-email@example.com
FEBEST_PASSWORD=your-password
FEBEST_ENABLED=true
FEBEST_CATALOG_MODE=db
FEBEST_PRICE_ENABLED=true
FEBEST_INVENTORY_ENABLED=true
FEBEST_WAREHOUSES=EE,EE-Backorder
FEBEST_STOCK_STRATEGY=priority
FEBEST_PRIORITY_WAREHOUSES=EE,EE-Backorder
FEBEST_CACHE_TTL_PRICE_MINUTES=30
FEBEST_CACHE_TTL_STOCK_MINUTES=10
```

### Configuration Options

- **base_url**: FEBEST API base URL (production or sandbox)
- **user**: FEBEST API username (email)
- **password**: FEBEST API password
- **enabled**: Enable/disable FEBEST integration
- **catalog_mode**: `db` (local products) or `api` (SKU list)
- **price_enabled**: Enable price sync from FEBEST
- **inventory_enabled**: Enable inventory sync from FEBEST
- **warehouses_enabled**: Comma-separated list of warehouse codes
- **strategy_stock**: `sum` (sum all warehouses) or `priority` (first available)
- **priority_warehouses**: Comma-separated priority order for stock calculation
- **cache_ttl_price_minutes**: Cache TTL for price data (default: 30)
- **cache_ttl_stock_minutes**: Cache TTL for stock data (default: 10)

## Usage

### Import SKUs (API Mode)

For API catalog mode, import SKUs from CSV:

```bash
php artisan febest:import-skus storage/app/febest_skus.csv
```

CSV format:
```csv
sku,name,slug,image_url,is_active
TAB-226,Product Name,product-slug,https://example.com/image.jpg,1
MCP-001,Another Product,another-slug,https://example.com/image2.jpg,1
```

### Switch Catalog Mode

1. Go to Admin Panel → FEBEST Integration → Settings
2. Change `Catalog Mode` to `db` or `api`
3. Save settings

### Access Storefront

- Product listing: `/shop`
- Product detail: `/shop/{slug}`

## API Response Format

Products returned by the storefront have this structure:

```json
{
  "id": 1,
  "sku": "TAB-226",
  "name": "Product Name",
  "slug": "product-slug",
  "image_url": "https://example.com/image.jpg",
  "description": "Product description",
  "price": 12.35,
  "rrp": 17.23,
  "stock_total": 97,
  "stock_by_warehouse": {
    "EE": 97,
    "EE-Backorder": 59
  },
  "availability_label": "in_stock"
}
```

## Security

- FEBEST tokens are never exposed in Blade templates, JavaScript, or API responses
- All API calls are server-side only
- Automatic token refresh on 401 errors
- Token caching with expiration handling

## Notes

- Always use SKU filters when calling FEBEST API (unfiltered requests may be rate-limited)
- Price data does not include VAT
- Stock strategy `priority` uses the first warehouse with stock > 0 in priority order
- Stock strategy `sum` adds stock from all enabled warehouses

