<?php

namespace Botble\Ecommerce\Forms\Settings;

use Botble\Base\Forms\FieldOptions\NumberFieldOption;
use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\NumberField;
use Botble\Base\Forms\Fields\OnOffCheckboxField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Ecommerce\Http\Requests\Settings\ProductSyncSettingRequest;
use Botble\Setting\Forms\SettingForm;

class ProductSyncSettingForm extends SettingForm
{
    public function setup(): void
    {
        parent::setup();

        $this
            ->setSectionTitle('Product Sync Settings')
            ->setSectionDescription('Konfigurasi untuk sync produk dari API eksternal')
            ->setValidatorClass(ProductSyncSettingRequest::class)
            ->add(
                'product_sync_enabled',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->label('Enable Product Sync')
                    ->helperText('Aktifkan sync produk otomatis dari API eksternal')
                    ->value(get_ecommerce_setting('product_sync_enabled', false))
            )
            ->add(
                'product_sync_api_url',
                TextField::class,
                TextFieldOption::make()
                    ->label('API URL')
                    ->placeholder('https://api.example.com')
                    ->helperText('URL endpoint API untuk sync produk')
                    ->value(get_ecommerce_setting('product_sync_api_url', ''))
                    ->required()
            )
            ->add(
                'product_sync_api_key',
                TextField::class,
                TextFieldOption::make()
                    ->label('API Key')
                    ->placeholder('Your API Key')
                    ->helperText('API Key untuk autentikasi ke API eksternal')
                    ->value(get_ecommerce_setting('product_sync_api_key', ''))
                    ->required()
            )
            ->add(
                'product_sync_timeout',
                NumberField::class,
                NumberFieldOption::make()
                    ->label('Timeout (seconds)')
                    ->placeholder('30')
                    ->helperText('Timeout untuk request API (dalam detik)')
                    ->value(get_ecommerce_setting('product_sync_timeout', 30))
            )
            ->add(
                'product_sync_limit',
                NumberField::class,
                NumberFieldOption::make()
                    ->label('Limit per Sync')
                    ->placeholder('100')
                    ->helperText('Jumlah produk yang di-sync per request')
                    ->value(get_ecommerce_setting('product_sync_limit', 100))
            )
            ->add(
                'product_sync_auto_enabled',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->label('Enable Auto Sync')
                    ->helperText('Aktifkan sync otomatis menggunakan cron job')
                    ->value(get_ecommerce_setting('product_sync_auto_enabled', false))
            )
            ->add(
                'product_sync_auto_interval',
                NumberField::class,
                NumberFieldOption::make()
                    ->label('Auto Sync Interval (hours)')
                    ->placeholder('24')
                    ->helperText('Interval sync otomatis dalam jam (contoh: 24 = setiap 24 jam)')
                    ->value(get_ecommerce_setting('product_sync_auto_interval', 24))
            );
    }
}

