<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Client extends Model implements HasMedia
{
    use HasFactory, HasUuids, SoftDeletes, InteractsWithMedia;

    protected $fillable = [
        'tenant_id',
        'name',
        'company',
        'email',
        'phone',
        'description',
        'status',
        'priority',
        'metadata',
        'notification_channels',
        'last_seen_at',
    ];
    /**
     * Get the tenant for the client.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    protected $casts = [
        'metadata' => 'array',
        'notification_channels' => 'array',
        'last_seen_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /* -------------------------------------------------------------------------- */
    /*                               Relationships                                */
    /* -------------------------------------------------------------------------- */

    /**
     * Get the targets for the client.
     */
    public function targets(): HasMany
    {
        return $this->hasMany(Target::class);
    }

    /**
     * Get the leaks associated with this client.
     */
    public function leaks(): HasMany
    {
        return $this->hasMany(Leak::class);
    }

    /**
     * Get all alert logs for this client.
     */
    public function alertLogs(): HasMany
    {
        return $this->hasMany(AlertLog::class);
    }

    /* -------------------------------------------------------------------------- */
    /*                                  Scopes                                    */
    /* -------------------------------------------------------------------------- */

    /**
     * Scope a query to only include active clients.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope a query to filter by priority.
     */
    public function scopePriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }
}
