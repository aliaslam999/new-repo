<?php

namespace Botble\FebestIntegration\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FebestAuth
{
    protected string $baseUrl;
    protected string $user;
    protected string $password;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = config('plugins.febest-integration.febest.base_url');
        $this->user = config('plugins.febest-integration.febest.user');
        $this->password = config('plugins.febest-integration.febest.password');
        $this->timeout = config('plugins.febest-integration.febest.timeout', 30);
    }

    /**
     * Get authentication token, with caching based on expires
     *
     * @return string
     * @throws \Exception
     */
    public function token(): string
    {
        $cacheKey = 'febest:auth:token';
        $tokenData = Cache::get($cacheKey);

        if ($tokenData && isset($tokenData['token'], $tokenData['expires_at'])) {
            // Check if token is still valid (with 60 seconds buffer)
            if (now()->timestamp < ($tokenData['expires_at'] - 60)) {
                return $tokenData['token'];
            }
        }

        // Token expired or not found, login again
        $response = $this->login();

        // Cache token until almost expired
        $expiresIn = (int) ($response['expires'] ?? 36000);
        $expiresAt = now()->timestamp + $expiresIn;

        Cache::put($cacheKey, [
            'token' => $response['token'],
            'tokenName' => $response['tokenName'] ?? 'Api-Auth',
            'tokenType' => $response['tokenType'] ?? 'Bearer',
            'expires_at' => $expiresAt,
        ], now()->addSeconds($expiresIn - 60));

        return $response['token'];
    }

    /**
     * Get token name for header
     *
     * @return string
     */
    public function tokenName(): string
    {
        $cacheKey = 'febest:auth:token';
        $tokenData = Cache::get($cacheKey);

        if ($tokenData && isset($tokenData['tokenName'])) {
            return $tokenData['tokenName'];
        }

        // If not cached, login to get tokenName
        $response = $this->login();
        return $response['tokenName'] ?? 'Api-Auth';
    }

    /**
     * Get token type (usually "Bearer")
     *
     * @return string
     */
    public function tokenType(): string
    {
        $cacheKey = 'febest:auth:token';
        $tokenData = Cache::get($cacheKey);

        if ($tokenData && isset($tokenData['tokenType'])) {
            return $tokenData['tokenType'];
        }

        // If not cached, login to get tokenType
        $response = $this->login();
        return $response['tokenType'] ?? 'Bearer';
    }

    /**
     * Perform login to FEBEST API
     *
     * @return array
     * @throws \Exception
     */
    protected function login(): array
    {
        $url = rtrim($this->baseUrl, '/') . '/login/';

        $response = Http::timeout($this->timeout)
            ->withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'Accept-Charset' => 'UTF-8',
            ])
            ->post($url, [
                'user' => $this->user,
                'password' => $this->password,
            ]);

        if ($response->failed()) {
            Log::error('FEBEST Login Failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \Exception('FEBEST authentication failed: ' . $response->status());
        }

        $data = $response->json();

        if (!isset($data['token'])) {
            throw new \Exception('FEBEST authentication failed: Invalid response');
        }

        return $data;
    }

    /**
     * Clear cached token (force re-login)
     *
     * @return void
     */
    public function clearToken(): void
    {
        Cache::forget('febest:auth:token');
    }
}






