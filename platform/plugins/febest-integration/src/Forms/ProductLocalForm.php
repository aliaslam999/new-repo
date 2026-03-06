<?php

namespace Botble\FebestIntegration\Forms;

use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\OnOffField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\FebestIntegration\Http\Requests\ProductLocalRequest;
use Botble\FebestIntegration\Models\ProductLocal;
use Illuminate\Support\Str;

class ProductLocalForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(ProductLocal::class)
            ->setValidatorClass(ProductLocalRequest::class)
            ->add(
                'sku_febest',
                TextField::class,
                TextFieldOption::make()
                    ->label('FEBEST SKU')
                    ->placeholder('Enter FEBEST SKU code')
                    ->required()
                    ->maxLength(50)
                    ->helperText('SKU identifier from FEBEST catalog')
            )
            ->add(
                'name',
                TextField::class,
                TextFieldOption::make()
                    ->label('Product Name')
                    ->placeholder('Enter product name')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Product name or description')
            )
            ->add(
                'slug',
                TextField::class,
                TextFieldOption::make()
                    ->label('Slug')
                    ->placeholder('Auto-generated from name')
                    ->maxLength(255)
                    ->helperText('URL-friendly identifier (auto-generated if left empty)')
            )
            ->add(
                'image_url',
                TextField::class,
                TextFieldOption::make()
                    ->label('Image URL')
                    ->placeholder('https://example.com/image.jpg')
                    ->maxLength(500)
                    ->helperText('URL to product image')
            )
            ->add(
                'description',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Description')
                    ->placeholder('Enter product description')
                    ->rows(4)
                    ->helperText('Detailed product description')
            )
            ->add(
                'is_active',
                OnOffField::class,
                OnOffFieldOption::make()
                    ->label('Active')
                    ->defaultValue(true)
                    ->helperText('Enable or disable this product')
            )
            ->setBreakFieldPoint('is_active');
    }

    public function save(): static
    {
        $this->saving(function (FormAbstract $form): void {
            $model = $form->getModel();

            // Auto-generate slug if empty
            $data = $form->getRequestData();
            if (empty($data['slug']) && !empty($data['name'])) {
                $data['slug'] = Str::slug($data['name']);
            }

            $model->fill($data)->save();

            $form->setModel($model);
        });

        return $this;
    }
}

