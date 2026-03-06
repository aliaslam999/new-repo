<?php

namespace Botble\FebestIntegration\Models;

use Botble\Base\Models\BaseModel;
use Botble\VehicleGarage\Models\Vehicle;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkuFitment extends BaseModel
{
    protected $table = 'sku_fitments';

    protected $fillable = [
        'sku_id',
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
     * SKU relationship
     */
    public function sku(): BelongsTo
    {
        return $this->belongsTo(FebestSku::class, 'sku_id');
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













