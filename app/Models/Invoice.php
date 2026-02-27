<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Invoice Model - Payment history and billing records
 */
class Invoice extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'team_id', 'subscription_id', 'stripe_invoice_id', 'number', 'description',
        'subtotal', 'tax', 'total', 'currency', 'status', 'paid_at', 'due_date',
        'period_start', 'period_end', 'pdf_path', 'line_items', 'metadata',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2', 'tax' => 'decimal:2', 'total' => 'decimal:2',
        'line_items' => 'array', 'metadata' => 'array',
        'paid_at' => 'datetime', 'due_date' => 'datetime',
        'period_start' => 'datetime', 'period_end' => 'datetime',
    ];

    public function team(): BelongsTo { return $this->belongsTo(Team::class); }
    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }

    // Scopes
    public function scopePaid(Builder $query): Builder { return $query->where('status', 'paid'); }
    public function scopeOpen(Builder $query): Builder { return $query->where('status', 'open'); }
    public function scopeOverdue(Builder $query): Builder { return $query->where('status', 'open')->where('due_date', '<', now()); }

    public function isPaid(): bool { return $this->status === 'paid'; }
    public function isOverdue(): bool { return $this->status === 'open' && $this->due_date?->isPast(); }
}