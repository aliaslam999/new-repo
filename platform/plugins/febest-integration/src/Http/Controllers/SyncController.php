<?php

namespace Botble\FebestIntegration\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\Breadcrumb;
use Botble\FebestIntegration\Forms\SyncForm;
use Botble\FebestIntegration\Services\FebestSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SyncController extends BaseController
{
    protected FebestSyncService $syncService;

    public function __construct(FebestSyncService $syncService)
    {
        $this->syncService = $syncService;
    }

    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add('FEBEST Integration', route('febest-integration.settings'))
            ->add('Sync Products', route('febest-integration.sync.index'));
    }

    /**
     * Show sync form
     */
    public function index()
    {
        $this->pageTitle('Sync Products from FEBEST API');

        // Check if FEBEST is enabled
        $enabled = config('plugins.febest-integration.febest.enabled', false);
        
        if (!$enabled) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage('FEBEST integration is disabled. Please enable it in Settings first.')
                ->setPreviousRoute('febest-integration.settings');
        }

        // Get sync results from session if available
        $syncResults = session('sync_results');
        $syncType = session('sync_type');
        $syncMessage = session('sync_message');

        return view('plugins/febest-integration::sync.index', [
            'form' => SyncForm::create(),
            'syncResults' => $syncResults,
            'syncType' => $syncType,
            'syncMessage' => $syncMessage,
        ]);
    }

    /**
     * Process sync request
     */
    public function sync(Request $request)
    {
        $enabled = config('plugins.febest-integration.febest.enabled', false);
        
        if (!$enabled) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage('FEBEST integration is disabled. Please enable it in Settings first.')
                ->setPreviousRoute('febest-integration.sync.index');
        }

        $syncType = $request->input('sync_type', 'skus');

        try {
            switch ($syncType) {
                case 'skus':
                    $results = $this->syncService->syncSkusFromInventory();
                    $message = sprintf(
                        'SKU Sync completed! Total: %d, Created: %d, Updated: %d, Skipped: %d.',
                        $results['total'],
                        $results['created'],
                        $results['updated'],
                        $results['skipped']
                    );
                    break;

                case 'prices':
                    $results = $this->syncService->syncPrices();
                    $message = sprintf(
                        'Price Sync completed! Total: %d, Synced: %d.',
                        $results['total'],
                        $results['synced']
                    );
                    break;

                case 'stock':
                    $results = $this->syncService->syncStock();
                    $message = sprintf(
                        'Stock Sync completed! Total: %d, Synced: %d.',
                        $results['total'],
                        $results['synced']
                    );
                    break;

                case 'full':
                    $results = $this->syncService->fullSync();
                    $message = $this->formatFullSyncMessage($results);
                    break;

                case 'sync_local_to_sku':
                    $results = $this->syncService->syncSkusFromProductLocal();
                    $message = sprintf(
                        'Sync from Local Products to SKU Management completed! Total: %d, Created: %d, Updated: %d, Skipped: %d.',
                        $results['total'],
                        $results['created'],
                        $results['updated'],
                        $results['skipped']
                    );
                    break;

                case 'fitments_to_ecommerce':
                    $force = $request->input('force', false);
                    $results = $this->syncService->syncFitmentsToEcommerce(['force' => $force]);
                    $message = sprintf(
                        'Fitment to Ecommerce Compatibility Sync completed! Total: %d, Synced: %d, Skipped: %d.',
                        $results['total'],
                        $results['synced'],
                        $results['skipped']
                    );
                    break;

                default:
                    return $this
                        ->httpResponse()
                        ->setError()
                        ->setMessage('Please select a valid sync option.')
                        ->setPreviousRoute('febest-integration.sync.index');
            }

            // Add error messages if any
            if (!empty($results['errors'])) {
                $errorCount = count($results['errors']);
                if ($errorCount === 1) {
                    $message .= " However, 1 item encountered an issue. The sync completed successfully for other items.";
                } else {
                    $message .= " However, {$errorCount} items encountered issues. The sync completed successfully for other items.";
                }
                Log::warning('Sync completed with errors', ['errors' => $results['errors']]);
            }

            // Log results untuk debug
            Log::info('[FEBEST Sync] Results prepared', [
                'sync_type' => $syncType,
                'results_keys' => array_keys($results),
                'has_logs' => isset($results['logs']),
                'has_api_response' => isset($results['api_response']),
                'results_size' => strlen(json_encode($results)),
            ]);

            // Store results in session to display in view
            // Pastikan results adalah array yang valid
            if (!is_array($results)) {
                $results = ['error' => 'Invalid results format'];
            }

            // Store in session dengan flash (akan hilang setelah diakses)
            session()->flash('sync_results', $results);
            session()->flash('sync_type', $syncType);
            session()->flash('sync_message', $message);

            return redirect()
                ->route('febest-integration.sync.index')
                ->with('success', $message)
                ->with('sync_results', $results)
                ->with('sync_type', $syncType)
                ->with('sync_message', $message);

        } catch (\Exception $e) {
            Log::error('Sync failed', [
                'type' => $syncType,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Provide user-friendly error message based on error type
            $userMessage = 'We encountered an issue while syncing products. ';
            
            if (str_contains($e->getMessage(), 'authentication') || str_contains($e->getMessage(), 'login')) {
                $userMessage .= 'Please check your FEBEST API credentials in Settings.';
            } elseif (str_contains($e->getMessage(), 'timeout') || str_contains($e->getMessage(), 'connection')) {
                $userMessage .= 'Please check your internet connection and try again.';
            } elseif (str_contains($e->getMessage(), 'disabled')) {
                $userMessage .= 'FEBEST integration is disabled. Please enable it in Settings first.';
            } else {
                $userMessage .= 'Please try again later or contact support if the problem persists.';
            }

            return $this
                ->httpResponse()
                ->setError()
                ->setMessage($userMessage)
                ->setPreviousRoute('febest-integration.sync.index');
        }
    }

    /**
     * Format message for full sync results
     */
    protected function formatFullSyncMessage(array $results): string
    {
        $messages = [];

        if (isset($results['skus'])) {
            $sku = $results['skus'];
            $messages[] = sprintf(
                'SKUs: Total %d (Created: %d, Updated: %d)',
                $sku['total'] ?? 0,
                $sku['created'] ?? 0,
                $sku['updated'] ?? 0
            );
        }

        if (isset($results['prices'])) {
            $price = $results['prices'];
            $messages[] = sprintf(
                'Prices: Synced %d of %d',
                $price['synced'] ?? 0,
                $price['total'] ?? 0
            );
        }

        if (isset($results['stock'])) {
            $stock = $results['stock'];
            $messages[] = sprintf(
                'Stock: Synced %d of %d',
                $stock['synced'] ?? 0,
                $stock['total'] ?? 0
            );
        }

        return 'Full Sync completed! ' . implode(' | ', $messages);
    }
}

