<?php

namespace Botble\Ecommerce\Http\Controllers\Settings;

use Botble\Ecommerce\Forms\Settings\ProductSyncSettingForm;
use Botble\Ecommerce\Http\Requests\Settings\ProductSyncSettingRequest;

class ProductSyncSettingController extends SettingController
{
    public function edit()
    {
        $this->pageTitle('Product Sync Settings');

        return ProductSyncSettingForm::create()->renderForm();
    }

    public function update(ProductSyncSettingRequest $request)
    {
        return $this->performUpdate($request->validated());
    }
}

