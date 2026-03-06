<?php

namespace Botble\FebestIntegration\Models;

use Botble\Base\Models\BaseModel;

class ProductLocal extends BaseModel
{
    protected $table = 'products_local';

    protected $fillable = [
        'sku_febest',
        'name',
        'slug',
        'image_url',
        'description',
        'price',
        'stock',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Scope to get only active products
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}














