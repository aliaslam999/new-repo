<?php

namespace Botble\Ecommerce\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class FebestApiService
{
    protected string $apiUrl;
    protected ?string $username;
    protected ?string $password;
    protected ?string $apiKey;
    protected int $timeout;
    protected ?string $token = null;

    public function __construct()
    {
        // Get from config first, then from settings
        $config = config('plugins.ecommerce.general.febest', []);
        $this->apiUrl = get_ecommerce_setting('febest_api_url', $config['api_url'] ?? 'https://ws.febest.eu');
        $this->username = get_ecommerce_setting('febest_username', $config['username'] ?? '');
        $this->password = get_ecommerce_setting('febest_password', $config['password'] ?? '');
        $this->apiKey = get_ecommerce_setting('febest_api_key', $config['api_key'] ?? '');
        $this->timeout = (int) get_ecommerce_setting('febest_timeout', $config['timeout'] ?? 30);
    }

    /**
     * Login ke Febest API dan dapatkan token
     */
    public function login(): ?string
    {
        $cacheKey = 'febest_auth_token';
        
        // Cek cache token
        $cachedToken = Cache::get($cacheKey);
        if ($cachedToken) {
            $this->token = $cachedToken;
            return $cachedToken;
        }

        try {
            $response = $this->makeRequest('/login', [
                'username' => $this->username,
                'password' => $this->password,
            ], 'POST', false);

            if (isset($response['token'])) {
                $this->token = $response['token'];
                // Cache token untuk 1 jam
                Cache::put($cacheKey, $this->token, now()->addHour());
                return $this->token;
            }

            Log::error('Febest API login failed', ['response' => $response]);
            return null;
        } catch (\Exception $e) {
            Log::error('Febest API login error', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Check availability produk di Bahrain
     */
    public function checkAvailabilityInBahrain(string $partNumber): bool
    {
        try {
            // Pastikan token ada
            if (!$this->token) {
                $this->login();
            }

            if (!$this->token) {
                Log::warning('Febest API: No token available for availability check');
                return false;
            }

            // Check availability di Bahrain
            $response = $this->makeRequest('/availability', [
                'part_number' => $partNumber,
                'country' => 'BH', // Bahrain country code
            ]);

            if (isset($response['available']) && $response['available'] === true) {
                return true;
            }

            // Alternatif: check stock/warehouse
            if (isset($response['warehouses'])) {
                foreach ($response['warehouses'] as $warehouse) {
                    if (isset($warehouse['country']) && 
                        strtoupper($warehouse['country']) === 'BH' && 
                        isset($warehouse['stock']) && 
                        $warehouse['stock'] > 0) {
                        return true;
                    }
                }
            }

            return false;
        } catch (\Exception $e) {
            Log::error('Febest API availability check failed', [
                'part_number' => $partNumber,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Get product availability details
     */
    public function getProductAvailability(string $partNumber): array
    {
        try {
            if (!$this->token) {
                $this->login();
            }

            if (!$this->token) {
                return ['available_in_bahrain' => false, 'stock' => 0];
            }

            $response = $this->makeRequest('/products/' . urlencode($partNumber) . '/availability');

            $availableInBahrain = false;
            $stock = 0;

            if (isset($response['warehouses'])) {
                foreach ($response['warehouses'] as $warehouse) {
                    $warehouseStock = (int) ($warehouse['stock'] ?? 0);
                    $stock += $warehouseStock;
                    
                    if (isset($warehouse['country']) && 
                        strtoupper($warehouse['country']) === 'BH' && 
                        $warehouseStock > 0) {
                        $availableInBahrain = true;
                    }
                }
            }

            return [
                'available_in_bahrain' => $availableInBahrain,
                'stock' => $stock,
                'warehouses' => $response['warehouses'] ?? [],
            ];
        } catch (\Exception $e) {
            Log::error('Febest API get availability failed', [
                'part_number' => $partNumber,
                'error' => $e->getMessage(),
            ]);
            return ['available_in_bahrain' => false, 'stock' => 0];
        }
    }

    /**
     * Batch check availability untuk multiple products
     */
    public function batchCheckAvailability(array $partNumbers): array
    {
        $results = [];
        
        try {
            if (!$this->token) {
                $this->login();
            }

            if (!$this->token) {
                // Return false untuk semua jika tidak ada token
                foreach ($partNumbers as $partNumber) {
                    $results[$partNumber] = false;
                }
                return $results;
            }

            $response = $this->makeRequest('/availability/batch', [
                'part_numbers' => $partNumbers,
                'country' => 'BH',
            ], 'POST');

            if (isset($response['results']) && is_array($response['results'])) {
                foreach ($response['results'] as $item) {
                    $partNumber = $item['part_number'] ?? '';
                    $results[$partNumber] = $item['available'] ?? false;
                }
            }

            // Fill missing part numbers dengan false
            foreach ($partNumbers as $partNumber) {
                if (!isset($results[$partNumber])) {
                    $results[$partNumber] = false;
                }
            }

            return $results;
        } catch (\Exception $e) {
            Log::error('Febest API batch availability check failed', [
                'error' => $e->getMessage(),
            ]);
            
            // Return false untuk semua jika error
            foreach ($partNumbers as $partNumber) {
                $results[$partNumber] = false;
            }
            return $results;
        }
    }

    /**
     * Make HTTP request ke Febest API
     */
    protected function makeRequest(
        string $endpoint, 
        array $data = [], 
        string $method = 'GET',
        bool $requireAuth = true
    ): array {
        $url = rtrim($this->apiUrl, '/') . '/' . ltrim($endpoint, '/');

        $ch = curl_init();
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
        ];

        if ($requireAuth && $this->token) {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        } elseif ($requireAuth && $this->apiKey) {
            $headers[] = 'X-API-Key: ' . $this->apiKey;
        }

        curl_setopt_array($ch, [
            CURLOPT_URL => $method === 'GET' && !empty($data) 
                ? $url . '?' . http_build_query($data) 
                : $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CUSTOMREQUEST => $method,
        ]);

        if ($method !== 'GET' && !empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \Exception('API request failed: ' . $error);
        }

        if ($httpCode === 401 && $requireAuth) {
            // Token mungkin expired, clear cache dan coba login lagi
            Cache::forget('febest_auth_token');
            $this->token = null;
            $this->login();
            
            // Retry request dengan token baru
            if ($this->token) {
                return $this->makeRequest($endpoint, $data, $method, $requireAuth);
            }
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new \Exception('API returned status code: ' . $httpCode . ' - Response: ' . $response);
        }

        $decoded = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON response: ' . json_last_error_msg());
        }

        return $decoded;
    }
}

