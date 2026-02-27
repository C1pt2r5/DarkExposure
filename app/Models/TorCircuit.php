<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * TorCircuit Model - Track Tor circuit rotations
 * NO SoftDeletes - circuits are expendable
 */
class TorCircuit extends Model
{
    use HasFactory, HasUuid;

    public $timestamps = false;

    protected $fillable = [
        'circuit_id', 'exit_node_ip', 'exit_node_country', 'exit_node_as_number',
        'exit_node_fingerprint', 'requests_count', 'bytes_transferred', 'errors_count',
        'is_active', 'health_status', 'average_response_ms', 'created_at',
        'renewed_at', 'expires_at', 'deactivated_at',
    ];

    protected $casts = [
        'requests_count' => 'integer', 'bytes_transferred' => 'integer',
        'errors_count' => 'integer', 'is_active' => 'boolean',
        'average_response_ms' => 'integer',
        'created_at' => 'datetime', 'renewed_at' => 'datetime',
        'expires_at' => 'datetime', 'deactivated_at' => 'datetime',
    ];

    // Scopes
    public function scopeActive(Builder $query): Builder { return $query->where('is_active', true); }
    public function scopeHealthy(Builder $query): Builder { return $query->where('health_status', 'healthy'); }
    public function scopeExpired(Builder $query): Builder { return $query->where('expires_at', '<', now()); }
    public function scopeByCountry(Builder $query, string $code): Builder { return $query->where('exit_node_country', $code); }

    // Business Methods
    public function incrementRequests(): void { $this->increment('requests_count'); }
    public function incrementErrors(): void { $this->increment('errors_count'); }

    public function markExpired(): void
    {
        $this->is_active = false;
        $this->deactivated_at = now();
        $this->save();
    }

    public function markDead(): void
    {
        $this->is_active = false;
        $this->health_status = 'dead';
        $this->deactivated_at = now();
        $this->save();
    }

    public function isHealthy(): bool { return $this->health_status === 'healthy' && $this->is_active; }

    public function shouldRenew(): bool
    {
        return $this->requests_count > 100 || $this->errors_count > 10;
    }
}