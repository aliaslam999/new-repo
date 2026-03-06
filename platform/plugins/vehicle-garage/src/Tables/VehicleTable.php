<?php

namespace Botble\VehicleGarage\Tables;

use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\BulkChanges\NumberBulkChange;
use Botble\Table\BulkChanges\SelectBulkChange;
use Botble\Table\BulkChanges\TextBulkChange;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\FormattedColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\LinkableColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Botble\Table\HeaderActions\HeaderAction;
use Botble\VehicleGarage\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;

class VehicleTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(Vehicle::class)
            ->addColumns([
                IdColumn::make(),
                LinkableColumn::make('make')
                    ->title('Make')
                    ->route('vehicle-garage.vehicles.edit')
                    ->alignStart(),
                LinkableColumn::make('model')
                    ->title('Model')
                    ->route('vehicle-garage.vehicles.edit')
                    ->alignStart(),
                FormattedColumn::make('generation')
                    ->title('Generation')
                    ->alignStart()
                    ->withEmptyState(),
                FormattedColumn::make('trim')
                    ->title('Trim')
                    ->alignStart()
                    ->withEmptyState(),
                FormattedColumn::make('engine')
                    ->title('Engine')
                    ->alignStart()
                    ->withEmptyState(),
                FormattedColumn::make('year_range')
                    ->title('Year Range')
                    ->alignCenter()
                    ->getValueUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();
                        $yearFrom = $item->year_from;
                        $yearTo = $item->year_to;
                        
                        if ($yearFrom && $yearTo) {
                            return $yearFrom . ' - ' . $yearTo;
                        } elseif ($yearFrom) {
                            return $yearFrom . '+';
                        } elseif ($yearTo) {
                            return 'Up to ' . $yearTo;
                        }
                        
                        return '-';
                    }),
                FormattedColumn::make('body_type')
                    ->title('Body Type')
                    ->alignStart()
                    ->withEmptyState(),
                FormattedColumn::make('fuel_type')
                    ->title('Fuel Type')
                    ->alignStart()
                    ->withEmptyState(),
                CreatedAtColumn::make(),
            ])
            ->addHeaderActions([
                CreateHeaderAction::make()->route('vehicle-garage.vehicles.create'),
            ])
            ->addActions([
                EditAction::make()->route('vehicle-garage.vehicles.edit'),
                DeleteAction::make()->route('vehicle-garage.vehicles.destroy'),
            ])
            ->addBulkAction(DeleteBulkAction::make()->permission('vehicle-garage.vehicles.destroy'))
            ->addBulkChanges([
                TextBulkChange::make()
                    ->name('make')
                    ->title('Make'),
                TextBulkChange::make()
                    ->name('model')
                    ->title('Model'),
                TextBulkChange::make()
                    ->name('generation')
                    ->title('Generation'),
                TextBulkChange::make()
                    ->name('trim')
                    ->title('Trim'),
                TextBulkChange::make()
                    ->name('engine')
                    ->title('Engine'),
                NumberBulkChange::make()
                    ->name('year_from')
                    ->title('Year From')
                    ->validate('nullable|integer|min:1900|max:2100'),
                NumberBulkChange::make()
                    ->name('year_to')
                    ->title('Year To')
                    ->validate('nullable|integer|min:1900|max:2100'),
                TextBulkChange::make()
                    ->name('body_type')
                    ->title('Body Type'),
                SelectBulkChange::make()
                    ->name('fuel_type')
                    ->title('Fuel Type')
                    ->choices([
                        '' => '-- Select --',
                        'Petrol' => 'Petrol',
                        'Diesel' => 'Diesel',
                        'Electric' => 'Electric',
                        'Hybrid' => 'Hybrid',
                        'Plug-in Hybrid' => 'Plug-in Hybrid',
                        'CNG' => 'CNG',
                        'LPG' => 'LPG',
                    ]),
            ]);

        // Add filters if enabled in settings
        $tableFilterEnabled = setting('vehicle_garage_table_filter_enabled', config('plugins.vehicle-garage.vehicle.table_filter_enabled', true));
        
        if ($tableFilterEnabled) {
            $this->addFilters([
                TextBulkChange::make()
                    ->name('make')
                    ->title('Make'),
                TextBulkChange::make()
                    ->name('model')
                    ->title('Model'),
                TextBulkChange::make()
                    ->name('generation')
                    ->title('Generation'),
                TextBulkChange::make()
                    ->name('trim')
                    ->title('Trim'),
                TextBulkChange::make()
                    ->name('engine')
                    ->title('Engine'),
                NumberBulkChange::make()
                    ->name('year_from')
                    ->title('Year From')
                    ->validate('nullable|integer|min:1900|max:2100'),
                NumberBulkChange::make()
                    ->name('year_to')
                    ->title('Year To')
                    ->validate('nullable|integer|min:1900|max:2100'),
                TextBulkChange::make()
                    ->name('body_type')
                    ->title('Body Type'),
                SelectBulkChange::make()
                    ->name('fuel_type')
                    ->title('Fuel Type')
                    ->choices([
                        '' => '-- Select --',
                        'Petrol' => 'Petrol',
                        'Diesel' => 'Diesel',
                        'Electric' => 'Electric',
                        'Hybrid' => 'Hybrid',
                        'Plug-in Hybrid' => 'Plug-in Hybrid',
                        'CNG' => 'CNG',
                        'LPG' => 'LPG',
                    ]),
            ]);
        }
        
        $this
            ->queryUsing(function (Builder $query) {
                return $query
                    ->select([
                        'id',
                        'make',
                        'model',
                        'generation',
                        'trim',
                        'engine',
                        'year_from',
                        'year_to',
                        'body_type',
                        'fuel_type',
                        'created_at',
                    ]);
            });
    }

    /**
     * Add custom buttons for export dropdown and import
     */
    public function buttons(): array
    {
        $exportExcelUrl = route('vehicle-garage.vehicles.export', ['format' => 'excel']);
        $exportCsvUrl = route('vehicle-garage.vehicles.export', ['format' => 'csv']);
        $importUrl = route('vehicle-garage.vehicles.import');
        
        return [
            'export' => [
                'extend' => 'collection',
                'text' => '<span><i class="ti ti-download"></i> Export</span>',
                'className' => 'btn btn-success',
                'buttons' => [
                    [
                        'text' => '<span><i class="ti ti-file-type-xls"></i> Excel</span>',
                        'className' => 'buttons-excel',
                        'link' => $exportExcelUrl,
                    ],
                    [
                        'text' => '<span><i class="ti ti-file-type-csv"></i> CSV</span>',
                        'className' => 'buttons-csv',
                        'link' => $exportCsvUrl,
                    ],
                ],
            ],
            'import' => [
                'text' => '<span><i class="ti ti-upload"></i> Import</span>',
                'className' => 'btn btn-info',
                'link' => $importUrl,
            ],
        ];
    }
}

