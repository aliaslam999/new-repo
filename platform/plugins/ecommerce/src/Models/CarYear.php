<?php

namespace Botble\Ecommerce\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarYear extends BaseModel
{
    protected $table = 'ec_car_years';

    protected $fillable = [
        'model_id',
        'year',
    ];

    protected $casts = [
        'model_id' => 'int',
        'year' => 'int',
    ];

    public function model(): BelongsTo
    {
        return $this->belongsTo(CarModel::class, 'model_id');
    }
}

