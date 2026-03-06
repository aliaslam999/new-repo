<?php

namespace Botble\VehicleGarage\Models;

use Botble\Base\Models\BaseModel;
use Botble\Ecommerce\Models\Product;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductFitment extends BaseModel
{
    protected $table = 'product_fitments';

    protected $fillable = [
        'product_id',
        'vehicle_id',
        'year_from',
        'year_to',
        'position',
        'notes',
    ];

    protected $casts = [
        'year_from' => 'integer',
        'year_to' => 'integer',
    ];

    /**
     * Product relationship
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Vehicle relationship
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Check if fitment matches a specific year
     */
    public function matchesYear(?int $year): bool
    {
        if ($year === null) {
            return true;
        }

        if ($this->year_from && $year < $this->year_from) {
            return false;
        }

        if ($this->year_to && $year > $this->year_to) {
            return false;
        }

        return true;
    }
}

