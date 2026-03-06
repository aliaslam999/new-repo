<?php

namespace Botble\Ecommerce\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarModel extends BaseModel
{
    protected $table = 'ec_car_models';

    protected $fillable = [
        'make_id',
        'name',
        'slug',
        'order',
        'status',
        'vpic_model_id',
    ];

    protected $casts = [
        'make_id' => 'int',
        'order' => 'int',
        'vpic_model_id' => 'int',
    ];

    public function make(): BelongsTo
    {
        return $this->belongsTo(CarMake::class, 'make_id');
    }

    public function years(): HasMany
    {
        return $this->hasMany(CarYear::class, 'model_id');
    }

    public function activeYears(): HasMany
    {
        return $this->years();
    }
}

