<?php

namespace Botble\FebestIntegration\Http\Controllers;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\Breadcrumb;
use Botble\FebestIntegration\Forms\BundleProductForm;
use Botble\FebestIntegration\Http\Requests\BundleProductRequest;
use Botble\FebestIntegration\Models\BundleProduct;
use Botble\FebestIntegration\Services\BundleProductService;
use Botble\FebestIntegration\Tables\BundleProductTable;
use Illuminate\Http\Request;

class BundleProductController extends BaseController
{
    protected BundleProductService $bundleService;

    public function __construct(BundleProductService $bundleService)
    {
        $this->bundleService = $bundleService;
    }

    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add('FEBEST Integration', route('febest-integration.settings'))
            ->add('Bundle Products', route('febest-integration.bundle-products.index'));
    }

    public function index(Request $request, BundleProductTable $table)
    {
        $this->pageTitle('Bundle Products');

        if ($request->ajax()) {
            return $table->ajax();
        }

        return view('plugins/febest-integration::bundle-products.index', [
            'table' => $table,
        ]);
    }

    public function create()
    {
        $this->pageTitle('Create Bundle Product');

        return BundleProductForm::create()->renderForm();
    }

    public function store(BundleProductRequest $request)
    {
        $form = BundleProductForm::create()->setRequest($request);
        $form->save();

        return $this
            ->httpResponse()
            ->setPreviousRoute('febest-integration.bundle-products.index')
            ->setNextRoute('febest-integration.bundle-products.edit', $form->getModel()->getKey())
            ->withCreatedSuccessMessage();
    }

    public function edit(BundleProduct $bundleProduct)
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => 'Bundle Product']));

        return BundleProductForm::createFromModel($bundleProduct)->renderForm();
    }

    public function update(BundleProduct $bundleProduct, BundleProductRequest $request)
    {
        BundleProductForm::createFromModel($bundleProduct)->setRequest($request)->save();

        return $this
            ->httpResponse()
            ->setPreviousRoute('febest-integration.bundle-products.index')
            ->withUpdatedSuccessMessage();
    }

    public function destroy(BundleProduct $bundleProduct)
    {
        return DeleteResourceAction::make($bundleProduct)
            ->route('febest-integration.bundle-products.destroy')
            ->permission('febest-integration.bundle-products.destroy')
            ->successMessage(trans('core/base::notices.delete_success_message'));
    }

    public function regenerate(Request $request)
    {
        $results = $this->bundleService->regenerateAll();

        $message = sprintf(
            'Bundle products regenerated successfully. Processed: %d, Created: %d, Updated: %d',
            $results['processed'],
            $results['created'],
            $results['updated']
        );

        if (!empty($results['errors'])) {
            $message .= '. Errors: ' . count($results['errors']);
        }

        return $this
            ->httpResponse()
            ->setMessage($message)
            ->withUpdatedSuccessMessage();
    }

    /**
     * Get bundle products filtered by vehicle (for frontend)
     */
    public function getFiltered(Request $request)
    {
        $vehicleId = $request->input('vehicle_id');
        $make = $request->input('make');
        $model = $request->input('model');
        $limit = (int) ($request->input('limit', 8));
        $columns = (int) ($request->input('columns', 4));
        $orderBy = $request->input('order_by', 'created_at');
        $order = $request->input('order', 'desc');

        $query = BundleProduct::query()
            ->where('status', 'published')
            ->with(['vehicle', 'items.sku']);

        // Filter by vehicle_id if provided
        if ($vehicleId) {
            $query->where('vehicle_id', $vehicleId);
        } elseif ($make || $model) {
            // Filter by make and/or model
            $query->whereHas('vehicle', function ($q) use ($make, $model) {
                if ($make) {
                    $q->where('make', $make);
                }
                if ($model) {
                    $q->where('model', $model);
                }
            });
        }

        $bundles = $query->orderBy($orderBy, $order)
            ->limit($limit)
            ->get();

        // Format response for frontend
        $formattedBundles = $bundles->map(function ($bundle) use ($columns) {
            return [
                'id' => $bundle->id,
                'name' => $bundle->name,
                'slug' => $bundle->slug,
                'description' => $bundle->description,
                'vehicle' => $bundle->vehicle ? [
                    'id' => $bundle->vehicle->id,
                    'display_name' => $bundle->vehicle->display_name,
                ] : null,
                'items_count' => $bundle->items->count(),
                'items' => $bundle->items->take(5)->map(function ($item) {
                    return $item->sku ? [
                        'sku' => $item->sku->sku,
                        'name' => $item->sku->name,
                    ] : null;
                })->filter()->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $formattedBundles,
            'total' => $bundles->count(),
        ]);
    }
}

