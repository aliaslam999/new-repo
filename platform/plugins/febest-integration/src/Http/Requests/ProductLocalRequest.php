<?php

namespace Botble\FebestIntegration\Http\Requests;

use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class ProductLocalRequest extends Request
{
    public function rules(): array
    {
        // Get ID from route parameter (resource route uses singular form: 'product')
        $id = $this->route('product')?->id ?? $this->route('product');

        return [
            'sku_febest' => [
                'required',
                'string',
                'max:50',
                Rule::unique('products_local', 'sku_febest')->ignore($id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products_local', 'slug')->ignore($id),
            ],
            'image_url' => ['nullable', 'string', 'max:500', 'url'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}

