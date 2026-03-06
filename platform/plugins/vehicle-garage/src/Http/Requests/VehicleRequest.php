<?php

namespace Botble\VehicleGarage\Http\Requests;

use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class VehicleRequest extends Request
{
    public function rules(): array
    {
        $id = $this->route('vehicle')?->id ?? $this->route('vehicle');

        return [
            'make' => [
                'required',
                'string',
                'max:100',
            ],
            'model' => [
                'required',
                'string',
                'max:100',
            ],
            'generation' => [
                'nullable',
                'string',
                'max:100',
            ],
            'trim' => [
                'nullable',
                'string',
                'max:100',
            ],
            'engine' => [
                'nullable',
                'string',
                'max:100',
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
            'body_type' => [
                'nullable',
                'string',
                'max:50',
            ],
            'fuel_type' => [
                'nullable',
                'string',
                'max:50',
                Rule::in(['', 'Petrol', 'Diesel', 'Electric', 'Hybrid', 'Plug-in Hybrid', 'CNG', 'LPG']),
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
            'make.required' => __('The make field is required.'),
            'make.max' => __('The make may not be greater than :max characters.'),
            'model.required' => __('The model field is required.'),
            'model.max' => __('The model may not be greater than :max characters.'),
            'generation.max' => __('The generation may not be greater than :max characters.'),
            'trim.max' => __('The trim may not be greater than :max characters.'),
            'engine.max' => __('The engine may not be greater than :max characters.'),
            'year_from.integer' => __('The year from must be a valid year.'),
            'year_from.min' => __('The year from must be at least :min.'),
            'year_from.max' => __('The year from may not be greater than :max.'),
            'year_to.integer' => __('The year to must be a valid year.'),
            'year_to.min' => __('The year to must be at least :min.'),
            'year_to.max' => __('The year to may not be greater than :max.'),
            'year_to.gte' => __('The year to must be greater than or equal to year from.'),
            'body_type.max' => __('The body type may not be greater than :max characters.'),
            'fuel_type.in' => __('The selected fuel type is invalid.'),
        ];
    }
}













