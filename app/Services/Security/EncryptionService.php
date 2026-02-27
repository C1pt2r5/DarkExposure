<?php

declare(strict_types=1);

namespace App\Services\Security;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Encryption Service
 * 
 * Provides field-level encryption using AES-256-GCM
 * Implements key rotation, HKDF key derivation, and crypto-shredding
 */
class EncryptionService
{
    /**
     * Encryption algorithm
     */
    protected string $algorithm = 'aes-256-gcm';

    /**
     * Current encryption key version
     */
    protected int $currentKeyVersion = 1;

    /**
     * Encrypt data using AES-256-GCM
     */
    public function encrypt(string $data, ?string $key = null): string
    {
        $key = $key ?? $this->getCurrentKey();
        $iv = random_bytes(12); // GCM recommended IV size
        
        $tag = '';
        $encrypted = openssl_encrypt($data, $this->algorithm, $key, OPENSSL_RAW_DATA, $iv, $tag);
        
        if ($encrypted === false) {
            throw new \RuntimeException('Encryption failed: ' . openssl_error_string());
        }
        
        // Format: version:iv:tag:encrypted (all base64 encoded)
        return base64_encode(sprintf(
            '%d:%s:%s:%s',
            $this->currentKeyVersion,
            base64_encode($iv),
            base64_encode($tag),
            base64_encode($encrypted)
        ));
    }

    /**
     * Decrypt data
     */
    public function decrypt(string $encryptedData, ?string $key = null): string
    {
        $decoded = base64_decode($encryptedData);
        
        if ($decoded === false) {
            throw new \RuntimeException('Invalid encrypted data: base64 decode failed');
        }
        
        $parts = explode(':', $decoded, 4);
        
        if (count($parts) !== 4) {
            throw new \RuntimeException('Invalid encrypted data format');
        }
        
        [$version, $ivB64, $tagB64, $dataB64] = $parts;
        
        // Get the appropriate key for this version
        $key = $key ?? $this->getKeyForVersion((int)$version);
        
        $iv = base64_decode($ivB64);
        $tag = base64_decode($tagB64);
        $data = base64_decode($dataB64);
        
        if ($iv === false || $tag === false || $data === false) {
            throw new \RuntimeException('Invalid encrypted data: component decode failed');
        }
        
        $decrypted = openssl_decrypt($data, $this->algorithm, $key, OPENSSL_RAW_DATA, $iv, $tag);
        
        if ($decrypted === false) {
            throw new \RuntimeException('Decryption failed: ' . openssl_error_string());
        }
        
        return $decrypted;
    }

    /**
     * Encrypt field with context-specific key derivation
     */
    public function encryptField(string $data, string $fieldContext, ?int $recordId = null): string
    {
        $key = $this->deriveFieldKey($fieldContext, $recordId);
        return $this->encrypt($data, $key);
    }

    /**
     * Decrypt field with context-specific key derivation
     */
    public function decryptField(string $encryptedData, string $fieldContext, ?int $recordId = null): string
    {
        // First, we need to determine the key version from the encrypted data
        $decoded = base64_decode($encryptedData);
        $parts = explode(':', $decoded, 4);
        $version = (int)$parts[0];
        
        $key = $this->deriveFieldKey($fieldContext, $recordId, $version);
        return $this->decrypt($encryptedData, $key);
    }

    /**
     * Derive a field-specific encryption key using HKDF
     */
    protected function deriveFieldKey(string $fieldContext, ?int $recordId, ?int $keyVersion = null): string
    {
        $masterKey = $this->getKeyForVersion($keyVersion ?? $this->currentKeyVersion);
        
        $context = $fieldContext;
        if ($recordId !== null) {
            $context .= ':' . $recordId;
        }
        
        return hash_hkdf(
            'sha256',
            $masterKey,
            32, // Key length
            $context
        );
    }

    /**
     * Get current encryption key
     */
    protected function getCurrentKey(): string
    {
        return $this->getKeyForVersion($this->currentKeyVersion);
    }

    /**
     * Get encryption key for a specific version
     */
    protected function getKeyForVersion(int $version): string
    {
        $key = config("encryption.keys.version_{$version}");
        
        if (!$key) {
            // Fall back to app key
            $key = config('app.key');
            
            // Remove 'base64:' prefix if present
            if (str_starts_with($key, 'base64:')) {
                $key = base64_decode(substr($key, 7));
            }
        }
        
        return $key;
    }

