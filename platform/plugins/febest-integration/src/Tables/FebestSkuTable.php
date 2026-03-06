<?php

namespace Botble\FebestIntegration\Tables;

use Botble\FebestIntegration\Models\FebestSku;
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
use Botble\Table\HeaderActions\HeaderAction;
use Illuminate\Database\Eloquent\Builder;

class FebestSkuTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(FebestSku::class)
            ->addColumns([
                IdColumn::make(),
                LinkableColumn::make('sku')
                    ->title('SKU')
                    ->route('febest-integration.skus.edit')
                    ->alignStart(),
                LinkableColumn::make('name')
                    ->title('Product Name')
                    ->route('febest-integration.skus.edit')
                    ->alignStart()
                    ->withEmptyState(),
                FormattedColumn::make('image_status')
                    ->title('Image')
                    ->alignCenter()
                    ->getValueUsing(function (FormattedColumn $column) {
                        $item = $column->getItem();
                        if ($item->image_url) {
                            return '<span class="badge bg-success"><i class="ti ti-photo me-1"></i>Has Image</span>';
                        }
                        return '<span class="badge bg-warning"><i class="ti ti-alert-triangle me-1"></i>No Image</span>';
                    }),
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
            ->addHeaderActions([
                CreateHeaderAction::make()
                    ->label('Add New SKU')
                    ->route('febest-integration.skus.create'),
                HeaderAction::make('sync_local')
                    ->label('Sync from Local Products')
                    ->icon('ti ti-refresh')
                    ->color('warning')
                    ->route('febest-integration.skus.sync-local'),
                HeaderAction::make('import')
                    ->label('Import from Other Website')
                    ->icon('ti ti-upload')
                    ->color('info')
                    ->route('febest-integration.skus.import'),
                HeaderAction::make('dashboard')
                    ->label('Dashboard')
                    ->icon('ti ti-dashboard')
                    ->color('secondary')
                    ->route('febest-integration.dashboard'),
            ])
            ->addActions([
                EditAction::make()->route('febest-integration.skus.edit'),
                DeleteAction::make()->route('febest-integration.skus.destroy'),
            ])
            ->addBulkAction(DeleteBulkAction::make()->permission('febest-integration.skus.destroy'))
            ->addBulkChanges([
                TextBulkChange::make()
                    ->name('sku')
                    ->title('SKU'),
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
                        'sku',
                        'name',
                        'slug',
                        'is_active',
                        'created_at',
                    ]);
            });
    }
}

