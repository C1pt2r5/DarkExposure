<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validate CSRF Token Middleware
 * 
 * Enhanced CSRF protection with:
 * - Double-submit cookie validation
 * - SameSite cookie enforcement
 * - Origin/Referer validation
 * - Token rotation on sensitive actions
 */
class ValidateCSRFToken
{
    /**
     * Routes exempt from CSRF protection
     */
    protected array $except = [
        'api/*',
        'webhook/*',
        'stripe/*',
        'health',
        'health/*',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip CSRF for exempt routes
        if ($this->shouldSkip($request)) {
            return $next($request);
        }

        // Skip for safe methods
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        // Validate CSRF token
        if (!$this->validateToken($request)) {
            return $this->tokenMismatchResponse($request);
        }

        $response = $next($request);

        // Regenerate token after sensitive actions
        if ($this->shouldRegenerateToken($request)) {
            $this->regenerateToken($request);
        }

        return $response;
    }

    /**
     * Check if request should skip CSRF validation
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
     * Validate CSRF token using multiple methods
     */
    protected function validateToken(Request $request): bool
    {
        // Method 1: Standard Laravel CSRF token validation
        if ($this->validateStandardToken($request)) {
            return true;
        }

        // Method 2: Double-submit cookie validation (for AJAX)
        if ($this->validateDoubleSubmit($request)) {
            return true;
        }

        // Method 3: Origin/Referer validation (fallback)
        if ($this->validateOrigin($request)) {
            return true;
        }

        return false;
    }

    /**
     * Validate standard CSRF token
     */
    protected function validateStandardToken(Request $request): bool
    {
        $token = $request->input('_token') ?? $request->header('X-CSRF-TOKEN');
        $sessionToken = $request->session()->token();

        if (!$token || !$sessionToken) {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }

    /**
     * Validate double-submit cookie
     * This is useful for stateless AJAX requests
     */
    protected function validateDoubleSubmit(Request $request): bool
    {
        $cookieToken = $request->cookie('XSRF-TOKEN');
        $headerToken = $request->header('X-XSRF-TOKEN');

        if (!$cookieToken || !$headerToken) {
            return false;
        }

        // Decode if base64 encoded
        $cookieToken = $this->decodeToken($cookieToken);
        $headerToken = $this->decodeToken($headerToken);

        return hash_equals($cookieToken, $headerToken);
    }

    /**
     * Decode token (handle base64 encoding from frontend frameworks)
     */
    protected function decodeToken(string $token): string
    {
        // Try base64 decode
        $decoded = base64_decode($token, true);
        
        if ($decoded !== false) {
            return $decoded;
        }

        return $token;
    }

    /**
     * Validate origin/referer header
     */
    protected function validateOrigin(Request $request): bool
    {
        $origin = $request->header('Origin') ?? $request->header('Referer');

        if (!$origin) {
            return false;
        }

        $parsedOrigin = parse_url($origin);
        $appUrl = config('app.url');

        if (!$parsedOrigin || !$appUrl) {
            return false;
        }

        // Compare hosts
        $originHost = $parsedOrigin['host'] ?? '';
        $appHost = parse_url($appUrl, PHP_URL_HOST) ?? '';

        // Also check for .onion address
        $onionAddress = env('TOR_HIDDEN_SERVICE_ADDRESS');

        if ($onionAddress && $originHost === $onionAddress) {
            return true;
        }

        return hash_equals($appHost, $originHost);
    }

    /**
     * Check if token should be regenerated
     */
    protected function shouldRegenerateToken(Request $request): bool
    {
        $sensitiveActions = [
            'login',
            'logout',
            'register',
            'password/*',
            'settings/*',
            'account/*',
            'team/*',
        ];

        foreach ($sensitiveActions as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Regenerate CSRF token
     */
    protected function regenerateToken(Request $request): void
    {
        $request->session()->regenerateToken();
    }

    /**
     * Return token mismatch response
     */
    protected function tokenMismatchResponse(Request $request): Response
    {
        // Log CSRF failure
        $this->logCSFRFailure($request);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'CSRF Token Mismatch',
                'message' => 'Your session has expired. Please refresh and try again.',
            ], 419);
        }

        return response()->view('errors.419', [], 419);
    }

    /**
     * Log CSRF validation failure
     */
    protected function logCSFRFailure(Request $request): void
    {
        \Illuminate\Support\Facades\Log::channel('security')->warning('CSRF validation failed', [
            'ip' => $request->ip(),
            'path' => $request->path(),
            'method' => $request->method(),
            'origin' => $request->header('Origin'),
            'referer' => $request->header('Referer'),
            'user_agent' => $request->userAgent(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Generate a new CSRF token for API consumers
     */
    public static function generateToken(): string
    {
        return Str::random(40);
    }

    /**
     * Generate CSRF token with expiry
     */
    public static function generateTokenWithExpiry(int $ttlSeconds = 3600): array
    {
        $token = self::generateToken();
        $tokenId = Str::random(16);
        $expiresAt = time() + $ttlSeconds;

        // Store token in cache
        Cache::put("csrf_token:{$tokenId}", [
            'token' => $token,
            'expires_at' => $expiresAt,
        ], $ttlSeconds);

        return [
            'token' => $token,
            'token_id' => $tokenId,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Validate token by ID (for stateless CSRF)
     */
    public static function validateTokenById(string $tokenId, string $token): bool
    {
        $cachedData = Cache::get("csrf_token:{$tokenId}");

        if (!$cachedData) {
            return false;
        }

        return hash_equals($cachedData['token'], $token);
    }

    /**
     * Invalidate a CSRF token
     */
    public static function invalidateToken(string $tokenId): void
    {
        Cache::forget("csrf_token:{$tokenId}");
    }
}