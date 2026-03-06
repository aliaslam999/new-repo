<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GlobalSettings extends Model
{
    use HasFactory;

    protected $table = 'global_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    public $timestamps = true;
}

