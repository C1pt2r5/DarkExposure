<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AlertLog Model - Complete audit trail of every notification sent
 * NO SoftDeletes - permanent audit records
 */
class AlertLog extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'team_id', 'leak_id', 'user_id', 'channel', 'recipient', 'subject',
        'message_preview', 'status', 'provider_message_id', 'payload_hash',
        'error_message', 'error_code', 'retry_count', 'max_retries',
        'queued_at', 'sent_at', 'delivered_at', 'failed_at', 'response_time_ms',
    ];

    protected $casts = [
        'retry_count' => 'integer', 'max_retries' => 'integer', 'response_time_ms' => 'integer',
        'queued_at' => 'datetime', 'sent_at' => 'datetime', 'delivered_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    // Relationships
    public function team(): BelongsTo { return $this->belongsTo(Team::class); }
    public function leak(): BelongsTo { return $this->belongsTo(Leak::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    // Scopes
    public function scopeSent(Builder $query): Builder { return $query->whereIn('status', ['sent', 'delivered']); }
    public function scopeFailed(Builder $query): Builder { return $query->whereIn('status', ['failed', 'bounced']); }
    public function scopePending(Builder $query): Builder { return $query->whereIn('status', ['queued', 'sending']); }
    public function scopeRetriable(Builder $query): Builder { return $query->where('status', 'failed')->whereColumn('retry_count', '<', 'max_retries'); }
    public function scopeByChannel(Builder $query, string $channel): Builder { return $query->where('channel', $channel); }
    public function scopeToday(Builder $query): Builder { return $query->whereDate('created_at', today()); }
    public function scopeForLeak(Builder $query, string $leakId): Builder { return $query->where('leak_id', $leakId); }

    // Business Methods
    public function canRetry(): bool { return $this->retry_count < $this->max_retries && $this->status === 'failed'; }
    public function incrementRetry(): void { $this->increment('retry_count'); }
    public function markAsSent(): void { $this->status = 'sent'; $this->sent_at = now(); $this->save(); }
    public function markAsFailed(string $message, ?string $code = null): void { $this->status = 'failed'; $this->failed_at = now(); $this->error_message = $message; $this->error_code = $code; $this->save(); }
}