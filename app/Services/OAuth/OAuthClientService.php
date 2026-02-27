<?php

namespace App\Services\OAuth;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;

class OAuthClientService
{
    protected $config;

    public function __construct()
    {
        $this->config = config('services.oauth_clients', []);
    }

    /**
     * Get authorization URL for a provider
     */
    public function getAuthorizationUrl(string $provider, array $scopes = [], string $state = null): string
    {
        $config = $this->getClientConfig($provider);
        
        if (!$config) {
            throw new Exception("OAuth client configuration not found for provider: $provider");
        }

        $state = $state ?? Str::random(40);
        $scopes = $scopes ?: $config['default_scopes'] ?? [];

        $params = [
            'client_id' => $config['client_id'],
            'redirect_uri' => $config['redirect_uri'],
            'scope' => implode(' ', $scopes),
            'response_type' => 'code',
            'state' => $state,
        ];

        // Store state for validation
        session(['oauth_state_' . $provider => $state]);

        return $config['authorization_url'] . '?' . http_build_query($params);
    }

    /**
     * Exchange authorization code for access token
     */
    public function getAccessToken(string $provider, string $code, string $state): array
    {
        $config = $this->getClientConfig($provider);
        
        if (!$config) {
            throw new Exception("OAuth client configuration not found for provider: $provider");
        }

        // Validate state
        $storedState = session('oauth_state_' . $provider);
        if (!$storedState || $storedState !== $state) {
            throw new Exception('Invalid OAuth state parameter');
        }

        $response = Http::asForm()->post($config['token_url'], [
            'grant_type' => 'authorization_code',
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'redirect_uri' => $config['redirect_uri'],
            'code' => $code,
        ]);

        if ($response->failed()) {
            throw new Exception('Failed to obtain access token: ' . $response->body());
        }

        $tokenData = $response->json();

        // Store token information
        session([
            'oauth_token_' . $provider => $tokenData,
            'oauth_provider_' . $provider => $provider,
        ]);

        return $tokenData;
    }

    /**
     * Refresh access token
     */
    public function refreshAccessToken(string $provider): array
    {
        $config = $this->getClientConfig($provider);
        $tokenData = session('oauth_token_' . $provider);

        if (!$tokenData || !isset($tokenData['refresh_token'])) {
            throw new Exception('No refresh token available');
        }

        $response = Http::asForm()->post($config['token_url'], [
            'grant_type' => 'refresh_token',
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'refresh_token' => $tokenData['refresh_token'],
        ]);

        if ($response->failed()) {
            throw new Exception('Failed to refresh access token: ' . $response->body());
        }

        $newTokenData = $response->json();
        
        // Update stored token
        session(['oauth_token_' . $provider => $newTokenData]);

        return $newTokenData;
    }

    /**
     * Make authenticated request to provider API
     */
    public function makeRequest(string $provider, string $method, string $url, array $data = []): array
    {
        $tokenData = session('oauth_token_' . $provider);

        if (!$tokenData || !isset($tokenData['access_token'])) {
            throw new Exception('No access token available');
        }

        // Check if token is expired
        if ($this->isTokenExpired($tokenData)) {
            $tokenData = $this->refreshAccessToken($provider);
        }

        $headers = [
            'Authorization' => 'Bearer ' . $tokenData['access_token'],
            'Accept' => 'application/json',
        ];

        $response = Http::withHeaders($headers);

        switch (strtoupper($method)) {
            case 'GET':
                $response = $response->get($url, $data);
                break;
            case 'POST':
                $response = $response->post($url, $data);
                break;
            case 'PUT':
                $response = $response->put($url, $data);
                break;
            case 'DELETE':
                $response = $response->delete($url, $data);
                break;
            default:
                throw new Exception("Unsupported HTTP method: $method");
        }

        if ($response->failed()) {
            throw new Exception('API request failed: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Get user information from provider
     */
    public function getUserInfo(string $provider): array
    {
        $config = $this->getClientConfig($provider);
        
        if (!$config || !isset($config['user_info_url'])) {
            throw new Exception('User info URL not configured for provider: ' . $provider);
        }

        return $this->makeRequest($provider, 'GET', $config['user_info_url']);
    }

    /**
     * Revoke access token
     */
    public function revokeToken(string $provider): bool
    {
        $config = $this->getClientConfig($provider);
        $tokenData = session('oauth_token_' . $provider);

        if (!$tokenData || !isset($tokenData['access_token'])) {
            return false;
        }

        try {
            $response = Http::asForm()->post($config['revoke_url'], [
                'token' => $tokenData['access_token'],
                'client_id' => $config['client_id'],
                'client_secret' => $config['client_secret'],
            ]);

            // Clear session data
            session()->forget([
                'oauth_token_' . $provider,
                'oauth_state_' . $provider,
                'oauth_provider_' . $provider,
            ]);

            return $response->successful();
        } catch (Exception $e) {
            Log::error('OAuth token revocation failed', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Get client configuration
     */
    protected function getClientConfig(string $provider): ?array
    {
        return $this->config[$provider] ?? null;
    }

    /**
     * Check if access token is expired
     */
    protected function isTokenExpired(array $tokenData): bool
    {
        if (!isset($tokenData['expires_in']) || !isset($tokenData['created_at'])) {
            return false;
        }

        $expiresAt = strtotime($tokenData['created_at']) + $tokenData['expires_in'];
        return time() >= $expiresAt - 60; // Refresh 60 seconds before expiry
    }

    /**
     * Get available OAuth providers
     */
    public function getAvailableProviders(): array
    {
        return array_keys($this->config);
    }

    /**
     * Get provider configuration
     */
    public function getProviderConfig(string $provider): ?array
    {
        return $this->getClientConfig($provider);
    }

    /**
     * Validate OAuth callback
     */
    public function validateCallback(string $provider, array $callbackData): bool
    {
        if (!isset($callbackData['state'])) {
            return false;
        }

        $storedState = session('oauth_state_' . $provider);
        return $storedState === $callbackData['state'];
    }
}