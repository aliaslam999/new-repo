<?php

namespace Botble\Ecommerce\Http\Controllers;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Ecommerce\Models\Product;
use Botble\Ecommerce\Repositories\Interfaces\ProductInterface;
use Botble\VehicleGarage\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductCarFilterController extends BaseController
{
    public function __construct(
        protected ProductInterface $productRepository
    ) {
    }

    /**
     * Get car makes (merk mobil) from vehicles table
     * Returns distinct makes for dropdown
     */
    public function getMakes(Request $request, BaseHttpResponse $response)
    {
        $limit = (int) $request->input('limit', 50);
        
        // Query distinct makes from vehicles table
        $makes = Vehicle::select('make')
            ->distinct()
            ->whereNotNull('make')
            ->where('make', '!=', '')
            ->orderBy('make')
            ->limit($limit)
            ->get()
            ->map(function ($item, $index) {
                return [
                    'id' => $item->make, // Use make name as ID
                    'name' => $item->make,
                ];
            });

        return response()->json([
            'data' => $makes,
            'error' => false,
            'message' => 'Success'
        ]);
    }

    /**
     * Search car makes with keyword from vehicles table
     */
    public function searchMakes(Request $request, BaseHttpResponse $response)
    {
        $keyword = trim($request->input('q', ''));
        $limit = (int) $request->input('limit', 50);

        // Query distinct makes from vehicles table
        $query = Vehicle::select('make')
            ->distinct()
            ->whereNotNull('make')
            ->where('make', '!=', '');

        // If keyword provided, filter by LIKE
        if ($keyword) {
            $query->where('make', 'LIKE', "%{$keyword}%");
        }

        $makes = $query->orderBy('make')
            ->limit($limit)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->make,
                    'name' => $item->make,
                ];
            });

        return response()->json([
            'data' => $makes,
            'error' => false,
            'message' => 'Success'
        ]);
    }

    /**
     * Get car models from vehicles table based on make
     */
    public function getModels(Request $request, BaseHttpResponse $response)
    {
        $make = $request->input('make_id'); // This is actually make name now
        $limit = (int) $request->input('limit', 50);

        if (!$make) {
            return response()->json([
                'data' => [],
                'error' => true,
                'message' => 'make_id (make name) is required'
            ], 400);
        }

        // Query distinct models from vehicles table where make matches
        $models = Vehicle::select('model')
            ->distinct()
            ->where('make', $make)
            ->whereNotNull('model')
            ->where('model', '!=', '')
            ->orderBy('model')
            ->limit($limit)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->model,
                    'name' => $item->model,
                ];
            });

        return response()->json([
            'data' => $models,
            'error' => false,
            'message' => 'Success'
        ]);
    }

    /**
     * Search car models from vehicles table with keyword
     */
    public function searchModels(Request $request, BaseHttpResponse $response)
    {
        $make = $request->input('make_id'); // This is actually make name now
        $keyword = trim($request->input('q', ''));
        $limit = (int) $request->input('limit', 50);

        if (!$make) {
            return response()->json([
                'data' => [],
                'error' => true,
                'message' => 'make_id (make name) is required'
            ], 400);
        }

        // Query distinct models from vehicles table where make matches
        $query = Vehicle::select('model')
            ->distinct()
            ->where('make', $make)
            ->whereNotNull('model')
            ->where('model', '!=', '');

        // If keyword provided, filter by LIKE
        if ($keyword) {
            $query->where('model', 'LIKE', "%{$keyword}%");
        }

        $models = $query->orderBy('model')
            ->limit($limit)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->model,
                    'name' => $item->model,
                ];
            });

        return response()->json([
            'data' => $models,
            'error' => false,
            'message' => 'Success'
        ]);
    }

    /**
     * Get car years from vehicles table based on make and model
     */
    public function getYears(Request $request, BaseHttpResponse $response)
    {
        $make = $request->input('make_id'); // This is actually make name now  
        $model = $request->input('model_id'); // This is actually model name now

        if (!$make || !$model) {
            return response()->json([
                'data' => [],
                'error' => true,
                'message' => 'make_id and model_id (names) are required'
            ], 400);
        }

        // Get vehicles matching make and model, then extract unique years from year_from/year_to range
        $vehicles = Vehicle::where('make', $make)
            ->where('model', $model)
            ->whereNotNull('year_from')
            ->get(['year_from', 'year_to']);

        // Collect all unique years from the ranges
        $yearsSet = [];
        foreach ($vehicles as $vehicle) {
            $startYear = (int) $vehicle->year_from;
            $endYear = $vehicle->year_to ? (int) $vehicle->year_to : $startYear;
            
            for ($year = $startYear; $year <= $endYear; $year++) {
                $yearsSet[$year] = true;
            }
        }

        // Sort years descending and format as array
        $years = collect(array_keys($yearsSet))
            ->sortDesc()
            ->values()
            ->map(function ($year) {
                return [
                    'id' => (string) $year,
                    'name' => (string) $year,
                    'year' => (string) $year,
                ];
            });

        return response()->json([
            'data' => $years,
            'error' => false,
            'message' => 'Success'
        ]);
    }

    /**
     * Filter produk berdasarkan car info dan part number
     */
    public function filterProducts(Request $request, BaseHttpResponse $response)
    {
        $makeId = $request->input('make_id');
        $modelId = $request->input('model_id');
        $yearId = $request->input('year_id');
        $partNumber = $request->input('part_number');
        $oeNumber = $request->input('oe_number');
        $categoryId = $request->input('category_id');
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 20);

        // Query produk dengan filter car compatibility
        $query = Product::query()
            ->where('ec_products.is_variation', 0)
            ->where('ec_products.status', 'published');

        // Filter berdasarkan part number atau OE number (optimized dengan whereExists)
        if ($partNumber) {
            $query->where(function ($q) use ($partNumber) {
                $q->where('ec_products.part_number', 'like', "%{$partNumber}%")
                    ->orWhere('ec_products.sku', 'like', "%{$partNumber}%")
                    ->orWhereExists(function ($subQuery) use ($partNumber) {
                        $subQuery->select(DB::raw(1))
                            ->from('ec_product_car_compatibility')
                            ->whereColumn('ec_product_car_compatibility.product_id', 'ec_products.id')
                            ->where('ec_product_car_compatibility.part_number', 'like', "%{$partNumber}%");
                    });
            });
        }

        if ($oeNumber) {
            $query->where(function ($q) use ($oeNumber) {
                $q->where('ec_products.oe_number', 'like', "%{$oeNumber}%")
                    ->orWhereExists(function ($subQuery) use ($oeNumber) {
                        $subQuery->select(DB::raw(1))
                            ->from('ec_product_car_compatibility')
                            ->whereColumn('ec_product_car_compatibility.product_id', 'ec_products.id')
                            ->where('ec_product_car_compatibility.oe_number', 'like', "%{$oeNumber}%");
                    });
            });
        }

        // Filter berdasarkan car compatibility (optimized dengan whereExists)
        if ($makeId || $modelId || $yearId) {
            $query->whereExists(function ($subQuery) use ($makeId, $modelId, $yearId) {
                $subQuery->select(DB::raw(1))
                    ->from('ec_product_car_compatibility')
                    ->whereColumn('ec_product_car_compatibility.product_id', 'ec_products.id');
                
                if ($makeId) {
                    $subQuery->where('ec_product_car_compatibility.car_make_id', $makeId);
                }
                if ($modelId) {
                    $subQuery->where('ec_product_car_compatibility.car_model_id', $modelId);
                }
                if ($yearId) {
                    $subQuery->where('ec_product_car_compatibility.car_year_id', $yearId);
                }
            });
        }

        // Filter berdasarkan kategori (optimized dengan whereExists)
        if ($categoryId) {
            $query->whereExists(function ($subQuery) use ($categoryId) {
                $subQuery->select(DB::raw(1))
                    ->from('ec_product_category_product')
                    ->whereColumn('ec_product_category_product.product_id', 'ec_products.id')
                    ->join('ec_product_categories', 'ec_product_categories.id', '=', 'ec_product_category_product.category_id')
                    ->where('ec_product_categories.id', $categoryId);
            });
        }

        // Pagination dengan eager loading yang dioptimasi
        // images adalah attribute (kolom JSON), bukan relasi, jadi tidak perlu eager load
        $products = $query
            ->with([
                'categories:id,name,slug',
                'carCompatibility' => function($q) {
                    $q->select('id', 'product_id', 'car_make_id', 'car_model_id', 'car_year_id')
                      ->with([
                          'carMake:id,name,slug',
                          'carModel:id,name,slug,make_id',
                          'carYear:id,year,model_id'
                      ]);
                }
            ])
            ->select('ec_products.*')
            ->orderBy('ec_products.order')
            ->orderBy('ec_products.created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        return $response->setData([
            'products' => $products->items(),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    /**
     * Save selected vehicle to session and cookies
     */
    public function saveSelection(Request $request, BaseHttpResponse $response)
    {
        Log::info('Vehicle Filter: Saving selection', $request->all());

        $makeId = $request->input('make_id');
        $modelId = $request->input('model_id');
        $yearId = $request->input('year_id');
        $makeName = $request->input('make_name');
        $modelName = $request->input('model_name');
        $yearName = $request->input('year');

        $vehicleData = [
            'make_id' => $makeId,
            'model_id' => $modelId,
            'year_id' => $yearId,
            'make_name' => $makeName,
            'model_name' => $modelName,
            'year' => $yearName,
        ];

        // Save to session
        session(['selected_vehicle' => $vehicleData]);
        session()->save(); // Force save logging
        Log::info('Vehicle Filter: Session saved', session()->all());

        // Save to cookies for guest users (30 days)
        $cookieLifetime = 30 * 24 * 60; // 30 days in minutes
        Cookie::queue('selected_vehicle', json_encode($vehicleData), $cookieLifetime);

        return $response->setMessage(__('Vehicle selection saved successfully'));
    }

    /**
     * Clear vehicle selection from session and cookies
     */
    public function clearSelection(BaseHttpResponse $response)
    {
        session()->forget('selected_vehicle');
        
        // Clear cookie
        Cookie::queue(Cookie::forget('selected_vehicle'));
        
        return $response->setMessage(__('Vehicle selection cleared'));
    }
}

