<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TorCircuit;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * TorCircuitManager - Manages Tor circuit rotation and health checks
 */
class TorCircuitManager
{
    protected string $controlPort;
    protected string $controlPassword;
    protected int $maxRequestsPerCircuit;
    protected ?TorCircuit $currentCircuit = null;

    public function __construct()
    {
        $this->controlPort = config('darkexposure.tor.control_port', '9051');
        $this->controlPassword = config('darkexposure.tor.control_password', '');
        $this->maxRequestsPerCircuit = config('darkexposure.tor.max_requests_per_circuit', 1000);
    }

    /**
     * Renew the Tor circuit by sending NEWNYM signal.
     */
    public function renewCircuit(): bool
    {
        try {
            $socket = @fsockopen('127.0.0.1', $this->controlPort, $errno, $errstr, 10);
            
            if (!$socket) {
                Log::error('Failed to connect to Tor control port', ['errno' => $errno, 'errstr' => $errstr]);
                return false;
            }

            // Authenticate
            fwrite($socket, "AUTHENTICATE \"{$this->controlPassword}\"\r\n");
            $response = fgets($socket);
            
            if (!str_starts_with($response, '250')) {
                Log::error('Tor authentication failed', ['response' => $response]);
                fclose($socket);
                return false;
            }

            // Send NEWNYM signal to get a new circuit
            fwrite($socket, "SIGNAL NEWNYM\r\n");
            $response = fgets($socket);
            
            fclose($socket);

            if (!str_starts_with($response, '250')) {
                Log::error('Tor NEWNYM signal failed', ['response' => $response]);
                return false;
            }

            // Wait for new circuit to be established
            sleep(5);

            // Get the new exit node
            $exitNode = $this->getCurrentExitNode();
            
            // Store circuit info in database
            $this->storeCircuit($exitNode);

            Log::info('Tor circuit renewed', ['exit_node' => $exitNode]);
            
            return true;
        } catch (\Exception $e) {
            Log::error('Exception during Tor circuit renewal', ['exception' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Get the current Tor exit node IP.
     */
    public function getCurrentExitNode(): ?string
    {
        $cacheKey = 'tor_exit_node';
        
        return Cache::remember($cacheKey, 300, function () {
            try {
                $response = Http::withOptions([
                    'proxy' => 'socks5://127.0.0.1:9050',
                    'timeout' => 10,
                ])->get('https://check.torproject.org/api/ip');

                if ($response->successful()) {
                    return $response->json('IP');
                }
            } catch (\Exception $e) {
                Log::warning('Failed to get Tor exit node', ['exception' => $e->getMessage()]);
            }

            return null;
        });
    }

    /**
     * Get a unique fingerprint for the current Tor circuit.
     */
    public function getCircuitFingerprint(): string
    {
        $exitNode = $this->getCurrentExitNode() ?? 'unknown';
        $hour = now()->format('Y-m-d-H');
        
        return md5($exitNode . $hour);
    }

    /**
     * Check if the Tor circuit is healthy.
     */
    public function isCircuitHealthy(): bool
    {
        try {
            $response = Http::withOptions([
                'proxy' => 'socks5://127.0.0.1:9050',
                'timeout' => 15,
            ])->get('http://httpbin.org/ip');

            return $response->successful();
        } catch (\Exception $e) {
            Log::warning('Tor circuit health check failed', ['exception' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Rotate the circuit if needed based on request count.
     */
    public function rotateIfNeeded(): bool
    {
        $circuit = $this->getCurrentCircuit();
        
        if ($circuit === null) {
            return $this->renewCircuit();
        }

        if ($circuit->hasExceededMaxRequests()) {
            Log::info('Tor circuit exceeded max requests, rotating', ['requests' => $circuit->requests_count]);
            return $this->renewCircuit();
        }

        // Random rotation every 10 requests (to avoid pattern detection)
        if ($circuit->requests_count % 10 === 0 && random_int(0, 9) === 0) {
            return $this->renewCircuit();
        }

        return true;
    }

    /**
     * Get the current active circuit from database.
     */
    public function getCurrentCircuit(): ?TorCircuit
    {
        if ($this->currentCircuit !== null) {
            return $this->currentCircuit;
        }

        return TorCircuit::active()
            ->orderBy('created_at', 'desc')
            ->first();
    }

    /**
     * Store circuit information in database.
     */
    protected function storeCircuit(?string $exitNode): TorCircuit
    {
        // Mark previous circuits as inactive
        TorCircuit::where('is_active', true)->update([
            'is_active' => false,
            'expires_at' => now(),
        ]);

        // Create new circuit record
        $circuit = TorCircuit::create([
            'circuit_id' => Str::random(16),
            'exit_node_ip' => $exitNode,
            'exit_node_country' => $this->getCountryForIp($exitNode),
            'exit_node_fingerprint' => $this->getCircuitFingerprint(),
            'requests_count' => 0,
            'is_active' => true,
            'expires_at' => now()->addHours(1),
        ]);

        $this->currentCircuit = $circuit;
        
        return $circuit;
    }

    /**
     * Get country code for an IP using IPAPI.
     */
    protected function getCountryForIp(?string $ip): ?string
    {
        if ($ip === null) {
            return null;
        }

        try {
            $response = Http::get("http://ip-api.com/json/{$ip}?fields=countryCode");
            if ($response->successful()) {
                return $response->json('countryCode');
            }
        } catch (\Exception $e) {
            // Ignore errors
        }

        return null;
    }

    /**
     * Increment request counter for current circuit.
     */
    public function incrementRequestCount(): void
    {
        $circuit = $this->getCurrentCircuit();
        
        if ($circuit) {
            $circuit->incrementRequests();
        }
    }
}
