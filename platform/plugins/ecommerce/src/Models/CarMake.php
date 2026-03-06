<?php

namespace Botble\Ecommerce\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarMake extends BaseModel
{
    protected $table = 'ec_car_makes';

    protected $fillable = [
        'name',
        'slug',
        'logo',
        'order',
        'status',
        'vpic_make_id',
    ];

    protected $casts = [
        'order' => 'int',
        'vpic_make_id' => 'int',
    ];

    public function models(): HasMany
    {
        return $this->hasMany(CarModel::class, 'make_id');
    }

    public function activeModels(): HasMany
    {
        return $this->models()->where('status', 'published');
    }
}

