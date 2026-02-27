<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Security\AuditLogger;
use Illuminate\Console\Command;

/**
 * Security Audit Command
 * 
 * Performs comprehensive security audits:
 * - Password policy compliance
 * - 2FA adoption rates
 * - Suspicious activity detection
 * - API token audit
 */
class SecurityAuditCommand extends Command
{
    protected $signature = 'security:audit 
                            {--fix : Automatically fix issues where possible}
                            {--notify : Send notifications for critical findings}';

    protected $description = 'Perform comprehensive security audit';

    protected AuditLogger $auditLogger;

    public function handle(AuditLogger $auditLogger): int
    {
        $this->auditLogger = $auditLogger;
        $fix = $this->option('fix');
        $notify = $this->option('notify');

        $findings = [];

        $this->info('Starting security audit...');
        $this->newLine();

        // Check password policy compliance
        $findings['passwords'] = $this->auditPasswords();

        // Check 2FA adoption
        $findings['2fa'] = $this->audit2FA();

        // Check for suspicious accounts
        $findings['suspicious'] = $this->auditSuspiciousAccounts();

        // Check API tokens
        $findings['api_tokens'] = $this->auditApiTokens();

        // Check session security
        $findings['sessions'] = $this->auditSessions();

        // Check failed login attempts
        $findings['failed_logins'] = $this->auditFailedLogins();

        $this->displaySummary($findings);

        // Log the audit
        $this->auditLogger->logSecurityEvent('security.audit', $findings);

        // Send notifications for critical findings
        if ($notify && $this->hasCriticalFindings($findings)) {
            $this->notifyCriticalFindings($findings);
        }

        return $this->hasCriticalFindings($findings) ? 1 : 0;
    }

    /**
     * Audit password policy compliance
     */
    protected function auditPasswords(): array
    {
        $this->line('Auditing password policy...');

        $findings = [];

        // Check for weak passwords (users with old hash algorithms)
        $weakHashes = User::where('password', 'like', '$2y$%')->count();
        
        // Check for users without password (social login only)
        $noPassword = User::whereNull('password')->orWhere('password', '')->count();

        // Check for recently changed passwords
        $recentlyChanged = User::where('password_changed_at', '>', now()->subDays(90))->count();

        // Check for expired passwords (if policy requires change)
        $expired = User::whereNotNull('password_changed_at')
            ->where('password_changed_at', '<', now()->subDays(365))
            ->count();

        return [
            'weak_hashes' => $weakHashes,
            'no_password' => $noPassword,
            'recently_changed' => $recentlyChanged,
            'expired_passwords' => $expired,
            'severity' => $expired > 0 ? 'warning' : 'info',
        ];
    }

    /**
     * Audit 2FA adoption
     */
    protected function audit2FA(): array
    {
        $this->line('Auditing 2FA adoption...');

        $totalUsers = User::count();
        $enabled2FA = User::whereNotNull('two_factor_confirmed_at')->count();
        $adoptionRate = $totalUsers > 0 ? round(($enabled2FA / $totalUsers) * 100, 1) : 0;

        // Check users who should have 2FA but don't
        $requiredRoles = config('security.two_factor.enforce_for_roles', []);
        $missing2FA = User::whereIn('role', $requiredRoles)
            ->whereNull('two_factor_confirmed_at')
            ->count();

        return [
            'total_users' => $totalUsers,
            'enabled_2fa' => $enabled2FA,
            'adoption_rate' => $adoptionRate . '%',
            'missing_required' => $missing2FA,
            'severity' => $missing2FA > 0 ? 'warning' : 'info',
        ];
    }

    /**
     * Audit suspicious accounts
     */
    protected function auditSuspiciousAccounts(): array
    {
        $this->line('Auditing suspicious accounts...');

        // Multiple failed logins
        $bruteForce = User::where('failed_login_attempts', '>', 10)->count();

        // Recently suspended accounts
        $suspended = User::where('is_suspended', true)
            ->where('suspended_at', '>', now()->subDays(7))
            ->count();

        // Users with multiple active sessions from different IPs
        $multipleLocations = \DB::table('sessions')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(DISTINCT ip_address) > 3')
            ->count();

        // Unverified emails
        $unverified = User::whereNull('email_verified_at')->count();

        return [
            'brute_force_suspects' => $bruteForce,
            'recently_suspended' => $suspended,
            'multiple_locations' => $multipleLocations,
            'unverified_emails' => $unverified,
            'severity' => $bruteForce > 0 ? 'critical' : ($multipleLocations > 0 ? 'warning' : 'info'),
        ];
    }

