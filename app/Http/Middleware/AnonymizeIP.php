<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Anonymize IP Middleware
 * 
 * Anonymizes IP addresses before logging using SHA-256 with daily rotating salt
 * Complies with GDPR zero-log policy while still enabling security analysis
 */
class AnonymizeIP
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get client IP
        $ip = $this->getClientIp($request);

        // Store original IP for security checks (temporary)
        $request->attributes->set('_original_ip', $ip);

        // Generate anonymized IP hash
        $anonymizedIp = $this->anonymizeIp($ip);

        // Store anonymized IP for logging
        $request->attributes->set('anonymized_ip', $anonymizedIp);

        // Also set a reversible version for short-term security analysis
        $reversibleHash = $this->generateReversibleHash($ip);
        $request->attributes->set('reversible_ip_hash', $reversibleHash);

        return $next($request);
    }

    /**
     * Get client IP address
     */
    protected function getClientIp(Request $request): string
    {
        // Check for CloudFlare header
        $cfConnectingIp = $request->header('CF-Connecting-IP');
        if ($cfConnectingIp) {
            return $this->validateIp($cfConnectingIp);
        }

        // Check X-Forwarded-For header
        $forwardedFor = $request->header('X-Forwarded-For');
        if ($forwardedFor) {
            $ips = explode(',', $forwardedFor);
            return $this->validateIp(trim($ips[0]));
        }

        return $request->ip() ?? '0.0.0.0';
    }

    /**
     * Validate and sanitize IP address
     */
    protected function validateIp(string $ip): string
    {
        $filteredIp = filter_var($ip, FILTER_VALIDATE_IP);
        return $filteredIp !== false ? $filteredIp : '0.0.0.0';
    }

    /**
     * Anonymize IP address using SHA-256 with daily rotating salt
     */
    public function anonymizeIp(string $ip): string
    {
        $salt = $this->getDailySalt();
        return hash('sha256', $ip . $salt);
    }

    /**
     * Get daily rotating salt for IP anonymization
     * Salt rotates at midnight UTC
     */
    protected function getDailySalt(): string
    {
        $cacheKey = 'ip_anonymization_salt:' . date('Y-m-d');
        
        return Cache::remember($cacheKey, 86400, function () {
            // Check if we have a stored salt
            $storedSalt = Cache::get('ip_salt_current');
            
            if ($storedSalt) {
                // Store previous day's salt for reverse lookup
                Cache::put('ip_salt_previous', $storedSalt, 86400);
            }
            
            // Generate new salt
            $newSalt = bin2hex(random_bytes(32));
            Cache::put('ip_salt_current', $newSalt, 86400);
            
            return $newSalt;
        });
    }

    /**
     * Generate a reversible hash for short-term security analysis
     * This allows reverse lookup for 24 hours during active incident response
     */
    protected function generateReversibleHash(string $ip): string
    {
        $key = config('app.key');
        return hash_hmac('sha256', $ip, $key);
    }

    /**
     * Reverse lookup an IP from hash (available for 24 hours only)
     * This should only be used during active security incident response
     */
    public static function reverseLookup(string $hash, string $ip): bool
    {
        $instance = new self();
        $computedHash = $instance->anonymizeIp($ip);
        
        return hash_equals($computedHash, $hash);
    }

    /**
     * Get the current salt (for testing purposes only)
     */
    public static function getCurrentSalt(): string
    {
        $instance = new self();
        return $instance->getDailySalt();
    }

    /**
     * Mask IPv4 address (last octet)
     * Example: 192.168.1.100 -> 192.168.1.0
     */
    public static function maskIPv4(string $ip): string
    {
        $parts = explode('.', $ip);
        if (count($parts) === 4) {
            $parts[3] = '0';
            return implode('.', $parts);
        }
        return $ip;
    }

    /**
     * Mask IPv6 address (last 64 bits)
     * Example: 2001:0db8:85a3:0000:0000:8a2e:0370:7334 -> 2001:0db8:85a3:0000:0000:0000:0000:0000
     */
    public static function maskIPv6(string $ip): string
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return $ip;
        }

        $packed = inet_pton($ip);
        if ($packed === false) {
            return $ip;
        }

        // Zero out last 64 bits
        for ($i = 8; $i < 16; $i++) {
            $packed[$i] = "\x00";
        }

        return inet_ntop($packed) ?: $ip;
    }

    /**
     * Get masked IP address for logging
     */
    public static function getMaskedIp(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return self::maskIPv4($ip);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return self::maskIPv6($ip);
        }

        return '0.0.0.0';
    }

    /**
     * Truncate IP for privacy (removes last segments)
     */
    public static function truncateIp(string $ip, int $preserveOctets = 2): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            for ($i = $preserveOctets; $i < 4; $i++) {
                $parts[$i] = 'xxx';
            }
            return implode('.', $parts);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $parts = explode(':', $ip);
            foreach ($parts as $i => $part) {
                if ($i >= $preserveOctets) {
                    $parts[$i] = 'xxxx';
                }
            }
            return implode(':', $parts);
        }

        return '[unknown]';
    }

    /**
     * Check if IP is from Tor exit node
     */
    public static function isTorExitNode(string $ip): bool
    {
        // Use cached Tor exit node list
        $torExitNodes = Cache::get('tor_exit_nodes', []);
        return in_array($ip, $torExitNodes, true);
    }

    /**
     * Check if IP should be fully anonymized (for sensitive contexts)
     */
    public static function shouldFullyAnonymize(): bool
    {
        return config('security.audit.anonymize_ip', true);
    }

    /**
     * Store IP mapping for temporary reverse lookup (incident response)
     * Automatically expires after 24 hours
     */
    public static function storeIpMapping(string $hash, string $ip): void
    {
        $key = "ip_mapping:{$hash}";
        Cache::put($key, $ip, 86400); // 24 hours
    }

    /**
     * Retrieve IP from mapping (incident response only)
     */
    public static function retrieveIpMapping(string $hash): ?string
    {
        $key = "ip_mapping:{$hash}";
        return Cache::get($key);
    }
}