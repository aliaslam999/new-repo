<?php

namespace Botble\AutoPartsAi\Tables;

use Botble\AutoPartsAi\Models\AutoPartsAi;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\BulkChanges\CreatedAtBulkChange;
use Botble\Table\BulkChanges\NameBulkChange;
use Botble\Table\BulkChanges\StatusBulkChange;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\NameColumn;
use Botble\Table\Columns\StatusColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Illuminate\Database\Eloquent\Builder;

class AutoPartsAiTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(AutoPartsAi::class)
            ->addHeaderAction(CreateHeaderAction::make()->route('auto-parts-ai.create'))
            ->addActions([
                EditAction::make()->route('auto-parts-ai.edit'),
                DeleteAction::make()->route('auto-parts-ai.destroy'),
            ])
            ->addColumns([
                IdColumn::make(),
                NameColumn::make()->route('auto-parts-ai.edit'),
                CreatedAtColumn::make(),
                StatusColumn::make(),
            ])
            // ->addBulkActions([
            //     DeleteBulkAction::make()->permission('auto-parts-ai.destroy'),
            // ])
            // ->addBulkChanges([
            //     NameBulkChange::make(),
            //     StatusBulkChange::make(),
            //     CreatedAtBulkChange::make(),
            // ])
            ->queryUsing(function (Builder $query) {
                $query->select([
                    'id',
                    'name',
                    'created_at',
                    'status',
                ]);
            });
    }
}
