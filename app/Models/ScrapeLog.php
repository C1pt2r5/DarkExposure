<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * ScrapeLog Model - Audit trail for every scraping operation
 * NO SoftDeletes
 */
class ScrapeLog extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'source', 'scraper_class', 'status', 'pages_scraped', 'posts_found',
        'posts_matched', 'leaks_created', 'duplicates_skipped', 'errors_encountered',
        'duration_seconds', 'memory_peak_mb', 'circuit_id', 'error_message',
        'error_trace', 'metadata', 'started_at', 'completed_at',
    ];

    protected $casts = [
        'pages_scraped' => 'integer', 'posts_found' => 'integer', 'posts_matched' => 'integer',
        'leaks_created' => 'integer', 'duplicates_skipped' => 'integer', 'errors_encountered' => 'integer',
        'duration_seconds' => 'integer', 'memory_peak_mb' => 'integer', 'metadata' => 'array',
        'started_at' => 'datetime', 'completed_at' => 'datetime',
    ];

    // Scopes
    public function scopeSuccessful(Builder $query): Builder { return $query->where('status', 'completed'); }
    public function scopeFailed(Builder $query): Builder { return $query->where('status', 'failed'); }
    public function scopeBySource(Builder $query, string $source): Builder { return $query->where('source', $source); }
    public function scopeToday(Builder $query): Builder { return $query->whereDate('started_at', today()); }
    public function scopeSlow(Builder $query, int $thresholdSeconds = 300): Builder { return $query->where('duration_seconds', '>', $thresholdSeconds); }
}