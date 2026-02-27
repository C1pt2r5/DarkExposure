<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * User Model - Authentication + authorization for all platform users
 * 
 * @property string $id
 * @property string $name
 * @property string $email
 * @property \Carbon\Carbon|null $email_verified_at
 * @property string|null $password
 * @property string|null $avatar_path
 * @property string|null $two_factor_secret
 * @property \Carbon\Carbon|null $two_factor_confirmed_at
 * @property string|null $two_factor_recovery_codes
 * @property string $locale
 * @property string $timezone
 * @property \Carbon\Carbon|null $last_login_at
 * @property string|null $last_login_ip_hash
 * @property bool $is_platform_admin
 * @property string|null $remember_token
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class User extends Authenticatable implements FilamentUser, HasTenants
{
    use HasFactory, Notifiable, HasUuid;
    use \Illuminate\Database\Eloquent\SoftDeletes;

    /**
     * Permission matrix by role
     */
    public const PERMISSION_MATRIX = [
        'owner' => ['*'],
        'admin' => ['manage_targets', 'manage_users', 'view_leaks', 'manage_alerts', 'download_evidence', 'use_api', 'view_billing'],
        'analyst' => ['view_leaks', 'manage_targets', 'manage_alerts', 'download_evidence'],
        'viewer' => ['view_leaks'],
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar_path',
        'two_factor_secret',
        'two_factor_confirmed_at',
        'two_factor_recovery_codes',
        'locale',
        'timezone',
        'last_login_at',
        'last_login_ip_hash',
        'is_platform_admin',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'two_factor_confirmed_at' => 'datetime',
        'last_login_at' => 'datetime',
        'is_platform_admin' => 'boolean',
    ];

    /**
     * =====================================================
     * FILAMENT MULTITENANCY
     * =====================================================
     */

    /**
     * Determine if the user can access the Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    /**
     * Get the teams this user belongs to.
     */
    public function getTenants(Panel $panel): Collection
    {
        return $this->teams;
    }

    /**
     * Determine if the user can access a specific tenant.
     */
    public function canAccessTenant(\Illuminate\Database\Eloquent\Model $tenant): bool
    {
        return $this->teams()->where('teams.id', $tenant->id)->exists();
    }

    /**
     * =====================================================
     * RELATIONSHIPS
     * =====================================================
     */

    /**
     * Get all teams this user belongs to (via pivot).
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_user')
            ->withPivot('role', 'invited_at', 'accepted_at', 'invited_by')
            ->withTimestamps();
    }

    /**
     * Get searches performed by this user.
     */
    public function searches(): HasMany
    {
        return $this->hasMany(Search::class);
    }

    /**
     * Get audit logs for this user.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Get notification preferences for this user.
     */
    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    /**
     * Get API tokens for this user.
     */
    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    /**
     * Get leaks reviewed by this user.
     */
    public function reviewedLeaks(): HasMany
    {
        return $this->hasMany(Leak::class, 'reviewed_by');
    }

    /**
     * =====================================================
     * ACCESSORS
     * =====================================================
     */

    /**
     * Get the current team from session/request context.
     */
    public function currentTeam(): ?Team
    {
        $teamId = session('current_team_id') ?? request()->get('team');
        
        if ($teamId) {
            return Cache::remember("user:{$this->id}:team:{$teamId}", 60, function () use ($teamId) {
                return $this->teams()->where('teams.id', $teamId)->first();
            });
        }

        // Return first team as default
        return $this->teams()->first();
    }

    /**
     * Get avatar URL.
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar_path) {
            return \Storage::disk('s3')->temporaryUrl($this->avatar_path, now()->addMinutes(15));
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&color=7F9CF5&background=EBF4FF';
    }

    /**
     * Check if 2FA is enabled.
     */
    public function getHasTwoFactorEnabledAttribute(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * =====================================================
     * ROLE & PERMISSION METHODS
     * =====================================================
     */

    /**
     * Get the user's role on a specific team.
     */
    public function getRoleOnTeam(Team $team): ?string
    {
        $pivot = $this->teams()->where('teams.id', $team->id)->first()?->pivot;
        return $pivot?->role;
    }

    /**
     * Check if user is owner of a specific team.
     */
    public function isOwnerOf(Team $team): bool
    {
        return $this->getRoleOnTeam($team) === 'owner';
    }

    /**
     * Check if user is admin of a specific team.
     */
    public function isAdminOf(Team $team): bool
    {
        $role = $this->getRoleOnTeam($team);
        return in_array($role, ['owner', 'admin']);
    }

    /**
     * Check if user has a specific permission on a team.
     */
    public function hasPermission(string $action, ?Team $team = null): bool
    {
        // Platform admins have all permissions
        if ($this->is_platform_admin) {
            return true;
        }

        $team = $team ?? $this->currentTeam();
        if (!$team) {
            return false;
        }

        $role = $this->getRoleOnTeam($team);
        if (!$role) {
            return false;
        }

        $permissions = self::PERMISSION_MATRIX[$role] ?? [];

        // Owner has all permissions
        if (in_array('*', $permissions)) {
            return true;
        }

        return in_array($action, $permissions);
    }

    /**
     * Check if user is a super admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->is_platform_admin;
    }

    /**
     * =====================================================
     * TWO-FACTOR AUTHENTICATION
     * =====================================================
     */

    /**
     * Enable two-factor authentication.
     */
    public function enableTwoFactor(): array
    {
        $google2fa = new Google2FA();
        
        $secret = $google2fa->generateSecretKey();
        $recoveryCodes = $this->generateRecoveryCodes();

        $this->two_factor_secret = Crypt::encrypt($secret);
        $this->two_factor_recovery_codes = Crypt::encrypt(json_encode($recoveryCodes));
        $this->save();

        return [
            'secret' => $secret,
            'qr_code_url' => $google2fa->getQRCodeUrl(
                config('app.name'),
                $this->email,
                $secret
            ),
            'recovery_codes' => $recoveryCodes,
        ];
    }

    /**
     * Verify and confirm two-factor authentication.
     */
    public function verifyTwoFactor(string $code): bool
    {
        if (!$this->two_factor_secret) {
            return false;
        }

        $google2fa = new Google2FA();
        $secret = Crypt::decrypt($this->two_factor_secret);

        $isValid = $google2fa->verifyKey($secret, $code);

        if ($isValid && !$this->two_factor_confirmed_at) {
            $this->two_factor_confirmed_at = now();
            $this->save();
        }

        return $isValid;
    }

    /**
     * Disable two-factor authentication.
     */
    public function disableTwoFactor(): void
    {
        $this->two_factor_secret = null;
        $this->two_factor_confirmed_at = null;
        $this->two_factor_recovery_codes = null;
        $this->save();
    }

    /**
     * Generate recovery codes.
     */
    protected function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = Str::random(10);
        }
        return $codes;
    }

    /**
     * Verify recovery code.
     */
    public function verifyRecoveryCode(string $code): bool
    {
        if (!$this->two_factor_recovery_codes) {
            return false;
        }

        $codes = json_decode(Crypt::decrypt($this->two_factor_recovery_codes), true);
        
        if (($key = array_search($code, $codes)) !== false) {
            // Remove used recovery code
            unset($codes[$key]);
            $this->two_factor_recovery_codes = Crypt::encrypt(json_encode(array_values($codes)));
            $this->save();
            return true;
        }

        return false;
    }

    /**
     * =====================================================
     * LOGIN TRACKING
     * =====================================================
     */

    /**
     * Record a successful login.
     */
    public function recordLogin(string $ipAddress): void
    {
        $this->last_login_at = now();
        $this->last_login_ip_hash = hash('sha256', $ipAddress);
        $this->save();
    }
}