<?php

namespace Botble\FebestIntegration\Http\Controllers;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\Breadcrumb;
use Botble\FebestIntegration\Forms\FebestSkuForm;
use Botble\FebestIntegration\Forms\ImportProductForm;
use Botble\FebestIntegration\Http\Requests\FebestSkuRequest;
use Botble\FebestIntegration\Http\Requests\ImportProductRequest;
use Botble\FebestIntegration\Models\FebestSku;
use Botble\FebestIntegration\Services\FebestSyncService;
use Botble\FebestIntegration\Services\ProductImporterService;
use Botble\FebestIntegration\Tables\FebestSkuTable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;

class FebestSkuController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add('FEBEST Integration', route('febest-integration.settings'))
            ->add('SKU Management', route('febest-integration.skus.index'));
    }

    public function index(FebestSkuTable $table)
    {
        $this->pageTitle('SKU Management');

        return $table->renderTable();
    }

    public function create()
    {
        $this->pageTitle('Create SKU');

        return FebestSkuForm::create()->renderForm();
    }

    public function store(FebestSkuRequest $request)
    {
        $form = FebestSkuForm::create()->setRequest($request);
        $form->save();

        return $this
            ->httpResponse()
            ->setPreviousRoute('febest-integration.skus.index')
            ->setNextRoute('febest-integration.skus.edit', $form->getModel()->getKey())
            ->withCreatedSuccessMessage();
    }

    public function edit(FebestSku $sku)
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $sku->name ?? $sku->sku]));

        return FebestSkuForm::createFromModel($sku)->renderForm();
    }

    public function update(FebestSku $sku, FebestSkuRequest $request)
    {
        FebestSkuForm::createFromModel($sku)->setRequest($request)->save();

        return $this
            ->httpResponse()
            ->setPreviousRoute('febest-integration.skus.index')
            ->withUpdatedSuccessMessage();
    }

    public function destroy(FebestSku $sku)
    {
        return DeleteResourceAction::make($sku);
    }

    public function syncLocal(FebestSyncService $syncService)
    {
        try {
            $results = $syncService->syncSkusFromProductLocal();
            
            $message = sprintf(
                'Sync from Local Products completed! Total: %d, Created: %d, Updated: %d, Skipped: %d.',
                $results['total'],
                $results['created'],
                $results['updated'],
                $results['skipped']
            );

            if (!empty($results['errors'])) {
                $errorCount = count($results['errors']);
                if ($errorCount === 1) {
                    $message .= ' However, 1 item encountered an issue.';
                } else {
                    $message .= " However, {$errorCount} items encountered issues.";
                }
                Log::warning('Sync from Local Products completed with errors', ['errors' => $results['errors']]);
            }

            return $this
                ->httpResponse()
                ->setMessage($message)
                ->setPreviousRoute('febest-integration.skus.index');
        } catch (\Exception $e) {
            Log::error('Sync from Local Products failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this
                ->httpResponse()
                ->setError()
                ->setMessage('Failed to sync from Local Products: ' . $e->getMessage())
                ->setPreviousRoute('febest-integration.skus.index');
        }
    }

    public function import()
    {
        $this->pageTitle('Import Product from Other Website');

        return ImportProductForm::create()->renderForm();
    }

    public function storeImport(ImportProductRequest $request, ProductImporterService $importer)
    {
        try {
            DB::beginTransaction();

            $importSource = $request->input('import_source');
            $importType = $request->input('import_type', 'add_new');
            $fieldMapping = $this->parseFieldMapping($request->input('field_mapping'));

            $products = [];

            if ($importSource === 'file') {
                $products = $this->readFromFile($request->file('file'));
            } elseif ($importSource === 'api') {
                $products = $this->fetchFromApi(
                    $request->input('api_url'),
                    $request->input('api_key')
                );
            }

            if (empty($products)) {
                return $this
                    ->httpResponse()
                    ->setError()
                    ->setMessage('No product data found. Please check your file or API response and try again.')
                    ->setPreviousRoute('febest-integration.skus.import');
            }

            // Import batch
            $results = $importer->importBatch($products, $fieldMapping, $importType);

            DB::commit();

            $message = sprintf(
                'Import completed! Success: %d, Updated: %d, Skipped: %d, Failed: %d.',
                $results['success'],
                $results['updated'],
                $results['skipped'],
                $results['failed']
            );

            if (!empty($results['errors'])) {
                $errorCount = count($results['errors']);
                if ($errorCount === 1) {
                    $message .= ' However, 1 item encountered an issue during import.';
                } else {
                    $message .= " However, {$errorCount} items encountered issues during import.";
                }
                Log::warning('Product import errors', ['errors' => $results['errors']]);
            }

            return $this
                ->httpResponse()
                ->setMessage($message)
                ->setData($results)
                ->setPreviousRoute('febest-integration.skus.index')
                ->setNextRoute('febest-integration.skus.index');

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Product import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Provide user-friendly error message
            $userMessage = 'We encountered an issue while importing products. ';
            
            if (str_contains($e->getMessage(), 'file') || str_contains($e->getMessage(), 'read')) {
                $userMessage .= 'Please check that your file is valid and try again.';
            } elseif (str_contains($e->getMessage(), 'API') || str_contains($e->getMessage(), 'fetch')) {
                $userMessage .= 'Please check your API URL and credentials, then try again.';
            } elseif (str_contains($e->getMessage(), 'JSON') || str_contains($e->getMessage(), 'mapping')) {
                $userMessage .= 'Please check your field mapping configuration and try again.';
            } else {
                $userMessage .= 'Please try again later or contact support if the problem persists.';
            }

            return $this
                ->httpResponse()
                ->setError()
                ->setMessage($userMessage)
                ->setPreviousRoute('febest-integration.skus.import');
        }
    }

    protected function readFromFile($file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $products = [];

        try {
            if (in_array($extension, ['xlsx', 'xls'])) {
                $spreadsheet = IOFactory::load($file->getRealPath());
                $worksheet = $spreadsheet->getActiveSheet();
                $rows = $worksheet->toArray();

                if (empty($rows) || count($rows) < 2) {
                    return [];
                }

                // Ambil header dari baris pertama
                $headers = array_shift($rows);
                $headers = array_map('trim', $headers);

                // Normalisasi header
                $normalizedHeaders = [];
                foreach ($headers as $index => $header) {
                    $normalizedHeaders[$index] = strtolower(str_replace([' ', '-'], '_', $header));
                }

                // Convert rows ke array asosiatif
                foreach ($rows as $row) {
                    if (empty(array_filter($row))) {
                        continue;
                    }

                    $productData = [];
                    foreach ($normalizedHeaders as $colIndex => $header) {
                        $productData[$header] = isset($row[$colIndex]) ? trim($row[$colIndex]) : null;
                    }

                    $products[] = $productData;
                }
            } elseif ($extension === 'csv') {
                $handle = fopen($file->getRealPath(), 'r');
                $headers = fgetcsv($handle); // Baca header

                if ($headers) {
                    $headers = array_map('trim', $headers);
                    $normalizedHeaders = [];
                    foreach ($headers as $index => $header) {
                        $normalizedHeaders[$index] = strtolower(str_replace([' ', '-'], '_', $header));
                    }

                    while (($row = fgetcsv($handle)) !== false) {
                        if (empty(array_filter($row))) {
                            continue;
                        }

                        $productData = [];
                        foreach ($normalizedHeaders as $colIndex => $header) {
                            $productData[$header] = isset($row[$colIndex]) ? trim($row[$colIndex]) : null;
                        }

                        $products[] = $productData;
                    }
                }

                fclose($handle);
            }
        } catch (\Exception $e) {
            Log::error('Failed to read file', ['error' => $e->getMessage()]);
            throw new \Exception('Unable to read the file. Please ensure the file is a valid Excel or CSV file and try again.');
        }

        return $products;
    }

    protected function fetchFromApi(string $apiUrl, ?string $apiKey = null): array
    {
        try {
            $client = new \GuzzleHttp\Client();
            $headers = [
                'Accept' => 'application/json',
            ];

            if ($apiKey) {
                $headers['Authorization'] = 'Bearer ' . $apiKey;
            }

            $response = $client->get($apiUrl, [
                'headers' => $headers,
                'timeout' => 30,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            // Handle berbagai format response API
            if (isset($data['data'])) {
                return is_array($data['data']) ? $data['data'] : [];
            } elseif (isset($data['products'])) {
                return is_array($data['products']) ? $data['products'] : [];
            } elseif (is_array($data) && isset($data[0])) {
                return $data;
            }

            return [];
        } catch (\Exception $e) {
            Log::error('Failed to fetch from API', [
                'url' => $apiUrl,
                'error' => $e->getMessage(),
            ]);
            
            // Provide user-friendly error message
            if (str_contains($e->getMessage(), 'timeout') || str_contains($e->getMessage(), 'Connection')) {
                throw new \Exception('Unable to connect to the API. Please check your internet connection and API URL, then try again.');
            } elseif (str_contains($e->getMessage(), '401') || str_contains($e->getMessage(), 'Unauthorized')) {
                throw new \Exception('API authentication failed. Please check your API key and try again.');
            } elseif (str_contains($e->getMessage(), '404') || str_contains($e->getMessage(), 'Not Found')) {
                throw new \Exception('API endpoint not found. Please check your API URL and try again.');
            } else {
                throw new \Exception('Unable to fetch data from the API. Please check your API URL and credentials, then try again.');
            }
        }
    }

    protected function parseFieldMapping(?string $fieldMappingJson): array
    {
        if (empty($fieldMappingJson)) {
            return [];
        }

        $mapping = json_decode($fieldMappingJson, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid field mapping format. Please check your JSON configuration and try again.');
        }

        return $mapping ?? [];
    }
}

