<?php

namespace Botble\VehicleGarage\Models;

use Botble\Base\Models\BaseModel;
use Botble\Ecommerce\Models\Product;
use Botble\VehicleGarage\Helpers\PartNumberNormalizer;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrossRef extends BaseModel
{
    protected $table = 'febest_cross_refs';

    protected $fillable = [
        'product_id',
        'sku_febest',
        'ref_brand',
        'ref_number',
        'ref_number_norm',
        'notes',
    ];

    protected static function booted(): void
    {
        static::saving(function ($model) {
            // Auto-normalize on save
            if (!empty($model->ref_number) && empty($model->ref_number_norm)) {
                $model->ref_number_norm = PartNumberNormalizer::normalize($model->ref_number);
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
        return $query->where('ref_brand', $brand);
    }

    /**
     * Scope: Search by normalized reference number
     */
    public function scopeByRefNumber($query, string $refNumber)
    {
        $normalized = PartNumberNormalizer::normalize($refNumber);
        return $query->where('ref_number_norm', $normalized);
    }

    /**
     * Scope: Search by normalized reference number prefix (for autocomplete)
     */
    public function scopeByRefNumberPrefix($query, string $prefix)
    {
        $normalized = PartNumberNormalizer::normalize($prefix);
        return $query->where('ref_number_norm', 'LIKE', $normalized . '%');
    }
}

