<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Leak;
use App\Models\LeakAttachment;
use App\Models\LeakSnapshot;
use App\Models\Search;
use App\Models\User;
use App\Services\Security\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Data Purge Command
 * 
 * Purges expired data for GDPR compliance:
 * - Old evidence packages (7 days)
 * - Inactive accounts (180 days)
 * - Soft-deleted records (30 days)
 * - Expired audit logs (retention period)
 */
class DataPurgeCommand extends Command
{
    protected $signature = 'data:purge 
                            {--dry-run : Show what would be deleted without actually deleting}
                            {--force : Force deletion without confirmation}
                            {--type= : Specific data type to purge (evidence, users, audit, all)}';

    protected $description = 'Purge expired data for GDPR compliance';

    protected AuditLogger $auditLogger;

    public function handle(AuditLogger $auditLogger): int
    {
        $this->auditLogger = $auditLogger;
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');
        $type = $this->option('type') ?? 'all';

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No data will be actually deleted');
            $this->newLine();
        }

        if (!$force && !$dryRun && !$this->confirm('This will permanently delete data. Continue?')) {
            $this->info('Operation cancelled.');
            return 0;
        }

        $stats = [];

        // Purge evidence packages
        if ($type === 'all' || $type === 'evidence') {
            $stats['evidence'] = $this->purgeEvidencePackages($dryRun);
        }

        // Purge old evidence attachments
        if ($type === 'all' || $type === 'evidence') {
            $stats['attachments'] = $this->purgeAttachments($dryRun);
        }

        // Purge inactive free accounts
        if ($type === 'all' || $type === 'users') {
            $stats['users'] = $this->purgeInactiveUsers($dryRun);
        }

        // Purge soft-deleted records
        if ($type === 'all' || $type === 'soft-deleted') {
            $stats['soft_deleted'] = $this->purgeSoftDeleted($dryRun);
        }

        // Purge expired audit logs
        if ($type === 'all' || $type === 'audit') {
            $stats['audit'] = $this->purgeAuditLogs($dryRun);
        }

        // Purge old search history
        if ($type === 'all' || $type === 'search') {
            $stats['search'] = $this->purgeSearchHistory($dryRun);
        }

        // Purge old leak snapshots
        if ($type === 'all' || $type === 'snapshots') {
            $stats['snapshots'] = $this->purgeLeakSnapshots($dryRun);
        }

        // Display summary
        $this->newLine();
        $this->info('Data Purge Summary:');
        $this->table(
            ['Data Type', 'Records Affected'],
            collect($stats)->map(fn($count, $type) => [$type, $count])
        );

        // Log the purge operation
        if (!$dryRun) {
            $this->auditLogger->logSecurityEvent('data.purge', $stats, 'warning');
        }

