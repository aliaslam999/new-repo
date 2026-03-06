<?php

namespace Botble\VehicleGarage\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Ecommerce\Models\Product;
use Botble\VehicleGarage\Helpers\PartNumberNormalizer;
use Botble\VehicleGarage\Helpers\SelectedVehicle;
use Botble\VehicleGarage\Models\CrossRef;
use Botble\VehicleGarage\Models\OemRef;
use Illuminate\Http\Request;

class SearchController extends BaseController
{
    /**
     * Search products by SKU, OEM, or Analog number
     */
    public function search(Request $request)
    {
        $searchMode = $request->input('mode', 'sku'); // sku, oem, analog
        $query = $request->input('q', '');
        $brand = $request->input('brand', '');

        if (empty($query)) {
            return response()->json(['products' => []]);
        }

        $vehicleId = SelectedVehicle::id();
        $products = collect();

        switch ($searchMode) {
            case 'oem':
                $products = $this->searchByOem($query, $brand, $vehicleId);
                break;

            case 'analog':
                $products = $this->searchByAnalog($query, $brand, $vehicleId);
                break;

            case 'sku':
            default:
                $products = $this->searchBySku($query, $vehicleId);
                break;
        }

        return response()->json([
            'products' => $products->values()->all(),
        ]);
    }

    /**
     * Search by SKU
     */
    protected function searchBySku(string $query, ?int $vehicleId)
    {
        $normalized = PartNumberNormalizer::normalize($query);

        $productQuery = Product::query()
            ->where('status', \Botble\Base\Enums\BaseStatusEnum::PUBLISHED)
            ->where('is_variation', false)
            ->where(function ($q) use ($normalized) {
                $q->where('sku', 'LIKE', '%' . $normalized . '%')
                  ->orWhere('part_number', 'LIKE', '%' . $normalized . '%');
            });

        if ($vehicleId) {
            $productQuery->forVehicle($vehicleId);
        }

        return $productQuery->get();
    }

    /**
     * Search by OEM number
     */
    protected function searchByOem(string $query, string $brand, ?int $vehicleId)
    {
        $normalized = PartNumberNormalizer::normalize($query);

        $oemRefs = OemRef::query();

        if (!empty($brand)) {
            $oemRefs->byBrand($brand);
        }

        $oemRefs->byOemNumber($normalized);

        $productIds = $oemRefs->pluck('product_id')->filter()->unique();

        if ($productIds->isEmpty()) {
            return collect();
        }

        $productQuery = Product::query()
            ->where('status', \Botble\Base\Enums\BaseStatusEnum::PUBLISHED)
            ->where('is_variation', false)
            ->whereIn('id', $productIds);

        if ($vehicleId) {
            $productQuery->forVehicle($vehicleId);
        }

        return $productQuery->get();
    }

    /**
     * Search by Analog/Cross-reference number
     */
    protected function searchByAnalog(string $query, string $brand, ?int $vehicleId)
    {
        $normalized = PartNumberNormalizer::normalize($query);

        $crossRefs = CrossRef::query();

        if (!empty($brand)) {
            $crossRefs->byBrand($brand);
        }

        $crossRefs->byRefNumber($normalized);

        $productIds = $crossRefs->pluck('product_id')->filter()->unique();

        if ($productIds->isEmpty()) {
            return collect();
        }

        $productQuery = Product::query()
            ->where('status', \Botble\Base\Enums\BaseStatusEnum::PUBLISHED)
            ->where('is_variation', false)
            ->whereIn('id', $productIds);

        if ($vehicleId) {
            $productQuery->forVehicle($vehicleId);
        }

        return $productQuery->get();
    }
}

