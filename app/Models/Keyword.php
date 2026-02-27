<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Keyword Model - Additional search terms for targets
 * 
 * @property string $id
 * @property string $target_id
 * @property string $phrase
 * @property string $normalized_phrase
 * @property bool $case_sensitive
 * @property bool $regex_enabled
 * @property bool $is_negative
 * @property int $priority
 * @property int $match_count
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Keyword extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'target_id',
        'phrase',
        'normalized_phrase',
        'case_sensitive',
        'regex_enabled',
        'is_negative',
        'priority',
        'match_count',
    ];

    protected $casts = [
        'case_sensitive' => 'boolean',
        'regex_enabled' => 'boolean',
        'is_negative' => 'boolean',
        'priority' => 'integer',
        'match_count' => 'integer',
    ];

    /**
     * Get the target that owns this keyword.
     */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }

    /**
     * Check if this keyword matches content.
     */
    public function matches(string $content): bool
    {
        if ($this->regex_enabled) {
            return (bool) preg_match('/' . $this->phrase . '/' . ($this->case_sensitive ? '' : 'i'), $content);
        }

        if ($this->case_sensitive) {
            return str_contains($content, $this->phrase);
        }

        return stripos($content, $this->phrase) !== false;
    }

    /**
     * Record a match.
     */
    public function recordMatch(): void
    {
        $this->increment('match_count');
    }

    /**
     * Normalize a phrase for storage.
     */
    public static function normalize(string $phrase): string
    {
        return strtolower(trim($phrase));
    }
}