<?php

namespace Botble\FebestIntegration\Services;

use Botble\FebestIntegration\Models\FebestSku;
use Botble\FebestIntegration\Models\ProductLocal;
use Botble\FebestIntegration\Models\SkuFitment;
use Botble\Ecommerce\Models\Product as EcommerceProduct;
use Botble\Ecommerce\Models\CarMake;
use Botble\Ecommerce\Models\CarModel;
use Botble\Ecommerce\Models\CarYear;
use Botble\Ecommerce\Models\ProductCarCompatibility;
use Botble\VehicleGarage\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FebestSyncService
{
    protected FebestClient $client;
    protected FebestInventory $inventory;
    protected FebestPrice $price;

    public function __construct(
        FebestClient $client,
        FebestInventory $inventory,
        FebestPrice $price
    ) {
        $this->client = $client;
        $this->inventory = $inventory;
        $this->price = $price;
    }

    /**
     * Sync SKUs from inventory API
     * Get all SKUs that have stock in any warehouse
     */
    public function syncSkusFromInventory(): array
    {
        $startTime = microtime(true);
        $logs = [];
        
        try {
            $warehouses = config('plugins.febest-integration.febest.warehouses_enabled', []);
            
            // If warehouses is empty, try to get all warehouses (empty string = all)
            if (empty($warehouses)) {
                $warehouses = [''];
            }
            
            Log::info('[FEBEST Sync] Starting SKU sync', [
                'warehouses' => $warehouses,
                'catalog_mode' => config('plugins.febest-integration.febest.catalog_mode'),
            ]);
            
            $logs[] = [
                'step' => 'init',
                'message' => 'Starting SKU sync from inventory API',
                'warehouses' => $warehouses,
                'timestamp' => now()->toIso8601String(),
            ];
            
            // Get inventory data (all SKUs with stock)
            // Pass empty array for warehouses to get all warehouses
            $apiStartTime = microtime(true);
            $inventoryData = $this->inventory->getStock([], []);
            $apiDuration = round((microtime(true) - $apiStartTime) * 1000, 2);
            
            Log::info('[FEBEST Sync] API Response received', [
                'duration_ms' => $apiDuration,
                'response_size' => strlen(json_encode($inventoryData)),
                'warehouses_count' => count($inventoryData),
            ]);
            
            $logs[] = [
                'step' => 'api_call',
                'message' => 'Inventory API called successfully',
                'duration_ms' => $apiDuration,
                'response_preview' => $this->previewResponse($inventoryData),
                'timestamp' => now()->toIso8601String(),
            ];
            
            $skus = [];
            foreach ($inventoryData as $warehouse => $warehouseStock) {
                if (is_array($warehouseStock)) {
                    foreach ($warehouseStock as $sku => $stock) {
                        if ($stock > 0 && !in_array($sku, $skus)) {
                            $skus[] = $sku;
                        }
                    }
                }
            }

            Log::info('[FEBEST Sync] SKUs extracted', [
                'total_skus' => count($skus),
                'sample_skus' => array_slice($skus, 0, 10),
            ]);
            
            $logs[] = [
                'step' => 'extract_skus',
                'message' => 'SKUs extracted from inventory data',
                'total_skus' => count($skus),
                'sample_skus' => array_slice($skus, 0, 10),
                'timestamp' => now()->toIso8601String(),
            ];

            $results = [
                'total' => count($skus),
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => [],
                'logs' => $logs,
                'api_response' => $inventoryData,
                'api_duration_ms' => $apiDuration,
            ];

            $catalogMode = config('plugins.febest-integration.febest.catalog_mode', 'db');
            
            // Store catalog mode info in results
            $results['catalog_mode'] = $catalogMode;
            // SKU is always synced to both tables regardless of catalog_mode
            $results['storage_location'] = 'Local Products (products_local) + SKU Management (febest_skus)';
            $results['menu_location'] = 'FEBEST Integration → Local Products & SKU Management';

            DB::beginTransaction();

            // Track created/updated separately for ProductLocal and FebestSku
            $productLocalCreated = 0;
            $productLocalUpdated = 0;
            $febestSkuCreated = 0;
            $febestSkuUpdated = 0;

            foreach ($skus as $sku) {
                try {
                    // Always sync to FebestSku (needed for SKU Fitment mapping and SKU Management)
                    $febestSku = FebestSku::firstOrNew(['sku' => $sku]);
                    $isNewFebestSku = !$febestSku->exists;
                    
                    if ($isNewFebestSku) {
                        $febestSku->name = $sku; // Default name, user can update later
                        $febestSku->slug = Str::slug($sku);
                        $febestSku->is_active = true;
                        $febestSkuCreated++;
                    } else {
                        $febestSkuUpdated++;
                    }
                    
                    $febestSku->save();

                    // --- Sync to ec_products (Standard Ecommerce) ---
                    $ecProduct = EcommerceProduct::firstOrNew(['sku' => $sku]);
                    $isNewEcProduct = !$ecProduct->exists;
                    
                    if ($isNewEcProduct) {
                        $ecProduct->name = $febestSku->name ?: $sku;
                        $ecProduct->status = 'published';
                        $ecProduct->product_type = 'physical';
                        $ecProduct->stock_status = 'in_stock';
                    } else {
                        // Update name, slug, image from FebestSku if exists
                        if ($febestSku->name) {
                            $ecProduct->name = $febestSku->name;
                        }
                    }
                    
                    // Sync slug from FebestSku
                    if ($febestSku->slug) {
                        $ecProduct->slug = $febestSku->slug;
                    }
                    
                    // Sync image from FebestSku if exists
                    if ($febestSku->image_url) {
                        $ecProduct->image = $febestSku->image_url;
                    }
                    
                    // Sync description from FebestSku if exists
                    if ($febestSku->description) {
                        $ecProduct->description = $febestSku->description;
                    }
                    
                    $ecProduct->sku = $sku;
                    $ecProduct->part_number = $sku;
                    $ecProduct->synced_at = now();
                    
                    try {
                        $ecProduct->save();
                    } catch (\Exception $e) {
                        // Log error but continue with other SKUs
                        Log::error("Failed to save ec_product for SKU {$sku}", [
                            'error' => $e->getMessage(),
                            'sku' => $sku,
                        ]);
                        throw $e; // Re-throw to be caught by outer try-catch
                    }

                    // --- Sync to ProductLocal (Plugin Specific) ---
                    // This ensures SKU is available in both places regardless of catalog_mode
                    $product = ProductLocal::firstOrNew(['sku_febest' => $sku]);
                    $isNewProduct = !$product->exists;
                    
                    if ($isNewProduct) {
                        $product->name = $sku; // Default name, user can update later
                        $product->slug = Str::slug($sku);
                        $product->is_active = true;
                        $productLocalCreated++;
                    } else {
                        $productLocalUpdated++;
                    }
                    
                    $product->save();
                } catch (\Exception $e) {
                    $results['errors'][] = "SKU {$sku}: " . $e->getMessage();
                    $results['skipped']++;
                    Log::error("Failed to sync SKU {$sku}", ['error' => $e->getMessage()]);
                }
            }

            // Update results with actual counts
            // SKU is synced to both tables, so we show combined stats
            $results['created'] = max($productLocalCreated, $febestSkuCreated);
            $results['updated'] = max($productLocalUpdated, $febestSkuUpdated);
            $results['product_local_created'] = $productLocalCreated;
            $results['product_local_updated'] = $productLocalUpdated;
            $results['febest_sku_created'] = $febestSkuCreated;
            $results['febest_sku_updated'] = $febestSkuUpdated;

            DB::commit();
            
            $totalDuration = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::info('[FEBEST Sync] SKU sync completed', [
                'total' => $results['total'],
                'created' => $results['created'],
                'updated' => $results['updated'],
                'skipped' => $results['skipped'],
                'duration_ms' => $totalDuration,
            ]);
            
            $results['logs'][] = [
                'step' => 'complete',
                'message' => 'SKU sync completed successfully',
                'duration_ms' => $totalDuration,
                'timestamp' => now()->toIso8601String(),
            ];
            
            $results['total_duration_ms'] = $totalDuration;

            return $results;
        } catch (\Exception $e) {
            DB::rollBack();
            
            $errorLog = [
                'step' => 'error',
                'message' => 'SKU sync failed',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'timestamp' => now()->toIso8601String(),
            ];
            
            Log::error('[FEBEST Sync] Failed to sync SKUs from inventory', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            if (isset($results)) {
                $results['logs'][] = $errorLog;
                $results['errors'][] = $e->getMessage();
            }
            
            throw $e;
        }
    }
    
    /**
     * Preview response for logging (limit size)
     */
    protected function previewResponse($data, $limit = 5): array
    {
        if (!is_array($data)) {
            return ['type' => gettype($data), 'preview' => substr(json_encode($data), 0, 200)];
        }
        
        $preview = [];
        $count = 0;
        foreach ($data as $key => $value) {
            if ($count >= $limit) {
                $preview['...'] = '... (truncated)';
                break;
            }
            
            if (is_array($value)) {
                $preview[$key] = [
                    'count' => count($value),
                    'sample' => array_slice($value, 0, 3, true),
                ];
            } else {
                $preview[$key] = $value;
            }
            $count++;
        }
        
        return $preview;
    }

    /**
     * Sync prices for existing SKUs
     */
    public function syncPrices(): array
    {
        $startTime = microtime(true);
        $logs = [];
        
        try {
            $catalogMode = config('plugins.febest-integration.febest.catalog_mode', 'db');
            
            Log::info('[FEBEST Sync] Starting price sync', ['catalog_mode' => $catalogMode]);
            
            $logs[] = [
                'step' => 'init',
                'message' => 'Starting price sync',
                'catalog_mode' => $catalogMode,
                'timestamp' => now()->toIso8601String(),
            ];
            
            if ($catalogMode === 'db') {
                $products = ProductLocal::active()
                    ->whereNotNull('sku_febest')
                    ->get();
                $skus = $products->pluck('sku_febest')->filter()->unique()->toArray();
            } else {
                $skus = FebestSku::active()
                    ->whereNotNull('sku')
                    ->pluck('sku')
                    ->filter()
                    ->unique()
                    ->toArray();
            }

            Log::info('[FEBEST Sync] SKUs to sync prices', [
                'total_skus' => count($skus),
                'sample_skus' => array_slice($skus, 0, 10),
            ]);
            
            $logs[] = [
                'step' => 'get_skus',
                'message' => 'Retrieved SKUs from database',
                'total_skus' => count($skus),
                'sample_skus' => array_slice($skus, 0, 10),
                'timestamp' => now()->toIso8601String(),
            ];

            if (empty($skus)) {
                return [
                    'total' => 0,
                    'synced' => 0,
                    'errors' => [],
                    'logs' => $logs,
                ];
            }

            // Get prices from API
            $apiStartTime = microtime(true);
            $prices = $this->price->getPrices($skus);
            $apiDuration = round((microtime(true) - $apiStartTime) * 1000, 2);
            
            Log::info('[FEBEST Sync] Price API response', [
                'duration_ms' => $apiDuration,
                'prices_count' => count($prices),
                'response_preview' => $this->previewResponse($prices),
            ]);
            
            $logs[] = [
                'step' => 'api_call',
                'message' => 'Price API called successfully',
                'duration_ms' => $apiDuration,
                'response_preview' => $this->previewResponse($prices),
                'timestamp' => now()->toIso8601String(),
            ];

            // Persist prices to database
            foreach ($prices as $sku => $priceData) {
                $price = $priceData['price'] ?? null;
                if ($price !== null) {
                    // Update ec_products
                    EcommerceProduct::where('sku', $sku)->update(['price' => $price]);
                    
                    // Update products_local (if exists)
                    ProductLocal::where('sku_febest', $sku)->update(['price' => $price]);
                }
            }

            $results = [
                'total' => count($skus),
                'synced' => count($prices),
                'errors' => [],
                'logs' => $logs,
                'api_response' => $prices,
                'api_duration_ms' => $apiDuration,
            ];
            
            $totalDuration = round((microtime(true) - $startTime) * 1000, 2);
            $results['total_duration_ms'] = $totalDuration;
            
            $results['logs'][] = [
                'step' => 'complete',
                'message' => 'Price sync completed',
                'duration_ms' => $totalDuration,
                'timestamp' => now()->toIso8601String(),
            ];

            return $results;
        } catch (\Exception $e) {
            Log::error('[FEBEST Sync] Failed to sync prices', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            if (isset($results)) {
                $results['logs'][] = [
                    'step' => 'error',
                    'message' => 'Price sync failed',
                    'error' => $e->getMessage(),
                    'timestamp' => now()->toIso8601String(),
                ];
                $results['errors'][] = $e->getMessage();
            }
            
            throw $e;
        }
    }

    /**
     * Sync stock for existing SKUs
     */
    public function syncStock(): array
    {
        $startTime = microtime(true);
        $logs = [];
        
        try {
            $catalogMode = config('plugins.febest-integration.febest.catalog_mode', 'db');
            $warehouses = config('plugins.febest-integration.febest.warehouses_enabled', []);
            
            Log::info('[FEBEST Sync] Starting stock sync', [
                'catalog_mode' => $catalogMode,
                'warehouses' => $warehouses,
            ]);
            
            $logs[] = [
                'step' => 'init',
                'message' => 'Starting stock sync',
                'catalog_mode' => $catalogMode,
                'warehouses' => $warehouses,
                'timestamp' => now()->toIso8601String(),
            ];
            
            if ($catalogMode === 'db') {
                $products = ProductLocal::active()
                    ->whereNotNull('sku_febest')
                    ->get();
                $skus = $products->pluck('sku_febest')->filter()->unique()->toArray();
            } else {
                $skus = FebestSku::active()
                    ->whereNotNull('sku')
                    ->pluck('sku')
                    ->filter()
                    ->unique()
                    ->toArray();
            }

            Log::info('[FEBEST Sync] SKUs to sync stock', [
                'total_skus' => count($skus),
                'sample_skus' => array_slice($skus, 0, 10),
            ]);
            
            $logs[] = [
                'step' => 'get_skus',
                'message' => 'Retrieved SKUs from database',
                'total_skus' => count($skus),
                'sample_skus' => array_slice($skus, 0, 10),
                'timestamp' => now()->toIso8601String(),
            ];

            if (empty($skus)) {
                return [
                    'total' => 0,
                    'synced' => 0,
                    'errors' => [],
                    'logs' => $logs,
                ];
            }

            // Get stock from API
            $apiStartTime = microtime(true);
            $inventory = $this->inventory->getStock($skus, $warehouses);
            $apiDuration = round((microtime(true) - $apiStartTime) * 1000, 2);
            
            Log::info('[FEBEST Sync] Stock API response', [
                'duration_ms' => $apiDuration,
                'warehouses_count' => count($inventory),
                'response_preview' => $this->previewResponse($inventory),
            ]);
            
            $logs[] = [
                'step' => 'api_call',
                'message' => 'Stock API called successfully',
                'duration_ms' => $apiDuration,
                'response_preview' => $this->previewResponse($inventory),
                'timestamp' => now()->toIso8601String(),
            ];

            // Persist stock to database
            foreach ($skus as $sku) {
                $stockByWarehouse = [];
                foreach ($inventory as $warehouse => $warehouseStock) {
                    if (isset($warehouseStock[$sku])) {
                        $stockByWarehouse[$warehouse] = (int) $warehouseStock[$sku];
                    }
                }

                if (!empty($stockByWarehouse)) {
                    $stockTotal = \Botble\FebestIntegration\Helpers\FebestStockResolver::resolve($stockByWarehouse);
                    
                    // Update ec_products
                    EcommerceProduct::where('sku', $sku)->update([
                        'quantity' => $stockTotal,
                        'stock_status' => $stockTotal > 0 ? 'in_stock' : 'out_of_stock'
                    ]);
                    
                    // Update products_local
                    ProductLocal::where('sku_febest', $sku)->update(['stock' => $stockTotal]);
                }
            }

            $results = [
                'total' => count($skus),
                'synced' => count($inventory) > 0 ? count($skus) : 0,
                'errors' => [],
                'logs' => $logs,
                'api_response' => $inventory,
                'api_duration_ms' => $apiDuration,
            ];
            
            $totalDuration = round((microtime(true) - $startTime) * 1000, 2);
            $results['total_duration_ms'] = $totalDuration;
            
            $results['logs'][] = [
                'step' => 'complete',
                'message' => 'Stock sync completed',
                'duration_ms' => $totalDuration,
                'timestamp' => now()->toIso8601String(),
            ];

            return $results;
        } catch (\Exception $e) {
            Log::error('[FEBEST Sync] Failed to sync stock', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            if (isset($results)) {
                $results['logs'][] = [
                    'step' => 'error',
                    'message' => 'Stock sync failed',
                    'error' => $e->getMessage(),
                    'timestamp' => now()->toIso8601String(),
                ];
                $results['errors'][] = $e->getMessage();
            }
            
            throw $e;
        }
    }

    /**
     * Sync SKUs from ProductLocal to FebestSku
     * This ensures all SKUs in products_local also exist in febest_skus table
     * Useful when data exists in Local Products but missing in SKU Management
     */
    public function syncSkusFromProductLocal(): array
    {
        $startTime = microtime(true);
        $logs = [];
        
        try {
            Log::info('[FEBEST Sync] Starting sync from ProductLocal to FebestSku');
            
            $logs[] = [
                'step' => 'init',
                'message' => 'Starting sync from Local Products to SKU Management',
                'timestamp' => now()->toIso8601String(),
            ];

            // Get all products from products_local that have SKU
            $products = ProductLocal::whereNotNull('sku_febest')
                ->where('sku_febest', '!=', '')
                ->get();

            Log::info('[FEBEST Sync] Found products in ProductLocal', [
                'total' => $products->count(),
            ]);

            $logs[] = [
                'step' => 'get_products',
                'message' => 'Retrieved products from Local Products',
                'total' => $products->count(),
                'timestamp' => now()->toIso8601String(),
            ];

            $created = 0;
            $updated = 0;
            $skipped = 0;
            $errors = [];

            DB::beginTransaction();

            foreach ($products as $product) {
                try {
                    $sku = $product->sku_febest;
                    
                    if (empty($sku)) {
                        $skipped++;
                        continue;
                    }

                    // Check if SKU already exists in febest_skus
                    $febestSku = FebestSku::firstOrNew(['sku' => $sku]);
                    $isNew = !$febestSku->exists;

                    // Update or set fields from ProductLocal
                    if ($isNew) {
                        $febestSku->name = $product->name ?: $sku;
                        $febestSku->slug = $product->slug ?: Str::slug($sku);
                        $febestSku->is_active = $product->is_active ?? true;
                        $created++;
                    } else {
                        // Update existing record if ProductLocal has newer/better data
                        if ($product->name && $product->name !== $sku) {
                            $febestSku->name = $product->name;
                        }
                        if ($product->slug) {
                            $febestSku->slug = $product->slug;
                        }
                        if ($product->image_url) {
                            $febestSku->image_url = $product->image_url;
                        }
                        if ($product->description) {
                            $febestSku->description = $product->description;
                        }
                        $updated++;
                    }

                    // Sync image and description if available
                    if ($product->image_url) {
                        $febestSku->image_url = $product->image_url;
                    }
                    if ($product->description) {
                        $febestSku->description = $product->description;
                    }

                    $febestSku->save();
                } catch (\Exception $e) {
                    $errors[] = "SKU {$product->sku_febest}: " . $e->getMessage();
                    $skipped++;
                    Log::error("Failed to sync SKU from ProductLocal", [
                        'sku' => $product->sku_febest,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            DB::commit();

            $totalDuration = round((microtime(true) - $startTime) * 1000, 2);

            Log::info('[FEBEST Sync] Sync from ProductLocal completed', [
                'total' => $products->count(),
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
                'duration_ms' => $totalDuration,
            ]);

            $logs[] = [
                'step' => 'complete',
                'message' => 'Sync from Local Products to SKU Management completed',
                'total' => $products->count(),
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
                'duration_ms' => $totalDuration,
                'timestamp' => now()->toIso8601String(),
            ];

            return [
                'total' => $products->count(),
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
                'errors' => $errors,
                'logs' => $logs,
                'total_duration_ms' => $totalDuration,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('[FEBEST Sync] Failed to sync from ProductLocal', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $errorLog = [
                'step' => 'error',
                'message' => 'Sync from Local Products failed',
                'error' => $e->getMessage(),
                'timestamp' => now()->toIso8601String(),
            ];

            if (isset($logs)) {
                $logs[] = $errorLog;
            }

            throw $e;
        }
    }

    /**
     * Full sync: SKUs, prices, and stock
     */
    public function fullSync(): array
    {
        $results = [
            'skus' => [],
            'prices' => [],
            'stock' => [],
            'errors' => [],
        ];

        try {
            // Step 1: Sync SKUs
            $results['skus'] = $this->syncSkusFromInventory();
        } catch (\Exception $e) {
            $results['errors'][] = 'SKU Sync failed: ' . $e->getMessage();
            Log::error('SKU sync failed in full sync', ['error' => $e->getMessage()]);
        }

        try {
            // Step 2: Sync Prices
            $results['prices'] = $this->syncPrices();
        } catch (\Exception $e) {
            $results['errors'][] = 'Price Sync failed: ' . $e->getMessage();
            Log::error('Price sync failed in full sync', ['error' => $e->getMessage()]);
        }

        try {
            // Step 3: Sync Stock
            $results['stock'] = $this->syncStock();
        } catch (\Exception $e) {
            $results['errors'][] = 'Stock Sync failed: ' . $e->getMessage();
            Log::error('Stock sync failed in full sync', ['error' => $e->getMessage()]);
        }

        return $results;
    }

    /**
     * Sync SKU fitments to ecommerce car compatibility
     * Maps sku_fitments (febest_skus ↔ vehicles) to ec_product_car_compatibility (ec_products ↔ ec_car_*)
     */
    public function syncFitmentsToEcommerce(array $options = []): array
    {
        $startTime = microtime(true);
        $logs = [];
        
        try {
            $force = $options['force'] ?? false;
            $skuId = $options['sku_id'] ?? null;
            
            Log::info('[FEBEST Sync] Starting fitment to ecommerce compatibility sync', [
                'force' => $force,
                'sku_id' => $skuId,
            ]);
            
            $logs[] = [
                'step' => 'init',
                'message' => 'Starting fitment to ecommerce compatibility sync',
                'force' => $force,
                'timestamp' => now()->toIso8601String(),
            ];

            // Get all sku fitments with relationships
            $query = SkuFitment::with(['sku', 'vehicle']);
            
            if ($skuId) {
                $query->where('sku_id', $skuId);
            }
            
            $fitments = $query->get();
            
            Log::info('[FEBEST Sync] Fitments retrieved', [
                'total_fitments' => $fitments->count(),
            ]);
            
            $logs[] = [
                'step' => 'get_fitments',
                'message' => 'Retrieved fitments from database',
                'total_fitments' => $fitments->count(),
                'timestamp' => now()->toIso8601String(),
            ];

            $results = [
                'total' => $fitments->count(),
                'synced' => 0,
                'skipped' => 0,
                'errors' => [],
                'logs' => $logs,
            ];

            DB::beginTransaction();

            foreach ($fitments as $fitment) {
                try {
                    // Skip if SKU or vehicle is missing
                    if (!$fitment->sku || !$fitment->vehicle) {
                        $results['skipped']++;
                        continue;
                    }

                    $sku = $fitment->sku->sku;
                    if (empty($sku)) {
                        $results['skipped']++;
                        continue;
                    }

                    // Find ecommerce product by SKU
                    $ecProduct = EcommerceProduct::where('sku', $sku)->first();
                    if (!$ecProduct) {
                        $results['skipped']++;
                        Log::debug("Ecommerce product not found for SKU: {$sku}");
                        continue;
                    }

                    $vehicle = $fitment->vehicle;
                    
                    // Map vehicle.make to ec_car_makes
                    $carMake = null;
                    if (!empty($vehicle->make)) {
                        $carMake = CarMake::firstOrCreate(
                            ['slug' => Str::slug($vehicle->make)],
                            [
                                'name' => $vehicle->make,
                                'status' => 'published',
                                'order' => 0,
                            ]
                        );
                    }

                    // Map vehicle.model to ec_car_models
                    $carModel = null;
                    if ($carMake && !empty($vehicle->model)) {
                        $carModel = CarModel::firstOrCreate(
                            [
                                'make_id' => $carMake->id,
                                'slug' => Str::slug($vehicle->model),
                            ],
                            [
                                'name' => $vehicle->model,
                                'status' => 'published',
                                'order' => 0,
                            ]
                        );
                    }

                    // Handle years - create compatibility for each year in range
                    $yearsToSync = [];
                    
                    if ($carModel) {
                        // If fitment has year_from and year_to, create compatibility for each year
                        if ($fitment->year_from && $fitment->year_to) {
                            for ($year = $fitment->year_from; $year <= $fitment->year_to; $year++) {
                                $yearsToSync[] = $year;
                            }
                        } elseif ($fitment->year_from) {
                            $yearsToSync[] = $fitment->year_from;
                        } elseif ($fitment->year_to) {
                            $yearsToSync[] = $fitment->year_to;
                        } elseif ($vehicle->year_from && $vehicle->year_to) {
                            // Use vehicle year range if fitment doesn't have specific years
                            for ($year = $vehicle->year_from; $year <= $vehicle->year_to; $year++) {
                                $yearsToSync[] = $year;
                            }
                        } elseif ($vehicle->year_from) {
                            $yearsToSync[] = $vehicle->year_from;
                        } elseif ($vehicle->year_to) {
                            $yearsToSync[] = $vehicle->year_to;
                        }
                    }

                    // If no specific years, create one compatibility record without year
                    if (empty($yearsToSync)) {
                        $yearsToSync = [null];
                    }

                    // Create compatibility records
                    foreach ($yearsToSync as $year) {
                        $carYear = null;
                        
                        if ($year !== null && $carModel) {
                            $carYear = CarYear::firstOrCreate(
                                [
                                    'model_id' => $carModel->id,
                                    'year' => (int) $year,
                                ]
                            );
                        }

                        // Check if compatibility already exists
                        $existing = ProductCarCompatibility::where('product_id', $ecProduct->id)
                            ->where('car_make_id', $carMake?->id)
                            ->where('car_model_id', $carModel?->id)
                            ->where('car_year_id', $carYear?->id)
                            ->first();

                        if (!$existing || $force) {
                            if ($existing && $force) {
                                // Update existing
                                $existing->update([
                                    'part_number' => $ecProduct->part_number ?? $sku,
                                    'oe_number' => $ecProduct->oe_number,
                                    'notes' => $fitment->notes ?? null,
                                ]);
                            } else {
                                // Create new
                                ProductCarCompatibility::create([
                                    'product_id' => $ecProduct->id,
                                    'car_make_id' => $carMake?->id,
                                    'car_model_id' => $carModel?->id,
                                    'car_year_id' => $carYear?->id,
                                    'part_number' => $ecProduct->part_number ?? $sku,
                                    'oe_number' => $ecProduct->oe_number,
                                    'notes' => $fitment->notes ?? null,
                                ]);
                            }
                        }
                    }

                    $results['synced']++;
                } catch (\Exception $e) {
                    $results['errors'][] = "Fitment ID {$fitment->id}: " . $e->getMessage();
                    $results['skipped']++;
                    Log::error("Failed to sync fitment to ecommerce", [
                        'fitment_id' => $fitment->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            DB::commit();
            
            $totalDuration = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::info('[FEBEST Sync] Fitment to ecommerce sync completed', [
                'total' => $results['total'],
                'synced' => $results['synced'],
                'skipped' => $results['skipped'],
                'duration_ms' => $totalDuration,
            ]);
            
            $results['logs'][] = [
                'step' => 'complete',
                'message' => 'Fitment to ecommerce compatibility sync completed',
                'total' => $results['total'],
                'synced' => $results['synced'],
                'skipped' => $results['skipped'],
                'duration_ms' => $totalDuration,
                'timestamp' => now()->toIso8601String(),
            ];
            
            $results['total_duration_ms'] = $totalDuration;

            return $results;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('[FEBEST Sync] Failed to sync fitments to ecommerce', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            if (isset($results)) {
                $results['logs'][] = [
                    'step' => 'error',
                    'message' => 'Fitment to ecommerce sync failed',
                    'error' => $e->getMessage(),
                    'timestamp' => now()->toIso8601String(),
                ];
                $results['errors'][] = $e->getMessage();
            }
            
            throw $e;
        }
    }
}

