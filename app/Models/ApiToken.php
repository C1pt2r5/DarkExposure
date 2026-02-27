<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ApiToken Model - API key management for programmatic access
 */
class ApiToken extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'team_id', 'user_id', 'name', 'token', 'abilities',
        'last_used_at', 'last_used_ip_hash', 'requests_this_month',
        'expires_at', 'revoked_at',
    ];

    protected $casts = [
        'abilities' => 'array', 'requests_this_month' => 'integer',
        'last_used_at' => 'datetime', 'expires_at' => 'datetime', 'revoked_at' => 'datetime',
    ];

    protected $hidden = ['token'];

    public function team(): BelongsTo { return $this->belongsTo(Team::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function isRevoked(): bool { return $this->revoked_at !== null; }
    public function isExpired(): bool { return $this->expires_at !== null && $this->expires_at->isPast(); }
    public function isValid(): bool { return !$this->isRevoked() && !$this->isExpired(); }

    public function revoke(): void
    {
        $this->revoked_at = now();
        $this->save();
    }

    public function hasAbility(string $ability): bool
    {
        return in_array('*', $this->abilities ?? []) || in_array($ability, $this->abilities ?? []);
    }

    public function incrementUsage(): void
    {
        $this->increment('requests_this_month');
        $this->last_used_at = now();
        $this->save();
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }
}