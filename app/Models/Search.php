<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Search Model - Track searches for rate limiting and analytics
 * Prunable: Delete records older than 90 days
 */
class Search extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'team_id', 'user_id', 'query', 'query_hash', 'search_type',
        'results_count', 'results_shown', 'hit_paywall', 'conversion_event',
        'tor_circuit_fingerprint', 'ip_hash', 'user_agent_hash', 'response_time_ms',
    ];

    protected $casts = [
        'results_count' => 'integer', 'results_shown' => 'integer',
        'hit_paywall' => 'boolean', 'response_time_ms' => 'integer',
    ];

    public function team(): BelongsTo { return $this->belongsTo(Team::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    // Scopes
    public function scopeToday(Builder $query): Builder { return $query->whereDate('created_at', today()); }
    public function scopeThisMonth(Builder $query): Builder { return $query->where('created_at', '>=', now()->startOfMonth()); }
    public function scopeAnonymous(Builder $query): Builder { return $query->whereNull('team_id'); }
    public function scopeHitPaywall(Builder $query): Builder { return $query->where('hit_paywall', true); }
    public function scopeConverted(Builder $query): Builder { return $query->where('conversion_event', '!=', 'none'); }
    public function scopeByType(Builder $query, string $type): Builder { return $query->where('search_type', $type); }

    public static function generateHash(string $query): string
    {
        return hash('sha256', strtolower(trim($query)));
    }
}