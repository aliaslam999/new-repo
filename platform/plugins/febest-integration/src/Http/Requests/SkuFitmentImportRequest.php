<?php

namespace Botble\FebestIntegration\Http\Requests;

use Botble\Support\Http\Requests\Request;

class SkuFitmentImportRequest extends Request
{
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:csv,xlsx,xls',
                'max:51200', // 50MB (increased for large files)
            ],
            'import_mode' => [
                'nullable',
                'string',
                'in:overwrite,add_new,skip',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Please upload a file. Select a CSV or Excel file to import.',
            'file.file' => 'The uploaded file is invalid.',
            'file.mimes' => 'File format is not supported. Please use CSV or Excel (.xlsx, .xls) file.',
            'file.max' => 'File size is too large. Maximum size is 10MB.',
            'import_mode.in' => 'Import mode must be one of: overwrite, add_new, or skip.',
        ];
    }

    public function attributes(): array
    {
        return [
            'file' => 'File',
        ];
    }
}

