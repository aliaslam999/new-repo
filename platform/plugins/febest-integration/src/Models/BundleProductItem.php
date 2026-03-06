<?php

namespace Botble\FebestIntegration\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BundleProductItem extends BaseModel
{
    protected $table = 'bundle_product_items';

    protected $fillable = [
        'bundle_product_id',
        'sku_id',
        'quantity',
        'order',
    ];

    protected $casts = [
        'quantity' => 'int',
        'order' => 'int',
    ];

    public function bundleProduct(): BelongsTo
    {
        return $this->belongsTo(BundleProduct::class, 'bundle_product_id');
    }

    public function sku(): BelongsTo
    {
        return $this->belongsTo(FebestSku::class, 'sku_id');
    }
}

