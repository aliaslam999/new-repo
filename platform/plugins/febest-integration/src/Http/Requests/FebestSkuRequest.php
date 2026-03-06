<?php

namespace Botble\FebestIntegration\Http\Requests;

use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class FebestSkuRequest extends Request
{
    public function rules(): array
    {
        // Get ID from route parameter (resource route uses singular form: 'sku')
        $id = $this->route('sku')?->id ?? $this->route('sku');

        return [
            'sku' => [
                'required',
                'string',
                'max:50',
                Rule::unique('febest_skus', 'sku')->ignore($id),
            ],
            'name' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'image_url' => ['nullable', 'string', 'max:500', 'url'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.required' => 'SKU code is required. Please enter a SKU code.',
            'sku.unique' => 'This SKU code already exists. Please use a different SKU code.',
            'sku.max' => 'SKU code cannot exceed 50 characters. Please use a shorter code.',
            'name.max' => 'Product name cannot exceed 255 characters. Please use a shorter name.',
            'slug.max' => 'Slug cannot exceed 255 characters. Please use a shorter slug.',
            'image_url.url' => 'Please enter a valid image URL (e.g., https://example.com/image.jpg).',
            'image_url.max' => 'Image URL cannot exceed 500 characters. Please use a shorter URL.',
        ];
    }
}

