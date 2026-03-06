<?php

namespace Botble\FebestIntegration\Services;

use Botble\FebestIntegration\Models\FebestSku;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class ProductImporterService
{
    /**
     * Import product from array data (can be from Excel, CSV, or API)
     * 
     * @param array $productData Product data from external source
     * @param array $fieldMapping Field mapping from source to FEBEST structure
     * @param string $importType overwrite|add_new|skip
     * @return array ['success' => bool, 'message' => string, 'sku' => FebestSku|null]
     */
    public function importProduct(array $productData, array $fieldMapping = [], string $importType = 'add_new'): array
    {
        try {
            // Mapping field jika ada
            $mappedData = $this->mapFields($productData, $fieldMapping);

            // Validasi data yang diperlukan
            if (empty($mappedData['sku'])) {
                return [
                    'success' => false,
                    'message' => 'SKU is required',
                    'sku' => null,
                ];
            }

            // Cek apakah SKU sudah ada
            $existingSku = FebestSku::where('sku', $mappedData['sku'])->first();

            if ($existingSku) {
                if ($importType === 'skip') {
                    return [
                        'success' => true,
                        'message' => 'SKU already exists, skipped',
                        'sku' => $existingSku,
                        'skipped' => true,
                    ];
                }

                if ($importType === 'overwrite') {
                    $existingSku->fill($mappedData);
                    $existingSku->save();
                    
                    return [
                        'success' => true,
                        'message' => 'SKU updated successfully',
                        'sku' => $existingSku,
                        'updated' => true,
                    ];
                }
            }

            // Auto-generate slug jika kosong
            if (empty($mappedData['slug']) && !empty($mappedData['name'])) {
                $mappedData['slug'] = Str::slug($mappedData['name']);
            }

            // Set default is_active jika tidak ada
            if (!isset($mappedData['is_active'])) {
                $mappedData['is_active'] = true;
            }

            // Buat SKU baru
            $sku = FebestSku::create($mappedData);

            return [
                'success' => true,
                'message' => 'SKU imported successfully',
                'sku' => $sku,
                'created' => true,
            ];

        } catch (\Exception $e) {
            Log::error('Product import failed', [
                'error' => $e->getMessage(),
                'data' => $productData,
                'mapping' => $fieldMapping,
            ]);

            return [
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage(),
                'sku' => null,
            ];
        }
    }

    /**
     * Map fields from external data to FEBEST structure
     * 
     * @param array $data Data from external source
     * @param array $mapping Mapping configuration
     * @return array Mapped data
     */
    protected function mapFields(array $data, array $mapping = []): array
    {
        // Default mapping jika tidak ada custom mapping
        $defaultMapping = [
            'sku' => ['sku', 'code', 'product_code', 'item_code', 'kode', 'kode_produk'],
            'name' => ['name', 'product_name', 'title', 'nama', 'nama_produk', 'produk'],
            'slug' => ['slug', 'url_slug', 'permalink'],
            'image_url' => ['image_url', 'image', 'imageUrl', 'gambar', 'gambar_url', 'foto', 'photo'],
            'description' => ['description', 'desc', 'detail', 'deskripsi', 'keterangan'],
            'is_active' => ['is_active', 'active', 'status', 'aktif', 'enabled'],
        ];

        // Merge dengan custom mapping
        $finalMapping = array_merge($defaultMapping, $mapping);

        $mappedData = [];

        // Map setiap field
        foreach ($finalMapping as $febestField => $sourceFields) {
            $value = null;

            // Jika sourceFields adalah array, coba setiap kemungkinan field name
            if (is_array($sourceFields)) {
                foreach ($sourceFields as $sourceField) {
                    // Cek exact match dulu
                    if (isset($data[$sourceField])) {
                        $value = $data[$sourceField];
                        break;
                    }

                    // Cek case-insensitive
                    foreach ($data as $key => $val) {
                        if (strtolower($key) === strtolower($sourceField)) {
                            $value = $val;
                            break 2;
                        }
                    }
                }
            } else {
                // Jika sourceFields adalah string langsung
                $value = $data[$sourceFields] ?? null;
            }

            // Convert boolean untuk is_active
            if ($febestField === 'is_active' && $value !== null) {
                $value = $this->parseBoolean($value);
            }

            // Hanya set jika value tidak null
            if ($value !== null) {
                $mappedData[$febestField] = $value;
            }
        }

        return $mappedData;
    }

    /**
     * Parse boolean value from various formats
     */
    protected function parseBoolean($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (bool) $value;
        }

        $value = strtolower(trim((string) $value));
        
        return in_array($value, ['true', '1', 'yes', 'y', 'aktif', 'enabled', 'active']);
    }

    /**
     * Import dari array products (batch)
     */
    public function importBatch(array $products, array $fieldMapping = [], string $importType = 'add_new'): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'updated' => 0,
            'errors' => [],
        ];

        foreach ($products as $index => $productData) {
            $result = $this->importProduct($productData, $fieldMapping, $importType);

            if ($result['success']) {
                if (isset($result['skipped'])) {
                    $results['skipped']++;
                } elseif (isset($result['updated'])) {
                    $results['updated']++;
                } else {
                    $results['success']++;
                }
            } else {
                $results['failed']++;
                $results['errors'][] = [
                    'row' => $index + 1,
                    'message' => $result['message'],
                ];
            }
        }

        return $results;
    }
}

