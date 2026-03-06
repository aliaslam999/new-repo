<?php

namespace Botble\Ecommerce\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkUploadProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls',
                'max:10240', // 10MB
            ],
            'import_type' => [
                'required',
                'string',
                'in:overwrite,add_new,skip',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'File harus dipilih.',
            'file.file' => 'File yang diupload tidak valid.',
            'file.mimes' => 'Format file harus XLSX atau XLS.',
            'file.max' => 'Ukuran file maksimal 10MB.',
            'import_type.required' => 'Tipe import harus dipilih.',
            'import_type.in' => 'Tipe import tidak valid.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}

