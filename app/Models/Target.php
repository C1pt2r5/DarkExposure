<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Target Model - Assets/identifiers being monitored for dark web exposure
 * 
 * @property string $id
 * @property string $team_id
 * @property string $type
 * @property string $value
 * @property string $normalized_value
 * @property string|null $label
 * @property bool $is_active
 * @property bool $is_compromised
 * @property \Carbon\Carbon|null $first_seen_at
 * @property \Carbon\Carbon|null $last_seen_at
 * @property int $total_mentions
 * @property int $highest_risk_score
 * @property array $match_config
 * @property array $metadata
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class Target extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    /**
     * Target type constants
     */
    public const TYPE_DOMAIN = 'domain';
    public const TYPE_EMAIL = 'email';
    public const TYPE_EMAIL_PATTERN = 'email_pattern';
    public const TYPE_USERNAME = 'username';
    public const TYPE_KEYWORD = 'keyword';
    public const TYPE_IP_ADDRESS = 'ip_address';
    public const TYPE_IP_RANGE = 'ip_range';
    public const TYPE_BITCOIN_ADDRESS = 'bitcoin_address';
    public const TYPE_ETHEREUM_ADDRESS = 'ethereum_address';
    public const TYPE_PHONE_NUMBER = 'phone_number';
    public const TYPE_BRAND_NAME = 'brand_name';

    protected $fillable = [
        'team_id',
        'type',
        'value',
        'normalized_value',
        'label',
        'is_active',
        'is_compromised',
        'first_seen_at',
        'last_seen_at',
        'total_mentions',
        'highest_risk_score',
        'match_config',
        'metadata',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_compromised' => 'boolean',
        'total_mentions' => 'integer',
        'highest_risk_score' => 'integer',
        'match_config' => 'array',
        'metadata' => 'array',
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    /**
     * =====================================================
     * RELATIONSHIPS
     * =====================================================
     */

    /**
     * Get the team that owns this target.
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get the keywords for this target.
     */
    public function keywords(): HasMany
    {
        return $this->hasMany(Keyword::class);
    }

    /**
     * Get the leaks discovered for this target.
     */
    public function leaks(): HasMany
    {
        return $this->hasMany(Leak::class);
    }

    /**
     * Get all target mentions.
     */
    public function mentions(): HasMany
    {
        return $this->hasMany(TargetMention::class);
    }

    /**
     * =====================================================
     * SCOPES
     * =====================================================
     */

    /**
     * Scope for active targets.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for compromised targets.
     */
    public function scopeCompromised(Builder $query): Builder
    {
        return $query->where('is_compromised', true);
    }

    /**
     * Scope for targets by type.
     */
    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Scope for targets with recent activity.
     */
    public function scopeRecentActivity(Builder $query, int $days = 7): Builder
    {
        return $query->where('last_seen_at', '>=', now()->subDays($days));
    }

    /**
     * Scope for high-risk targets.
     */
    public function scopeHighRisk(Builder $query, int $threshold = 60): Builder
    {
        return $query->where('highest_risk_score', '>=', $threshold);
    }

    /**
     * Scope for dormant targets (no activity in 30 days).
     */
    public function scopeDormant(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('last_seen_at')
                ->orWhere('last_seen_at', '<', now()->subDays(30));
        });
    }

    /**
     * Scope for targets never seen.
     */
    public function scopeNeverSeen(Builder $query): Builder
    {
        return $query->where('total_mentions', 0);
    }

    /**
     * =====================================================
     * ACCESSORS
     * =====================================================
     */

    /**
     * Get display value (masked if sensitive).
     */
    public function getDisplayValueAttribute(): string
    {
        return $this->maskValue();
    }

    /**
     * Get risk level based on mention count and recent leaks.
     */
    public function getRiskLevelAttribute(): string
    {
        if ($this->highest_risk_score >= 80 || $this->total_mentions >= 100) {
            return 'critical';
        }

        if ($this->highest_risk_score >= 60 || $this->total_mentions >= 20) {
            return 'high';
        }

        if ($this->highest_risk_score >= 40 || $this->total_mentions >= 5) {
            return 'medium';
        }

        return 'low';
    }

    /**
     * =====================================================
     * BUSINESS LOGIC METHODS
     * =====================================================
     */

    /**
     * Check if content matches this target.
     */
    public function matches(string $content): bool
    {
        if (!$this->is_active) {
            return false;
        }

        return match ($this->type) {
            self::TYPE_DOMAIN => $this->matchDomain($content),
            self::TYPE_EMAIL => $this->matchEmail($content),
            self::TYPE_EMAIL_PATTERN => $this->matchEmailPattern($content),
            self::TYPE_USERNAME => $this->matchUsername($content),
            self::TYPE_KEYWORD => $this->matchKeyword($content),
            self::TYPE_IP_ADDRESS => $this->matchIpAddress($content),
            self::TYPE_IP_RANGE => $this->matchIpRange($content),
            self::TYPE_BITCOIN_ADDRESS => $this->matchBitcoinAddress($content),
            self::TYPE_ETHEREUM_ADDRESS => $this->matchEthereumAddress($content),
            self::TYPE_PHONE_NUMBER => $this->matchPhoneNumber($content),
            self::TYPE_BRAND_NAME => $this->matchBrandName($content),
            default => false,
        };
    }

    /**
     * Record a mention of this target.
     */
    public function recordMention(int $riskScore = 0): void
    {
        $this->increment('total_mentions');
        
        $this->last_seen_at = now();
        
        if ($this->first_seen_at === null) {
            $this->first_seen_at = now();
        }
        
        if ($riskScore > $this->highest_risk_score) {
            $this->highest_risk_score = $riskScore;
        }
        
        $this->save();
    }

    /**
     * Mark target as compromised.
     */
    public function markCompromised(): void
    {
        $this->is_compromised = true;
        $this->save();
    }

    /**
     * Normalize a value based on type.
     */
    public static function normalize(string $value, string $type): string
    {
        $value = strtolower(trim($value));
        
        return match ($type) {
            self::TYPE_EMAIL, self::TYPE_EMAIL_PATTERN => $value,
            self::TYPE_DOMAIN => $value,
            self::TYPE_PHONE_NUMBER => preg_replace('/[^0-9]/', '', $value),
            self::TYPE_BITCOIN_ADDRESS, self::TYPE_ETHEREUM_ADDRESS => $value,
            self::TYPE_IP_ADDRESS, self::TYPE_IP_RANGE => $value,
            default => $value,
        };
    }

    /**
     * =====================================================
     * MATCHING METHODS
     * =====================================================
     */

    /**
     * Match domain in content.
     */
    protected function matchDomain(string $content): bool
    {
        $domain = strtolower($this->value);
        $config = $this->match_config ?? [];
        
        // Direct domain match
        if (stripos($content, $domain) !== false) {
            return true;
        }

        // Subdomain match
        if (($config['match_subdomains'] ?? true) && $this->matchSubdomains($content, $domain)) {
            return true;
        }

        // URL pattern match
        if (preg_match('/https?:\/\/[^\s]*' . preg_quote($domain, '/') . '/i', $content)) {
            return true;
        }

        // Check variations
        foreach (($config['variations'] ?? []) as $variation) {
            if (stripos($content, strtolower($variation)) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Match subdomains of the domain.
     */
    protected function matchSubdomains(string $content, string $domain): bool
    {
        // Match any subdomain pattern
        $pattern = '/[a-zA-Z0-9][-a-zA-Z0-9]*\.' . preg_quote($domain, '/') . '/i';
        return (bool) preg_match($pattern, $content);
    }

    /**
     * Match email in content.
     */
    protected function matchEmail(string $content): bool
    {
        $email = strtolower($this->value);
        
        // Exact email match
        if (stripos($content, $email) !== false) {
            return true;
        }

        // Email pattern with domain
        $domain = substr($email, strpos($email, '@'));
        if (stripos($content, $domain) !== false) {
            return true;
        }

        return false;
    }

    /**
     * Match email pattern (wildcard).
     */
    protected function matchEmailPattern(string $content): bool
    {
        $pattern = $this->value;
        
        // Convert wildcard to regex (e.g., *@acme.com)
        $regex = str_replace('*', '[a-zA-Z0-9._%+-]+', preg_quote($pattern, '/'));
        $regex = '/\b' . $regex . '\b/i';
        
        return (bool) preg_match($regex, $content);
    }

    /**
     * Match username in content.
     */
    protected function matchUsername(string $content): bool
    {
        $username = strtolower($this->value);
        
        // @username pattern
        if (preg_match('/@' . preg_quote($username, '/') . '/i', $content)) {
            return true;
        }

        // "posted by" pattern
        if (preg_match('/posted\s+by\s+' . preg_quote($username, '/') . '/i', $content)) {
            return true;
        }

        // Author field pattern
        if (preg_match('/(?:author|user|account)[:\s]+' . preg_quote($username, '/') . '/i', $content)) {
            return true;
        }

        return false;
    }

    /**
     * Match keyword in content.
     */
    protected function matchKeyword(string $content): bool
    {
        // Check associated keywords
        foreach ($this->keywords as $keyword) {
            if ($keyword->matches($content)) {
                return true;
            }
        }

        // Direct match
        if (stripos($content, $this->normalized_value) !== false) {
            return true;
        }

        return false;
    }

    /**
     * Match IP address in content.
     */
    protected function matchIpAddress(string $content): bool
    {
        return stripos($content, $this->value) !== false;
    }

    /**
     * Match IP range (CIDR) in content.
     */
    protected function matchIpRange(string $content): bool
    {
        // Extract IPs from content and check if they fall within the CIDR range
        preg_match_all('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', $content, $matches);
        
        foreach (($matches[0] ?? []) as $ip) {
            if ($this->ipInRange($ip, $this->value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if IP is in CIDR range.
     */
    protected function ipInRange(string $ip, string $cidr): bool
    {
        list($subnet, $bits) = explode('/', $cidr);
        
        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);
        $mask = -1 << (32 - (int)$bits);
        
        return ($ipLong & $mask) === ($subnetLong & $mask);
    }

    /**
     * Match Bitcoin address in content.
     */
    protected function matchBitcoinAddress(string $content): bool
    {
        return stripos($content, $this->value) !== false;
    }

    /**
     * Match Ethereum address in content.
     */
    protected function matchEthereumAddress(string $content): bool
    {
        return stripos($content, strtolower($this->value)) !== false;
    }

    /**
     * Match phone number in content.
     */
    protected function matchPhoneNumber(string $content): bool
    {
        $normalized = preg_replace('/[^0-9]/', '', $this->value);
        
        // Extract phone numbers from content
        preg_match_all('/(?:\+\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/', $content, $matches);
        
        foreach (($matches[0] ?? []) as $phone) {
            $phoneNormalized = preg_replace('/[^0-9]/', '', $phone);
            if (str_ends_with($phoneNormalized, $normalized) || $phoneNormalized === $normalized) {
                return true;
            }
        }

        return false;
    }

    /**
     * Match brand name in content.
     */
    protected function matchBrandName(string $content): bool
    {
        $brand = strtolower($this->value);
        $config = $this->match_config ?? [];
        
        // Direct match
        if (stripos($content, $brand) !== false) {
            return true;
        }

        // Check variations (common misspellings)
        foreach (($config['variations'] ?? []) as $variation) {
            if (stripos($content, strtolower($variation)) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mask the value for display.
     */
    public function maskValue(): string
    {
        return match ($this->type) {
            self::TYPE_EMAIL => $this->maskEmail($this->value),
            self::TYPE_BITCOIN_ADDRESS, self::TYPE_ETHEREUM_ADDRESS => 
                substr($this->value, 0, 6) . '...' . substr($this->value, -4),
            self::TYPE_PHONE_NUMBER => '***-' . substr(preg_replace('/[^0-9]/', '', $this->value), -4),
            self::TYPE_IP_ADDRESS => substr_replace($this->value, 'xxx', strrpos($this->value, '.') + 1),
            default => Str::limit($this->value, 30),
        };
    }

    /**
     * Mask email for display.
     */
    protected function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return Str::limit($email, 20);
        }

        $username = $parts[0];
        $domain = $parts[1];

        $masked = strlen($username) <= 2 
            ? '**' 
            : substr($username, 0, 2) . str_repeat('*', strlen($username) - 2);

        return $masked . '@' . $domain;
    }
}