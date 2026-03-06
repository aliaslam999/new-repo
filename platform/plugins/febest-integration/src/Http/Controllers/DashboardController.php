<?php

namespace Botble\FebestIntegration\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\Breadcrumb;
use Botble\FebestIntegration\Models\FebestSku;
use Botble\Ecommerce\Models\Product;
use Illuminate\Support\Facades\Log;

class DashboardController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add('FEBEST Integration', route('febest-integration.settings'))
            ->add('Dashboard', route('febest-integration.dashboard'));
    }

    public function index()
    {
        try {
            $this->pageTitle('FEBEST Integration Dashboard');

            // Calculate statistics safely
            $stats = [
                'total_skus' => 0,
                'active_skus' => 0,
                'products_with_images' => 0,
                'featured_products' => 0,
            ];

            try {
                $stats['total_skus'] = FebestSku::count();
            } catch (\Exception $e) {
                Log::warning('Failed to count total SKUs', ['error' => $e->getMessage()]);
            }

            try {
                $stats['active_skus'] = FebestSku::where('is_active', true)->count();
            } catch (\Exception $e) {
                Log::warning('Failed to count active SKUs', ['error' => $e->getMessage()]);
            }

            try {
                $stats['products_with_images'] = FebestSku::whereNotNull('image_url')->count();
            } catch (\Exception $e) {
                Log::warning('Failed to count products with images', ['error' => $e->getMessage()]);
            }

            try {
                $stats['featured_products'] = Product::where('is_featured', true)
                    ->whereNotNull('synced_at')
                    ->count();
            } catch (\Exception $e) {
                Log::warning('Failed to count featured products', ['error' => $e->getMessage()]);
            }

            return view('plugins/febest-integration::dashboard', compact('stats'));
        } catch (\Exception $e) {
            Log::error('Failed to load FEBEST Integration Dashboard', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this
                ->httpResponse()
                ->setError()
                ->setMessage('We encountered an issue loading the dashboard. Please try again later or contact support if the problem persists.')
                ->setPreviousRoute('febest-integration.settings');
        }
    }
}

