<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Partner extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_name',
        'api_key',
        'api_secret',
        'webhook_secret',
        'commission_rate',
        'default_discount',
        'total_revenue',
        'brand_name',
        'logo_url',
        'primary_color',
        'custom_domain',
        'support_email',
        'terms_url',
        'privacy_url',
        'is_active',
        'tier',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'commission_rate' => 'decimal:2',
        'default_discount' => 'decimal:2',
        'total_revenue' => 'decimal:2',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($partner) {
            $partner->api_key = $partner->api_key ?? Str::random(32);
            $partner->api_secret = $partner->api_secret ?? Str::random(64);
            $partner->webhook_secret = $partner->webhook_secret ?? Str::random(32);
        });
    }

    /**
     * Get the user that owns this partner account
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all clients under this partner
     */
    public function clients(): HasMany
    {
        return $this->hasMany(PartnerClient::class);
    }

    /**
     * Check if partner is active
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Calculate commission for a given amount
     */
    public function calculateCommission(float $amount): float
    {
        return $amount * ($this->commission_rate / 100);
    }
}