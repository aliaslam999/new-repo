<?php

namespace Botble\AutoPartsAi\Models;

use Botble\Base\Casts\SafeContent;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Models\BaseModel;

class AutoPartsAi extends BaseModel
{
    protected $table = 'auto_parts_ais';

      protected $fillable = [
        'name',
        'status',
        'description',    // SEO/product description
        'ai_confidence',  // AI confidence score (0–1)
    ];

    protected $casts = [
        'status'        => BaseStatusEnum::class,
        'name'          => SafeContent::class,
        'description'   => SafeContent::class,
        'ai_confidence' => 'float',
    ];
}
