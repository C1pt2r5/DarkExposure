<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rate Limit By IP Middleware
 * 
 * Implements Redis-based sliding window rate limiting algorithm
 * Per-IP throttling with configurable limits per route group
 * 
 * @see https://redis.io/commands/incr/#pattern-rate-limiter-2
 */
class RateLimitByIP
{
    /**
     * Route-specific rate limit configurations
     */
    protected array $routeLimits = [
        'login' => [
            'max_attempts' => 5,
            'window_seconds' => 900, // 15 minutes
        ],
        'password.reset' => [
            'max_attempts' => 3,
            'window_seconds' => 3600, // 1 hour
        ],
        'password.email' => [
            'max_attempts' => 3,
            'window_seconds' => 3600,
        ],
        'api' => [
            'max_attempts' => 300,
            'window_seconds' => 60,
        ],
        'search' => [
            'max_attempts' => 10,
            'window_seconds' => 60,
        ],
        'upload' => [
            'max_attempts' => 10,
            'window_seconds' => 3600,
        ],
        'webhook' => [
            'max_attempts' => 1000,
            'window_seconds' => 3600,
        ],
    ];

    /**
     * Default rate limit for unspecified routes
     */
    protected array $defaultLimit = [
        'max_attempts' => 60,
        'window_seconds' => 60,
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ?string $limitGroup = null): Response
    {
        $ip = $this->getClientIp($request);
        $route = $limitGroup ?? $this->detectRouteGroup($request);
        $config = $this->routeLimits[$route] ?? $this->defaultLimit;

        $key = $this->getRateLimitKey($ip, $route);
        $attemptKey = $this->getAttemptCountKey($ip, $route);

        // Sliding window algorithm using Redis ZSET
        $now = microtime(true);
        $windowStart = $now - $config['window_seconds'];

        // Remove expired entries from the sorted set
        Redis::zremrangebyscore($key, '-inf', (string)$windowStart);

        // Count current attempts within the window
        $currentAttempts = Redis::zcard($key);

        if ($currentAttempts >= $config['max_attempts']) {
            return $this->tooManyAttemptsResponse($request, $config, $key);
        }

        // Add current request to the sorted set
        $member = uniqid($ip, true);
        Redis::zadd($key, $now, $member);
        Redis::expire($key, $config['window_seconds']);

        // Increment attempt counter
        $totalAttempts = Redis::incr($attemptKey);
        Redis::expire($attemptKey, $config['window_seconds']);

        $response = $next($request);

        // Add rate limit headers
        $remaining = max(0, $config['max_attempts'] - $currentAttempts - 1);
        $resetTime = now()->addSeconds($config['window_seconds'])->timestamp;

        return $response->withHeaders([
            'X-RateLimit-Limit' => $config['max_attempts'],
            'X-RateLimit-Remaining' => $remaining,
            'X-RateLimit-Reset' => $resetTime,
            'X-RateLimit-Window' => $config['window_seconds'],
        ]);
    }

    /**
     * Detect route group based on request path
     */
    protected function detectRouteGroup(Request $request): string
    {
        $path = $request->path();

        if (str_contains($path, 'login') || str_contains($path, 'authenticate')) {
            return 'login';
        }

        if (str_contains($path, 'password/reset') || str_contains($path, 'password/email')) {
            return 'password.reset';
        }

        if (str_starts_with($path, 'api/')) {
            return 'api';
        }

        if (str_contains($path, 'search')) {
            return 'search';
        }

        if (str_contains($path, 'upload') || $request->hasFile('file')) {
            return 'upload';
        }

        if (str_contains($path, 'webhook')) {
            return 'webhook';
        }

        return 'default';
    }

    /**
     * Get client IP address, handling proxies
     */
    protected function getClientIp(Request $request): string
    {
        // Check for CloudFlare/AWS headers first
        $cfConnectingIp = $request->header('CF-Connecting-IP');
        if ($cfConnectingIp) {
            return $this->validateIp($cfConnectingIp);
        }

        // Check X-Forwarded-For header
        $forwardedFor = $request->header('X-Forwarded-For');
        if ($forwardedFor) {
            $ips = explode(',', $forwardedFor);
            $clientIp = trim($ips[0]);
            return $this->validateIp($clientIp);
        }

        // Fall back to direct IP
        return $request->ip() ?? '0.0.0.0';
    }

