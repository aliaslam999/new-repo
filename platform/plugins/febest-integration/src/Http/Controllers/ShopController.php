<?php

namespace Botble\FebestIntegration\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\FebestIntegration\Models\FebestSku;
use Botble\FebestIntegration\Models\ProductLocal;
use Botble\FebestIntegration\Services\FebestFacade;
use Illuminate\Http\Request;

class ShopController extends BaseController
{
    protected FebestFacade $febestFacade;

    public function __construct(FebestFacade $febestFacade)
    {
        $this->febestFacade = $febestFacade;
    }

    /**
     * Display listing of products
     */
    public function index(Request $request)
    {
        $catalogMode = config('plugins.febest-integration.febest.catalog_mode', 'db');
        $enabled = config('plugins.febest-integration.febest.enabled', false);

        if (!$enabled) {
            return response()->json([
                'error' => 'FEBEST integration is disabled',
            ], 503);
        }

        $products = [];

        if ($catalogMode === 'db') {
            // MODE_A_DB_CATALOG: Products from local database
            $products = ProductLocal::active()
                ->select('id', 'sku_febest', 'name', 'slug', 'image_url', 'description')
                ->get()
                ->map(function ($product) {
                    return [
                        'id' => $product->id,
                        'sku' => $product->sku_febest,
                        'name' => $product->name,
                        'slug' => $product->slug,
                        'image_url' => $product->image_url,
                        'description' => $product->description,
                    ];
                })
                ->toArray();
        } else {
            // MODE_B_API_CATALOG: Products from febest_skus
            $products = FebestSku::active()
                ->select('id', 'sku', 'name', 'slug', 'image_url', 'description')
                ->get()
                ->map(function ($sku) {
                    return [
                        'id' => $sku->id,
                        'sku' => $sku->sku,
                        'name' => $sku->name,
                        'slug' => $sku->slug,
                        'image_url' => $sku->image_url,
                        'description' => $sku->description,
                    ];
                })
                ->toArray();
        }

        // Enrich with price and stock from FEBEST
        $products = $this->febestFacade->getEnrichedProducts($products);

        // Format consistent response
        $formattedProducts = array_map(function ($product) {
            return [
                'id' => $product['id'] ?? null,
                'sku' => $product['sku'] ?? null,
                'name' => $product['name'] ?? null,
                'slug' => $product['slug'] ?? null,
                'image_url' => $product['image_url'] ?? null,
                'description' => $product['description'] ?? null,
                'price' => $product['price'] ?? null,
                'rrp' => $product['rrp'] ?? null,
                'stock_total' => $product['stock_total'] ?? null,
                'stock_by_warehouse' => $product['stock_by_warehouse'] ?? [],
                'availability_label' => $product['availability_label'] ?? 'unknown',
            ];
        }, $products);

        if ($request->wantsJson()) {
            return response()->json([
                'products' => $formattedProducts,
            ]);
        }

        return view('plugins/febest-integration::shop.index', [
            'products' => $formattedProducts,
        ]);
    }

    /**
     * Display product detail
     */
    public function show(string $slug, Request $request)
    {
        $catalogMode = config('plugins.febest-integration.febest.catalog_mode', 'db');
        $enabled = config('plugins.febest-integration.febest.enabled', false);

        if (!$enabled) {
            return response()->json([
                'error' => 'FEBEST integration is disabled',
            ], 503);
        }

        $product = null;

        if ($catalogMode === 'db') {
            // MODE_A_DB_CATALOG
            $productModel = ProductLocal::active()
                ->where('slug', $slug)
                ->first();

            if (!$productModel) {
                abort(404);
            }

            $product = [
                'id' => $productModel->id,
                'sku' => $productModel->sku_febest,
                'name' => $productModel->name,
                'slug' => $productModel->slug,
                'image_url' => $productModel->image_url,
                'description' => $productModel->description,
            ];
        } else {
            // MODE_B_API_CATALOG
            $productModel = FebestSku::active()
                ->where('slug', $slug)
                ->first();

            if (!$productModel) {
                abort(404);
            }

            $product = [
                'id' => $productModel->id,
                'sku' => $productModel->sku,
                'name' => $productModel->name,
                'slug' => $productModel->slug,
                'image_url' => $productModel->image_url,
                'description' => $productModel->description,
            ];
        }

        // Enrich with price and stock from FEBEST
        $enriched = $this->febestFacade->getEnrichedProducts([$product]);
        $product = $enriched[0] ?? $product;

        // Format consistent response
        $formattedProduct = [
            'id' => $product['id'] ?? null,
            'sku' => $product['sku'] ?? null,
            'name' => $product['name'] ?? null,
            'slug' => $product['slug'] ?? null,
            'image_url' => $product['image_url'] ?? null,
            'description' => $product['description'] ?? null,
            'price' => $product['price'] ?? null,
            'rrp' => $product['rrp'] ?? null,
            'stock_total' => $product['stock_total'] ?? null,
            'stock_by_warehouse' => $product['stock_by_warehouse'] ?? [],
            'availability_label' => $product['availability_label'] ?? 'unknown',
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'product' => $formattedProduct,
            ]);
        }

        return view('plugins/febest-integration::shop.show', [
            'product' => $formattedProduct,
        ]);
    }
}






