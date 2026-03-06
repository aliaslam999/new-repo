<?php

namespace Botble\FebestIntegration\Tables;

use Botble\FebestIntegration\Models\ProductLocal;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\BulkChanges\CreatedAtBulkChange;
use Botble\Table\BulkChanges\SelectBulkChange;
use Botble\Table\BulkChanges\TextBulkChange;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\FormattedColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\LinkableColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Illuminate\Database\Eloquent\Builder;

class ProductLocalTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(ProductLocal::class)
            ->addColumns([
                IdColumn::make(),
                LinkableColumn::make('sku_febest')
                    ->title('FEBEST SKU')
                    ->route('febest-integration.products.edit')
                    ->alignStart(),
                LinkableColumn::make('name')
                    ->title('Name')
                    ->route('febest-integration.products.edit')
                    ->alignStart()
                    ->withEmptyState(),
                FormattedColumn::make('is_active')
                    ->title('Status')
                    ->alignCenter()
                    ->getValueUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();
                        return $item->is_active
                            ? '<span class="badge bg-success">Active</span>'
                            : '<span class="badge bg-secondary">Inactive</span>';
                    }),
                CreatedAtColumn::make(),
            ])
            ->addHeaderAction(CreateHeaderAction::make()->route('febest-integration.products.create'))
            ->addActions([
                EditAction::make()->route('febest-integration.products.edit'),
                DeleteAction::make()->route('febest-integration.products.destroy'),
            ])
            ->addBulkAction(DeleteBulkAction::make()->permission('febest-integration.products.destroy'))
            ->addBulkChanges([
                TextBulkChange::make()
                    ->name('sku_febest')
                    ->title('FEBEST SKU'),
                TextBulkChange::make()
                    ->name('name')
                    ->title('Name'),
                SelectBulkChange::make()
                    ->name('is_active')
                    ->title('Active')
                    ->choices([
                        0 => trans('core/base::base.no'),
                        1 => trans('core/base::base.yes'),
                    ])
                    ->validate('required|in:0,1'),
                CreatedAtBulkChange::make(),
            ])
            ->queryUsing(function (Builder $query) {
                return $query
                    ->select([
                        'id',
                        'sku_febest',
                        'name',
                        'slug',
                        'is_active',
                        'created_at',
                    ]);
            });
    }
}

