<?php

namespace Botble\VehicleGarage\Helpers;

use Botble\VehicleGarage\Models\Vehicle;
use Botble\VehicleGarage\Models\VehicleUserGarage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;

class SelectedVehicle
{
    /**
     * Get the currently selected vehicle ID
     */
    public static function id(): ?int
    {
        if (!config('plugins.vehicle-garage.vehicle.vehicle_filter_enabled', true)) {
            return null;
        }

        $userId = Auth::id();
        $sessionKey = config('plugins.vehicle-garage.vehicle.session_key', 'selected_vehicle_id');
        
        // For logged-in users, check database first
        if ($userId) {
            $garage = VehicleUserGarage::where('user_id', $userId)
                ->where('is_default', true)
                ->first();
            
            if ($garage) {
                // Sync to session
                Session::put($sessionKey, $garage->vehicle_id);
                return $garage->vehicle_id;
            }
        }
        
        // Check session
        if (Session::has($sessionKey)) {
            $vehicleId = Session::get($sessionKey);
            if (self::vehicleExists($vehicleId)) {
                return $vehicleId;
            }
        }
        
        // Check cookie (for guests)
        $cookieName = config('plugins.vehicle-garage.vehicle.cookie_name', 'selected_vehicle_id');
        if (Cookie::has($cookieName)) {
            $vehicleId = (int) Cookie::get($cookieName);
            if (self::vehicleExists($vehicleId)) {
                Session::put($sessionKey, $vehicleId);
                return $vehicleId;
            }
        }
        
        return null;
    }

    /**
     * Get the selected vehicle model
     */
    public static function get(): ?Vehicle
    {
        $id = self::id();
        return $id ? Vehicle::find($id) : null;
    }

    /**
     * Set the selected vehicle
     */
    public static function set(?int $vehicleId, bool $isDefault = true): void
    {
        if ($vehicleId === null) {
            self::clear();
            return;
        }

        if (!self::vehicleExists($vehicleId)) {
            return;
        }

        $userId = Auth::id();
        $sessionKey = config('plugins.vehicle-garage.vehicle.session_key', 'selected_vehicle_id');
        $sessionId = Session::getId();

        // Store in session
        Session::put($sessionKey, $vehicleId);

        // For logged-in users, save to database
        if ($userId) {
            $garage = VehicleUserGarage::firstOrNew([
                'user_id' => $userId,
                'vehicle_id' => $vehicleId,
            ]);

            $garage->is_default = $isDefault;
            $garage->save();

            if ($isDefault) {
                $garage->setAsDefault();
            }
        } else {
            // For guests, store in database with session_id
            $garage = VehicleUserGarage::firstOrNew([
                'session_id' => $sessionId,
                'vehicle_id' => $vehicleId,
            ]);

            $garage->is_default = $isDefault;
            $garage->save();

            if ($isDefault) {
                $garage->setAsDefault();
            }

            // Also set cookie
            $cookieName = config('plugins.vehicle-garage.vehicle.cookie_name', 'selected_vehicle_id');
            $cookieLifetime = config('plugins.vehicle-garage.vehicle.cookie_lifetime', 30);
            Cookie::queue($cookieName, $vehicleId, $cookieLifetime * 24 * 60);
        }
    }

    /**
     * Clear the selected vehicle
     */
    public static function clear(): void
    {
        $userId = Auth::id();
        $sessionKey = config('plugins.vehicle-garage.vehicle.session_key', 'selected_vehicle_id');
        $sessionId = Session::getId();

        Session::forget($sessionKey);

        if ($userId) {
            VehicleUserGarage::where('user_id', $userId)
                ->where('is_default', true)
                ->update(['is_default' => false]);
        } else {
            VehicleUserGarage::where('session_id', $sessionId)
                ->where('is_default', true)
                ->update(['is_default' => false]);
        }

        // Clear cookie
        $cookieName = config('plugins.vehicle-garage.vehicle.cookie_name', 'selected_vehicle_id');
        Cookie::queue(Cookie::forget($cookieName));
    }

    /**
     * Check if vehicle exists
     */
    protected static function vehicleExists(?int $vehicleId): bool
    {
        if ($vehicleId === null) {
            return false;
        }

        return Vehicle::where('id', $vehicleId)->exists();
    }
}

