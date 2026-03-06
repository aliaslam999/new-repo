<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TapResponse extends Model
{
    use HasFactory;

    protected $table = 'tap_responses';

    protected $fillable = [
        'api_type',
        'post_request',
        'data_response',
        'tap_customer_id',
        'tap_card_id',
        'tap_subscription_id',
        'tap_agreement_id',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'post_request' => 'array',
        'data_response' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public $timestamps = true;
}

