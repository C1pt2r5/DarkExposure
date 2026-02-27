<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerClient extends Model
{
    use HasFactory;

    protected $fillable = [
        'partner_id',
        'team_id',
        'company_name',
        'contact_name',
        'email',
        'plan',
        'status',
        'api_key',
        'discount_percent',
        'custom_pricing',
        'api_calls_current',
        'api_calls_limit',
        'targets_limit',
        'monthly_cost',
        'next_billing_date',
    ];

    protected $casts = [
        'custom_pricing' => 'array',
        'discount_percent' => 'decimal:2',
        'monthly_cost' => 'decimal:2',
        'api_calls_current' => 'integer',
        'api_calls_limit' => 'integer',
        'targets_limit' => 'integer',
        'next_billing_date' => 'datetime',
    ];

    /**
     * Get the partner that owns this client
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * Get the team associated with this client
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get usage statistics
     */
    public function usage()
    {
        return $this->hasOne(PartnerClientUsage::class, 'partner_client_id');
    }

    /**
     * Check if client is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}