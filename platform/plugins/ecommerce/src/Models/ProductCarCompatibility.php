<?php

namespace Botble\Ecommerce\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductCarCompatibility extends BaseModel
{
    protected $table = 'ec_product_car_compatibility';

    protected $fillable = [
        'product_id',
        'car_make_id',
        'car_model_id',
        'car_year_id',
        'part_number',
        'oe_number',
        'notes',
    ];

    protected $casts = [
        'product_id' => 'int',
        'car_make_id' => 'int',
        'car_model_id' => 'int',
        'car_year_id' => 'int',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function carMake(): BelongsTo
    {
        return $this->belongsTo(CarMake::class, 'car_make_id');
    }

    public function carModel(): BelongsTo
    {
        return $this->belongsTo(CarModel::class, 'car_model_id');
    }

    public function carYear(): BelongsTo
    {
        return $this->belongsTo(CarYear::class, 'car_year_id');
    }
}

