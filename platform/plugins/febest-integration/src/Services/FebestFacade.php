<?php

namespace Botble\FebestIntegration\Services;

use Botble\FebestIntegration\Helpers\FebestStockResolver;

class FebestFacade
{
    protected FebestInventory $inventory;
    protected FebestPrice $price;

    public function __construct(FebestInventory $inventory, FebestPrice $price)
    {
        $this->inventory = $inventory;
        $this->price = $price;
    }

    /**
     * Enrich products with price and inventory data from FEBEST
     *
     * @param array $products Array of products with 'sku' field
     * @return array Enriched products with price, rrp, stock_total, stock_by_warehouse, availability_label
     */
    public function getEnrichedProducts(array $products): array
    {
        if (empty($products)) {
            return [];
        }

        // Extract SKUs
        $skus = array_filter(array_column($products, 'sku'));
        $skus = array_unique($skus);

        if (empty($skus)) {
            return $products;
        }

        $priceEnabled = config('plugins.febest-integration.febest.price_enabled', true);
        $inventoryEnabled = config('plugins.febest-integration.febest.inventory_enabled', true);

        // Fetch price and inventory data
        $prices = [];
        $inventory = [];

        try {
            if ($priceEnabled) {
                $prices = $this->price->getPrices($skus);
            }

            if ($inventoryEnabled) {
                $warehouses = config('plugins.febest-integration.febest.warehouses_enabled', []);
                $inventory = $this->inventory->getStock($skus, $warehouses);
            }
        } catch (\Exception $e) {
            // Log error but continue with empty data
            \Log::error('FEBEST enrichment failed', ['error' => $e->getMessage()]);
        }

        // Enrich each product
        $enriched = [];
        foreach ($products as $product) {
            $sku = $product['sku'] ?? null;

            if (!$sku) {
                $enriched[] = $product;
                continue;
            }

            $enrichedProduct = $product;

            // Add price data
            if ($priceEnabled && isset($prices[$sku])) {
                $enrichedProduct['price'] = $prices[$sku]['price'] ?? null;
                $enrichedProduct['rrp'] = $prices[$sku]['rrp'] ?? null;
            }

            // Add inventory data
            if ($inventoryEnabled) {
                $stockByWarehouse = [];
                foreach ($inventory as $warehouse => $warehouseStock) {
                    if (isset($warehouseStock[$sku])) {
                        $stockByWarehouse[$warehouse] = (int) $warehouseStock[$sku];
                    }
                }

                $enrichedProduct['stock_by_warehouse'] = $stockByWarehouse;
                $enrichedProduct['stock_total'] = FebestStockResolver::resolve($stockByWarehouse);
                $enrichedProduct['availability_label'] = $this->getAvailabilityLabel($enrichedProduct['stock_total']);
            }

            $enriched[] = $enrichedProduct;
        }

        return $enriched;
    }

    /**
     * Get availability label based on stock
     *
     * @param int|null $stockTotal
     * @return string
     */
    protected function getAvailabilityLabel(?int $stockTotal): string
    {
        if ($stockTotal === null) {
            return 'unknown';
        }

        if ($stockTotal === 0) {
            return 'out_of_stock';
        }

        if ($stockTotal < 10) {
            return 'low_stock';
        }

        return 'in_stock';
    }
}






