<?php

namespace Botble\FebestIntegration\Forms;

use Botble\Base\Forms\FieldOptions\NumberFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\NumberField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\FebestIntegration\Http\Requests\BundleProductRequest;
use Botble\FebestIntegration\Models\BundleProduct;
use Botble\FebestIntegration\Models\BundleProductItem;
use Botble\FebestIntegration\Models\FebestSku;
use Botble\VehicleGarage\Models\Vehicle;
use Illuminate\Support\Str;

class BundleProductForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(BundleProduct::class)
            ->setValidatorClass(BundleProductRequest::class)
            ->add(
                'vehicle_id',
                SelectField::class,
                SelectFieldOption::make()
                    ->label('Vehicle')
                    ->required()
                    ->searchable()
                    ->choices(function () {
                        return Vehicle::query()
                            ->orderBy('make')
                            ->orderBy('model')
                            ->get()
                            ->mapWithKeys(function ($vehicle) {
                                return [$vehicle->id => $vehicle->display_name];
                            })
                            ->toArray();
                    })
                    ->helperText('Select the vehicle for this bundle product.')
            )
            ->add(
                'name',
                TextField::class,
                TextFieldOption::make()
                    ->label('Name')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Bundle product name. Auto-generated if left empty.')
            )
            ->add(
                'slug',
                TextField::class,
                TextFieldOption::make()
                    ->label('Slug')
                    ->maxLength(255)
                    ->helperText('URL-friendly identifier. Auto-generated from name if left empty.')
            )
            ->add(
                'description',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Description')
                    ->rows(4)
                    ->helperText('Description for this bundle product.')
            )
            ->add(
                'status',
                SelectField::class,
                SelectFieldOption::make()
                    ->label('Status')
                    ->choices([
                        'published' => 'Published',
                        'draft' => 'Draft',
                    ])
                    ->selected('published')
            )
            ->add(
                'order',
                NumberField::class,
                NumberFieldOption::make()
                    ->label('Order')
                    ->defaultValue(0)
                    ->helperText('Display order (lower numbers appear first).')
            );

        // Add items section if editing
        if ($this->getModel() && $this->getModel()->exists) {
            $this->addItemsSection();
        } else {
            // For new bundle, show empty items section
            $this->add('items_section', 'html', [
                'html' => view('plugins/febest-integration::bundle-products.partials.items-section', [
                    'items' => collect([]),
                    'availableSkus' => \Botble\FebestIntegration\Models\FebestSku::active()->orderBy('sku')->get(),
                ])->render(),
            ]);
        }
    }

    protected function addItemsSection(): void
    {
        $bundleProduct = $this->getModel();
        $items = $bundleProduct->items()->with('sku')->orderBy('order')->get();

        $this->add('items_section', 'html', [
            'html' => view('plugins/febest-integration::bundle-products.partials.items-section', [
                'items' => $items,
                'availableSkus' => FebestSku::active()->orderBy('sku')->get(),
            ])->render(),
        ]);
    }

    public function save(): static
    {
        $this->saving(function (FormAbstract $form): void {
            $model = $form->getModel();
            $data = $form->getRequestData();

            // Auto-generate name if empty
            if (empty($data['name']) && isset($data['vehicle_id'])) {
                $vehicle = Vehicle::find($data['vehicle_id']);
                if ($vehicle) {
                    $data['name'] = 'Bundle for ' . $vehicle->make . ' ' . $vehicle->model;
                    if ($vehicle->year_from && $vehicle->year_to) {
                        if ($vehicle->year_from === $vehicle->year_to) {
                            $data['name'] .= ' (' . $vehicle->year_from . ')';
                        } else {
                            $data['name'] .= ' (' . $vehicle->year_from . '-' . $vehicle->year_to . ')';
                        }
                    }
                }
            }

            // Auto-generate slug if empty
            if (empty($data['slug']) && !empty($data['name'])) {
                $data['slug'] = Str::slug($data['name']);
            }

            $model->fill($data)->save();

            // Save items if provided
            if (isset($data['items']) && is_array($data['items'])) {
                $this->saveItems($model, $data['items']);
            }

            $form->setModel($model);
        });

        return $this;
    }

    protected function saveItems(BundleProduct $bundleProduct, array $items): void
    {
        // Delete existing items
        $bundleProduct->items()->delete();

        // Create new items
        foreach ($items as $index => $item) {
            if (isset($item['sku_id']) && !empty($item['sku_id'])) {
                BundleProductItem::create([
                    'bundle_product_id' => $bundleProduct->id,
                    'sku_id' => $item['sku_id'],
                    'quantity' => $item['quantity'] ?? 1,
                    'order' => $item['order'] ?? $index,
                ]);
            }
        }
    }
}

