<?php

namespace Botble\FebestIntegration\Services;

use Illuminate\Support\Facades\Cache;

class FebestInventory
{
    protected FebestClient $client;
    protected int $cacheTtl;

    public function __construct(FebestClient $client)
    {
        $this->client = $client;
        $this->cacheTtl = config('plugins.febest-integration.febest.cache_ttl_stock_minutes', 10);
    }

    /**
     * Get stock availability for SKUs from warehouses
     *
     * @param array $skus Array of SKU strings (empty array = get all SKUs)
     * @param array $warehouses Array of warehouse codes
     * @return array Format: ['WAREHOUSE_CODE' => ['SKU' => quantity, ...], ...]
     * @throws \Exception
     */
    public function getStock(array $skus, array $warehouses): array
    {
        // Allow empty SKUs to get all items
        // Allow empty warehouses to get all warehouses (API will return all)
        // If warehouses is empty array, don't send warehouse param

        // Sort SKUs for consistent cache key (if not empty)
        if (!empty($skus)) {
            sort($skus);
        }
        sort($warehouses);

        $cacheKey = 'febest:inventory:' . md5((empty($skus) ? 'all' : implode(',', $skus)) . '|' . implode(',', $warehouses));

        return Cache::remember($cacheKey, now()->addMinutes($this->cacheTtl), function () use ($skus, $warehouses) {
            $queryParams = [];
            
            // Only add warehouse param if provided (empty = get all warehouses)
            if (!empty($warehouses)) {
                $queryParams['warehouse'] = implode(',', $warehouses);
            }
            
            // Only add SKU param if provided (empty = get all)
            if (!empty($skus)) {
                $queryParams['sku'] = implode(',', $skus);
            }

            $response = $this->client->get('/inventory/', $queryParams);

            if ($response->failed()) {
                $errorBody = $response->body();
                \Log::error('[FEBEST Inventory] API request failed', [
                    'status' => $response->status(),
                    'body' => $errorBody,
                    'query_params' => $queryParams,
                ]);
                throw new \Exception('FEBEST inventory request failed: ' . $response->status() . ' - ' . substr($errorBody, 0, 200));
            }

            $data = $response->json();
            
            \Log::info('[FEBEST Inventory] API response received', [
                'status' => $response->status(),
                'data_keys' => is_array($data) ? array_keys($data) : [],
                'data_count' => is_array($data) ? count($data) : 0,
            ]);

            return is_array($data) ? $data : [];
        });
    }

    /**
     * Get stock for single SKU from all enabled warehouses
     *
     * @param string $sku
     * @return array
     * @throws \Exception
     */
    public function getStockForSku(string $sku): array
    {
        $warehouses = config('plugins.febest-integration.febest.warehouses_enabled', []);
        return $this->getStock([$sku], $warehouses);
    }

    /**
     * Get stock for multiple SKUs from all enabled warehouses
     *
     * @param array $skus
     * @return array
     * @throws \Exception
     */
    public function getStockForSkus(array $skus): array
    {
        $warehouses = config('plugins.febest-integration.febest.warehouses_enabled', []);
        return $this->getStock($skus, $warehouses);
    }
}


