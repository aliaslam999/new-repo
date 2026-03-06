<?php

namespace Botble\Ecommerce\Services;

use Botble\Ecommerce\Models\CarMake;
use Botble\Ecommerce\Models\CarModel;
use Botble\Ecommerce\Models\CarYear;
use Botble\Ecommerce\Models\Product;
use Botble\Ecommerce\Models\ProductCarCompatibility;
use Botble\Ecommerce\Models\ProductCategory;
use Botble\Media\Facades\RvMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProductSyncService
{
    protected string $apiUrl;
    protected ?string $apiKey;
    protected int $timeout;

    public function __construct()
    {
        // Ambil setting dari database
        $this->apiUrl = get_ecommerce_setting('product_sync_api_url', '');
        $this->apiKey = get_ecommerce_setting('product_sync_api_key', '');
        $this->timeout = (int) get_ecommerce_setting('product_sync_timeout', 30);
    }

    /**
     * Sync produk dari API eksternal
     */
    public function syncProducts(array $options = []): array
    {
        $limit = $options['limit'] ?? 100;
        $offset = $options['offset'] ?? 0;
        $force = $options['force'] ?? false;

        try {
            $response = $this->fetchFromApi('/products', [
                'limit' => $limit,
                'offset' => $offset,
            ]);

            if (!isset($response['data']) || !is_array($response['data'])) {
                throw new \Exception('Invalid API response format');
            }

            $synced = 0;
            $updated = 0;
            $errors = [];

            DB::beginTransaction();

            foreach ($response['data'] as $item) {
                try {
                    $result = $this->syncSingleProduct($item, $force);
                    if ($result['created']) {
                        $synced++;
                    } else {
                        $updated++;
                    }
                } catch (\Exception $e) {
                    $errors[] = [
                        'product' => $item['part_number'] ?? 'unknown',
                        'error' => $e->getMessage(),
                    ];
                    Log::error('Product sync error', [
                        'item' => $item,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            DB::commit();

            return [
                'success' => true,
                'synced' => $synced,
                'updated' => $updated,
                'errors' => $errors,
                'total' => count($response['data']),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Product sync failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Sync single product dari API
     */
    protected function syncSingleProduct(array $data, bool $force = false): array
    {
        $externalId = $data['id'] ?? null;
        $partNumber = $data['part_number'] ?? null;
        $sku = $data['sku'] ?? $partNumber;

        if (!$externalId && !$partNumber) {
            throw new \Exception('Product must have external_id or part_number');
        }

        // Cari produk berdasarkan external_id atau part_number
        $product = Product::where('external_id', $externalId)
            ->orWhere('part_number', $partNumber)
            ->orWhere('sku', $sku)
            ->first();

        $isNew = !$product;

        if ($isNew) {
            $product = new Product();
        } elseif (!$force && $product->synced_at && $product->synced_at->isAfter(now()->subHours(24))) {
            // Skip jika sudah di-sync dalam 24 jam terakhir dan tidak force
            return ['created' => false, 'skipped' => true];
        }

        // Update data produk
        $product->name = $data['name'] ?? $data['title'] ?? 'Unknown Product';
        $product->description = $data['description'] ?? null;
        $product->content = $data['content'] ?? $data['description'] ?? null;
        $product->sku = $sku;
        $product->part_number = $partNumber;
        $product->oe_number = $data['oe_number'] ?? $data['oem_number'] ?? null;
        $product->external_id = $externalId;
        $product->price = $this->parsePrice($data['price'] ?? $data['selling_price'] ?? 0);
        $product->sale_price = $this->parsePrice($data['sale_price'] ?? $data['discount_price'] ?? null);
        $product->quantity = (int) ($data['stock'] ?? $data['quantity'] ?? 0);
        $product->weight = $this->parseFloat($data['weight'] ?? null);
        $product->status = 'published';
        $product->product_type = 'physical';
        $product->stock_status = ($product->quantity > 0) ? 'in_stock' : 'out_of_stock';
        $product->with_storehouse_management = true;
        $product->synced_at = now();

        // Check availability in Bahrain via Febest API
        if (!empty($partNumber)) {
            try {
                $febestService = app(\Botble\Ecommerce\Services\FebestApiService::class);
                $availability = $febestService->getProductAvailability($partNumber);
                $product->available_in_bahrain = $availability['available_in_bahrain'] ?? false;
                
                // Update quantity jika stock dari API lebih akurat
                if (isset($availability['stock']) && $availability['stock'] > 0) {
                    $product->quantity = max($product->quantity, $availability['stock']);
                }
            } catch (\Exception $e) {
                Log::warning('Failed to check Febest availability', [
                    'part_number' => $partNumber,
                    'error' => $e->getMessage(),
                ]);
                // Default to false jika gagal check
                $product->available_in_bahrain = false;
            }
        } else {
            $product->available_in_bahrain = false;
        }

        // Generate slug jika belum ada
        if (empty($product->slug)) {
            $product->slug = Str::slug($product->name);
        }

        // Handle gambar
        if (isset($data['images']) && is_array($data['images'])) {
            $images = [];
            foreach ($data['images'] as $imageUrl) {
                try {
                    $uploaded = $this->downloadAndUploadImage($imageUrl);
                    if ($uploaded) {
                        $images[] = $uploaded;
                    }
                } catch (\Exception $e) {
                    Log::warning('Failed to download image', [
                        'url' => $imageUrl,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
            if (!empty($images)) {
                $product->images = json_encode($images);
                $product->image = $images[0] ?? null;
            }
        } elseif (isset($data['image'])) {
            try {
                $uploaded = $this->downloadAndUploadImage($data['image']);
                if ($uploaded) {
                    $product->image = $uploaded;
                    $product->images = json_encode([$uploaded]);
                }
            } catch (\Exception $e) {
                Log::warning('Failed to download image', [
                    'url' => $data['image'],
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $product->save();

        // Sync categories
        if (isset($data['categories']) && is_array($data['categories'])) {
            $this->syncCategories($product, $data['categories']);
        } elseif (isset($data['category'])) {
            $this->syncCategories($product, [$data['category']]);
        }

        // Sync car compatibility
        if (isset($data['car_compatibility']) && is_array($data['car_compatibility'])) {
            $this->syncCarCompatibility($product, $data['car_compatibility']);
        }

        return ['created' => $isNew, 'skipped' => false];
    }

    /**
     * Sync categories untuk produk
     */
    protected function syncCategories(Product $product, array $categoryData): void
    {
        $categoryIds = [];

        foreach ($categoryData as $cat) {
            $categoryId = null;

            // Jika berupa ID
            if (is_numeric($cat)) {
                $category = ProductCategory::find($cat);
                if ($category) {
                    $categoryIds[] = $category->id;
                }
            }
            // Jika berupa nama atau slug
            elseif (is_string($cat)) {
                // Cari berdasarkan slug atau name
                $category = ProductCategory::where('slug', Str::slug($cat))
                    ->orWhere('name', $cat)
                    ->first();

                if (!$category) {
                    // Buat kategori baru jika tidak ada
                    $category = ProductCategory::create([
                        'name' => $cat,
                        'slug' => Str::slug($cat),
                        'status' => 'published',
                        'parent_id' => null,
                    ]);
                }

                if ($category) {
                    $categoryIds[] = $category->id;
                }
            }
            // Jika berupa array dengan name/parent
            elseif (is_array($cat)) {
                $categoryName = $cat['name'] ?? $cat['category'] ?? null;
                $parentName = $cat['parent'] ?? $cat['parent_category'] ?? null;

                if ($categoryName) {
                    $parentId = null;

                    // Cari atau buat parent category
                    if ($parentName) {
                        $parent = ProductCategory::where('slug', Str::slug($parentName))
                            ->orWhere('name', $parentName)
                            ->first();

                        if (!$parent) {
                            $parent = ProductCategory::create([
                                'name' => $parentName,
                                'slug' => Str::slug($parentName),
                                'status' => 'published',
                                'parent_id' => null,
                            ]);
                        }

                        $parentId = $parent->id;
                    }

                    // Cari atau buat category
                    $category = ProductCategory::where('slug', Str::slug($categoryName))
                        ->where('parent_id', $parentId)
                        ->orWhere(function ($query) use ($categoryName, $parentId) {
                            $query->where('name', $categoryName)
                                ->where('parent_id', $parentId);
                        })
                        ->first();

                    if (!$category) {
                        $category = ProductCategory::create([
                            'name' => $categoryName,
                            'slug' => Str::slug($categoryName),
                            'status' => 'published',
                            'parent_id' => $parentId,
                        ]);
                    }

                    if ($category) {
                        $categoryIds[] = $category->id;
                    }
                }
            }
        }

        // Sync categories ke product
        if (!empty($categoryIds)) {
            $product->categories()->sync($categoryIds);
        }
    }

    /**
     * Sync car compatibility untuk produk
     */
    protected function syncCarCompatibility(Product $product, array $compatibilities): void
    {
        // Hapus compatibility lama
        ProductCarCompatibility::where('product_id', $product->id)->delete();

        foreach ($compatibilities as $comp) {
            $make = null;
            $model = null;
            $year = null;

            // Cari atau buat Car Make
            if (isset($comp['make'])) {
                $make = CarMake::firstOrCreate(
                    ['slug' => Str::slug($comp['make'])],
                    ['name' => $comp['make'], 'status' => 'published']
                );
            }

            // Cari atau buat Car Model
            if ($make && isset($comp['model'])) {
                $model = CarModel::firstOrCreate(
                    [
                        'make_id' => $make->id,
                        'slug' => Str::slug($comp['model']),
                    ],
                    ['name' => $comp['model'], 'status' => 'published']
                );
            }

            // Cari atau buat Car Year
            if ($model && isset($comp['year'])) {
                $year = CarYear::firstOrCreate(
                    [
                        'model_id' => $model->id,
                        'year' => (int) $comp['year'],
                    ]
                );
            }

            // Buat compatibility record
            ProductCarCompatibility::create([
                'product_id' => $product->id,
                'car_make_id' => $make?->id,
                'car_model_id' => $model?->id,
                'car_year_id' => $year?->id,
                'part_number' => $comp['part_number'] ?? $product->part_number,
                'oe_number' => $comp['oe_number'] ?? $product->oe_number,
                'notes' => $comp['notes'] ?? null,
            ]);
        }
    }

    /**
     * Download dan upload gambar dari URL
     */
    protected function downloadAndUploadImage(string $url): ?string
    {
        try {
            $imageData = file_get_contents($url);
            if (!$imageData) {
                return null;
            }

            $tempFile = tempnam(sys_get_temp_dir(), 'product_image_');
            file_put_contents($tempFile, $imageData);

            $result = RvMedia::handleUpload(
                new \Illuminate\Http\UploadedFile(
                    $tempFile,
                    basename($url),
                    mime_content_type($tempFile),
                    null,
                    true
                ),
                0,
                'products'
            );

            @unlink($tempFile);

            if (isset($result['data']) && !$result['error']) {
                return $result['data']->url;
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Image download failed', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Fetch data dari API
     */
    protected function fetchFromApi(string $endpoint, array $params = []): array
    {
        $url = rtrim($this->apiUrl, '/') . '/' . ltrim($endpoint, '/');
        $url .= '?' . http_build_query($params);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiKey,
                'Accept: application/json',
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \Exception('API request failed: ' . $error);
        }

        if ($httpCode !== 200) {
            throw new \Exception('API returned status code: ' . $httpCode);
        }

        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON response: ' . json_last_error_msg());
        }

        return $data;
    }

    protected function parsePrice($value): ?float
    {
        if (empty($value)) {
            return null;
        }
        $value = preg_replace('/[^\d.,]/', '', (string) $value);
        $value = str_replace(',', '.', $value);
        return (float) $value ?: null;
    }

    protected function parseFloat($value): ?float
    {
        if (empty($value)) {
            return null;
        }
        return (float) str_replace(',', '.', (string) $value) ?: null;
    }
}

