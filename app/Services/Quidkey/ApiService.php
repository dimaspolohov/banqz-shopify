<?php

namespace App\Services\Quidkey;

use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApiService
{
    protected string $clientId;
    protected string $clientSecret;
    protected static string $token = '';

    /**
     * @throws Exception
     */
    public function __construct($store = false)
    {
        if (!$store) {
            $store = Auth::user();
        }

        if (empty($store->client_id)) {
            throw new Exception('Quidkey payment ID is not configured.');
        }

        if (empty($store->client_secret)) {
            throw new Exception('Quidkey payment secret is not configured.');
        }

        $this->clientId = $store->client_id;
        $this->clientSecret = $store->client_secret;
    }

    public static function getApiUrl(): string
    {
        return config('quidkey.api.url') . '/api/v1';
    }

    /**
     * @throws Exception
     */
    public function getHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->getToken(),
            'Content-Type' => 'application/json',
            'accept' => 'application/json'
        ];
    }

    /**
     * @throws Exception
     */
    protected function obtainToken(): void
    {
        $data = [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ];

        $response = Http::post($this->getApiUrl() . '/oauth2/token', $data);

        if (!$response['success']) {
            Log::error(print_r($response->json(), true));
            throw new Exception("Failed to obtain authorization token");
        }
        Log::info('Token was received - ' . $response['data']['access_token']);
        self::$token = $response['data']['access_token'];
    }

    /**
     * @throws Exception
     */
    public function getToken(): string
    {
        if (!self::$token) {
            $this->obtainToken();
        }

        return self::$token;
    }

    public static function validateToken(string $token): bool
    {
        $response = Http::post(self::getApiUrl() . '/oauth2/token', ['token' => $token]);

        if (!$response['success']) {
            Log::error('Token is invalid - ' . print_r($response->json(), true));
            return false;
        }

        if (!empty($response['data']['isExpired']) && $response['data']['isExpired']) {
            Log::error('Token is expired - ' . print_r($response->json(), true));
            return false;
        }

        return true;
    }
}
