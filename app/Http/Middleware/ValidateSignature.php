<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validate Signature Middleware
 * 
 * Validates webhook signatures using HMAC-SHA256
 * Implements constant-time comparison to prevent timing attacks
 * Prevents replay attacks using timestamp and nonce validation
 */
class ValidateSignature
{
    /**
     * Allowed timestamp tolerance in seconds (5 minutes)
     */
    protected int $timestampTolerance = 300;

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ?string $secretKey = null): Response
    {
        $signature = $request->header('X-Signature');
        $timestamp = $request->header('X-Signature-Timestamp');
        $nonce = $request->header('X-Signature-Nonce');

        // Check required headers
        if (!$signature || !$timestamp || !$nonce) {
            return $this->unauthorizedResponse('Missing signature headers');
        }

        // Validate timestamp (prevent replay attacks)
        if (!$this->isValidTimestamp($timestamp)) {
            return $this->unauthorizedResponse('Invalid or expired timestamp');
        }

        // Check nonce hasn't been used (prevent replay attacks)
        if ($this->isNonceUsed($nonce)) {
            return $this->unauthorizedResponse('Nonce already used');
        }

        // Get the secret key for signature verification
        $secret = $this->getSecretKey($request, $secretKey);

        if (!$secret) {
            return $this->unauthorizedResponse('Invalid secret key configuration');
        }

        // Build the payload to verify
        $payload = $this->buildPayload($request, $timestamp, $nonce);

        // Compute expected signature
        $expectedSignature = hash_hmac('sha256', $payload, $secret);

        // Constant-time comparison to prevent timing attacks
        if (!hash_equals($expectedSignature, $signature)) {
            $this->logFailedAttempt($request, 'Invalid signature');
            return $this->unauthorizedResponse('Invalid signature');
        }

        // Mark nonce as used
        $this->markNonceAsUsed($nonce);

        return $next($request);
    }

    /**
     * Validate timestamp is within tolerance
     */
    protected function isValidTimestamp(string $timestamp): bool
    {
        $timestampInt = (int)$timestamp;
        $currentTime = time();

        // Check if timestamp is too old or in the future
        return abs($currentTime - $timestampInt) <= $this->timestampTolerance;
    }

    /**
     * Check if nonce has already been used
     */
    protected function isNonceUsed(string $nonce): bool
    {
        $key = "webhook:nonce:{$nonce}";
        return Cache::has($key);
    }

    /**
     * Mark nonce as used to prevent replay attacks
     */
    protected function markNonceAsUsed(string $nonce): void
    {
        $key = "webhook:nonce:{$nonce}";
        // Store for slightly longer than timestamp tolerance
        Cache::put($key, true, $this->timestampTolerance + 60);
    }

    /**
     * Get the secret key for signature verification
     */
    protected function getSecretKey(Request $request, ?string $secretKey): ?string
    {
        // If a specific key name is provided, get it from config
        if ($secretKey) {
            return config("webhook.secrets.{$secretKey}");
        }

        // Try to detect webhook source from headers
        $source = $request->header('X-Webhook-Source');
        
        if ($source) {
            return config("webhook.secrets.{$source}");
        }

        // Fall back to default webhook secret
        return config('webhook.secret') ?? env('WEBHOOK_SECRET');
    }

    /**
     * Build the payload string for signature verification
     */
    protected function buildPayload(Request $request, string $timestamp, string $nonce): string
    {
        // Build payload from timestamp, nonce, method, path, and body
        $method = $request->method();
        $path = $request->path();
        $body = $request->getContent();

        return "{$timestamp}.{$nonce}.{$method}.{$path}.{$body}";
    }

    /**
     * Return unauthorized response
     */
    protected function unauthorizedResponse(string $message): Response
    {
        return response()->json([
            'error' => 'Unauthorized',
            'message' => $message,
        ], 401);
    }

    /**
     * Log failed signature verification attempt
     */
    protected function logFailedAttempt(Request $request, string $reason): void
    {
        \Illuminate\Support\Facades\Log::channel('security')->warning('Webhook signature verification failed', [
            'reason' => $reason,
            'ip' => $request->ip(),
            'path' => $request->path(),
            'headers' => [
                'signature' => substr($request->header('X-Signature') ?? '', 0, 16) . '...',
                'timestamp' => $request->header('X-Signature-Timestamp'),
                'nonce' => $request->header('X-Signature-Nonce'),
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Generate a signature for outgoing webhooks
     */
    public static function generateSignature(
        string $payload,
        string $secret,
        ?int $timestamp = null,
        ?string $nonce = null
    ): array {
        $timestamp = $timestamp ?? time();
        $nonce = $nonce ?? bin2hex(random_bytes(16));

        $stringToSign = "{$timestamp}.{$nonce}.{$payload}";
        $signature = hash_hmac('sha256', $stringToSign, $secret);

        return [
            'signature' => $signature,
            'timestamp' => $timestamp,
            'nonce' => $nonce,
        ];
    }

    /**
     * Generate headers for outgoing webhook requests
     */
    public static function generateHeaders(
        string $payload,
        string $secret,
        string $source = 'darkexposure'
    ): array {
        $signatureData = self::generateSignature($payload, $secret);

        return [
            'X-Signature' => $signatureData['signature'],
            'X-Signature-Timestamp' => (string)$signatureData['timestamp'],
            'X-Signature-Nonce' => $signatureData['nonce'],
            'X-Webhook-Source' => $source,
            'Content-Type' => 'application/json',
        ];
    }
}