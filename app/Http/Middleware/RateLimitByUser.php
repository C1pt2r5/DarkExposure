<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rate Limit By User Middleware
 * 
 * Per-user rate limiting for authenticated requests
 * Integrates with team tier configuration for differentiated limits
 */
class RateLimitByUser
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ?string $limitType = 'api'): Response
    {
        $user = Auth::user();

        if (!$user) {
            return $next($request);
        }

        $team = $user->currentTeam;
        $tier = $team?->tier ?? 'free';

        // Get tier-specific limits
        $limits = $this->getLimitsForTier($tier, $limitType);

        if ($limits['limit'] === -1) {
            // Unlimited for this tier
            return $next($request);
        }

        $key = $this->getRateLimitKey($user->id, $limitType);

        // Sliding window algorithm using Redis ZSET
        $now = microtime(true);
        $windowStart = $now - $limits['window'];

        // Remove expired entries
        Redis::zremrangebyscore($key, '-inf', (string)$windowStart);

        // Count current attempts
        $currentAttempts = Redis::zcard($key);

        if ($currentAttempts >= $limits['limit']) {
            return $this->tooManyAttemptsResponse($request, $limits, $key);
        }

        // Add current request
        Redis::zadd($key, $now, uniqid((string)$user->id, true));
        Redis::expire($key, $limits['window']);

        $response = $next($request);

        // Add rate limit headers
        $remaining = max(0, $limits['limit'] - $currentAttempts - 1);

        return $response->withHeaders([
            'X-RateLimit-Limit' => $limits['limit'],
            'X-RateLimit-Remaining' => $remaining,
            'X-RateLimit-Reset' => now()->addSeconds($limits['window'])->timestamp,
            'X-RateLimit-Tier' => $tier,
        ]);
    }

    /**
     * Get rate limits for a specific tier
     */
    protected function getLimitsForTier(string $tier, string $type): array
    {
        $configKey = "security.rate_limiting.{$type}.{$tier}";
        $limits = config($configKey);

        if ($limits) {
            return [
                'limit' => $limits['limit'] ?? 60,
                'window' => $limits['window'] ?? 60,
            ];
        }

        // Fallback to tier defaults
        return match ($tier) {
            'free' => [
                'limit' => 10,
                'window' => 60,
            ],
            'basic' => [
                'limit' => 60,
                'window' => 60,
            ],
            'pro' => [
                'limit' => 300,
                'window' => 60,
            ],
            'enterprise' => [
                'limit' => -1, // Unlimited
                'window' => 60,
            ],
            default => [
                'limit' => 10,
                'window' => 60,
            ],
        };
    }

    /**
     * Generate rate limit key for Redis
     */
    protected function getRateLimitKey(int $userId, string $type): string
    {
        return "rate_limit:user:{$type}:{$userId}";
    }

    /**
     * Build too many attempts response
     */
    protected function tooManyAttemptsResponse(Request $request, array $limits, string $key): Response
    {
        // Get retry-after time
        $oldestEntry = Redis::zrange($key, 0, 0, ['WITHSCORES' => true]);
        $retryAfter = $limits['window'];

        if (!empty($oldestEntry)) {
            $oldestTime = (float)array_values($oldestEntry)[0];
            $retryAfter = (int)ceil($oldestTime + $limits['window'] - microtime(true));
            $retryAfter = max(1, $retryAfter);
        }

        // Log for security monitoring
        \Illuminate\Support\Facades\Log::channel('security')->warning('User rate limit exceeded', [
            'user_id' => Auth::id(),
            'route' => $request->path(),
            'limit' => $limits['limit'],
            'window' => $limits['window'],
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Too Many Requests',
                'message' => 'You have exceeded the rate limit for your current plan.',
                'retry_after' => $retryAfter,
                'upgrade_url' => route('pricing'),
            ], 429)->withHeaders([
                'Retry-After' => $retryAfter,
                'X-RateLimit-Limit' => $limits['limit'],
                'X-RateLimit-Remaining' => 0,
                'X-RateLimit-Reset' => now()->addSeconds($retryAfter)->timestamp,
            ]);
        }

        return response()->view('errors.429', [
            'retryAfter' => $retryAfter,
            'message' => 'You have exceeded the rate limit for your current plan.',
        ], 429)->withHeaders([
            'Retry-After' => $retryAfter,
        ]);
    }

    /**
     * Get remaining attempts for a user
     */
    public static function getRemainingAttempts(int $userId, string $type = 'api'): int
    {
        $user = Auth::user();
        $tier = $user?->currentTeam?->tier ?? 'free';
        
        $instance = new self();
        $limits = $instance->getLimitsForTier($tier, $type);

        if ($limits['limit'] === -1) {
            return PHP_INT_MAX; // Unlimited
        }

        $key = "rate_limit:user:{$type}:{$userId}";
        $windowStart = microtime(true) - $limits['window'];
        
        Redis::zremrangebyscore($key, '-inf', (string)$windowStart);
        
        return max(0, $limits['limit'] - Redis::zcard($key));
    }

    /**
     * Reset rate limit for a user
     */
    public static function resetForUser(int $userId, string $type = 'api'): void
    {
        Redis::del("rate_limit:user:{$type}:{$userId}");
    }
}