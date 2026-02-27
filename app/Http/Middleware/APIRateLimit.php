<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * APIRateLimit - Rate limiting based on team tier
 */
class APIRateLimit
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        
        if (!$user) {
            return $next($request);
        }

        $team = $user->currentTeam;
        
        if (!$team) {
            return $next($request);
        }

        // Get rate limit based on tier
        $tier = $team->tier ?? 'free';
        $limit = config("darkexposure.rate_limits.{$tier}", 10);
        
        // Check rate limit using Laravel's built-in rate limiting
        $key = "api:{$team->id}:{$request->ip()}";
        
        $maxAttempts = $limit;
        $decaySeconds = 60; // per minute

        if ($this->hasTooManyAttempts($key, $maxAttempts)) {
            $retryAfter = $this->availableAt($key);
            
            return response()->json([
                'error' => 'Rate limit exceeded',
                'limit' => $maxAttempts,
                'retry_after' => $retryAfter,
            ], 429);
        }

        $this->incrementAttempts($key);

        $response = $next($request);

        // Add rate limit headers
        $remaining = $maxAttempts - $this->attempts($key);
        
        return $response->withHeaders([
            'X-RateLimit-Limit' => $maxAttempts,
            'X-RateLimit-Remaining' => max(0, $remaining),
            'X-RateLimit-Reset' => now()->addSeconds($decaySeconds)->timestamp,
        ]);
    }

    /**
     * Get the number of attempts for a key.
     */
    protected function attempts(string $key): int
    {
        return (int) cache()->get("rate_limit:{$key}:attempts", 0);
    }

    /**
     * Increment the attempts for a key.
     */
    protected function incrementAttempts(string $key): void
    {
        $key = "rate_limit:{$key}:attempts";
        cache()->put($key, $this->attempts($key) + 1, 60);
    }

    /**
     * Check if the key has too many attempts.
     */
    protected function hasTooManyAttempts(string $key, int $maxAttempts): bool
    {
        return $this->attempts($key) >= $maxAttempts;
    }

    /**
     * Get the time when the key will be available again.
     */
    protected function availableAt(string $key): int
    {
        return now()->addSeconds(60)->timestamp;
    }
}
