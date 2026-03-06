<?php

namespace Botble\FebestIntegration\Tables;

use Botble\FebestIntegration\Models\SkuFitment;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\FormattedColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\LinkableColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Botble\Table\HeaderActions\HeaderAction;
use Illuminate\Database\Eloquent\Builder;

class SkuFitmentTable extends TableAbstract
{
    protected ?string $view = 'core/table::base-table';
    public function setup(): void
    {
        $this
            ->model(SkuFitment::class)
            ->addColumns([
                IdColumn::make(),
                LinkableColumn::make('sku.sku')
                    ->title('SKU')
                    ->route('febest-integration.sku-fitments.edit')
                    ->alignStart(),
                LinkableColumn::make('sku.name')
                    ->title('SKU Name')
                    ->route('febest-integration.sku-fitments.edit')
                    ->alignStart()
                    ->withEmptyState(),
                FormattedColumn::make('vehicle.display_name')
                    ->title('Vehicle')
                    ->alignStart()
                    ->getValueUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();
                        return $item->vehicle ? $item->vehicle->display_name : '-';
                    }),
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
                FormattedColumn::make('position')
                    ->title('Position')
                    ->alignStart()
                    ->withEmptyState(),
                CreatedAtColumn::make(),
            ])
            ->addHeaderActions([
                CreateHeaderAction::make()->route('febest-integration.sku-fitments.create'),
            ])
            ->addActions([
                EditAction::make()->route('febest-integration.sku-fitments.edit'),
                DeleteAction::make()->route('febest-integration.sku-fitments.destroy'),
            ])
            ->addBulkAction(DeleteBulkAction::make()->permission('febest-integration.sku-fitments.destroy'))
            ->queryUsing(function (Builder $query) {
                return $query
                    ->with(['sku', 'vehicle'])
                    ->select([
                        'sku_fitments.id',
                        'sku_fitments.sku_id',
                        'sku_fitments.vehicle_id',
                        'sku_fitments.year_from',
                        'sku_fitments.year_to',
                        'sku_fitments.position',
                        'sku_fitments.created_at',
                    ]);
            });
    }
}

