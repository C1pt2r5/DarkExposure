<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Searchable;

/**
 * Leak Model - Every detected dark web leak/exposure
 */
class Leak extends Model
{
    use HasFactory, HasUuid, SoftDeletes, Searchable;

    public const STATUS_NEW = 'new';
    public const STATUS_AUTO_REVIEWING = 'auto_reviewing';
    public const STATUS_ANALYST_REVIEWING = 'analyst_reviewing';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_FALSE_POSITIVE = 'false_positive';
    public const STATUS_REMEDIATED = 'remediated';
    public const STATUS_TAKEDOWN_REQUESTED = 'takedown_requested';
    public const STATUS_TAKEN_DOWN = 'taken_down';
    public const STATUS_PROCESSING_FAILED = 'processing_failed';

    public const HIGH_VALUE_FORUMS = ['BreachForums', 'XSS', 'Exploit.in', 'RaidForums'];

    protected $fillable = [
        'team_id', 'target_id', 'title', 'content', 'content_preview', 'content_hash',
        'language', 'source_forum', 'source_url', 'source_post_id', 'author_username',
        'author_reputation', 'author_join_date', 'risk_score', 'risk_level', 'risk_factors',
        'status', 'posted_at', 'discovered_at', 'confirmed_at', 'remediated_at',
        'ai_summary', 'ai_provider', 'extracted_data', 'evidence_package_path',
        'evidence_package_generated_at', 'evidence_package_expires_at', 'view_count',
        'is_pinned', 'internal_notes', 'reviewed_by',
    ];

    protected $casts = [
        'risk_factors' => 'array', 'ai_summary' => 'array', 'extracted_data' => 'array',
        'risk_score' => 'integer', 'view_count' => 'integer', 'is_pinned' => 'boolean',
        'discovered_at' => 'datetime', 'posted_at' => 'datetime', 'confirmed_at' => 'datetime',
        'remediated_at' => 'datetime', 'author_join_date' => 'datetime',
        'evidence_package_generated_at' => 'datetime', 'evidence_package_expires_at' => 'datetime',
    ];

    // Relationships
    public function team(): BelongsTo { return $this->belongsTo(Team::class); }
    public function target(): BelongsTo { return $this->belongsTo(Target::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function snapshots(): MorphMany { return $this->morphMany(LeakSnapshot::class, 'leakable'); }
    public function attachments(): MorphMany { return $this->morphMany(LeakAttachment::class, 'leakable'); }
    public function alertLogs(): HasMany { return $this->hasMany(AlertLog::class); }
    public function reposts(): HasMany { return $this->hasMany(LeakRepost::class, 'original_leak_id'); }

    // Scout
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id, 'title' => $this->title, 'content' => $this->content,
            'source_forum' => $this->source_forum, 'author_username' => $this->author_username,
            'risk_score' => $this->risk_score, 'team_id' => $this->team_id,
            'discovered_at' => $this->discovered_at?->timestamp,
        ];
    }

