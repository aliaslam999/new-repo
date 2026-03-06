<?php

namespace Botble\VehicleGarage\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\VehicleGarage\Models\CrossRef;
use Botble\VehicleGarage\Models\OemRef;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AutocompleteController extends BaseController
{
    /**
     * Get OEM brand suggestions
     */
    public function getOemBrands(Request $request): JsonResponse
    {
        $query = $request->input('q', '');
        $cacheKey = 'oem_brands_' . md5($query);

        $brands = Cache::remember($cacheKey, 86400, function () use ($query) {
            $queryBuilder = OemRef::select('vehicle_brand')
                ->distinct()
                ->orderBy('vehicle_brand');

            if (!empty($query)) {
                $queryBuilder->where('vehicle_brand', 'LIKE', strtoupper($query) . '%');
            }

            return $queryBuilder->limit(20)
                ->pluck('vehicle_brand')
                ->map(function ($brand) {
                    return ['value' => $brand];
                })
                ->values();
        });

        return response()->json($brands);
    }

    /**
     * Get Analog/Cross-reference brand suggestions
     */
    public function getAnalogBrands(Request $request): JsonResponse
    {
        $query = $request->input('q', '');
        $cacheKey = 'analog_brands_' . md5($query);

        $brands = Cache::remember($cacheKey, 86400, function () use ($query) {
            $queryBuilder = CrossRef::select('ref_brand')
                ->distinct()
                ->orderBy('ref_brand');

            if (!empty($query)) {
                $queryBuilder->where('ref_brand', 'LIKE', strtoupper($query) . '%');
            }

            return $queryBuilder->limit(20)
                ->pluck('ref_brand')
                ->map(function ($brand) {
                    return ['value' => $brand];
                })
                ->values();
        });

        return response()->json($brands);
    }

    /**
     * Get OEM number suggestions
     */
    public function getOemSuggestions(Request $request): JsonResponse
    {
        $brand = $request->input('brand');
        $query = $request->input('q', '');

        if (empty($brand) || empty($query)) {
            return response()->json([]);
        }

        $cacheKey = 'oem_suggestions_' . md5($brand . '_' . $query);

        $suggestions = Cache::remember($cacheKey, 300, function () use ($brand, $query) {
            return OemRef::byBrand($brand)
                ->byOemNumberPrefix($query)
                ->select('oem_number_norm')
                ->distinct()
                ->orderBy('oem_number_norm')
                ->limit(20)
                ->pluck('oem_number_norm')
                ->values();
        });

        return response()->json($suggestions);
    }

    /**
     * Get Analog/Cross-reference number suggestions
     */
    public function getAnalogSuggestions(Request $request): JsonResponse
    {
        $brand = $request->input('brand');
        $query = $request->input('q', '');

        if (empty($brand) || empty($query)) {
            return response()->json([]);
        }

        $cacheKey = 'analog_suggestions_' . md5($brand . '_' . $query);

        $suggestions = Cache::remember($cacheKey, 300, function () use ($brand, $query) {
            return CrossRef::byBrand($brand)
                ->byRefNumberPrefix($query)
                ->select('ref_number_norm')
                ->distinct()
                ->orderBy('ref_number_norm')
                ->limit(20)
                ->pluck('ref_number_norm')
                ->values();
        });

        return response()->json($suggestions);
    }
}