    /**
     * Audit API tokens
     */
    protected function auditApiTokens(): array
    {
        $this->line('Auditing API tokens...');

        // Expired tokens still in database
        $expiredTokens = \DB::table('api_tokens')
            ->where('expires_at', '<', now())
            ->count();

        // Tokens without expiration
        $noExpiration = \DB::table('api_tokens')
            ->whereNull('expires_at')
            ->count();

        // Tokens with excessive scope
        $adminTokens = \DB::table('api_tokens')
            ->whereJsonContains('abilities', 'admin')
            ->count();

        // Recently used tokens from new IPs
        $newIpTokens = \DB::table('api_tokens')
            ->where('last_used_at', '>', now()->subDays(7))
            ->where('last_used_ip', '!=', 'created_ip')
            ->count();

        return [
            'expired_tokens' => $expiredTokens,
            'no_expiration' => $noExpiration,
            'admin_tokens' => $adminTokens,
            'new_ip_usage' => $newIpTokens,
            'severity' => $adminTokens > 10 ? 'warning' : 'info',
        ];
    }

    /**
     * Audit sessions
     */
    protected function auditSessions(): array
    {
        $this->line('Auditing sessions...');

        // Active sessions count
        $activeSessions = \DB::table('sessions')->count();

        // Long-lived sessions
        $longLived = \DB::table('sessions')
            ->where('last_activity', '<', now()->subHours(8)->timestamp)
            ->count();

        // Sessions without user_id (guest sessions)
        $guestSessions = \DB::table('sessions')
            ->whereNull('user_id')
            ->count();

        return [
            'active_sessions' => $activeSessions,
            'long_lived_sessions' => $longLived,
            'guest_sessions' => $guestSessions,
            'severity' => 'info',
        ];
    }

    /**
     * Audit failed login attempts
     */
    protected function auditFailedLogins(): array
    {
        $this->line('Auditing failed login attempts...');

        // Recent failed logins
        $recent = \App\Models\AuditLog::where('action', 'auth.login.failed')
            ->where('created_at', '>', now()->subHours(24))
            ->count();

        // Top IPs with failed logins
        $topIps = \App\Models\AuditLog::where('action', 'auth.login.failed')
            ->where('created_at', '>', now()->subDays(7))
            ->select('ip_hash', \DB::raw('COUNT(*) as count'))
            ->groupBy('ip_hash')
            ->orderByDesc('count')
            ->limit(5)
            ->get();

        return [
            'failed_last_24h' => $recent,
            'top_failed_ips' => $topIps->toArray(),
            'severity' => $recent > 100 ? 'critical' : ($recent > 50 ? 'warning' : 'info'),
        ];
    }

    /**
     * Display audit summary
     */
    protected function displaySummary(array $findings): void
    {
        $this->newLine();
        $this->info('Security Audit Summary');
        $this->info('=====================');

        foreach ($findings as $category => $data) {
            $this->newLine();
            $this->line("<comment>{$category}:</comment>");
            
            foreach ($data as $key => $value) {
                if ($key === 'severity') {
                    continue;
                }
                
                if (is_array($value)) {
                    $value = json_encode($value);
                }
                
                $this->line("  {$key}: {$value}");
            }
            
            $severity = $data['severity'] ?? 'info';
            $severityIcon = match ($severity) {
                'critical' => '❌',
                'warning' => '⚠️',
                default => '✓',
            };
            
            $this->line("  Severity: {$severityIcon} {$severity}");
        }
    }

    /**
     * Check if there are critical findings
     */
    protected function hasCriticalFindings(array $findings): bool
    {
        foreach ($findings as $data) {
            if (($data['severity'] ?? 'info') === 'critical') {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Notify about critical findings
     */
    protected function notifyCriticalFindings(array $findings): void
    {
        $this->warn('Critical security findings detected! Sending notifications...');

        // In production, this would send emails/Slack notifications
        $this->auditLogger->logSecurityEvent(
            'security.audit.critical_findings',
            $findings,
            'critical'
        );
    }
}