    // Scopes
    public function scopeNew(Builder $query): Builder { return $query->where('status', self::STATUS_NEW); }
    public function scopeReviewing(Builder $query): Builder { return $query->whereIn('status', [self::STATUS_AUTO_REVIEWING, self::STATUS_ANALYST_REVIEWING]); }
    public function scopeConfirmed(Builder $query): Builder { return $query->where('status', self::STATUS_CONFIRMED); }
    public function scopeFalsePositive(Builder $query): Builder { return $query->where('status', self::STATUS_FALSE_POSITIVE); }
    public function scopeRemediated(Builder $query): Builder { return $query->where('status', self::STATUS_REMEDIATED); }
    public function scopeActionRequired(Builder $query): Builder { return $query->whereIn('status', [self::STATUS_NEW, self::STATUS_AUTO_REVIEWING]); }
    public function scopeCritical(Builder $query): Builder { return $query->where('risk_score', '>=', 80); }
    public function scopeHighRisk(Builder $query, int $threshold = 60): Builder { return $query->where('risk_score', '>=', $threshold); }
    public function scopeMediumRisk(Builder $query): Builder { return $query->whereBetween('risk_score', [40, 59]); }
    public function scopeLowRisk(Builder $query): Builder { return $query->where('risk_score', '<', 40); }
    public function scopeRecent(Builder $query, int $hours = 24): Builder { return $query->where('discovered_at', '>=', now()->subHours($hours)); }
    public function scopeToday(Builder $query): Builder { return $query->whereDate('discovered_at', today()); }
    public function scopeThisWeek(Builder $query): Builder { return $query->where('discovered_at', '>=', now()->subDays(7)); }
    public function scopeThisMonth(Builder $query): Builder { return $query->where('discovered_at', '>=', now()->subDays(30)); }
    public function scopeBySource(Builder $query, string $source): Builder { return $query->where('source_forum', $source); }
    public function scopeHasEvidence(Builder $query): Builder { return $query->whereNotNull('evidence_package_path'); }
    public function scopeUnread(Builder $query): Builder { return $query->where('view_count', 0); }
    public function scopePinned(Builder $query): Builder { return $query->where('is_pinned', true); }
    public function scopeWithAISummary(Builder $query): Builder { return $query->whereNotNull('ai_summary'); }

    public function scopeSearchFullText(Builder $query, string $search): Builder
    {
        if (DB::getDriverName() === 'pgsql') {
            return $query->whereRaw("to_tsvector('english', title || ' ' || content) @@ plainto_tsquery('english', ?)", [$search]);
        }
        return $query->where('title', 'LIKE', "%{$search}%")->orWhere('content', 'LIKE', "%{$search}%");
    }

    // Accessors
    public function getRiskBadgeAttribute(): array
    {
        return match (true) {
            $this->risk_score >= 80 => ['label' => 'Critical', 'color' => 'red'],
            $this->risk_score >= 60 => ['label' => 'High', 'color' => 'orange'],
            $this->risk_score >= 40 => ['label' => 'Medium', 'color' => 'yellow'],
            $this->risk_score >= 20 => ['label' => 'Low', 'color' => 'blue'],
            default => ['label' => 'Info', 'color' => 'gray'],
        };
    }

    public function getAgeHumanAttribute(): string { return $this->discovered_at?->diffForHumans() ?? 'Unknown'; }
    public function getHasEvidenceAttribute(): bool { return $this->snapshots()->exists() || $this->attachments()->exists(); }
    public function getExtractedEmailsCountAttribute(): int { return count($this->extracted_data['emails'] ?? []); }

    // Risk Calculation
    public function calculateRiskScore(): int
    {
        $score = 30;
        $factors = [];
        $fullText = strtolower($this->title . ' ' . $this->content);

        if (preg_match('/(password|credentials|login:pass)/i', $fullText)) { $score += 30; $factors['credentials'] = ['detected' => true]; }
        if (preg_match('/(\.sql|database\s+dump|mysql|mongodb)/i', $fullText)) { $score += 25; $factors['database'] = ['detected' => true]; }
        if (preg_match('/(\d{4}[\s-]?\d{4}[\s-]?\d{4}[\s-]?\d{4}|cvv|cardholder)/i', $fullText)) { $score += 35; $factors['credit_cards'] = ['detected' => true]; }
        if (preg_match('/(\.java|\.php|\.py|github|source\s+code)/i', $fullText)) { $score += 20; $factors['source_code'] = ['detected' => true]; }
        if (preg_match('/(sk_live|api_key|secret_key|AWS_SECRET)/i', $fullText)) { $score += 25; $factors['api_keys'] = ['detected' => true]; }
        if (preg_match('/(\d{3}-\d{2}-\d{4}|social\s+security|ssn)/i', $fullText)) { $score += 30; $factors['ssn'] = ['detected' => true]; }
        if (preg_match('/(bitcoin|ethereum|0x[a-fA-F0-9]{40}|wallet)/i', $fullText)) { $score += 20; $factors['crypto'] = ['detected' => true]; }
        if (preg_match('/(ceo|cto|cfo|president|director)/i', $fullText)) { $score += 15; $factors['executive'] = ['detected' => true]; }
        if (in_array($this->source_forum, self::HIGH_VALUE_FORUMS)) { $score += 10; }
        if ($this->posted_at && $this->posted_at->diffInHours(now()) <= 48) { $score += 5; }

        $this->risk_score = min($score, 100);
        $this->risk_factors = $factors;
        $this->setRiskLevel();
        
        return $this->risk_score;
    }

