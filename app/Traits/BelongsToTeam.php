<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Trait for auto-scoping models to the current authenticated team.
 *
 * This trait automatically adds a global scope to all queries that
 * filters results to only include records belonging to the current
 * authenticated user's team. It also provides convenient accessors
 * for working with team data.
 */
trait BelongsToTeam
{
    /**
     * Boot the trait.
     */
    public static function bootBelongsToTeam(): void
    {
        static::addGlobalScope('team', function (Builder $builder): void {
            $builder->whereHas('team', function (Builder $query): void {
                // Get the current team from auth or fallback to team_id attribute
                $team = self::getCurrentTeam();
                if ($team) {
                    $query->where('teams.id', $team->id);
                }
            });
        });
    }

    /**
     * Get the current team from authentication.
     */
    public static function getCurrentTeam(): ?Team
    {
        $user = Auth::user();

        if (!$user) {
            return null;
        }

        // Check if user has a current_team_id set
        if (!empty($user->current_team_id)) {
            return Team::find($user->current_team_id);
        }

        // Fallback: get the first team the user belongs to via pivot
        if (method_exists($user, 'teams')) {
            return $user->teams()->first();
        }

        return null;
    }

    /**
     * Get the current team as an accessor.
     */
    public function getCurrentTeamAttribute(): ?Team
    {
        return self::getCurrentTeam();
    }

    /**
     * Get the team that owns this model.
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get the team's UUID (for API responses).
     */
    public function getTeamUuidAttribute(): ?string
    {
        return $this->team?->uuid;
    }

    /**
     * Scope to ignore the global team scope.
     */
    public function scopeWithoutTeamScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('team');
    }

    /**
     * Scope to include all teams (admin view).
     */
    public function scopeAllTeams(Builder $query): Builder
    {
        return $query->withoutGlobalScope('team');
    }

    /**
     * Check if the model belongs to a specific team.
     */
    public function belongsToTeam(string|Team $team): bool
    {
        $teamId = $team instanceof Team ? $team->id : $team;

        return $this->team_id === $teamId;
    }
}