    /**
     * Validate and sanitize IP address
     */
    protected function validateIp(string $ip): string
    {
        // Filter valid IP addresses
        $filteredIp = filter_var($ip, FILTER_VALIDATE_IP);
        
        if ($filteredIp === false) {
            return '0.0.0.0';
        }

        return $filteredIp;
    }

    /**
     * Generate rate limit key for Redis
     */
    protected function getRateLimitKey(string $ip, string $route): string
    {
        // Hash IP for privacy in key names
        $ipHash = hash('sha256', $ip . config('app.key'));
        return "rate_limit:ip:{$route}:{$ipHash}";
    }

    /**
     * Generate attempt count key for Redis
     */
    protected function getAttemptCountKey(string $ip, string $route): string
    {
        $ipHash = hash('sha256', $ip . config('app.key'));
        return "rate_limit:attempts:{$route}:{$ipHash}";
    }

    /**
     * Build too many attempts response
     */
    protected function tooManyAttemptsResponse(Request $request, array $config, string $key): Response
    {
        // Get the oldest entry time to calculate retry-after
        $oldestEntry = Redis::zrange($key, 0, 0, ['WITHSCORES' => true]);
        $retryAfter = $config['window_seconds'];

        if (!empty($oldestEntry)) {
            $oldestTime = (float)array_values($oldestEntry)[0];
            $retryAfter = (int)ceil($oldestTime + $config['window_seconds'] - microtime(true));
            $retryAfter = max(1, $retryAfter);
        }

        // Log rate limit exceeded event
        $this->logRateLimitExceeded($request, $config);

        // Build response based on request type
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Too Many Requests',
                'message' => 'Rate limit exceeded. Please try again later.',
                'retry_after' => $retryAfter,
                'limit' => $config['max_attempts'],
                'window' => $config['window_seconds'],
            ], 429)->withHeaders([
                'Retry-After' => $retryAfter,
                'X-RateLimit-Limit' => $config['max_attempts'],
                'X-RateLimit-Remaining' => 0,
                'X-RateLimit-Reset' => now()->addSeconds($retryAfter)->timestamp,
            ]);
        }

        return response()->view('errors.429', [
            'retryAfter' => $retryAfter,
        ], 429)->withHeaders([
            'Retry-After' => $retryAfter,
            'X-RateLimit-Limit' => $config['max_attempts'],
            'X-RateLimit-Remaining' => 0,
            'X-RateLimit-Reset' => now()->addSeconds($retryAfter)->timestamp,
        ]);
    }

    /**
     * Log rate limit exceeded event for security monitoring
     */
    protected function logRateLimitExceeded(Request $request, array $config): void
    {
        \Log::channel('security')->warning('Rate limit exceeded', [
            'ip' => $this->getClientIp($request),
            'route' => $request->path(),
            'method' => $request->method(),
            'user_agent' => $request->userAgent(),
            'limit' => $config['max_attempts'],
            'window' => $config['window_seconds'],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Check if an IP is currently rate limited
     */
    public static function isRateLimited(string $ip, string $route = 'default'): bool
    {
        $key = "rate_limit:ip:{$route}:" . hash('sha256', $ip . config('app.key'));
        $windowStart = microtime(true) - 3600; // Check up to 1 hour
        
        Redis::zremrangebyscore($key, '-inf', (string)$windowStart);
        
        return Redis::zcard($key) > 0;
    }

    /**
     * Clear rate limit for an IP
     */
    public static function clearRateLimit(string $ip, string $route = 'default'): void
    {
        $key = "rate_limit:ip:{$route}:" . hash('sha256', $ip . config('app.key'));
        $attemptKey = "rate_limit:attempts:{$route}:" . hash('sha256', $ip . config('app.key'));
        
        Redis::del($key);
        Redis::del($attemptKey);
    }

    /**
     * Get remaining attempts for an IP
     */
    public static function getRemainingAttempts(string $ip, string $route = 'default', int $maxAttempts = 60): int
    {
        $key = "rate_limit:ip:{$route}:" . hash('sha256', $ip . config('app.key'));
        
        return max(0, $maxAttempts - Redis::zcard($key));
    }
}