<?php

namespace Botble\FebestIntegration\Forms;

use Botble\Base\Forms\FieldOptions\MediaImageFieldOption;
use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\MediaImageField;
use Botble\Base\Forms\Fields\OnOffField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\FebestIntegration\Http\Requests\FebestSkuRequest;
use Botble\FebestIntegration\Models\FebestSku;
use Illuminate\Support\Str;

class FebestSkuForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(FebestSku::class)
            ->setValidatorClass(FebestSkuRequest::class)
            ->add(
                'sku',
                TextField::class,
                TextFieldOption::make()
                    ->label('SKU')
                    ->placeholder('Enter SKU code')
                    ->required()
                    ->maxLength(50)
                    ->helperText('Unique SKU identifier from FEBEST')
            )
            ->add(
                'name',
                TextField::class,
                TextFieldOption::make()
                    ->label('Name')
                    ->placeholder('Enter product name')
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
                    ->helperText('URL to product image (or use Media Picker below to upload)')
            )
            ->add(
                'image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label('Upload Product Image')
                    ->helperText('Upload product image using Media Picker. This image will be automatically saved as image_url. <strong class="text-danger">Important:</strong> FEBEST API does not provide images, so they must be uploaded manually.')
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
                    ->helperText('Enable or disable this SKU')
            )
            ->setBreakFieldPoint('is_active');
    }

    public function buildForm(): void
    {
        parent::buildForm();

        // Map image_url to image field for MediaImageField
        $model = $this->getModel();
        if ($model && $model->exists && $model->image_url) {
            try {
                $imageField = $this->getField('image');
                if ($imageField) {
                    $imageField->setValue($model->image_url);
                }
            } catch (\Exception $e) {
                // Field might not exist, ignore
            }
        }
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

            // Handle image from media picker
            if (isset($data['image']) && !empty($data['image'])) {
                // If image is uploaded via media picker, use it as image_url
                $data['image_url'] = $data['image'];
            }
            unset($data['image']); // Remove image field as it's not in fillable

            try {
                $model->fill($data)->save();
            } catch (\Illuminate\Database\QueryException $e) {
                \Log::error('Failed to save FEBEST SKU', [
                    'sku' => $model->sku ?? null,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                
                // Provide user-friendly error message
                if (str_contains($e->getMessage(), 'Duplicate entry') || str_contains($e->getMessage(), 'UNIQUE constraint')) {
                    throw new \Exception('This SKU already exists. Please use a different SKU code.');
                } elseif (str_contains($e->getMessage(), 'SQLSTATE')) {
                    throw new \Exception('Unable to save the SKU. Please check your input and try again.');
                } else {
                    throw new \Exception('An error occurred while saving. Please try again.');
                }
            } catch (\Exception $e) {
                \Log::error('Failed to save FEBEST SKU', [
                    'sku' => $model->sku ?? null,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                
                // If it's already a user-friendly message, re-throw as is
                if (!str_contains($e->getMessage(), 'SQLSTATE') && !str_contains($e->getMessage(), 'Duplicate')) {
                    throw $e;
                }
                
                // Otherwise provide generic friendly message
                throw new \Exception('Unable to save the SKU. Please check your input and try again.');
            }

            // Sync to ec_products if exists
            if ($model->sku) {
                try {
                    $ecProduct = \Botble\Ecommerce\Models\Product::where('sku', $model->sku)->first();
                    if ($ecProduct) {
                        if ($model->name) {
                            $ecProduct->name = $model->name;
                        }
                        if ($model->slug) {
                            $ecProduct->slug = $model->slug;
                        }
                        if ($model->image_url) {
                            $ecProduct->image = $model->image_url;
                        }
                        if ($model->description) {
                            $ecProduct->description = $model->description;
                        }
                        $ecProduct->save();
                    }
                } catch (\Exception $e) {
                    // Log error but don't fail the form save
                    \Log::warning('Failed to sync FEBEST SKU to ec_products', [
                        'sku' => $model->sku,
                        'error' => $e->getMessage(),
                    ]);
                    // Continue - SKU is saved, just sync to ec_products failed
                }
            }

            $form->setModel($model);
        });

        return $this;
    }
}