        return 0;
    }

    /**
     * Purge old evidence packages
     */
    protected function purgeEvidencePackages(bool $dryRun): int
    {
        $expiryDays = config('darkexposure.evidence.expiry_days', 7);
        $cutoffDate = now()->subDays($expiryDays);

        $query = Leak::where('created_at', '<', $cutoffDate)
            ->whereNotNull('evidence_package_path');

        $count = $query->count();

        if ($count > 0) {
            $this->info("Found {$count} evidence packages older than {$expiryDays} days");

            if (!$dryRun) {
                $leaks = $query->get();
                
                foreach ($leaks as $leak) {
                    if ($leak->evidence_package_path) {
                        Storage::delete($leak->evidence_package_path);
                        $leak->evidence_package_path = null;
                        $leak->evidence_package_generated_at = null;
                        $leak->save();
                    }
                }
            }
        }

        return $count;
    }

    /**
     * Purge old leak attachments
     */
    protected function purgeAttachments(bool $dryRun): int
    {
        $retentionDays = config('security.compliance.gdpr.data_retention_days', 90);
        $cutoffDate = now()->subDays($retentionDays);

        $query = LeakAttachment::where('created_at', '<', $cutoffDate);

        $count = $query->count();

        if ($count > 0) {
            $this->info("Found {$count} attachments older than {$retentionDays} days");

            if (!$dryRun) {
                $attachments = $query->get();
                
                foreach ($attachments as $attachment) {
                    if ($attachment->file_path) {
                        Storage::delete($attachment->file_path);
                    }
                    $attachment->delete();
                }
            }
        }

        return $count;
    }

    /**
     * Purge inactive free accounts
     */
    protected function purgeInactiveUsers(bool $dryRun): int
    {
        $inactiveDays = 180;
        $cutoffDate = now()->subDays($inactiveDays);

        $query = User::whereHas('teams', function ($q) {
            $q->where('tier', 'free');
        })->where('last_login_at', '<', $cutoffDate)
          ->whereNull('deleted_at');

        $count = $query->count();

        if ($count > 0) {
            $this->info("Found {$count} inactive free accounts (no login in {$inactiveDays} days)");

            if (!$dryRun) {
                foreach ($query->get() as $user) {
                    // Anonymize before deletion for GDPR
                    $user->email = 'deleted-' . $user->id . '@deleted.darkexposure';
                    $user->name = 'Deleted User';
                    $user->password = '';
                    $user->two_factor_secret = null;
                    $user->two_factor_recovery_codes = null;
                    $user->remember_token = null;
                    $user->save();
                    
                    $user->delete();
                }
            }
        }

        return $count;
    }

    /**
     * Purge soft-deleted records permanently
     */
    protected function purgeSoftDeleted(bool $dryRun): int
    {
        $retentionDays = 30;
        $cutoffDate = now()->subDays($retentionDays);

        $stats = [];

        // Users
        $users = User::onlyTrashed()->where('deleted_at', '<', $cutoffDate);
        $stats['users'] = $users->count();
        if (!$dryRun && $stats['users'] > 0) {
            $users->forceDelete();
        }

        // Teams
        $teams = \App\Models\Team::onlyTrashed()->where('deleted_at', '<', $cutoffDate);
        $stats['teams'] = $teams->count();
        if (!$dryRun && $stats['teams'] > 0) {
            $teams->forceDelete();
        }

        // Targets
        $targets = \App\Models\Target::onlyTrashed()->where('deleted_at', '<', $cutoffDate);
        $stats['targets'] = $targets->count();
        if (!$dryRun && $stats['targets'] > 0) {
            $targets->forceDelete();
        }

        $total = array_sum($stats);

        if ($total > 0) {
            $this->info("Found {$total} soft-deleted records older than {$retentionDays} days");
            foreach ($stats as $type => $count) {
                if ($count > 0) {
                    $this->line("  - {$type}: {$count}");
                }
            }
        }

        return $total;
    }

    /**
     * Purge old audit logs
     */
    protected function purgeAuditLogs(bool $dryRun): int
    {
        $retentionDays = config('security.audit.retention_days', 365);
        $legalHoldYears = config('security.audit.legal_hold_retention_years', 7);
        $cutoffDate = now()->subDays($retentionDays);

        $query = AuditLog::where('created_at', '<', $cutoffDate)
            ->where('severity', '!=', 'critical'); // Keep critical logs longer

        $count = $query->count();

        if ($count > 0) {
            $this->info("Found {$count} audit logs older than {$retentionDays} days");

            if (!$dryRun) {
                // Archive before deletion
                $this->archiveAuditLogs($query->get());
                $query->delete();
            }
        }

        return $count;
    }

    /**
     * Archive audit logs before deletion
     */
    protected function archiveAuditLogs($logs): void
    {
        $archivePath = 'audit-archives/audit-' . date('Y-m-d-His') . '.json';
        $data = $logs->map(fn($log) => [
            'id' => $log->id,
            'user_id' => $log->user_id,
            'action' => $log->action,
            'created_at' => $log->created_at->toIso8601String(),
        ])->toJson(JSON_PRETTY_PRINT);

        Storage::put($archivePath, $data);
        
        $this->line("  Archived to: {$archivePath}");
    }

    /**
     * Purge old search history
     */
    protected function purgeSearchHistory(bool $dryRun): int
    {
        $retentionDays = config('security.compliance.gdpr.data_retention_days', 90);
        $cutoffDate = now()->subDays($retentionDays);

        $query = Search::where('created_at', '<', $cutoffDate);

        $count = $query->count();

        if ($count > 0) {
            $this->info("Found {$count} search records older than {$retentionDays} days");

            if (!$dryRun) {
                $query->delete();
            }
        }

        return $count;
    }

    /**
     * Purge old leak snapshots
     */
    protected function purgeLeakSnapshots(bool $dryRun): int
    {
        $retentionDays = config('security.compliance.gdpr.data_retention_days', 90);
        $cutoffDate = now()->subDays($retentionDays);

        $query = LeakSnapshot::where('created_at', '<', $cutoffDate);

        $count = $query->count();

        if ($count > 0) {
            $this->info("Found {$count} leak snapshots older than {$retentionDays} days");

            if (!$dryRun) {
                $query->delete();
            }
        }

        return $count;
    }
}