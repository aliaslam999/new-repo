<?php

namespace Botble\AutoPartsAi\Forms;

use Botble\Base\Forms\FieldOptions\NameFieldOption;
use Botble\Base\Forms\FieldOptions\StatusFieldOption;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\AutoPartsAi\Http\Requests\AutoPartsAiRequest;
use Botble\AutoPartsAi\Models\AutoPartsAi;
use Botble\Base\Forms\Fields\FileType;

class AutoPartsAiForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(AutoPartsAi::class)
            ->setValidatorClass(AutoPartsAiRequest::class)
            // ->add('name', TextField::class, NameFieldOption::make()->required())
            ->add('input_type', SelectField::class, [
                'label'   => 'Choose Input Type',
                'label_attr' => ['class' => 'control-label required'],
                'choices' => [
                    ''    => '— Select —',
                    'csv' => 'Upload CSV',
                    'url' => 'Share URL',
                ],
                'attr' => [
                    'id'    => 'input_type_select',
                    'class' => 'form-control',
                ],
                'default_value' => old('input_type', ''),
            ])

            ->add('csv_file', 'file', [
                'label'      => 'Upload CSV',
                'label_attr' => ['class' => 'control-label'],
                'wrapper'    => [
                    'class' => 'form-group csv-group',
                    'style' => 'display: none;',
                    'id'    => 'csv_wrapper',           // ← add this
                ],
                // ...
            ])

            ->add('url', 'url', [
                'label'      => 'Enter URL',
                'label_attr' => ['class' => 'control-label'],
                'wrapper'    => [
                    'class' => 'form-group url-group',
                    'style' => 'display: none;',
                    'id'    => 'url_wrapper',           // ← add this
                ],
                // ...
            ]);

        // ->add('status', SelectField::class, StatusFieldOption::make())
        // ->setBreakFieldPoint('status');
    }


    public function assets(): void
    {
        // This is the Botble / Laravel way to add plugin assets
        \Asset::add(
            'auto-parts-conditional-js',
            asset('plugins/auto-parts-ai/js/conditional-fields.js'),  // public path
            ['jquery']  // dependency
        )->where('admin');  // only admin panel
    }
}
