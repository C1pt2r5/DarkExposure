<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebhookDelivery extends Model
{
    use HasFactory;

    protected $fillable = [
        'webhook_id',
        'event',
        'url',
        'payload',
        'response_status',
        'response_body',
        'duration_ms',
        'success',
        'error_message',
    ];

    protected $casts = [
        'payload' => 'array',
        'success' => 'boolean',
        'duration_ms' => 'float',
    ];

    protected $hidden = [
        'payload',
    ];

    /**
     * Get the webhook that owns this delivery
     */
    public function webhook(): BelongsTo
    {
        return $this->belongsTo(Webhook::class);
    }

    /**
     * Get the team through the webhook
     */
    public function team()
    {
        return $this->hasOneThrough(Team::class, Webhook::class, 'id', 'id', 'webhook_id', 'team_id');
    }

    /**
     * Scope to successful deliveries
     */
    public function scopeSuccessful($query)
    {
        return $query->where('success', true);
    }

    /**
     * Scope to failed deliveries
     */
    public function scopeFailed($query)
    {
        return $query->where('success', false);
    }

    /**
     * Scope to deliveries for a specific event
     */
    public function scopeForEvent($query, string $event)
    {
        return $query->where('event', $event);
    }

    /**
     * Scope to deliveries for a specific webhook
     */
    public function scopeForWebhook($query, int $webhookId)
    {
        return $query->where('webhook_id', $webhookId);
    }

    /**
     * Get the response body (safely)
     */
    public function getResponseBodyAttribute($value)
    {
        // Truncate long response bodies for display
        if (strlen($value) > 1000) {
            return substr($value, 0, 1000) . '...';
        }
        return $value;
    }
}