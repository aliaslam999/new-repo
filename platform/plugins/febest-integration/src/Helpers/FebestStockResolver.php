<?php

namespace Botble\FebestIntegration\Helpers;

class FebestStockResolver
{
    /**
     * Resolve stock total based on strategy
     *
     * @param array $stockByWarehouse Format: ['WAREHOUSE' => quantity, ...]
     * @return int
     */
    public static function resolve(array $stockByWarehouse): int
    {
        $strategy = config('plugins.febest-integration.febest.strategy_stock', 'priority');
        $priorityWarehouses = config('plugins.febest-integration.febest.priority_warehouses', []);

        if (empty($stockByWarehouse)) {
            return 0;
        }

        if ($strategy === 'sum') {
            return array_sum($stockByWarehouse);
        }

        // Strategy: priority
        if (empty($priorityWarehouses)) {
            // If no priority defined, use first warehouse with stock > 0
            foreach ($stockByWarehouse as $warehouse => $stock) {
                if ($stock > 0) {
                    return (int) $stock;
                }
            }
            return 0;
        }

        // Check warehouses in priority order
        foreach ($priorityWarehouses as $warehouse) {
            if (isset($stockByWarehouse[$warehouse]) && $stockByWarehouse[$warehouse] > 0) {
                return (int) $stockByWarehouse[$warehouse];
            }
        }

        // If all priority warehouses have 0 stock, return 0
        return 0;
    }
}














