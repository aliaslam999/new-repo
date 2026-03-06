<?php

namespace Botble\VehicleGarage\Helpers;

use Botble\Ecommerce\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class BatchFitmentHelper
{
    /**
     * Add fitment status computation to product query (batch, no N+1)
     * 
     * This adds computed columns to the query:
     * - fits_direct: true if product has direct fitment for selected vehicle
     * - fits_universal: true if product has universal fitment
     * - fitment_sort: sort order (0=direct, 1=universal, 2=no fitment)
     * 
     * @param Builder $query
     * @param int|null $vehicleId
     * @return Builder
     */
    public static function withFitmentStatus(Builder $query, ?int $vehicleId = null): Builder
    {
        $vehicleId = $vehicleId ?? SelectedVehicle::id();

        if ($vehicleId === null) {
            // No vehicle selected - just check for universal fitments
            $query->selectRaw('
                ec_products.*,
                CASE 
                    WHEN EXISTS (
                        SELECT 1 FROM product_fitments 
                        WHERE product_fitments.product_id = ec_products.id 
                        AND product_fitments.fitment_type = "UNIVERSAL"
                    ) THEN 1 
                    ELSE 0 
                END as fits_universal,
                0 as fits_direct,
                CASE 
                    WHEN EXISTS (
                        SELECT 1 FROM product_fitments 
                        WHERE product_fitments.product_id = ec_products.id 
                        AND product_fitments.fitment_type = "UNIVERSAL"
                    ) THEN 1 
                    ELSE 2 
                END as fitment_sort
            ');
        } else {
            // Vehicle selected - check both direct and universal
            $query->selectRaw('
                ec_products.*,
                CASE 
                    WHEN EXISTS (
                        SELECT 1 FROM product_fitments 
                        WHERE product_fitments.product_id = ec_products.id 
                        AND product_fitments.vehicle_id = ?
                        AND product_fitments.fitment_type = "DIRECT"
                    ) THEN 1 
                    ELSE 0 
                END as fits_direct,
                CASE 
                    WHEN EXISTS (
                        SELECT 1 FROM product_fitments 
                        WHERE product_fitments.product_id = ec_products.id 
                        AND product_fitments.fitment_type = "UNIVERSAL"
                    ) THEN 1 
                    ELSE 0 
                END as fits_universal,
                CASE 
                    WHEN EXISTS (
                        SELECT 1 FROM product_fitments 
                        WHERE product_fitments.product_id = ec_products.id 
                        AND product_fitments.vehicle_id = ?
                        AND product_fitments.fitment_type = "DIRECT"
                    ) THEN 0
                    WHEN EXISTS (
                        SELECT 1 FROM product_fitments 
                        WHERE product_fitments.product_id = ec_products.id 
                        AND product_fitments.fitment_type = "UNIVERSAL"
                    ) THEN 1 
                    ELSE 2 
                END as fitment_sort
            ', [$vehicleId, $vehicleId]);
        }

        return $query;
    }

    /**
     * Apply fitment filtering based on strict mode
     * 
     * @param Builder $query
     * @param bool $strictMode
     * @param bool $allowUniversal
     * @return Builder
     */
    public static function applyFitmentFilter(Builder $query, bool $strictMode = false, bool $allowUniversal = true): Builder
    {
        if ($strictMode) {
            // Strict mode: only show products with direct fitments
            $query->whereRaw('fits_direct = 1');
        } else {
            // Non-strict: show direct fitments and optionally universal
            if ($allowUniversal) {
                $query->whereRaw('(fits_direct = 1 OR fits_universal = 1)');
            } else {
                $query->whereRaw('fits_direct = 1');
            }
        }

        return $query;
    }

    /**
     * Order by fitment priority (direct first, then universal, then others)
     * 
     * @param Builder $query
     * @return Builder
     */
    public static function orderByFitment(Builder $query): Builder
    {
        return $query->orderBy('fitment_sort', 'asc');
    }

    /**
     * Example: Get products with batch fitment computation
     * 
     * Usage:
     * $products = BatchFitmentHelper::getProductsWithFitment(
     *     Product::query()->where('status', BaseStatusEnum::PUBLISHED),
     *     $vehicleId,
     *     $strictMode,
     *     $allowUniversal
     * )->get();
     */
    public static function getProductsWithFitment(
        Builder $baseQuery,
        ?int $vehicleId = null,
        bool $strictMode = false,
        bool $allowUniversal = true
    ): Builder {
        $query = self::withFitmentStatus($baseQuery, $vehicleId);
        
        if ($vehicleId) {
            self::applyFitmentFilter($query, $strictMode, $allowUniversal);
        }
        
        self::orderByFitment($query);
        
        return $query;
    }
}

