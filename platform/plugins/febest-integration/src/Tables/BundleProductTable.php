<?php

namespace Botble\FebestIntegration\Tables;

use Botble\FebestIntegration\Models\BundleProduct;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\FormattedColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\LinkableColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Illuminate\Database\Eloquent\Builder;

class BundleProductTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(BundleProduct::class)
            ->addColumns([
                IdColumn::make(),
                LinkableColumn::make('name')
                    ->title('Name')
                    ->route('febest-integration.bundle-products.edit')
                    ->alignStart(),
                FormattedColumn::make('vehicle.display_name')
                    ->title('Vehicle')
                    ->alignStart()
                    ->getValueUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();
                        return $item->vehicle ? $item->vehicle->display_name : '-';
                    }),
                FormattedColumn::make('total_skus')
                    ->title('SKUs Count')
                    ->alignCenter()
                    ->getValueUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();
                        return $item->items()->count();
                    }),
                FormattedColumn::make('status')
                    ->title('Status')
                    ->alignCenter()
                    ->getValueUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();
                        $status = $item->status ?? 'draft';
                        $badgeClass = $status === 'published' ? 'badge bg-success' : 'badge bg-secondary';
                        return '<span class="' . $badgeClass . '">' . ucfirst($status) . '</span>';
                    }),
                CreatedAtColumn::make(),
            ])
            ->addHeaderActions([
                CreateHeaderAction::make()->route('febest-integration.bundle-products.create'),
            ])
            ->addActions([
                EditAction::make()->route('febest-integration.bundle-products.edit'),
                DeleteAction::make()->route('febest-integration.bundle-products.destroy'),
            ])
            ->addBulkAction(DeleteBulkAction::make()->permission('febest-integration.bundle-products.destroy'))
            ->queryUsing(function (Builder $query) {
                return $query
                    ->with(['vehicle', 'items'])
                    ->select([
                        'bundle_products.id',
                        'bundle_products.vehicle_id',
                        'bundle_products.name',
                        'bundle_products.slug',
                        'bundle_products.status',
                        'bundle_products.created_at',
                    ]);
            });
    }
}

