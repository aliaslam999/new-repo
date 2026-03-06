<?php

namespace Botble\FebestIntegration\Forms;

use Botble\Base\Forms\FieldOptions\HtmlFieldOption;
use Botble\Base\Forms\FieldOptions\RadioFieldOption;
use Botble\Base\Forms\Fields\HtmlField;
use Botble\Base\Forms\Fields\RadioField;
use Botble\Base\Forms\FormAbstract;

class SyncForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->setUrl(route('febest-integration.sync.process'))
            ->setMethod('POST')
            ->add(
                'sync_info',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content(view('plugins/febest-integration::sync.info')->render())
            )
            ->add(
                'sync_type',
                RadioField::class,
                RadioFieldOption::make()
                    ->label('Sync Type')
                    ->choices([
                        'skus' => 'Sync SKUs Only',
                        'prices' => 'Sync Prices Only',
                        'stock' => 'Sync Stock Only',
                        'full' => 'Full Sync (SKUs + Prices + Stock)',
                        'sync_local_to_sku' => 'Sync Local Products to SKU Management',
                        'fitments_to_ecommerce' => 'Sync Fitments to Ecommerce Compatibility',
                    ])
                    ->selected('skus')
                    ->helperText('Select what you want to sync from FEBEST API')
            )
            ->setBreakFieldPoint('sync_type')
            ->setActionButtons(view('plugins/febest-integration::sync.buttons')->render());
    }
}

