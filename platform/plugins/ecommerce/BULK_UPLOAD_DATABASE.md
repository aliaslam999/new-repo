# Dokumentasi Struktur Database - Bulk Upload Produk

## Table yang Digunakan

### Table: `ec_products`

Bulk upload menggunakan table **`ec_products`** yang sudah ada. Tidak perlu membuat table baru.

## Struktur Table `ec_products`

### Kolom Utama (Dari Migration Awal)

```sql
CREATE TABLE `ec_products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,                    -- Nama produk (WAJIB)
  `description` text,                               -- Deskripsi singkat
  `content` longtext,                               -- Konten lengkap
  `status` varchar(60) DEFAULT 'published',         -- Status: published/draft/pending
  `images` text,                                    -- JSON array gambar
  `sku` varchar(255),                               -- SKU produk (UNIQUE)
  `order` int(10) unsigned DEFAULT 0,               -- Urutan tampil
  `quantity` int(10) unsigned,                      -- Stok/Quantity
  `allow_checkout_when_out_of_stock` tinyint(1) DEFAULT 0,
  `with_storehouse_management` tinyint(1) DEFAULT 0,
  `is_featured` tinyint(1) DEFAULT 0,
  `brand_id` bigint(20) unsigned,                  -- Foreign key ke ec_brands
  `is_variation` tinyint(1) DEFAULT 0,
  `sale_type` tinyint(1) DEFAULT 0,
  `price` double unsigned,                          -- Harga normal
  `sale_price` double unsigned,                     -- Harga diskon
  `start_date` timestamp,                           -- Tanggal mulai diskon
  `end_date` timestamp,                             -- Tanggal akhir diskon
  `length` float,                                   -- Panjang (cm)
  `wide` float,                                     -- Lebar (cm)
  `height` float,                                   -- Tinggi (cm)
  `weight` float,                                   -- Berat (kg)
  `tax_id` bigint(20) unsigned,                     -- Foreign key ke ec_taxes
  `views` bigint(20) DEFAULT 0,
  `created_at` timestamp,
  `updated_at` timestamp,
  PRIMARY KEY (`id`),
  KEY `ec_products_sku_index` (`sku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### Kolom Tambahan (Dari Migration Lain)

- `slug` varchar(255) - Slug untuk URL (auto-generate dari name)
- `barcode` varchar(50) - Barcode produk (UNIQUE)
- `cost_per_item` double - Harga pokok
- `price_includes_tax` tinyint(1) - Apakah harga sudah termasuk pajak
- `minimum_order_quantity` int - Minimum order
- `maximum_order_quantity` int - Maximum order
- `stock_status` varchar(60) - Status stok (in_stock/out_of_stock)
- `product_type` varchar(60) - Tipe produk (physical/digital)
- `is_new_until` date - Produk baru sampai tanggal
- `created_by` bigint(20) - User yang membuat

## Mapping Kolom Excel ke Database

### Kolom yang Didukung dari Excel

| Kolom Excel (Variasi Nama) | Field Database | Tipe Data | Wajib | Default |
|----------------------------|----------------|-----------|-------|---------|
| `Nama`, `Name`, `Product Name`, `Nama Produk` | `name` | string | ✅ **YA** | - |
| `SKU`, `Kode`, `Code`, `Kode Produk` | `sku` | string | ❌ | Auto-generate jika kosong |
| `Deskripsi`, `Description`, `Desc` | `description` | text | ❌ | null |
| `Harga`, `Price`, `Harga Jual` | `price` | double | ❌ | null |
| `Harga Diskon`, `Sale Price`, `Harga Promo` | `sale_price` | double | ❌ | null |
| `Stok`, `Quantity`, `Stock`, `Qty` | `quantity` | int | ❌ | 0 |
| `Berat`, `Weight`, `Bobot`, `Kg` | `weight` | float | ❌ | null |

### Field yang Auto-Set (Tidak dari Excel)

| Field | Value | Keterangan |
|-------|-------|------------|
| `status` | `published` | Status produk otomatis published |
| `product_type` | `physical` | Tipe produk fisik |
| `stock_status` | `in_stock` | Status stok tersedia |
| `with_storehouse_management` | `true` | Aktifkan manajemen gudang |
| `slug` | Auto-generate | Dibuat otomatis dari `name` |

## Contoh Data Excel

### Format Header (Baris 1)

```
Nama | SKU | Deskripsi | Harga | Harga Diskon | Stok | Berat
```

### Contoh Data (Baris 2+)

```
Produk A | SKU-001 | Deskripsi produk A | 100000 | 90000 | 50 | 1.5
Produk B | SKU-002 | Deskripsi produk B | 200000 | 180000 | 30 | 2.0
```

## Relasi Table Lain (Tidak Diisi dari Excel)

Table `ec_products` memiliki relasi dengan table lain yang **TIDAK** diisi dari bulk upload:

1. **`ec_product_category_product`** - Relasi produk dengan kategori
2. **`ec_product_tag_product`** - Relasi produk dengan tag
3. **`ec_product_collection_products`** - Relasi produk dengan koleksi
4. **`ec_product_variations`** - Variasi produk
5. **`ec_product_attributes`** - Atribut produk

Relasi ini harus diatur manual melalui admin panel setelah produk di-import.

## Catatan Penting

1. **SKU harus UNIQUE** - Jika SKU sudah ada dan pilih mode `add_new`, akan error
2. **Nama wajib diisi** - Jika kosong, import akan gagal untuk baris tersebut
3. **Slug auto-generate** - Dibuat otomatis dari nama produk menggunakan SlugHelper
4. **Transaction** - Semua import dalam transaction, jika ada error akan rollback
5. **Logging** - Error detail dicatat di log Laravel

## Tipe Import

1. **`overwrite`** - Update produk yang sudah ada (berdasarkan SKU) atau create baru
2. **`add_new`** - Hanya create produk baru, error jika SKU sudah ada
3. **`skip`** - Skip produk dengan SKU yang sudah ada, create yang baru saja

