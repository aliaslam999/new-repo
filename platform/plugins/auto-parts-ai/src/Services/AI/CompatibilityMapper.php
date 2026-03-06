<?php

namespace Botble\AutoPartsAi\Services\AI;

use Illuminate\Support\Facades\Log;

class CompatibilityMapper
{
    public static function map($product, array $aiData)
    {
        // Log::warning(
        //     'ssssssssssssssssssssssssssssssssssssssssssss',
        //     ['compatible_vehicles' => $aiData]
        // );

        if (!empty($aiData['compatible_vehicles'])) {
            foreach ($aiData['compatible_vehicles'] as $vehicle) {
                // \DB::table('product_vehicle')->updateOrInsert([
                //     'product_id' => $product->id,
                //     'vehicle_variant_id' => $vehicle['id'] ?? null,
                // ]);
            }
        }
    }
}
