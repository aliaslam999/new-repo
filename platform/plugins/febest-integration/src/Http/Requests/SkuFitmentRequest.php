<?php

namespace Botble\FebestIntegration\Http\Requests;

use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class SkuFitmentRequest extends Request
{
    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'sku_id' => [
                'required',
                'exists:febest_skus,id',
                Rule::unique('sku_fitments')->ignore($id)->where(function ($query) {
                    return $query->where('vehicle_id', $this->input('vehicle_id'));
                }),
            ],
            'vehicle_id' => [
                'required',
                'exists:vehicles,id',
                Rule::unique('sku_fitments')->ignore($id)->where(function ($query) {
                    return $query->where('sku_id', $this->input('sku_id'));
                }),
            ],
            'year_from' => [
                'nullable',
                'integer',
                'min:1900',
                'max:2100',
            ],
            'year_to' => [
                'nullable',
                'integer',
                'min:1900',
                'max:2100',
                Rule::when($this->input('year_from'), ['gte:year_from']),
            ],
            'position' => [
                'nullable',
                'string',
                'max:100',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'sku_id.required' => 'Please select a SKU. This field is required to create a fitment mapping.',
            'sku_id.exists' => 'The selected SKU is invalid. Please choose a valid SKU from the list.',
            'sku_id.unique' => 'This SKU and Vehicle combination already exists. Each SKU can only be mapped to a specific vehicle once. If you need to update the mapping, please edit the existing record instead.',
            'vehicle_id.required' => 'Please select a Vehicle. This field is required to create a fitment mapping.',
            'vehicle_id.exists' => 'The selected Vehicle is invalid. Please choose a valid vehicle from the list.',
            'vehicle_id.unique' => 'This SKU and Vehicle combination already exists. Each SKU can only be mapped to a specific vehicle once. If you need to update the mapping, please edit the existing record instead.',
            'year_from.integer' => 'Year From must be a valid year number (e.g., 2020). Please enter a number between 1900 and 2100.',
            'year_from.min' => 'Year From must be at least 1900. Please enter a valid year.',
            'year_from.max' => 'Year From cannot exceed 2100. Please enter a valid year.',
            'year_to.integer' => 'Year To must be a valid year number (e.g., 2025). Please enter a number between 1900 and 2100.',
            'year_to.min' => 'Year To must be at least 1900. Please enter a valid year.',
            'year_to.max' => 'Year To cannot exceed 2100. Please enter a valid year.',
            'year_to.gte' => 'Year To must be greater than or equal to Year From. For example, if Year From is 2020, Year To should be 2020 or later.',
            'position.string' => 'Position must be text. Please enter a valid position description (e.g., "Front", "Rear", "Left", "Right").',
            'position.max' => 'Position cannot exceed 100 characters. Please use a shorter description.',
            'notes.string' => 'Notes must be text. You can add any additional information about this fitment mapping here.',
        ];
    }

    public function attributes(): array
    {
        return [
            'sku_id' => 'SKU',
            'vehicle_id' => 'Vehicle',
            'year_from' => 'Year From',
            'year_to' => 'Year To',
            'position' => 'Position',
            'notes' => 'Notes',
        ];
    }
}

