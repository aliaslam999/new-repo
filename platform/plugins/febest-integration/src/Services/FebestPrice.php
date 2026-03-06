<?php

namespace Botble\FebestIntegration\Services;

use Illuminate\Support\Facades\Cache;

class FebestPrice
{
    protected FebestClient $client;
    protected int $cacheTtl;

    public function __construct(FebestClient $client)
    {
        $this->client = $client;
        $this->cacheTtl = config('plugins.febest-integration.febest.cache_ttl_price_minutes', 30);
    }

    /**
     * Get prices for SKUs
     *
     * @param array $skus Array of SKU strings
     * @return array Format: ['SKU' => ['price' => float, 'rrp' => float], ...]
     * @throws \Exception
     */
    public function getPrices(array $skus): array
    {
        if (empty($skus)) {
            return [];
        }

        // Sort SKUs for consistent cache key
        sort($skus);
        $cacheKey = 'febest:price:' . md5(implode(',', $skus));

        return Cache::remember($cacheKey, now()->addMinutes($this->cacheTtl), function () use ($skus) {
            $skuParam = implode(',', $skus);

            $response = $this->client->get('/price/', [
                'sku' => $skuParam,
            ]);

            if ($response->failed()) {
                throw new \Exception('FEBEST price request failed: ' . $response->status());
            }

            $data = $response->json();

            return is_array($data) ? $data : [];
        });
    }

    /**
     * Get price for single SKU
     *
     * @param string $sku
     * @return array|null Format: ['price' => float, 'rrp' => float] or null
     * @throws \Exception
     */
    public function getPriceForSku(string $sku): ?array
    {
        $prices = $this->getPrices([$sku]);
        return $prices[$sku] ?? null;
    }
}






