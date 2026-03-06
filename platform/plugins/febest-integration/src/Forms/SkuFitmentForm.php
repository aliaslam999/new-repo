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
use Botble\FebestIntegration\Http\Requests\SkuFitmentRequest;
use Botble\FebestIntegration\Models\FebestSku;
use Botble\FebestIntegration\Models\SkuFitment;
use Botble\VehicleGarage\Models\Vehicle;

class SkuFitmentForm extends FormAbstract
{
    public function setup(): void
    {
        // Inject CSS langsung ke head menggunakan JavaScript (tanpa perlu compile)
        add_filter(BASE_FILTER_TOP_HEADER_LAYOUT, function ($html) {
            $css = '.select2-container--default .select2-dropdown{z-index:1055!important;position:absolute!important}.select2-container--default.select2-container--open{z-index:1056!important}.select2-container--default.select2-container--open .select2-dropdown{z-index:1057!important}.row .col-md-9,.row .col-md-9 .card,.row .col-md-9 .card-body{overflow:visible!important}.form-wrapper,.form-columns-wrapper{overflow:visible!important}';
            return ($html ?? '') . '<script>(function(){if(document.getElementById("sku-fitment-form-fix"))return;var s=document.createElement("style");s.id="sku-fitment-form-fix";s.textContent="' . $css . '";document.head.appendChild(s)})();</script>';
        }, 999);

        $this
            ->model(SkuFitment::class)
            ->setValidatorClass(SkuFitmentRequest::class)
            ->add(
                'sku_id',
                SelectField::class,
                SelectFieldOption::make()
                    ->label('SKU')
                    ->required()
                    ->searchable()
                    ->choices(function () {
                        return FebestSku::active()
                            ->orderBy('sku')
                            ->pluck('sku', 'id')
                            ->toArray();
                    })
                    ->helperText('Select the FEBEST SKU that will be mapped to a vehicle. Use the search box to find SKUs quickly.')
            )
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
                    ->helperText('Select the vehicle that is compatible with this SKU. Use the search box to find vehicles by make, model, or year.')
            )
            ->add(
                'year_from',
                NumberField::class,
                NumberFieldOption::make()
                    ->label('Year From')
                    ->placeholder('e.g., 2010')
                    ->helperText('The starting year for this fitment (optional). Enter a year between 1900 and 2100.')
            )
            ->add(
                'year_to',
                NumberField::class,
                NumberFieldOption::make()
                    ->label('Year To')
                    ->placeholder('e.g., 2020')
                    ->helperText('The ending year for this fitment (optional). Must be greater than or equal to Year From.')
            )
            ->add(
                'position',
                TextField::class,
                TextFieldOption::make()
                    ->label('Position')
                    ->placeholder('e.g., Front, Rear, Left, Right')
                    ->maxLength(100)
                    ->helperText('The position of the part on the vehicle (optional). Examples: Front, Rear, Left, Right, Top, Bottom.')
            )
            ->add(
                'notes',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Notes')
                    ->placeholder('Additional notes about this mapping')
                    ->rows(3)
                    ->helperText('Optional notes or additional information about this fitment mapping.')
            );
    }

    public function save(): static
    {
        $this->saving(function (FormAbstract $form): void {
            $model = $form->getModel();
            $data = $form->getRequestData();

            $model->fill($data)->save();
            $form->setModel($model);
        });

        return $this;
    }
}

