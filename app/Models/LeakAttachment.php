<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * LeakAttachment Model - Files downloaded from dark web posts
 */
class LeakAttachment extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'leakable_type', 'leakable_id', 'storage_disk', 'storage_path',
        'original_filename', 'sanitized_filename', 'mime_type', 'extension',
        'size_bytes', 'sha256_hash', 'md5_hash', 'is_encrypted',
        'encryption_password', 'is_malware', 'malware_scan_status',
        'malware_scan_result', 'malware_scanned_at', 'download_count', 'last_downloaded_at',
    ];

    protected $casts = [
        'size_bytes' => 'integer', 'is_encrypted' => 'boolean', 'is_malware' => 'boolean',
        'malware_scan_result' => 'array', 'download_count' => 'integer',
        'malware_scanned_at' => 'datetime', 'last_downloaded_at' => 'datetime',
    ];

    public function leakable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getSignedUrl(int $expiryMinutes = 60): string
    {
        return Storage::disk($this->storage_disk)->temporaryUrl($this->storage_path, now()->addMinutes($expiryMinutes));
    }

    public function getSizeHumanAttribute(): string
    {
        $bytes = $this->size_bytes;
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function isSafe(): bool
    {
        return $this->malware_scan_status === 'clean' && !$this->is_malware;
    }

    public function needsScan(): bool
    {
        return $this->malware_scan_status === 'pending';
    }

    public function recordDownload(): void
    {
        $this->increment('download_count');
        $this->last_downloaded_at = now();
        $this->save();
    }

    public static function isDuplicate(string $hash): bool
    {
        return self::where('sha256_hash', $hash)->exists();
    }
}