<?php

namespace Botble\FebestIntegration\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FebestClient
{
    protected FebestAuth $auth;
    protected string $baseUrl;
    protected int $timeout;
    protected int $retryAttempts;

    public function __construct(FebestAuth $auth)
    {
        $this->auth = $auth;
        $this->baseUrl = config('plugins.febest-integration.febest.base_url');
        $this->timeout = config('plugins.febest-integration.febest.timeout', 30);
        $this->retryAttempts = config('plugins.febest-integration.febest.retry_attempts', 1);
    }

    /**
     * Make GET request to FEBEST API
     *
     * @param string $endpoint
     * @param array $queryParams
     * @return \Illuminate\Http\Client\Response
     * @throws \Exception
     */
    public function get(string $endpoint, array $queryParams = []): \Illuminate\Http\Client\Response
    {
        return $this->request('GET', $endpoint, $queryParams);
    }

    /**
     * Make POST request to FEBEST API
     *
     * @param string $endpoint
     * @param array $data
     * @return \Illuminate\Http\Client\Response
     * @throws \Exception
     */
    public function post(string $endpoint, array $data = []): \Illuminate\Http\Client\Response
    {
        return $this->request('POST', $endpoint, [], $data);
    }

    /**
     * Make request with auto-retry on 401
     *
     * @param string $method
     * @param string $endpoint
     * @param array $queryParams
     * @param array $data
     * @return \Illuminate\Http\Client\Response
     * @throws \Exception
     */
    protected function request(
        string $method,
        string $endpoint,
        array $queryParams = [],
        array $data = []
    ): \Illuminate\Http\Client\Response {
        $url = rtrim($this->baseUrl, '/') . '/' . ltrim($endpoint, '/');

        $attempt = 0;
        $maxAttempts = $this->retryAttempts + 1;

        while ($attempt < $maxAttempts) {
            try {
                $token = $this->auth->token();
                $tokenName = $this->auth->tokenName();
                $tokenType = $this->auth->tokenType();

                $headers = [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Accept-Charset' => 'UTF-8',
                    $tokenName => $tokenType . ' ' . $token,
                ];

                $request = Http::timeout($this->timeout)->withHeaders($headers);

                if ($method === 'GET') {
                    $response = $request->get($url, $queryParams);
                } else {
                    $response = $request->post($url, $data);
                }

                // If 401, clear token and retry once
                if ($response->status() === 401 && $attempt < $maxAttempts - 1) {
                    $this->auth->clearToken();
                    $attempt++;
                    continue;
                }

                return $response;
            } catch (\Exception $e) {
                if ($attempt >= $maxAttempts - 1) {
                    Log::error('FEBEST API Request Failed', [
                        'method' => $method,
                        'endpoint' => $endpoint,
                        'error' => $e->getMessage(),
                    ]);
                    throw $e;
                }
                $attempt++;
            }
        }

        throw new \Exception('FEBEST API request failed after retries');
    }
}






