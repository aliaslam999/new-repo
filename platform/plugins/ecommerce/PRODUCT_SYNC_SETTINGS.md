# Product Sync Settings - Dokumentasi

## Lokasi Setting

Setting untuk Product Sync disimpan di **database** dalam table `settings` dengan prefix `ecommerce_`.

## Cara Mengakses Setting

### 1. Via Admin Panel

1. Login ke Admin Panel
2. Buka **Settings** → **Ecommerce** → **Product Sync Settings**
3. Isi form:
   - **Enable Product Sync**: Aktifkan/nonaktifkan sync
   - **API URL**: URL endpoint API eksternal
   - **API Key**: API Key untuk autentikasi
   - **Timeout**: Timeout request (detik)
   - **Limit per Sync**: Jumlah produk per sync
   - **Enable Auto Sync**: Aktifkan sync otomatis
   - **Auto Sync Interval**: Interval sync otomatis (jam)

### 2. Via Code

```php
// Ambil setting dari database
$apiUrl = get_ecommerce_setting('product_sync_api_url', '');
$apiKey = get_ecommerce_setting('product_sync_api_key', '');
$timeout = get_ecommerce_setting('product_sync_timeout', 30);
$limit = get_ecommerce_setting('product_sync_limit', 100);
$enabled = get_ecommerce_setting('product_sync_enabled', false);
$autoEnabled = get_ecommerce_setting('product_sync_auto_enabled', false);
$autoInterval = get_ecommerce_setting('product_sync_auto_interval', 24);
```

### 3. Via Database Langsung

```sql
-- Lihat semua setting product sync
SELECT * FROM settings WHERE `key` LIKE 'ecommerce_product_sync%';

-- Update setting
UPDATE settings SET `value` = 'https://api.example.com' WHERE `key` = 'ecommerce_product_sync_api_url';
UPDATE settings SET `value` = 'your_api_key' WHERE `key` = 'ecommerce_product_sync_api_key';
```

## Key Setting di Database

Semua setting disimpan dengan prefix `ecommerce_`:

- `ecommerce_product_sync_enabled` - Enable/disable sync (0/1)
- `ecommerce_product_sync_api_url` - URL API
- `ecommerce_product_sync_api_key` - API Key
- `ecommerce_product_sync_timeout` - Timeout (detik)
- `ecommerce_product_sync_limit` - Limit per sync
- `ecommerce_product_sync_auto_enabled` - Enable auto sync (0/1)
- `ecommerce_product_sync_auto_interval` - Interval auto sync (jam)

## Cara Menggunakan di Service

`ProductSyncService` sudah otomatis mengambil setting dari database:

```php
use Botble\Ecommerce\Services\ProductSyncService;

$syncService = app(ProductSyncService::class);

// Service akan otomatis menggunakan setting dari database
$result = $syncService->syncProducts([
    'limit' => 100,
    'offset' => 0,
    'force' => false,
]);
```

## Catatan Penting

1. **Setting disimpan di database**, bukan di file `.env` atau `config/`
2. **Gunakan `get_ecommerce_setting()`** untuk mengambil setting, bukan `config()`
3. **Setting bisa diubah via Admin Panel** tanpa perlu edit file
4. **ProductSyncService** sudah otomatis menggunakan setting dari database

## File Terkait

- **Form**: `platform/plugins/ecommerce/src/Forms/Settings/ProductSyncSettingForm.php`
- **Controller**: `platform/plugins/ecommerce/src/Http/Controllers/Settings/ProductSyncSettingController.php`
- **Request**: `platform/plugins/ecommerce/src/Http/Requests/Settings/ProductSyncSettingRequest.php`
- **Service**: `platform/plugins/ecommerce/src/Services/ProductSyncService.php`
- **Route**: `platform/plugins/ecommerce/routes/setting.php`
- **Panel Section**: `platform/plugins/ecommerce/src/PanelSections/SettingEcommercePanelSection.php`

