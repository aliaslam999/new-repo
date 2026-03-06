<?php

namespace Botble\Ecommerce\Http\Controllers;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Ecommerce\Services\ProductSyncService;
use Illuminate\Http\Request;

class ProductSyncController extends BaseController
{
    public function __construct(
        protected ProductSyncService $syncService
    ) {
    }

    /**
     * Sync produk dari API eksternal
     */
    public function sync(Request $request, BaseHttpResponse $response)
    {
        $limit = (int) $request->input('limit', 100);
        $offset = (int) $request->input('offset', 0);
        $force = (bool) $request->input('force', false);

        $result = $this->syncService->syncProducts([
            'limit' => $limit,
            'offset' => $offset,
            'force' => $force,
        ]);

        if (!$result['success']) {
            return $response
                ->setError()
                ->setMessage('Sync gagal: ' . ($result['error'] ?? 'Unknown error'));
        }

        $message = sprintf(
            'Sync berhasil! Baru: %d produk, Update: %d produk',
            $result['synced'] ?? 0,
            $result['updated'] ?? 0
        );

        if (!empty($result['errors'])) {
            $message .= '. Error: ' . count($result['errors']) . ' produk';
        }

        return $response
            ->setMessage($message)
            ->setData($result);
    }
}

