<?php

namespace Botble\VehicleGarage\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\VehicleGarage\Helpers\SelectedVehicle;
use Botble\VehicleGarage\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VehicleController extends BaseController
{
    /**
     * Get makes (brands)
     */
    public function getMakes(): JsonResponse
    {
        $makes = Vehicle::select('make')
            ->distinct()
            ->orderBy('make')
            ->pluck('make');

        return response()->json($makes);
    }

    /**
     * Get popular makes (brands) - hardcoded list
     */
    public function getPopularMakes(): JsonResponse
    {
        // Hardcoded list of popular brands
        $popularMakes = [
            'AUDI',
            'BMW',
            'FORD',
            'MERCEDES-BENZ',
            'PEUGEOT',
            'RENAULT',
            'SKODA',
            'TOYOTA',
            'VOLVO',
            'VW',
        ];

        // Get only makes that exist in database
        $makes = Vehicle::select('make')
            ->distinct()
            ->whereIn('make', $popularMakes)
            ->orderByRaw('FIELD(make, "' . implode('","', $popularMakes) . '")')
            ->pluck('make');

        return response()->json($makes);
    }

    /**
     * Get models for a make
     */
    public function getModels(Request $request): JsonResponse
    {
        $make = $request->input('make');
        
        if (!$make) {
            return response()->json([], 400);
        }

        $models = Vehicle::where('make', $make)
            ->select('model')
            ->distinct()
            ->orderBy('model')
            ->pluck('model');

        return response()->json($models);
    }

    /**
     * Get generations for a make/model
     */
    public function getGenerations(Request $request): JsonResponse
    {
        $make = $request->input('make');
        $model = $request->input('model');
        
        if (!$make || !$model) {
            return response()->json([], 400);
        }

        $generations = Vehicle::where('make', $make)
            ->where('model', $model)
            ->select('generation')
            ->distinct()
            ->whereNotNull('generation')
            ->orderBy('generation')
            ->pluck('generation');

        return response()->json($generations);
    }

    /**
     * Get trims for a make/model/generation
     */
    public function getTrims(Request $request): JsonResponse
    {
        $make = $request->input('make');
        $model = $request->input('model');
        $generation = $request->input('generation');
        
        if (!$make || !$model) {
            return response()->json([], 400);
        }

        $query = Vehicle::where('make', $make)
            ->where('model', $model);

        if ($generation) {
            $query->where('generation', $generation);
        }

        $trims = $query->select('trim')
            ->distinct()
            ->whereNotNull('trim')
            ->orderBy('trim')
            ->pluck('trim');

        return response()->json($trims);
    }

    /**
     * Get engines for a make/model/generation/trim
     */
    public function getEngines(Request $request): JsonResponse
    {
        $make = $request->input('make');
        $model = $request->input('model');
        $generation = $request->input('generation');
        $trim = $request->input('trim');
        
        if (!$make || !$model) {
            return response()->json([], 400);
        }

        $query = Vehicle::where('make', $make)
            ->where('model', $model);

        if ($generation) {
            $query->where('generation', $generation);
        }

        if ($trim) {
            $query->where('trim', $trim);
        }

        $engines = $query->select('engine')
            ->distinct()
            ->whereNotNull('engine')
            ->orderBy('engine')
            ->pluck('engine');

        return response()->json($engines);
    }

    /**
     * Get vehicles based on selection
     */
    public function getVehicles(Request $request): JsonResponse
    {
        $make = $request->input('make');
        $model = $request->input('model');
        $generation = $request->input('generation');
        $trim = $request->input('trim');
        $engine = $request->input('engine');

        $query = Vehicle::query();

        if ($make) {
            $query->where('make', $make);
        }
        if ($model) {
            $query->where('model', $model);
        }
        if ($generation) {
            $query->where('generation', $generation);
        }
        if ($trim) {
            $query->where('trim', $trim);
        }
        if ($engine) {
            $query->where('engine', $engine);
        }

        $vehicles = $query->limit(50)->get()->map(function ($vehicle) {
            return [
                'id' => $vehicle->id,
                'display_name' => $vehicle->display_name,
                'short_name' => $vehicle->short_name,
                'make' => $vehicle->make,
                'model' => $vehicle->model,
                'generation' => $vehicle->generation,
                'trim' => $vehicle->trim,
                'engine' => $vehicle->engine,
                'year_from' => $vehicle->year_from,
                'year_to' => $vehicle->year_to,
            ];
        });

        return response()->json($vehicles);
    }

    /**
     * Set selected vehicle
     */
    public function setSelected(Request $request): JsonResponse
    {
        $vehicleId = $request->input('vehicle_id');
        
        if ($vehicleId) {
            $vehicle = Vehicle::find($vehicleId);
            if (!$vehicle) {
                return response()->json(['error' => 'Vehicle not found'], 404);
            }
        }

        SelectedVehicle::set($vehicleId);

        return response()->json([
            'success' => true,
            'vehicle' => $vehicleId ? SelectedVehicle::get() : null,
        ]);
    }

    /**
     * Get selected vehicle
     */
    public function getSelected(): JsonResponse
    {
        $vehicle = SelectedVehicle::get();

        return response()->json([
            'vehicle' => $vehicle ? [
                'id' => $vehicle->id,
                'display_name' => $vehicle->display_name,
                'short_name' => $vehicle->short_name,
            ] : null,
        ]);
    }

    /**
     * Clear selected vehicle
     */
    public function clearSelected(): JsonResponse
    {
        SelectedVehicle::clear();

        return response()->json(['success' => true]);
    }
}









