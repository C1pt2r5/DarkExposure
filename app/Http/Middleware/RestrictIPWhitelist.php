<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restrict IP Whitelist Middleware
 * 
 * Restricts access to admin/sensitive areas based on IP whitelist
 * Supports CIDR notation, IPv4, IPv6, and dynamic whitelists
 */
class RestrictIPWhitelist
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $whitelistType = 'admin_panel'): Response
    {
        $clientIp = $this->getClientIp($request);

        // Get whitelist for the specified type
        $whitelist = $this->getWhitelist($whitelistType);

        // If whitelist is empty, allow all access (or deny all based on config)
        if (empty($whitelist)) {
            $denyByDefault = config("security.ip_whitelist.deny_by_default.{$whitelistType}", false);
            
            if ($denyByDefault) {
                return $this->forbiddenResponse($request, 'Access denied by default policy');
            }
            
            return $next($request);
        }

        // Check if IP is in whitelist
        if ($this->isIpWhitelisted($clientIp, $whitelist)) {
            return $next($request);
        }

        // Check blocked countries/ASNs
        if ($this->isBlockedByGeoIp($clientIp)) {
            return $this->forbiddenResponse($request, 'Access denied from your location');
        }

        // Log unauthorized access attempt
        $this->logUnauthorizedAccess($request, $clientIp, $whitelistType);

        return $this->forbiddenResponse($request, 'Access denied');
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
     * Get whitelist for specified type
     */
    protected function getWhitelist(string $type): array
    {
        // Get from config
        $whitelist = config("security.ip_whitelist.{$type}", []);

        // Also check cache for dynamic whitelist updates
        $cacheKey = "ip_whitelist:{$type}";
        $cachedWhitelist = Cache::get($cacheKey);

        if ($cachedWhitelist !== null) {
            return array_merge($whitelist, $cachedWhitelist);
        }

        return $whitelist;
    }

    /**
     * Check if IP is in whitelist
     */
    protected function isIpWhitelisted(string $ip, array $whitelist): bool
    {
        foreach ($whitelist as $allowed) {
            if ($this->ipMatches($ip, $allowed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if IP matches a whitelist entry (supports CIDR)
     */
    protected function ipMatches(string $ip, string $allowed): bool
    {
        // Direct IP match
        if ($ip === $allowed) {
            return true;
        }

        // CIDR notation (e.g., 192.168.1.0/24)
        if (str_contains($allowed, '/')) {
            return $this->ipInCidr($ip, $allowed);
        }

        // Wildcard notation (e.g., 192.168.1.*)
        if (str_contains($allowed, '*')) {
            $pattern = str_replace(['*', '.'], ['.*', '\.'], $allowed);
            return (bool)preg_match("/^{$pattern}$/", $ip);
        }

        // Range notation (e.g., 192.168.1.1-192.168.1.100)
        if (str_contains($allowed, '-')) {
            return $this->ipInRange($ip, $allowed);
        }

        return false;
    }

    /**
     * Check if IP is within CIDR range
     */
    protected function ipInCidr(string $ip, string $cidr): bool
    {
        [$subnet, $mask] = explode('/', $cidr);

        // Handle IPv6
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $ipLong = inet_pton($ip);
            $subnetLong = inet_pton($subnet);
            
            if ($ipLong === false || $subnetLong === false) {
                return false;
            }

            $maskBytes = (int)$mask / 8;
            $maskBits = (int)$mask % 8;

            for ($i = 0; $i < 16; $i++) {
                if ($i < $maskBytes) {
                    if ($ipLong[$i] !== $subnetLong[$i]) {
                        return false;
                    }
                } elseif ($i === $maskBytes && $maskBits > 0) {
                    $byteMask = (0xFF << (8 - $maskBits)) & 0xFF;
                    if ((ord($ipLong[$i]) & $byteMask) !== (ord($subnetLong[$i]) & $byteMask)) {
                        return false;
                    }
                }
            }

            return true;
        }

        // Handle IPv4
        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);
        $maskLong = -1 << (32 - (int)$mask);

        return ($ipLong & $maskLong) === ($subnetLong & $maskLong);
    }

    /**
     * Check if IP is within a range
     */
    protected function ipInRange(string $ip, string $range): bool
    {
        [$start, $end] = explode('-', $range);

        $ipLong = ip2long($ip);
        $startLong = ip2long(trim($start));
        $endLong = ip2long(trim($end));

        if ($ipLong === false || $startLong === false || $endLong === false) {
            return false;
        }

        return $ipLong >= $startLong && $ipLong <= $endLong;
    }

    /**
     * Check if IP is blocked by geo-location
     */
    protected function isBlockedByGeoIp(string $ip): bool
    {
        $blockedCountries = config('security.ip_whitelist.blocked_countries', []);
        $blockedAsns = config('security.ip_whitelist.blocked_asns', []);

        if (empty($blockedCountries) && empty($blockedAsns)) {
            return false;
        }

        // Get GeoIP data (cached)
        $geoData = $this->getGeoIpData($ip);

        if (!$geoData) {
            return false;
        }

        // Check blocked countries
        if (!empty($blockedCountries) && isset($geoData['country'])) {
            if (in_array($geoData['country'], $blockedCountries, true)) {
                return true;
            }
        }

        // Check blocked ASNs
        if (!empty($blockedAsns) && isset($geoData['asn'])) {
            if (in_array($geoData['asn'], $blockedAsns, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get GeoIP data for an IP address
     */
    protected function getGeoIpData(string $ip): ?array
    {
        $cacheKey = "geoip:{$ip}";

        return Cache::remember($cacheKey, 86400, function () use ($ip) {
            // Use MaxMind GeoIP2 or similar service
            // This is a placeholder - implement with actual GeoIP library
            try {
                // Example with GeoIP2
                // $reader = new \GeoIp2\Database\Reader(storage_path('app/geoip/GeoLite2-City.mmdb'));
                // $record = $reader->city($ip);
                // return [
                //     'country' => $record->country->isoCode,
                //     'city' => $record->city->name,
                //     'asn' => $record->traits->autonomousSystemNumber,
                // ];
                
                return null;
            } catch (\Exception $e) {
                return null;
            }
        });
    }

    /**
     * Log unauthorized access attempt
     */
    protected function logUnauthorizedAccess(Request $request, string $ip, string $whitelistType): void
    {
        \Illuminate\Support\Facades\Log::channel('security')->warning('Unauthorized IP access attempt', [
            'ip' => $ip,
            'whitelist_type' => $whitelistType,
            'path' => $request->path(),
            'method' => $request->method(),
            'user_agent' => $request->userAgent(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Return forbidden response
     */
    protected function forbiddenResponse(Request $request, string $message): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => $message,
            ], 403);
        }

        return response()->view('errors.403', [
            'message' => $message,
        ], 403);
    }

    /**
     * Add IP to whitelist dynamically
     */
    public static function addToWhitelist(string $ip, string $type = 'admin_panel', int $ttl = 3600): void
    {
        $cacheKey = "ip_whitelist:{$type}";
        $whitelist = Cache::get($cacheKey, []);
        $whitelist[] = $ip;
        Cache::put($cacheKey, array_unique($whitelist), $ttl);
    }

    /**
     * Remove IP from whitelist
     */
    public static function removeFromWhitelist(string $ip, string $type = 'admin_panel'): void
    {
        $cacheKey = "ip_whitelist:{$type}";
        $whitelist = Cache::get($cacheKey, []);
        $whitelist = array_filter($whitelist, fn($item) => $item !== $ip);
        Cache::put($cacheKey, $whitelist);
    }
}