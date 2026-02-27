<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Models\User;
use App\Models\MagicLink;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Magic Link Service
 * 
 * Provides passwordless authentication via magic links
 * Links are single-use and time-limited
 */
class MagicLinkService
{
    protected EncryptionService $encryption;

    public function __construct(EncryptionService $encryption)
    {
        $this->encryption = $encryption;
    }

    /**
     * Generate a magic link for authentication
     */
    public function generate(string $email, ?string $redirectUrl = null): array
    {
        // Generate secure token
        $token = Str::random(64);
        $tokenHash = hash('sha256', $token);
        
        // Store token with metadata
        $linkData = [
            'email' => $email,
            'token_hash' => $tokenHash,
            'redirect_url' => $redirectUrl,
            'created_at' => now()->toIso8601String(),
            'expires_at' => now()->addMinutes(15)->toIso8601String(),
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ];
        
        Cache::put("magic_link:{$tokenHash}", $linkData, now()->addMinutes(15));
        
        // Generate signed URL
        $url = URL::temporarySignedRoute(
            'auth.magic.verify',
            now()->addMinutes(15),
            ['token' => $token]
        );
        
        Log::channel('security')->info('Magic link generated', [
            'email' => $email,
            'ip' => request()->ip(),
        ]);
        
        return [
            'token' => $token,
            'url' => $url,
            'expires_in' => 900, // 15 minutes in seconds
        ];
    }

    /**
     * Verify a magic link token
     */
    public function verify(string $token, string $email): ?User
    {
        $tokenHash = hash('sha256', $token);
        
        // Get stored link data
        $linkData = Cache::get("magic_link:{$tokenHash}");
        
        if (!$linkData) {
            Log::channel('security')->warning('Invalid magic link used', [
                'email' => $email,
                'token_hash' => substr($tokenHash, 0, 16),
            ]);
            return null;
        }
        
        // Verify email matches
        if ($linkData['email'] !== $email) {
            Log::channel('security')->warning('Magic link email mismatch', [
                'expected' => $linkData['email'],
                'provided' => $email,
            ]);
            return null;
        }
        
        // Check expiration
        if (now()->isAfter($linkData['expires_at'])) {
            Cache::forget("magic_link:{$tokenHash}");
            return null;
        }
        
        // Delete used token (single use)
        Cache::forget("magic_link:{$tokenHash}");
        
        // Find or create user
        $user = User::where('email', $email)->first();
        
        if ($user) {
            Log::channel('security')->info('Magic link verified', [
                'user_id' => $user->id,
                'email' => $email,
            ]);
        }
        
        return $user;
    }

    /**
     * Check if a magic link is valid (without consuming it)
     */
    public function isValid(string $token): bool
    {
        $tokenHash = hash('sha256', $token);
        $linkData = Cache::get("magic_link:{$tokenHash}");
        
        return $linkData && now()->isBefore($linkData['expires_at']);
    }

    /**
     * Invalidate a magic link
     */
    public function invalidate(string $token): void
    {
        $tokenHash = hash('sha256', $token);
        Cache::forget("magic_link:{$tokenHash}");
    }

    /**
     * Generate magic link for password reset
     */
    public function generatePasswordReset(string $email): array
    {
        return $this->generate($email, route('password.reset'));
    }

    /**
     * Generate magic link for email verification
     */
    public function generateEmailVerification(User $user): array
    {
        $token = Str::random(64);
        $tokenHash = hash('sha256', $token);
        
        Cache::put("email_verify:{$tokenHash}", [
            'user_id' => $user->id,
            'email' => $user->email,
            'expires_at' => now()->addHours(24)->toIso8601String(),
        ], now()->addHours(24));
        
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addHours(24),
            ['user' => $user->id, 'token' => $token]
        );
        
        return [
            'token' => $token,
            'url' => $url,
            'expires_in' => 86400, // 24 hours
        ];
    }

    /**
     * Clean up expired magic links
     */
    public function cleanup(): int
    {
        // This would typically be handled by cache expiration
        // But we can track and clean up any persistent storage
        return 0;
    }
}