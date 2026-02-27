<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * NotificationPreference Model - Per-user notification preferences within a team
 */
class NotificationPreference extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'user_id', 'team_id', 'email_enabled', 'email_frequency', 'telegram_enabled',
        'telegram_chat_id', 'slack_enabled', 'in_app_enabled', 'minimum_risk_score',
        'notify_on_new_leak', 'notify_on_status_change', 'notify_on_evidence_ready',
        'quiet_hours_start', 'quiet_hours_end', 'quiet_hours_timezone',
    ];

    protected $casts = [
        'email_enabled' => 'boolean', 'telegram_enabled' => 'boolean',
        'slack_enabled' => 'boolean', 'in_app_enabled' => 'boolean',
        'notify_on_new_leak' => 'boolean', 'notify_on_status_change' => 'boolean',
        'notify_on_evidence_ready' => 'boolean', 'minimum_risk_score' => 'integer',
        'quiet_hours_start' => 'datetime:H:i', 'quiet_hours_end' => 'datetime:H:i',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function team(): BelongsTo { return $this->belongsTo(Team::class); }

    public function isInQuietHours(): bool
    {
        if (!$this->quiet_hours_start || !$this->quiet_hours_end) {
            return false;
        }

        $timezone = $this->quiet_hours_timezone ?? 'UTC';
        $now = now()->timezone($timezone);
        $start = $now->copy()->setTimeFromTimeString($this->quiet_hours_start);
        $end = $now->copy()->setTimeFromTimeString($this->quiet_hours_end);

        if ($start->gt($end)) {
            // Quiet hours span midnight
            return $now->gte($start) || $now->lte($end);
        }

        return $now->between($start, $end);
    }

    public function shouldNotify(int $riskScore, string $event): bool
    {
        if ($this->isInQuietHours()) {
            return false;
        }

        if ($riskScore < $this->minimum_risk_score) {
            return false;
        }

        return match ($event) {
            'new_leak' => $this->notify_on_new_leak,
            'status_change' => $this->notify_on_status_change,
            'evidence_ready' => $this->notify_on_evidence_ready,
            default => false,
        };
    }
}