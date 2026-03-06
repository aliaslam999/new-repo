<?php

namespace Botble\VehicleGarage\Models;

use Botble\ACL\Models\User;
use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleUserGarage extends BaseModel
{
    protected $table = 'vehicle_user_garages';

    protected $fillable = [
        'vehicle_id',
        'user_id',
        'session_id',
        'is_default',
        'nickname',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    /**
     * Vehicle relationship
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * User relationship
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Set as default vehicle for user
     */
    public function setAsDefault(): void
    {
        // Remove default flag from other vehicles for this user/session
        $query = static::query();
        
        if ($this->user_id) {
            $query->where('user_id', $this->user_id);
        } else {
            $query->where('session_id', $this->session_id);
        }
        
        $query->where('id', '!=', $this->id)
              ->update(['is_default' => false]);
        
        $this->update(['is_default' => true]);
    }
}

