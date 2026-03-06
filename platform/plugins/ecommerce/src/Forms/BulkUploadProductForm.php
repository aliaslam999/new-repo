<?php

namespace Botble\Ecommerce\Forms;

use Botble\Base\Forms\FieldOptions\FileFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\Fields\FileField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\FormAbstract;
use Botble\Ecommerce\Http\Requests\BulkUploadProductRequest;

class BulkUploadProductForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->setValidatorClass(BulkUploadProductRequest::class)
            ->setFormOption('files', true)
            ->setTitle('Bulk Upload Produk')
            ->add(
                'file',
                FileField::class,
                FileFieldOption::make()
                    ->label('Pilih File Excel')
                    ->required()
                    ->addAttribute('accept', '.xlsx,.xls')
                    ->helperText('Format file yang didukung: XLSX, XLS. Maksimal ukuran file: 10MB. Pastikan file memiliki kolom: Nama, SKU, Harga, Stok')
            )
            ->add(
                'import_type',
                SelectField::class,
                SelectFieldOption::make()
                    ->label('Tipe Import')
                    ->required()
                    ->choices([
                        'overwrite' => 'Timpa Data Lama (Update produk yang sudah ada)',
                        'add_new' => 'Tambah Data Baru (Hanya tambah produk baru)',
                        'skip' => 'Lewati Data Duplikat (Skip produk dengan SKU yang sama)',
                    ])
                    ->defaultValue('add_new')
                    ->helperText('Pilih cara import produk: Timpa/Update produk yang sudah ada, Hanya tambah produk baru, atau Lewati produk dengan SKU duplikat')
            )
            ->add(
                'notes',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Catatan (Opsional)')
                    ->placeholder('Tambahkan catatan untuk import ini...')
                    ->rows(3)
            );
    }
}


















