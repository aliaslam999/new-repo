<?php

namespace Botble\FebestIntegration\Forms;

use Botble\Base\Forms\FieldOptions\FileFieldOption;
use Botble\Base\Forms\FieldOptions\HtmlFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\FileField;
use Botble\Base\Forms\Fields\HtmlField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;

class ImportProductForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->setFormOption('files', true)
            ->setTitle('Import Product from Other Website')
            ->add(
                'import_source',
                SelectField::class,
                SelectFieldOption::make()
                    ->label('Import Source')
                    ->required()
                    ->choices([
                        'file' => 'Excel/CSV File',
                        'api' => 'External API',
                    ])
                    ->defaultValue('file')
                    ->helperText('Select the source of product data to import')
            )
            ->add(
                'file',
                FileField::class,
                FileFieldOption::make()
                    ->label('Excel/CSV File')
                    ->addAttribute('accept', '.xlsx,.xls,.csv')
                    ->collapsible('import_source', 'file', 'file')
                    ->helperText('Supported formats: XLSX, XLS, or CSV. Ensure the file has columns: SKU, Name (or name variations like: code, product_name, etc.)')
            )
            ->add(
                'api_url',
                TextField::class,
                TextFieldOption::make()
                    ->label('API URL')
                    ->placeholder('https://example.com/api/products')
                    ->maxLength(500)
                    ->collapsible('import_source', 'api', 'file')
                    ->helperText('API endpoint URL to retrieve product data')
            )
            ->add(
                'api_key',
                TextField::class,
                TextFieldOption::make()
                    ->label('API Key (Optional)')
                    ->placeholder('Your API key')
                    ->maxLength(255)
                    ->collapsible('import_source', 'api', 'file')
                    ->helperText('API key for authentication (if required)')
            )
            ->add(
                'import_type',
                SelectField::class,
                SelectFieldOption::make()
                    ->label('Import Type')
                    ->required()
                    ->choices([
                        'overwrite' => 'Overwrite Existing (Update existing products)',
                        'add_new' => 'Add New Only (Only add new products)',
                        'skip' => 'Skip Duplicates (Skip products with duplicate SKU)',
                    ])
                    ->defaultValue('add_new')
                    ->helperText('Choose import method: Overwrite/Update existing products, Add new products only, or Skip products with duplicate SKU')
            )
            ->add(
                'field_mapping',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Field Mapping (JSON - Optional)')
                    ->placeholder('{"sku": ["code", "product_code"], "name": ["title", "product_name"]}')
                    ->rows(5)
                    ->helperText('Map fields from other website to FEBEST structure. JSON format. Leave empty for auto-mapping. Example: {"sku": ["code"], "name": ["title"]}')
            )
            ->add(
                'notes',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label('Notes')
                    ->placeholder('Notes for this import (optional)')
                    ->rows(3)
                    ->helperText('Additional notes for tracking this import')
            )
            ->add(
                'import_source_script',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content('<script>
                        (function() {
                            function initImportSourceToggle() {
                                const importSourceSelect = document.querySelector("select[name=\'import_source\']");
                                if (importSourceSelect) {
                                    // Trigger initial state after a short delay to ensure collapsible is initialized
                                    setTimeout(function() {
                                        importSourceSelect.dispatchEvent(new Event("change", { bubbles: true }));
                                    }, 100);
                                }
                            }
                            
                            if (document.readyState === "loading") {
                                document.addEventListener("DOMContentLoaded", initImportSourceToggle);
                            } else {
                                initImportSourceToggle();
                            }
                        })();
                    </script>')
            )
            ->setBreakFieldPoint('notes');
    }
}

