<?php

namespace Botble\FebestIntegration\Http\Controllers;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\Breadcrumb;
use Botble\FebestIntegration\Forms\ProductLocalForm;
use Botble\FebestIntegration\Http\Requests\ProductLocalRequest;
use Botble\FebestIntegration\Models\ProductLocal;
use Botble\FebestIntegration\Tables\ProductLocalTable;

class ProductLocalController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add('FEBEST Integration', route('febest-integration.settings'))
            ->add('Product Management', route('febest-integration.products.index'));
    }

    public function index(ProductLocalTable $table)
    {
        $this->pageTitle('Product Management');

        return $table->renderTable();
    }

    public function create()
    {
        $this->pageTitle('Create Product');

        return ProductLocalForm::create()->renderForm();
    }

    public function store(ProductLocalRequest $request)
    {
        $form = ProductLocalForm::create()->setRequest($request);
        $form->save();

        return $this
            ->httpResponse()
            ->setPreviousRoute('febest-integration.products.index')
            ->setNextRoute('febest-integration.products.edit', $form->getModel()->getKey())
            ->withCreatedSuccessMessage();
    }

    public function edit(ProductLocal $product)
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $product->name ?? $product->sku_febest]));

        return ProductLocalForm::createFromModel($product)->renderForm();
    }

    public function update(ProductLocal $product, ProductLocalRequest $request)
    {
        ProductLocalForm::createFromModel($product)->setRequest($request)->save();

        return $this
            ->httpResponse()
            ->setPreviousRoute('febest-integration.products.index')
            ->withUpdatedSuccessMessage();
    }

    public function destroy(ProductLocal $product)
    {
        return DeleteResourceAction::make($product);
    }
}

