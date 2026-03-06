<?php

namespace Botble\AutoPartsAi\Http\Requests;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class AutoPartsAiRequest extends Request
{
    public function rules(): array
    {
        return [
            'csv_file' => [
                'nullable',
                'file',
                'mimes:csv,txt',
                'max:10240',
                'required_without:url',
            ],
    
            'url' => [
                'nullable',
                'url',
                'required_without:csv_file',
            ],
        ];
    }
}
