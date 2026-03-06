<?php

namespace Botble\FebestIntegration\Services;

use Botble\FebestIntegration\Models\BundleProduct;
use Botble\FebestIntegration\Models\BundleProductItem;
use Botble\FebestIntegration\Models\SkuFitment;
use Botble\VehicleGarage\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BundleProductService
{
    /**
     * Auto-generate or update bundle product for a vehicle based on SKU fitments
     */
    public function generateForVehicle(Vehicle $vehicle): ?BundleProduct
    {
        try {
            // Get all SKUs mapped to this vehicle
            $fitments = SkuFitment::where('vehicle_id', $vehicle->id)
                ->whereHas('sku', function ($query) {
                    $query->where('is_active', true);
                })
                ->with('sku')
                ->get();

            if ($fitments->isEmpty()) {
                return null;
            }

            // Generate bundle name
            $bundleName = $this->generateBundleName($vehicle);
            $slug = Str::slug($bundleName);

            // Find or create bundle product
            $bundleProduct = BundleProduct::firstOrCreate(
                ['vehicle_id' => $vehicle->id],
                [
                    'name' => $bundleName,
                    'slug' => $slug,
                    'description' => $this->generateDescription($vehicle),
                    'status' => 'published',
                    'order' => 0,
                ]
            );

            // Update name and slug if changed
            if ($bundleProduct->name !== $bundleName) {
                $bundleProduct->name = $bundleName;
                $bundleProduct->slug = $slug;
                $bundleProduct->save();
            }

            // Sync SKU items
            $this->syncItems($bundleProduct, $fitments);

            return $bundleProduct;
        } catch (\Exception $e) {
            Log::error('[Bundle Product] Failed to generate for vehicle', [
                'vehicle_id' => $vehicle->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Generate bundle product when SKU fitment is created/updated
     */
    public function generateFromFitment(SkuFitment $fitment): ?BundleProduct
    {
        if (!$fitment->vehicle) {
            return null;
        }

        return $this->generateForVehicle($fitment->vehicle);
    }

    /**
     * Sync bundle product items from fitments
     */
    protected function syncItems(BundleProduct $bundleProduct, $fitments): void
    {
        $existingSkuIds = $bundleProduct->items()->pluck('sku_id')->toArray();
        $fitmentSkuIds = $fitments->pluck('sku_id')->toArray();

        // Add new items
        $newSkuIds = array_diff($fitmentSkuIds, $existingSkuIds);
        foreach ($newSkuIds as $index => $skuId) {
            BundleProductItem::create([
                'bundle_product_id' => $bundleProduct->id,
                'sku_id' => $skuId,
                'quantity' => 1,
                'order' => count($existingSkuIds) + $index,
            ]);
        }

        // Remove items that no longer have fitments
        $removedSkuIds = array_diff($existingSkuIds, $fitmentSkuIds);
        if (!empty($removedSkuIds)) {
            $bundleProduct->items()
                ->whereIn('sku_id', $removedSkuIds)
                ->delete();
        }
    }

    /**
     * Generate bundle product name
     */
    protected function generateBundleName(Vehicle $vehicle): string
    {
        $name = 'Bundle for ' . $vehicle->make . ' ' . $vehicle->model;
        
        if ($vehicle->year_from && $vehicle->year_to) {
            if ($vehicle->year_from === $vehicle->year_to) {
                $name .= ' (' . $vehicle->year_from . ')';
            } else {
                $name .= ' (' . $vehicle->year_from . '-' . $vehicle->year_to . ')';
            }
        } elseif ($vehicle->year_from) {
            $name .= ' (' . $vehicle->year_from . '+)';
        } elseif ($vehicle->year_to) {
            $name .= ' (Up to ' . $vehicle->year_to . ')';
        }

        return $name;
    }

    /**
     * Generate bundle product description
     */
    protected function generateDescription(Vehicle $vehicle): string
    {
        $description = 'Product bundle compatible with ' . $vehicle->make . ' ' . $vehicle->model;
        
        if ($vehicle->year_from && $vehicle->year_to) {
            $description .= ' from ' . $vehicle->year_from . ' to ' . $vehicle->year_to;
        } elseif ($vehicle->year_from) {
            $description .= ' from ' . $vehicle->year_from;
        } elseif ($vehicle->year_to) {
            $description .= ' up to ' . $vehicle->year_to;
        }

        $description .= '. This bundle contains all compatible FEBEST products for this vehicle.';

        return $description;
    }

    /**
     * Regenerate all bundle products from fitments
     */
    public function regenerateAll(): array
    {
        $results = [
            'processed' => 0,
            'created' => 0,
            'updated' => 0,
            'errors' => [],
        ];

        try {
            // Get all vehicles that have fitments
            $vehicles = Vehicle::whereHas('fitments', function ($query) {
                $query->whereHas('sku');
            })->get();

            foreach ($vehicles as $vehicle) {
                try {
                    $existing = BundleProduct::where('vehicle_id', $vehicle->id)->exists();
                    $bundle = $this->generateForVehicle($vehicle);

                    if ($bundle) {
                        $results['processed']++;
                        if ($existing) {
                            $results['updated']++;
                        } else {
                            $results['created']++;
                        }
                    }
                } catch (\Exception $e) {
                    $results['errors'][] = "Vehicle ID {$vehicle->id}: " . $e->getMessage();
                }
            }
        } catch (\Exception $e) {
            $results['errors'][] = 'Regeneration failed: ' . $e->getMessage();
        }

        return $results;
    }
}

