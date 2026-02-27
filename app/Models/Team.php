<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Laravel\Cashier\Billable;

/**
 * Team Model - Multi-tenant SaaS team representation
 * 
 * @property string $id
 * @property string $name
 * @property string|null $company
 * @property string $slug
 * @property string $tier
 * @property int $daily_searches_limit
 * @property int $monthly_api_calls_limit
 * @property int $domain_limit
 * @property bool $whitelabel_enabled
 * @property string|null $custom_domain
 * @property string|null $custom_logo_path
 * @property string|null $custom_primary_color
 * @property array $notification_channels
 * @property string|null $telegram_chat_id
 * @property string|null $telegram_bot_token
 * @property string|null $slack_webhook_url
 * @property string|null $custom_webhook_url
 * @property string|null $webhook_secret
 * @property string|null $billing_email
 * @property string|null $stripe_customer_id
 * @property \Carbon\Carbon|null $trial_ends_at
 * @property \Carbon\Carbon|null $onboarded_at
 * @property \Carbon\Carbon|null $suspended_at
 * @property string|null $suspension_reason
 * @property array $settings
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class Team extends Model
{
    use HasFactory, HasUuid, SoftDeletes, Billable;

    /**
     * Tier definitions with limits and features
     */
    public const TIER_LIMITS = [
        'free' => [
            'name' => 'Free',
            'price' => 0,
            'daily_searches' => 3,
            'monthly_api_calls' => 0,
            'domain_limit' => 1,
            'real_time_alerts' => false,
            'screenshots' => false,
            'api_access' => false,
            'evidence_downloads' => false,
            'whitelabel' => false,
            'takedown_service' => false,
            'support' => 'community',
        ],
        'basic' => [
            'name' => 'Basic',
            'price' => 49,
            'daily_searches' => 50,
            'monthly_api_calls' => 1000,
            'domain_limit' => 5,
            'real_time_alerts' => 'daily',
            'screenshots' => 'view_only',
            'api_access' => false,
            'evidence_downloads' => false,
            'whitelabel' => false,
            'takedown_service' => false,
            'support' => 'email',
        ],
        'pro' => [
            'name' => 'Professional',
            'price' => 199,
            'daily_searches' => -1, // unlimited
            'monthly_api_calls' => 10000,
            'domain_limit' => 50,
            'real_time_alerts' => true,
            'screenshots' => true,
            'api_access' => true,
            'evidence_downloads' => true,
            'whitelabel' => false,
            'takedown_service' => false,
            'support' => 'priority',
        ],
        'enterprise' => [
            'name' => 'Enterprise',
            'price' => 499,
            'daily_searches' => -1,
            'monthly_api_calls' => -1, // unlimited
            'domain_limit' => -1, // unlimited
            'real_time_alerts' => true,
            'screenshots' => true,
            'api_access' => true,
            'evidence_downloads' => true,
            'whitelabel' => true,
            'takedown_service' => true,
            'support' => 'dedicated',
            'dedicated_node' => true,
        ],
    ];

    protected $fillable = [
        'name',
        'company',
        'slug',
        'tier',
        'daily_searches_limit',
        'monthly_api_calls_limit',
        'domain_limit',
        'whitelabel_enabled',
        'custom_domain',
        'custom_logo_path',
        'custom_primary_color',
        'notification_channels',
        'telegram_chat_id',
        'telegram_bot_token',
        'slack_webhook_url',
        'custom_webhook_url',
        'webhook_secret',
        'billing_email',
        'stripe_customer_id',
        'trial_ends_at',
        'onboarded_at',
        'suspended_at',
        'suspension_reason',
        'settings',
    ];

    protected $casts = [
        'notification_channels' => 'array',
        'settings' => 'array',
        'trial_ends_at' => 'datetime',
        'onboarded_at' => 'datetime',
        'suspended_at' => 'datetime',
        'whitelabel_enabled' => 'boolean',
        'daily_searches_limit' => 'integer',
        'monthly_api_calls_limit' => 'integer',
        'domain_limit' => 'integer',
    ];

    /**
     * =====================================================
     * RELATIONSHIPS
     * =====================================================
     */

    /**
     * Get all users belonging to this team (via pivot).
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_user')
            ->withPivot('role', 'invited_at', 'accepted_at', 'invited_by')
            ->withTimestamps();
    }

    /**
     * Alias for members relationship.
     */
    public function users(): BelongsToMany
    {
        return $this->members();
    }

    /**
     * Get all targets for this team.
     */
    public function targets(): HasMany
    {
        return $this->hasMany(Target::class);
    }

    /**
     * Get all leaks for this team.
     */
    public function leaks(): HasMany
    {
        return $this->hasMany(Leak::class);
    }

    /**
     * Get all subscriptions for this team.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Get all invoices for this team.
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Get all searches for this team.
     */
    public function searches(): HasMany
    {
        return $this->hasMany(Search::class);
    }

    /**
     * Get all alert logs for this team.
     */
    public function alertLogs(): HasMany
    {
        return $this->hasMany(AlertLog::class);
    }

    /**
     * Get all API tokens for this team.
     */
    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    /**
     * Get all audit logs for this team.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * =====================================================
     * SCOPES
     * =====================================================
     */

    /**
     * Scope for active teams (not suspended).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('suspended_at');
    }

    /**
     * Scope for suspended teams.
     */
    public function scopeSuspended(Builder $query): Builder
    {
        return $query->whereNotNull('suspended_at');
    }

    /**
     * Scope for paying teams (basic, pro, enterprise).
     */
    public function scopePaying(Builder $query): Builder
    {
        return $query->whereIn('tier', ['basic', 'pro', 'enterprise']);
    }

    /**
     * Scope for free tier teams.
     */
    public function scopeFree(Builder $query): Builder
    {
        return $query->where('tier', 'free');
    }

    /**
     * Scope for teams on trial.
     */
    public function scopeOnTrial(Builder $query): Builder
    {
        return $query->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '>', now());
    }

    /**
     * Scope for teams with expired trial.
     */
    public function scopeTrialExpired(Builder $query): Builder
    {
        return $query->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', now())
            ->where('tier', 'free');
    }

    /**
     * Scope for enterprise tier teams.
     */
    public function scopeEnterprise(Builder $query): Builder
    {
        return $query->where('tier', 'enterprise');
    }

    /**
     * Scope for teams with whitelabel enabled.
     */
    public function scopeWithWhitelabel(Builder $query): Builder
    {
        return $query->where('whitelabel_enabled', true);
    }

    /**
     * =====================================================
     * ACCESSORS
     * =====================================================
     */

    /**
     * Get tier limits configuration.
     */
    public function getTierLimitsAttribute(): array
    {
        return self::TIER_LIMITS[$this->tier] ?? self::TIER_LIMITS['free'];
    }

    /**
     * Check if the team is on trial.
     */
    public function getIsTrialActiveAttribute(): bool
    {
        return $this->trial_ends_at !== null && $this->trial_ends_at->isFuture();
    }

    /**
     * Get the active subscription.
     */
    public function getActiveSubscriptionAttribute(): ?Subscription
    {
        return $this->subscriptions()->active()->first();
    }

    /**
     * Get the number of domains currently being monitored.
     */
    public function getDomainsUsedAttribute(): int
    {
        return Cache::remember("team:{$this->id}:domains_used", 300, function () {
            return $this->targets()
                ->whereIn('type', ['domain', 'email'])
                ->where('is_active', true)
                ->count();
        });
    }

    /**
     * =====================================================
     * BUSINESS LOGIC METHODS
     * =====================================================
     */

    /**
     * Get the full tier limits array.
     */
    public function getTierLimits(): array
    {
        return self::TIER_LIMITS[$this->tier] ?? self::TIER_LIMITS['free'];
    }

    /**
     * Check if the team can perform a specific action based on tier.
     */
    public function canPerformAction(string $action): bool
    {
        $limits = $this->getTierLimits();

        return match ($action) {
            'view_screenshots' => true,
            'download_evidence' => $limits['evidence_downloads'] ?? false,
            'use_api' => $limits['api_access'] ?? false,
            'whitelabel' => $limits['whitelabel'] ?? false,
            'takedown_service' => $limits['takedown_service'] ?? false,
            'real_time_alerts' => $limits['real_time_alerts'] === true,
            default => false,
        };
    }

    /**
     * Check if the team has reached their daily search limit.
     */
    public function hasReachedDailySearchLimit(): bool
    {
        $limits = $this->getTierLimits();

        // Unlimited searches for pro and enterprise
        if (($limits['daily_searches'] ?? 3) === -1) {
            return false;
        }

        $todaySearchCount = Cache::remember(
            "team:{$this->id}:daily_searches:" . today()->toDateString(),
            300,
            fn() => $this->searches()->whereDate('created_at', today())->count()
        );

        return $todaySearchCount >= ($this->daily_searches_limit ?? 3);
    }

    /**
     * Check if the team has reached their monthly API limit.
     */
    public function hasReachedMonthlyAPILimit(): bool
    {
        $limits = $this->getTierLimits();

        // Unlimited API calls for enterprise
        if (($limits['monthly_api_calls'] ?? 0) === -1) {
            return false;
        }

        if (($limits['monthly_api_calls'] ?? 0) === 0) {
            return true; // No API access
        }

        $monthlyApiCalls = $this->apiTokens()
            ->sum('requests_this_month');

        return $monthlyApiCalls >= ($this->monthly_api_calls_limit ?? 0);
    }

    /**
     * Check if team has reached domain limit.
     */
    public function hasReachedDomainLimit(): bool
    {
        $limits = $this->getTierLimits();

        // Unlimited domains for enterprise
        if (($limits['domain_limit'] ?? 1) === -1) {
            return false;
        }

        $currentCount = $this->domains_used;

        return $currentCount >= ($this->domain_limit ?? 1);
    }

    /**
     * Increment the search count for the team.
     */
    public function incrementSearchCount(string $query): void
    {
        Cache::increment("team:{$this->id}:daily_searches:" . today()->toDateString());
    }

    /**
     * Check if the team is on trial.
     */
    public function isOnTrial(): bool
    {
        return $this->is_trial_active;
    }

    /**
     * Check if the team's trial has expired.
     */
    public function isTrialExpired(): bool
    {
        return $this->trial_ends_at !== null 
            && $this->trial_ends_at->isPast() 
            && $this->tier === 'free';
    }

    /**
     * Check if the team is suspended.
     */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /**
     * Suspend the team.
     */
    public function suspend(string $reason): void
    {
        $this->suspended_at = now();
        $this->suspension_reason = $reason;
        $this->save();

        // Clear cache
        Cache::forget("team:{$this->id}:*");
    }

    /**
     * Unsuspend the team.
     */
    public function unsuspend(): void
    {
        $this->suspended_at = null;
        $this->suspension_reason = null;
        $this->save();
    }

    /**
     * Upgrade the team to a new tier.
     */
    public function upgrade(string $newTier): void
    {
        $limits = self::TIER_LIMITS[$newTier] ?? self::TIER_LIMITS['free'];

        $this->tier = $newTier;
        $this->daily_searches_limit = $limits['daily_searches'] === -1 
            ? PHP_INT_MAX 
            : ($limits['daily_searches'] ?? 3);
        $this->monthly_api_calls_limit = $limits['monthly_api_calls'] === -1 
            ? PHP_INT_MAX 
            : ($limits['monthly_api_calls'] ?? 0);
        $this->domain_limit = $limits['domain_limit'] === -1 
            ? PHP_INT_MAX 
            : ($limits['domain_limit'] ?? 1);
        $this->whitelabel_enabled = $limits['whitelabel'] ?? false;
        $this->trial_ends_at = null; // End trial on upgrade
        $this->suspended_at = null; // Unsuspend on upgrade
        $this->suspension_reason = null;
        $this->save();

        // Clear cache
        Cache::forget("team:{$this->id}:*");
    }

    /**
     * Get the team owner.
     */
    public function getOwner(): ?User
    {
        return $this->members()
            ->wherePivot('role', 'owner')
            ->first();
    }

    /**
     * Get the notification channels configured for this team.
     */
    public function getNotificationChannels(): array
    {
        return $this->notification_channels ?? ['email'];
    }

    /**
     * Check if a specific notification channel is enabled.
     */
    public function hasNotificationChannel(string $channel): bool
    {
        return in_array($channel, $this->getNotificationChannels());
    }

    /**
     * Generate a unique slug for the team.
     */
    public function generateSlug(): string
    {
        $slug = \Illuminate\Support\Str::slug($this->name);
        $originalSlug = $slug;
        $counter = 1;

        while (self::where('slug', $slug)->where('id', '!=', $this->id)->exists()) {
            $slug = "{$originalSlug}-{$counter}";
            $counter++;
        }

        $this->slug = $slug;
        return $slug;
    }
}