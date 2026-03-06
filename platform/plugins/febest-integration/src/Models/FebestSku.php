<?php

namespace Botble\FebestIntegration\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FebestSku extends BaseModel
{
    protected $table = 'febest_skus';

    protected $fillable = [
        'sku',
        'name',
        'slug',
        'image_url',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Scope to get only active SKUs
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Vehicle fitments for this SKU
     */
    public function fitments(): HasMany
    {
        return $this->hasMany(SkuFitment::class, 'sku_id');
    }
}


