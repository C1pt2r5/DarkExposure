<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Check Maintenance Mode Middleware
 * 
 * Enhanced maintenance mode with:
 * - Bypass token support
 * - IP whitelist
 * - Custom maintenance page
 * - API-specific response
 */
class CheckMaintenanceMode
{
    /**
     * Routes exempt from maintenance mode
     */
    protected array $except = [
        'health',
        'health/*',
        'api/health',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if in maintenance mode
        if (!$this->isInMaintenanceMode()) {
            return $next($request);
        }

        // Check exempt routes
        if ($this->shouldSkip($request)) {
            return $next($request);
        }

        // Check bypass token
        if ($this->hasValidBypassToken($request)) {
            return $next($request);
        }

        // Check IP whitelist
        if ($this->isIpWhitelisted($request)) {
            return $next($request);
        }

        // Check if user is admin
        if ($this->isAdmin($request)) {
            return $next($request);
        }

        return $this->maintenanceResponse($request);
    }

    /**
     * Check if application is in maintenance mode
     */
    protected function isInMaintenanceMode(): bool
    {
        return app()->isDownForMaintenance();
    }

    /**
     * Check if route should skip maintenance check
     */
    protected function shouldSkip(Request $request): bool
    {
        foreach ($this->except as $except) {
            if ($request->is($except)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check for valid bypass token
     */
    protected function hasValidBypassToken(Request $request): bool
    {
        $token = $request->query('bypass_token') ?? $request->header('X-Maintenance-Bypass');
        
        if (!$token) {
            return false;
        }

        // Get valid bypass tokens from config or cache
        $validTokens = config('maintenance.bypass_tokens', []);
        $cachedTokens = cache()->get('maintenance:bypass_tokens', []);

        $allTokens = array_merge($validTokens, $cachedTokens);

        return in_array($token, $allTokens, true);
    }

    /**
     * Check if IP is whitelisted
     */
    protected function isIpWhitelisted(Request $request): bool
    {
        $whitelist = config('maintenance.ip_whitelist', []);
        $ip = $request->ip();

        return in_array($ip, $whitelist, true);
    }

    /**
     * Check if user is admin
     */
    protected function isAdmin(Request $request): bool
    {
        $user = $request->user();

        if (!$user) {
            return false;
        }

        // Check user role
        $adminRoles = ['owner', 'admin'];
        $userRole = $user->role ?? $user->currentTeam?->user_role ?? null;

        return in_array($userRole, $adminRoles, true);
    }

    /**
     * Return maintenance response
     */
    protected function maintenanceResponse(Request $request): Response
    {
        $retryAfter = config('maintenance.retry_after', 300);
        $message = config('maintenance.message', 'System is currently under maintenance. Please try again later.');
        $estimatedTime = config('maintenance.estimated_completion');

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Service Unavailable',
                'message' => $message,
                'retry_after' => $retryAfter,
                'estimated_completion' => $estimatedTime,
            ], 503)->withHeaders([
                'Retry-After' => $retryAfter,
            ]);
        }

        return response()->view('errors.503', [
            'message' => $message,
            'retry_after' => $retryAfter,
            'estimated_completion' => $estimatedTime,
        ], 503)->withHeaders([
            'Retry-After' => $retryAfter,
        ]);
    }

    /**
     * Generate a new bypass token
     */
    public static function generateBypassToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Add bypass token to cache
     */
    public static function addBypassToken(string $token, int $ttl = 3600): void
    {
        $tokens = cache()->get('maintenance:bypass_tokens', []);
        $tokens[] = $token;
        cache()->put('maintenance:bypass_tokens', $tokens, $ttl);
    }

    /**
     * Revoke bypass token
     */
    public static function revokeBypassToken(string $token): void
    {
        $tokens = cache()->get('maintenance:bypass_tokens', []);
        $tokens = array_filter($tokens, fn($t) => $t !== $token);
        cache()->put('maintenance:bypass_tokens', $tokens);
    }
}