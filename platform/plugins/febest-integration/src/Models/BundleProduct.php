<?php

namespace Botble\FebestIntegration\Models;

use Botble\Base\Models\BaseModel;
use Botble\VehicleGarage\Models\Vehicle;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BundleProduct extends BaseModel
{
    protected $table = 'bundle_products';

    protected $fillable = [
        'vehicle_id',
        'name',
        'slug',
        'description',
        'status',
        'order',
    ];

    protected $casts = [
        'order' => 'int',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BundleProductItem::class, 'bundle_product_id')->orderBy('order');
    }

    public function skus(): HasMany
    {
        return $this->hasMany(BundleProductItem::class, 'bundle_product_id')
            ->with('sku')
            ->orderBy('order');
    }

    public function getTotalSkusAttribute(): int
    {
        return $this->items()->count();
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function getDisplayNameAttribute(): string
    {
        if ($this->vehicle) {
            return $this->name . ' (' . $this->vehicle->display_name . ')';
        }
        return $this->name;
    }
}

