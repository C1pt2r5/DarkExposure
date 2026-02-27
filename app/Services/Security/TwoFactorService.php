<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use PragmaRX\Google2FA\Google2FA;

/**
 * Two-Factor Authentication Service
 * 
 * Implements TOTP (RFC 6238) with backup codes
 * Supports WebAuthn via WebAuthnService
 */
class TwoFactorService
{
    protected Google2FA $google2fa;
    protected EncryptionService $encryption;

    public function __construct(EncryptionService $encryption)
    {
        $this->google2fa = new Google2FA();
        $this->encryption = $encryption;
    }

    /**
     * Enable 2FA for a user
     */
    public function enable(User $user): array
    {
        // Generate secret
        $secret = $this->google2fa->generateSecretKey(32);
        
        // Store secret temporarily (not confirmed yet)
        Cache::put("2fa_setup:{$user->id}", $secret, now()->addMinutes(30));
        
        // Generate QR code
        $qrCode = $this->generateQrCode($user, $secret);
        
        return [
            'secret' => $secret,
            'qr_code' => $qrCode,
            'manual_entry' => $this->getManualEntryKey($secret),
        ];
    }

    /**
     * Confirm 2FA setup with verification code
     */
    public function confirm(User $user, string $code): bool
    {
        $secret = Cache::get("2fa_setup:{$user->id}");
        
        if (!$secret) {
            return false;
        }
        
        // Verify the code
        if (!$this->verifyCode($secret, $code)) {
            return false;
        }
        
        // Encrypt and store the secret
        $encryptedSecret = $this->encryption->encrypt($secret);
        
        // Generate backup codes
        $backupCodes = $this->generateBackupCodes();
        $encryptedBackupCodes = $this->encryption->encrypt(json_encode($backupCodes));
        
        // Update user
        $user->forceFill([
            'two_factor_secret' => $encryptedSecret,
            'two_factor_recovery_codes' => $encryptedBackupCodes,
            'two_factor_confirmed_at' => now(),
        ])->save();
        
        // Clear temporary secret
        Cache::forget("2fa_setup:{$user->id}");
        
        Log::channel('security')->info('2FA enabled for user', [
            'user_id' => $user->id,
        ]);
        
        return true;
    }

    /**
     * Disable 2FA for a user
     */
    public function disable(User $user, string $password): bool
    {
        // Verify password
        if (!$this->encryption->verifyPassword($password, $user->password)) {
            return false;
        }
        
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        
        Log::channel('security')->warning('2FA disabled for user', [
            'user_id' => $user->id,
        ]);
        
        return true;
    }

    /**
     * Verify TOTP code
     */
    public function verify(User $user, string $code): bool
    {
        // Check if 2FA is enabled
        if (!$user->two_factor_secret) {
            return false;
        }
        
        // Decrypt secret
        $secret = $this->encryption->decrypt($user->two_factor_secret);
        
        // Verify code
        if ($this->verifyCode($secret, $code)) {
            return true;
        }
        
        // Check backup codes
        return $this->verifyBackupCode($user, $code);
    }

    /**
     * Verify TOTP code with secret
     */
    protected function verifyCode(string $secret, string $code): bool
    {
        $window = config('security.two_factor.totp.window', 1);
        
        return $this->google2fa->verifyKey($secret, $code, $window);
    }

    /**
     * Verify backup code
     */
    protected function verifyBackupCode(User $user, string $code): bool
    {
        if (!$user->two_factor_recovery_codes) {
            return false;
        }
        
        $codes = json_decode($this->encryption->decrypt($user->two_factor_recovery_codes), true);
        
        foreach ($codes as $index => $hashedCode) {
            if (password_verify($code, $hashedCode)) {
                // Remove used backup code
                unset($codes[$index]);
                $user->two_factor_recovery_codes = $this->encryption->encrypt(json_encode(array_values($codes)));
                $user->save();
                
                Log::channel('security')->warning('Backup code used', [
                    'user_id' => $user->id,
                    'remaining_codes' => count($codes),
                ]);
                
                return true;
            }
        }
        
        return false;
    }

    /**
     * Generate QR code SVG
     */
    protected function generateQrCode(User $user, string $secret): string
    {
        $companyName = config('security.two_factor.totp.issuer', config('app.name'));
        $email = $user->email;
        
        $qrCodeUrl = $this->google2fa->getQRCodeUrl($companyName, $email, $secret);
        
        $renderer = new ImageRenderer(
            new RendererStyle(300),
            new SvgImageBackEnd()
        );
        
        $writer = new Writer($renderer);
        
        return $writer->writeString($qrCodeUrl);
    }

    /**
     * Get manual entry key for authenticators
     */
    protected function getManualEntryKey(string $secret): string
    {
        return trim(chunk_split($secret, 4, ' '));
    }

    /**
     * Generate backup codes
     */
    public function generateBackupCodes(int $count = 8): array
    {
        $codes = [];
        
        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(bin2hex(random_bytes(4)));
            $codes[] = password_hash($code, PASSWORD_DEFAULT);
        }
        
        return $codes;
    }

    /**
     * Generate plain text backup codes for display
     */
    public function generatePlainTextBackupCodes(): array
    {
        $codes = [];
        $count = config('security.two_factor.backup_codes_count', 8);
        
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(4)));
        }
        
        return $codes;
    }

    /**
     * Regenerate backup codes
     */
    public function regenerateBackupCodes(User $user): array
    {
        if (!$user->two_factor_secret) {
            throw new \RuntimeException('2FA is not enabled for this user');
        }
        
        $plainCodes = $this->generatePlainTextBackupCodes();
        $hashedCodes = array_map(fn($code) => password_hash($code, PASSWORD_DEFAULT), $plainCodes);
        
        $user->two_factor_recovery_codes = $this->encryption->encrypt(json_encode($hashedCodes));
        $user->save();
        
        Log::channel('security')->info('Backup codes regenerated', [
            'user_id' => $user->id,
        ]);
        
        return $plainCodes;
    }

    /**
     * Get remaining backup codes count
     */
    public function getRemainingBackupCodesCount(User $user): int
    {
        if (!$user->two_factor_recovery_codes) {
            return 0;
        }
        
        $codes = json_decode($this->encryption->decrypt($user->two_factor_recovery_codes), true);
        
        return count($codes);
    }

    /**
     * Check if user has 2FA enabled
     */
    public function isEnabled(User $user): bool
    {
        return !empty($user->two_factor_secret) && !empty($user->two_factor_confirmed_at);
    }

    /**
     * Check if user needs to verify 2FA
     */
    public function needsVerification(User $user, string $action): bool
    {
        if (!$this->isEnabled($user)) {
            return false;
        }
        
        $requiredActions = config('security.two_factor.enforce_for_actions', []);
        
        return in_array($action, $requiredActions, true);
    }

    /**
     * Generate TOTP code for testing
     */
    public function generateTestCode(string $secret): string
    {
        return $this->google2fa->getCurrentOtp($secret);
    }

    /**
     * Validate secret format
     */
    public function isValidSecret(string $secret): bool
    {
        return $this->google2fa->validateSecret($secret);
    }
}