    public function setRiskLevel(): void
    {
        $this->risk_level = match (true) {
            $this->risk_score >= 80 => 'critical',
            $this->risk_score >= 60 => 'high',
            $this->risk_score >= 40 => 'medium',
            $this->risk_score >= 20 => 'low',
            default => 'info',
        };
    }

    // Data Extraction
    public function extractData(): array
    {
        $extracted = ['emails' => [], 'ip_addresses' => [], 'domains' => [], 'bitcoin_addresses' => [], 'ethereum_addresses' => [], 'phone_numbers' => [], 'credit_cards_detected' => 0, 'passwords_detected' => 0];

        preg_match_all('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $this->content, $emails);
        $extracted['emails'] = array_unique($emails[0] ?? []);

        preg_match_all('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', $this->content, $ips);
        $extracted['ip_addresses'] = array_unique($ips[0] ?? []);

        preg_match_all('/[13][a-zA-HJ-NP-Z0-9]{25,34}/', $this->content, $btc);
        $extracted['bitcoin_addresses'] = array_unique($btc[0] ?? []);

        preg_match_all('/0x[a-fA-F0-9]{40}/', $this->content, $eth);
        $extracted['ethereum_addresses'] = array_unique($eth[0] ?? []);

        preg_match_all('/\b\d{4}[\s-]?\d{4}[\s-]?\d{4}[\s-]?\d{4}\b/', $this->content, $ccs);
        $extracted['credit_cards_detected'] = count($ccs[0] ?? []);

        $this->extracted_data = $extracted;
        return $extracted;
    }

    // Status Management
    public function markAsReviewing(?User $analyst = null): void
    {
        $this->status = $analyst ? self::STATUS_ANALYST_REVIEWING : self::STATUS_AUTO_REVIEWING;
        if ($analyst) { $this->reviewed_by = $analyst->id; }
        $this->save();
    }

    public function markAsConfirmed(User $analyst): void
    {
        $this->status = self::STATUS_CONFIRMED;
        $this->reviewed_by = $analyst->id;
        $this->confirmed_at = now();
        $this->save();
    }

    public function markAsFalsePositive(User $analyst): void
    {
        $this->status = self::STATUS_FALSE_POSITIVE;
        $this->reviewed_by = $analyst->id;
        $this->save();
    }

    public function markAsRemediated(): void
    {
        $this->status = self::STATUS_REMEDIATED;
        $this->remediated_at = now();
        $this->save();
    }

    // Utility Methods
    public function incrementViewCount(): void { $this->increment('view_count'); }
    public function pin(): void { $this->is_pinned = true; $this->save(); }
    public function unpin(): void { $this->is_pinned = false; $this->save(); }

    public function addInternalNote(string $note, User $author): void
    {
        $notes = $this->internal_notes ?? '';
        $timestamp = now()->toIso8601String();
        $this->internal_notes = $notes . "\n[{$timestamp}] {$author->name}: {$note}";
        $this->save();
    }

    public function generateContentPreview(): void
    {
        $this->content_preview = Str::limit(strip_tags($this->content), 1000);
    }

    public static function isDuplicate(string $content): bool
    {
        return self::where('content_hash', hash('sha256', $content))->exists();
    }

    public static function generateHash(string $content): string
    {
        return hash('sha256', $content);
    }
}