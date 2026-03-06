<?php

namespace Botble\FebestIntegration\Http\Requests;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class BundleProductRequest extends Request
{
    public function rules(): array
    {
        $id = $this->route('bundle-product');

        return [
            'vehicle_id' => 'required|exists:vehicles,id',
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:bundle_products,slug,' . $id,
            'description' => 'nullable|string',
            'status' => Rule::in(BaseStatusEnum::values()),
            'order' => 'nullable|integer|min:0',
            'items' => 'nullable|array',
            'items.*.sku_id' => 'required|exists:febest_skus,id',
            'items.*.quantity' => 'nullable|integer|min:1',
            'items.*.order' => 'nullable|integer|min:0',
        ];
    }
}

