<?php

namespace Botble\VehicleGarage\Models;

use Botble\Base\Models\BaseModel;
use Botble\Ecommerce\Models\Product;
use Botble\VehicleGarage\Helpers\PartNumberNormalizer;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OemRef extends BaseModel
{
    protected $table = 'febest_oem_refs';

    protected $fillable = [
        'product_id',
        'sku_febest',
        'vehicle_brand',
        'oem_number',
        'oem_number_norm',
        'notes',
    ];

    protected static function booted(): void
    {
        static::saving(function ($model) {
            // Auto-normalize on save
            if (!empty($model->oem_number) && empty($model->oem_number_norm)) {
                $model->oem_number_norm = PartNumberNormalizer::normalize($model->oem_number);
            }
        });
    }

    /**
     * Product relationship
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Scope: Filter by brand
     */
    public function scopeByBrand($query, string $brand)
    {
        return $query->where('vehicle_brand', $brand);
    }

    /**
     * Scope: Search by normalized OEM number
     */
    public function scopeByOemNumber($query, string $oemNumber)
    {
        $normalized = PartNumberNormalizer::normalize($oemNumber);
        return $query->where('oem_number_norm', $normalized);
    }

    /**
     * Scope: Search by normalized OEM number prefix (for autocomplete)
     */
    public function scopeByOemNumberPrefix($query, string $prefix)
    {
        $normalized = PartNumberNormalizer::normalize($prefix);
        return $query->where('oem_number_norm', 'LIKE', $normalized . '%');
    }
}

