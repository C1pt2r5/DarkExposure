<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebhookEndpoint extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'name',
        'endpoint',
        'source',
        'event_type',
        'handler',
        'require_signature',
        'secret',
        'allowed_ips',
        'rate_limit',
        'config',
        'is_active',
        'last_triggered_at',
        'trigger_count',
        'successful_count',
        'failed_count',
        'avg_response_time',
    ];

    protected $casts = [
        'require_signature' => 'boolean',
        'is_active' => 'boolean',
        'allowed_ips' => 'array',
        'config' => 'array',
        'last_triggered_at' => 'datetime',
        'trigger_count' => 'integer',
        'successful_count' => 'integer',
        'failed_count' => 'integer',
        'avg_response_time' => 'float',
    ];

    /**
     * Get the team that owns the webhook endpoint
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Record a successful trigger
     */
    public function recordSuccess(float $responseTime): void
    {
        $this->increment('trigger_count');
        $this->increment('successful_count');
        $this->update([
            'last_triggered_at' => now(),
            'avg_response_time' => ($this->avg_response_time * ($this->trigger_count - 1) + $responseTime) / $this->trigger_count,
        ]);
    }

    /**
     * Record a failed trigger
     */
    public function recordFailure(): void
    {
        $this->increment('trigger_count');
        $this->increment('failed_count');
        $this->update(['last_triggered_at' => now()]);
    }
}