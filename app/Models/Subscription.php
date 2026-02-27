<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Subscription Model - Billing subscription management
 */
class Subscription extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'team_id', 'stripe_subscription_id', 'stripe_price_id', 'plan', 'amount',
        'currency', 'billing_cycle', 'status', 'current_period_start', 'current_period_end',
        'trial_start', 'trial_end', 'canceled_at', 'cancel_reason', 'cancel_at_period_end',
        'paused_at', 'resumed_at', 'metadata',
    ];

    protected $casts = [
        'amount' => 'decimal:2', 'metadata' => 'array',
        'current_period_start' => 'datetime', 'current_period_end' => 'datetime',
        'trial_start' => 'datetime', 'trial_end' => 'datetime',
        'canceled_at' => 'datetime', 'paused_at' => 'datetime', 'resumed_at' => 'datetime',
        'cancel_at_period_end' => 'boolean',
    ];

    public function team(): BelongsTo { return $this->belongsTo(Team::class); }

    // Scopes
    public function scopeActive(Builder $query): Builder { return $query->whereIn('status', ['active', 'trialing']); }
    public function scopeCanceled(Builder $query): Builder { return $query->where('status', 'canceled'); }
    public function scopePastDue(Builder $query): Builder { return $query->where('status', 'past_due'); }
    public function scopeExpiringSoon(Builder $query, int $days = 7): Builder { return $query->where('current_period_end', '<=', now()->addDays($days)); }

    // Business Methods
    public function isActive(): bool { return in_array($this->status, ['active', 'trialing']); }
    public function isOnTrial(): bool { return $this->status === 'trialing' && $this->trial_end?->isFuture(); }

    public function cancel(string $reason): void
    {
        $this->status = 'canceled';
        $this->canceled_at = now();
        $this->cancel_reason = $reason;
        $this->save();
    }

    public function resume(): void
    {
        $this->status = 'active';
        $this->resumed_at = now();
        $this->canceled_at = null;
        $this->cancel_reason = null;
        $this->save();
    }

    public function changePlan(string $newPlan): void
    {
        $oldPlan = $this->plan;
        $this->plan = $newPlan;
        $this->save();

        $this->team->upgrade($newPlan);
    }

    public function daysRemaining(): int
    {
        if (!$this->current_period_end) return 0;
        return max(0, now()->diffInDays($this->current_period_end, false));
    }
}