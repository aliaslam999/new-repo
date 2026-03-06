<?php

namespace Botble\FebestIntegration\Http\Requests;

use Botble\Support\Http\Requests\Request;

class ImportProductRequest extends Request
{
    public function rules(): array
    {
        $importSource = $this->input('import_source', 'file');

        $rules = [
            'import_source' => ['required', 'string', 'in:file,api'],
            'import_type' => ['required', 'string', 'in:overwrite,add_new,skip'],
            'field_mapping' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];

        if ($importSource === 'file') {
            $rules['file'] = [
                'required',
                'file',
                'mimes:xlsx,xls,csv',
                'max:10240', // 10MB
            ];
        } elseif ($importSource === 'api') {
            $rules['api_url'] = ['required', 'string', 'url', 'max:500'];
            $rules['api_key'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $fieldMapping = $this->input('field_mapping');
            
            if (!empty($fieldMapping)) {
                $decoded = json_decode($fieldMapping, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $validator->errors()->add('field_mapping', 'Field mapping must be in valid JSON format.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'import_source.required' => 'Import source must be selected.',
            'import_source.in' => 'Invalid import source.',
            'file.required' => 'File must be selected.',
            'file.file' => 'Uploaded file is not valid.',
            'file.mimes' => 'File format must be XLSX, XLS, or CSV.',
            'file.max' => 'File size must not exceed 10MB.',
            'api_url.required' => 'API URL is required.',
            'api_url.url' => 'Invalid API URL.',
            'import_type.required' => 'Import type must be selected.',
            'import_type.in' => 'Invalid import type.',
            'field_mapping.json' => 'Field mapping must be in valid JSON format.',
            'notes.max' => 'Notes must not exceed 500 characters.',
        ];
    }
}

