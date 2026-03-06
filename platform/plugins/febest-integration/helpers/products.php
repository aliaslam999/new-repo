<?php

use Botble\FebestIntegration\Services\FebestFacade;
use Botble\VehicleGarage\Helpers\SelectedVehicle;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

if (!function_exists('enrich_febest_products_with_api')) {
    /**
     * Enrich products with price and stock from Febest API (with caching)
     * 
     * @param Collection $products Collection of Product models
     * @return Collection Enriched products
     */
    function enrich_febest_products_with_api(Collection $products): Collection
    {
        try {
            if ($products->isEmpty()) {
                return $products;
            }

            // Check if FEBEST is enabled
            if (!config('plugins.febest-integration.febest.enabled', false)) {
                \Log::debug('FEBEST integration is disabled, skipping enrichment');
                return $products;
            }

            // Extract SKUs
            $skus = $products->pluck('sku')->filter()->unique()->toArray();
            
            if (empty($skus)) {
                return $products;
            }

            // Get enriched data from API (with caching)
            $enrichedData = get_febest_enriched_data($skus);

            // Attach enriched data to products
            return $products->map(function ($product) use ($enrichedData) {
                try {
                    $sku = $product->sku;
                    
                    if ($sku && isset($enrichedData[$sku])) {
                        $data = $enrichedData[$sku];
                        
                        // Attach as attributes (not saved to DB, just for display)
                        $product->febest_price = $data['price'] ?? null;
                        $product->febest_rrp = $data['rrp'] ?? null;
                        $product->febest_stock_total = $data['stock_total'] ?? 0;
                        $product->febest_stock_by_warehouse = $data['stock_by_warehouse'] ?? [];
                        $product->febest_availability_label = $data['availability_label'] ?? 'Unknown';
                        
                        // Override price if available from API
                        if ($product->febest_price !== null && is_numeric($product->febest_price)) {
                            $product->price = (float) $product->febest_price;
                        }
                        
                        // Override stock if available from API
                        if ($product->febest_stock_total !== null && is_numeric($product->febest_stock_total)) {
                            $product->quantity = (int) $product->febest_stock_total;
                            $product->stock_status = $product->febest_stock_total > 0 ? 'in_stock' : 'out_of_stock';
                        }
                    }
                } catch (\Exception $e) {
                    \Log::warning('Failed to enrich single product', [
                        'product_id' => $product->id ?? null,
                        'sku' => $product->sku ?? null,
                        'error' => $e->getMessage(),
                    ]);
                    // Continue with next product
                }
                
                return $product;
            });
        } catch (\Exception $e) {
            \Log::error('Failed to enrich products with FEBEST API', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Return original products on error (graceful degradation)
            return $products;
        }
    }
}

if (!function_exists('get_febest_enriched_data')) {
    /**
     * Get enriched data from Febest API with caching
     * 
     * @param array $skus Array of SKU codes
     * @return array Enriched data keyed by SKU
     */
    function get_febest_enriched_data(array $skus): array
    {
        try {
            if (empty($skus)) {
                return [];
            }

            // Validate SKUs
            $skus = array_filter(array_map('trim', $skus), function($sku) {
                return !empty($sku) && strlen($sku) <= 50;
            });

            if (empty($skus)) {
                \Log::warning('No valid SKUs provided for enrichment');
                return [];
            }

            // Check if FEBEST is enabled
            if (!config('plugins.febest-integration.febest.enabled', false)) {
                \Log::debug('FEBEST integration is disabled, returning empty enriched data');
                return [];
            }

            // Sort SKUs for consistent cache key
            sort($skus);
            $cacheKey = 'febest_enriched_' . md5(implode(',', $skus));
            
            // Get cache TTL from config (best practice: price 10-15 min, stock 2-5 min, we use price TTL as default)
            $cacheTtl = config('plugins.febest-integration.febest.cache_ttl_price_minutes', 10);
            $cacheTtlSeconds = max(60, min(3600, $cacheTtl * 60)); // Between 1 minute and 1 hour
            
            // Cache for configured TTL (default 10 minutes)
            return Cache::remember($cacheKey, $cacheTtlSeconds, function () use ($skus) {
                try {
                    $febestFacade = app(FebestFacade::class);
                    
                    if (!$febestFacade) {
                        throw new \Exception('FEBEST Facade service not available');
                    }
                    
                    // Convert to format expected by FebestFacade
                    $products = array_map(function ($sku) {
                        return ['sku' => $sku];
                    }, $skus);
                    
                    $enriched = $febestFacade->getEnrichedProducts($products);
                    
                    if (!is_array($enriched)) {
                        \Log::warning('FEBEST API returned invalid data format', [
                            'type' => gettype($enriched),
                        ]);
                        return [];
                    }
                    
                    // Convert to keyed array by SKU
                    $result = [];
                    foreach ($enriched as $product) {
                        if (isset($product['sku']) && !empty($product['sku'])) {
                            $result[$product['sku']] = [
                                'price' => isset($product['price']) && is_numeric($product['price']) ? (float) $product['price'] : null,
                                'rrp' => isset($product['rrp']) && is_numeric($product['rrp']) ? (float) $product['rrp'] : null,
                                'stock_total' => isset($product['stock_total']) && is_numeric($product['stock_total']) ? (int) $product['stock_total'] : 0,
                                'stock_by_warehouse' => isset($product['stock_by_warehouse']) && is_array($product['stock_by_warehouse']) ? $product['stock_by_warehouse'] : [],
                                'availability_label' => isset($product['availability_label']) ? (string) $product['availability_label'] : 'Unknown',
                            ];
                        }
                    }
                    
                    return $result;
                } catch (\Exception $e) {
                    \Log::error('Failed to enrich products with FEBEST API', [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                        'skus_count' => count($skus),
                        'skus_sample' => array_slice($skus, 0, 5),
                    ]);
                    
                    // Return empty data on error (graceful degradation)
                    return [];
                }
            });
        } catch (\Exception $e) {
            \Log::error('Failed to get FEBEST enriched data', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return [];
        }
    }
}


