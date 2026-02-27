<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Webhook extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'name',
        'url',
        'event',
        'secret',
        'is_active',
        'retry_count',
        'last_delivery_at',
        'failure_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_delivery_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($webhook) {
            $webhook->secret = $webhook->generateSecret();
        });
    }

    /**
     * Generate a secure webhook secret
     */
    protected function generateSecret(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Get the team that owns the webhook
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get the deliveries for this webhook
     */
    public function deliveries()
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    /**
     * Get the latest delivery
     */
    public function latestDelivery()
    {
        return $this->hasOne(WebhookDelivery::class)
            ->latest('created_at');
    }

    /**
     * Test the webhook
     */
    public function test(): array
    {
        $dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
        return $dispatcher->test($this);
    }

    /**
     * Get webhook statistics
     */
    public function getStats(): array
    {
        $dispatcher = app(\App\Services\Webhooks\WebhookDispatcher::class);
        return $dispatcher->getStats($this);
    }
}