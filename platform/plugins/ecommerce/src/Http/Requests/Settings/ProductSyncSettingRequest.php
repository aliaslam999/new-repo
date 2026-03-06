<?php

namespace Botble\Ecommerce\Http\Requests\Settings;

use Botble\Setting\Http\Requests\SettingRequest;

class ProductSyncSettingRequest extends SettingRequest
{
    public function rules(): array
    {
        return [
            'product_sync_enabled' => 'nullable|boolean',
            'product_sync_api_url' => 'required_if:product_sync_enabled,1|nullable|url',
            'product_sync_api_key' => 'required_if:product_sync_enabled,1|nullable|string|max:255',
            'product_sync_timeout' => 'nullable|integer|min:1|max:300',
            'product_sync_limit' => 'nullable|integer|min:1|max:1000',
            'product_sync_auto_enabled' => 'nullable|boolean',
            'product_sync_auto_interval' => 'nullable|integer|min:1|max:168',
        ];
    }

    public function messages(): array
    {
        return [
            'product_sync_api_url.required_if' => 'API URL wajib diisi jika Product Sync diaktifkan.',
            'product_sync_api_url.url' => 'API URL harus berupa URL yang valid.',
            'product_sync_api_key.required_if' => 'API Key wajib diisi jika Product Sync diaktifkan.',
            'product_sync_timeout.integer' => 'Timeout harus berupa angka.',
            'product_sync_timeout.min' => 'Timeout minimal 1 detik.',
            'product_sync_timeout.max' => 'Timeout maksimal 300 detik.',
            'product_sync_limit.integer' => 'Limit harus berupa angka.',
            'product_sync_limit.min' => 'Limit minimal 1 produk.',
            'product_sync_limit.max' => 'Limit maksimal 1000 produk.',
            'product_sync_auto_interval.integer' => 'Interval harus berupa angka.',
            'product_sync_auto_interval.min' => 'Interval minimal 1 jam.',
            'product_sync_auto_interval.max' => 'Interval maksimal 168 jam (1 minggu).',
        ];
    }
}






