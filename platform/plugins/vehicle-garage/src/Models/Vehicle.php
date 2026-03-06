<?php

namespace Botble\VehicleGarage\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends BaseModel
{
    protected $table = 'vehicles';

    protected $fillable = [
        'make',
        'model',
        'generation',
        'trim',
        'engine',
        'year_from',
        'year_to',
        'body_type',
        'fuel_type',
        'notes',
    ];

    protected $casts = [
        'year_from' => 'integer',
        'year_to' => 'integer',
    ];

    /**
     * Get the display name for the vehicle
     * Format: "Make Model (Year Range)" or "Make Model" if no year
     * Examples: "Toyota Camry (2020-2023)", "Honda Civic", "BMW X5 (2019-2022)"
     */
    public function getDisplayNameAttribute(): string
    {
        // Base: Make + Model (always required)
        $displayName = trim(($this->make ?? '') . ' ' . ($this->model ?? ''));
        
        // Add generation if available (optional, for more specific identification)
        if ($this->generation) {
            $displayName .= ' ' . trim($this->generation);
        }
        
        // Add trim if available
        if ($this->trim) {
            $displayName .= ' ' . trim($this->trim);
        }
        
        // Add year range if available (most important for user readability)
        if ($this->year_from || $this->year_to) {
            if ($this->year_from && $this->year_to) {
                // Both years: "2020-2023"
                if ($this->year_from === $this->year_to) {
                    $yearRange = (string) $this->year_from;
                } else {
                    $yearRange = $this->year_from . '-' . $this->year_to;
                }
            } elseif ($this->year_from) {
                // Only from year: "2020+"
                $yearRange = $this->year_from . '+';
            } elseif ($this->year_to) {
                // Only to year: "up to 2023"
                $yearRange = 'up to ' . $this->year_to;
            } else {
                $yearRange = null;
            }
            
            if ($yearRange) {
                $displayName .= ' (' . $yearRange . ')';
            }
        }
        
        // Add engine info only if generation and trim are not available (to avoid too long display)
        if (!$this->generation && !$this->trim && $this->engine) {
            $displayName .= ' ' . trim($this->engine);
        }
        
        return trim($displayName);
    }

    /**
     * Get the short display name (make + model)
     */
    public function getShortNameAttribute(): string
    {
        return $this->make . ' ' . $this->model;
    }

    /**
     * Products that fit this vehicle
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            \Botble\Ecommerce\Models\Product::class,
            'product_fitments',
            'vehicle_id',
            'product_id'
        )->withPivot(['year_from', 'year_to', 'position', 'notes'])
          ->withTimestamps();
    }

    /**
     * Product fitments
     */
    public function fitments(): HasMany
    {
        return $this->hasMany(ProductFitment::class);
    }

    /**
     * SKU fitments (FEBEST integration)
     */
    public function skuFitments(): HasMany
    {
        return $this->hasMany(\Botble\FebestIntegration\Models\SkuFitment::class);
    }

    /**
     * User garages
     */
    public function userGarages(): HasMany
    {
        return $this->hasMany(VehicleUserGarage::class);
    }

    /**
     * Scope: Filter by make
     */
    public function scopeByMake($query, string $make)
    {
        return $query->where('make', $make);
    }

    /**
     * Scope: Filter by model
     */
    public function scopeByModel($query, string $model)
    {
        return $query->where('model', $model);
    }

    /**
     * Scope: Filter by generation
     */
    public function scopeByGeneration($query, string $generation)
    {
        return $query->where('generation', $generation);
    }

    /**
     * Scope: Filter by trim
     */
    public function scopeByTrim($query, string $trim)
    {
        return $query->where('trim', $trim);
    }

    /**
     * Scope: Filter by engine
     */
    public function scopeByEngine($query, string $engine)
    {
        return $query->where('engine', $engine);
    }
}


