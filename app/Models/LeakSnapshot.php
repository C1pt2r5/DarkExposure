<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * LeakSnapshot Model - Visual screenshots from dark web pages
 */
class LeakSnapshot extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'leakable_type', 'leakable_id', 'storage_disk', 'storage_path', 'filename',
        'mime_type', 'width', 'height', 'size_bytes', 'ocr_text', 'ocr_language',
        'ocr_confidence', 'snapshot_type', 'viewport_width', 'viewport_height',
        'captured_at', 'capture_duration_ms', 'tor_exit_node', 'error_message',
    ];

    protected $casts = [
        'width' => 'integer', 'height' => 'integer', 'size_bytes' => 'integer',
        'ocr_confidence' => 'decimal:2', 'viewport_width' => 'integer',
        'viewport_height' => 'integer', 'capture_duration_ms' => 'integer',
        'captured_at' => 'datetime',
    ];

    public function leakable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getSignedUrl(int $expiryMinutes = 15): string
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

    public function hasOcrText(): bool
    {
        return !empty($this->ocr_text);
    }

    public function searchOcrText(string $query): bool
    {
        return stripos($this->ocr_text ?? '', $query) !== false;
    }

    protected static function booted(): void
    {
        static::deleting(function (self $snapshot) {
            Storage::disk($snapshot->storage_disk)->delete($snapshot->storage_path);
        });
    }
}