    /**
     * Rotate encryption keys
     */
    public function rotateKeys(): array
    {
        $newVersion = $this->currentKeyVersion + 1;
        $newKey = random_bytes(32);
        
        // Store new key (in production, this would go to a secure key store)
        config(["encryption.keys.version_{$newVersion}" => $newKey]);
        
        // Update current version
        $this->currentKeyVersion = $newVersion;
        Cache::put('encryption:current_version', $newVersion);
        
        Log::channel('security')->info('Encryption key rotated', [
            'new_version' => $newVersion,
            'timestamp' => now()->toIso8601String(),
        ]);
        
        return [
            'new_version' => $newVersion,
            'rotated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Re-encrypt data with a new key
     */
    public function reEncrypt(string $encryptedData, int $targetVersion): string
    {
        $decrypted = $this->decrypt($encryptedData);
        
        $originalVersion = $this->currentKeyVersion;
        $this->currentKeyVersion = $targetVersion;
        
        $reEncrypted = $this->encrypt($decrypted);
        
        $this->currentKeyVersion = $originalVersion;
        
        return $reEncrypted;
    }

    /**
     * Generate a new key pair for asymmetric encryption
     */
    public function generateKeyPair(): array
    {
        $config = [
            'digest_alg' => 'sha512',
            'private_key_bits' => 4096,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        
        $keyPair = openssl_pkey_new($config);
        
        if ($keyPair === false) {
            throw new \RuntimeException('Failed to generate key pair: ' . openssl_error_string());
        }
        
        openssl_pkey_export($keyPair, $privateKey);
        $publicKey = openssl_pkey_get_details($keyPair)['key'];
        
        return [
            'private_key' => $privateKey,
            'public_key' => $publicKey,
        ];
    }

    /**
     * Encrypt with public key (asymmetric)
     */
    public function encryptWithPublicKey(string $data, string $publicKey): string
    {
        $key = openssl_pkey_get_public($publicKey);
        
        if ($key === false) {
            throw new \RuntimeException('Invalid public key');
        }
        
        $encrypted = '';
        $success = openssl_public_encrypt($data, $encrypted, $key, OPENSSL_PKCS1_OAEP_PADDING);
        
        if (!$success) {
            throw new \RuntimeException('Public key encryption failed: ' . openssl_error_string());
        }
        
        return base64_encode($encrypted);
    }

    /**
     * Decrypt with private key (asymmetric)
     */
    public function decryptWithPrivateKey(string $encryptedData, string $privateKey): string
    {
        $key = openssl_pkey_get_private($privateKey);
        
        if ($key === false) {
            throw new \RuntimeException('Invalid private key');
        }
        
        $decrypted = '';
        $success = openssl_private_decrypt(base64_decode($encryptedData), $decrypted, $key, OPENSSL_PKCS1_OAEP_PADDING);
        
        if (!$success) {
            throw new \RuntimeException('Private key decryption failed: ' . openssl_error_string());
        }
        
        return $decrypted;
    }

    /**
     * Generate a secure hash
     */
    public function hash(string $data, string $algorithm = 'sha256'): string
    {
        return hash($algorithm, $data);
    }

    /**
     * Generate HMAC
     */
    public function hmac(string $data, ?string $key = null, string $algorithm = 'sha256'): string
    {
        $key = $key ?? $this->getCurrentKey();
        return hash_hmac($algorithm, $data, $key);
    }

    /**
     * Verify HMAC
     */
    public function verifyHmac(string $data, string $hmac, ?string $key = null, string $algorithm = 'sha256'): bool
    {
        $expected = $this->hmac($data, $key, $algorithm);
        return hash_equals($expected, $hmac);
    }

    /**
     * Crypto-shredding: Delete the encryption key for a record
     */
    public function shredRecord(int $recordId, string $fieldContext): void
    {
        // Generate a unique key reference
        $keyRef = "field_key:{$fieldContext}:{$recordId}";
        
        // Delete any cached derived keys
        Cache::forget($keyRef);
        
        // Mark key as shredded (in production, this would delete from key store)
        Cache::put("shredded:{$keyRef}", true, now()->addYears(100));
        
        Log::channel('security')->info('Record crypto-shredded', [
            'record_id' => $recordId,
            'field_context' => $fieldContext,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Check if a record has been shredded
     */
    public function isShredded(int $recordId, string $fieldContext): bool
    {
        $keyRef = "field_key:{$fieldContext}:{$recordId}";
        return Cache::has("shredded:{$keyRef}");
    }

    /**
     * Generate secure random string
     */
    public static function randomString(int $length = 32): string
    {
        return Str::random($length);
    }

    /**
     * Generate secure random bytes
     */
    public static function randomBytes(int $length = 32): string
    {
        return random_bytes($length);
    }

    /**
     * Generate UUID v4
     */
    public static function uuid(): string
    {
        return Str::uuid()->toString();
    }

    /**
     * Hash password using Argon2id
     */
    public function hashPassword(string $password): string
    {
        $options = config('security.password.hash_options', [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 4,
        ]);
        
        return password_hash($password, PASSWORD_ARGON2ID, $options);
    }

    /**
     * Verify password
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Check if password needs rehash
     */
    public function passwordNeedsRehash(string $hash): bool
    {
        $options = config('security.password.hash_options', [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 4,
        ]);
        
        return password_needs_rehash($hash, PASSWORD_ARGON2ID, $options);
    }
}