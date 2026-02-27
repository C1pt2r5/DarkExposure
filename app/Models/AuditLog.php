<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * AuditLog Model - Complete audit trail for compliance
 * NO SoftDeletes, NO updated_at - immutable append-only
 */
class AuditLog extends Model
{
    use HasFactory, HasUuid;

    public $timestamps = false;

    protected $fillable = [
        'team_id', 'user_id', 'action', 'auditable_type', 'auditable_id',
        'description', 'old_values', 'new_values', 'ip_hash', 'user_agent', 'metadata', 'created_at',
    ];

    protected $casts = [
        'old_values' => 'array', 'new_values' => 'array', 'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    // Relationships
    public function team(): BelongsTo { return $this->belongsTo(Team::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function auditable(): MorphTo { return $this->morphTo(); }

    // Scopes
    public function scopeByAction(Builder $query, string $action): Builder { return $query->where('action', $action); }
    public function scopeByUser(Builder $query, string $userId): Builder { return $query->where('user_id', $userId); }
    public function scopeByTeam(Builder $query, string $teamId): Builder { return $query->where('team_id', $teamId); }
    public function scopeRecent(Builder $query, int $days = 30): Builder { return $query->where('created_at', '>=', now()->subDays($days)); }

    public static function log(string $action, ?Model $auditable = null, array $oldValues = [], array $newValues = [], ?string $description = null): self
    {
        return self::create([
            'team_id' => auth()->user()?->currentTeam()?->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => $auditable ? get_class($auditable) : null,
            'auditable_id' => $auditable?->id,
            'description' => $description,
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'ip_hash' => request()->ip() ? hash('sha256', request()->ip()) : null,
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}