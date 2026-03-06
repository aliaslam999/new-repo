<?php

namespace Botble\VehicleGarage\Forms;

use Botble\Base\Forms\FieldOptions\NumberFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\NumberField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\VehicleGarage\Http\Requests\VehicleRequest;
use Botble\VehicleGarage\Models\Vehicle;

class VehicleForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(Vehicle::class)
            ->setValidatorClass(VehicleRequest::class)
            ->add(
                'make',
                TextField::class,
                TextFieldOption::make()
                    ->label('Make')
                    ->placeholder('e.g., Toyota, Honda, BMW')
                    ->required()
                    ->maxLength(100)
                    ->helperText('Enter the vehicle manufacturer or brand name (e.g., Toyota, Honda, BMW).')
            )
            ->add(
                'model',
                TextField::class,
                TextFieldOption::make()
                    ->label('Model')
                    ->placeholder('e.g., Camry, Civic, 3 Series')
                    ->required()
                    ->maxLength(100)
                    ->helperText('Enter the vehicle model name (e.g., Camry, Civic, 3 Series).')
            )
            ->add(
                'generation',
                TextField::class,
                TextFieldOption::make()
                    ->label('Generation')
                    ->placeholder('e.g., XV70, 10th Gen, F30')
                    ->maxLength(100)
                    ->helperText('Enter the vehicle generation or series (optional). Examples: XV70, 10th Gen, F30.')
            )
            ->add(
                'trim',
                TextField::class,
                TextFieldOption::make()
                    ->label('Trim')
                    ->placeholder('e.g., S, Base, Premium, Limited')
                    ->maxLength(100)
                    ->helperText('Enter the vehicle trim level (optional). Examples: S, Base, Premium, Limited, Chili.')
            )
            ->add(
                'engine',
                TextField::class,
                TextFieldOption::make()
                    ->label('Engine')
                    ->placeholder('e.g., 2.0L, 1.5L Turbo, V6 3.5L')
                    ->maxLength(100)
                    ->helperText('Enter the engine specification (optional). Examples: 2.0L, 1.5L Turbo, V6 3.5L.')
            )
            ->add(
                'year_from',
                TextField::class,
                TextFieldOption::make()
                    ->label('Year From')
                    ->placeholder('e.g., 2010')
                    ->maxLength(4)
                    ->helperText('The starting year for this vehicle (optional). Enter a year between 1900 and 2100.')
            )
            ->add(
                'year_to',
                TextField::class,
                TextFieldOption::make()
                    ->label('Year To')
                    ->placeholder('e.g., 2020')
                    ->maxLength(4)
                    ->helperText('The ending year for this vehicle (optional). Must be greater than or equal to Year From.')
            )
            ->add(
                'body_type',
                TextField::class,
                TextFieldOption::make()
                    ->label('Body Type')
                    ->placeholder('e.g., Sedan, SUV, Hatchback')
                    ->maxLength(50)
                    ->helperText('Enter the body type (optional). Examples: Sedan, SUV, Hatchback, Coupe, Wagon.')
            )
            ->add(
                'fuel_type',
                SelectField::class,
                SelectFieldOption::make()
                    ->label('Fuel Type')
                    ->choices([
                        '' => '-- Select --',
                        'Petrol' => 'Petrol',
                        'Diesel' => 'Diesel',
                        'Electric' => 'Electric',
                        'Hybrid' => 'Hybrid',
                        'Plug-in Hybrid' => 'Plug-in Hybrid',
                        'CNG' => 'CNG',
                        'LPG' => 'LPG',
                    ])
                    ->selected($this->getModel()->fuel_type ?? '')
                    ->helperText('Select the fuel type for this vehicle (optional).')
            )
            ->add(
                'notes',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Notes')
                    ->placeholder('Additional notes about this vehicle')
                    ->rows(3)
                    ->helperText('Optional notes or additional information about this vehicle.')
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

