<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * LeakRepost Model - Track cross-referenced reposts
 */
class LeakRepost extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'original_leak_id', 'source_forum', 'source_url', 'source_post_id',
        'author_username', 'reposted_at', 'discovered_at', 'content_similarity_score',
    ];

    protected $casts = [
        'content_similarity_score' => 'decimal:4',
        'reposted_at' => 'datetime',
        'discovered_at' => 'datetime',
    ];

    public function originalLeak(): BelongsTo
    {
        return $this->belongsTo(Leak::class, 'original_leak_id');
    }
}