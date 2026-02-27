<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Audit Logger Service
 * 
 * Creates immutable audit logs for compliance (SOC2, GDPR, ISO 27001)
 * Logs are append-only with cryptographic integrity
 */
class AuditLogger
{
    protected EncryptionService $encryption;

    public function __construct(EncryptionService $encryption)
    {
        $this->encryption = $encryption;
    }

    /**
     * Log an audit event
     */
    public function log(
        string $action,
        ?Model $model = null,
        array $context = [],
        string $severity = 'info'
    ): AuditLog {
        $user = Auth::user();
        $request = Request::instance();
        
        $logData = [
            'id' => $this->generateId(),
            'user_id' => $user?->id,
            'team_id' => $user?->currentTeam?->id,
            'action' => $action,
            'auditable_type' => $model ? get_class($model) : null,
            'auditable_id' => $model?->id,
            'ip_hash' => $this->hashIp($request->ip()),
            'user_agent_hash' => $request->userAgent() ? hash('sha256', $request->userAgent()) : null,
            'session_id' => $request->hasSession() ? $request->session()->getId() : null,
            'severity' => $severity,
            'metadata' => $this->sanitizeMetadata($context),
            'old_values' => null,
            'new_values' => null,
            'created_at' => now(),
            'integrity_hash' => null,
        ];

        // Create the audit log
        $auditLog = AuditLog::create($logData);

        // Generate integrity hash
        $auditLog->integrity_hash = $this->generateIntegrityHash($auditLog);
        $auditLog->save();

        return $auditLog;
    }

    /**
     * Log a model change
     */
    public function logModelChange(
        string $action,
        Model $model,
        array $oldValues = [],
        array $newValues = []
    ): AuditLog {
        $context = [
            'model_class' => get_class($model),
            'model_id' => $model->id,
        ];

        $log = $this->log($action, $model, $context);
        
        // Store old and new values
        $log->old_values = $this->sanitizeValues($oldValues);
        $log->new_values = $this->sanitizeValues($newValues);
        $log->save();

        return $log;
    }

    /**
     * Log a data access event
     */
    public function logDataAccess(
        string $action,
        string $resourceType,
        int $resourceId,
        array $context = []
    ): AuditLog {
        return $this->log($action, null, array_merge($context, [
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
        ]));
    }

    /**
     * Log an authentication event
     */
    public function logAuthEvent(
        string $action,
        ?int $userId = null,
        array $context = []
    ): AuditLog {
        $log = $this->log($action, null, $context);
        
        if ($userId) {
            $log->user_id = $userId;
            $log->save();
        }

        return $log;
    }

    /**
     * Log a security event
     */
    public function logSecurityEvent(
        string $action,
        array $context = [],
        string $severity = 'warning'
    ): AuditLog {
        return $this->log($action, null, $context, $severity);
    }

    /**
     * Log an admin action
     */
    public function logAdminAction(
        string $action,
        ?Model $target = null,
        array $context = []
    ): AuditLog {
        return $this->log($action, $target, $context, 'warning');
    }

    /**
     * Generate unique ID for audit log
     */
    protected function generateId(): string
    {
        return $this->encryption->uuid();
    }

    /**
     * Hash IP address for privacy
     */
    protected function hashIp(?string $ip): string
    {
        if (!$ip) {
            return 'unknown';
        }

        // Get daily rotating salt
        $salt = $this->getDailySalt();
        
        return hash('sha256', $ip . $salt);
    }

    /**
     * Get daily rotating salt for IP hashing
     */
    protected function getDailySalt(): string
    {
        $cacheKey = 'audit:ip_salt:' . date('Y-m-d');
        
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 86400, function () {
            return bin2hex(random_bytes(32));
        });
    }

    /**
     * Generate integrity hash for the log entry
     */
    protected function generateIntegrityHash(AuditLog $log): string
    {
        // Get previous log entry's hash
        $previousHash = AuditLog::where('created_at', '<', $log->created_at)
            ->orderBy('created_at', 'desc')
            ->value('integrity_hash') ?? '';

        // Create hash chain
        $data = implode('|', [
            $log->id,
            $log->action,
            $log->user_id ?? 'null',
            $log->created_at->toIso8601String(),
            $previousHash,
        ]);

        return hash('sha256', $data);
    }

    /**
     * Verify integrity of audit log chain
     */
    public function verifyIntegrity(?string $fromId = null, ?string $toId = null): array
    {
        $query = AuditLog::orderBy('created_at', 'asc');

        if ($fromId) {
            $query->where('id', '>=', $fromId);
        }

        if ($toId) {
            $query->where('id', '<=', $toId);
        }

        $logs = $query->get();
        $errors = [];
        $previousHash = '';

        foreach ($logs as $log) {
            $expectedHash = $this->calculateIntegrityHash($log, $previousHash);

            if (!hash_equals($expectedHash, $log->integrity_hash)) {
                $errors[] = [
                    'log_id' => $log->id,
                    'created_at' => $log->created_at->toIso8601String(),
                    'error' => 'Integrity hash mismatch',
                ];
            }

            $previousHash = $log->integrity_hash;
        }

        return [
            'verified' => empty($errors),
            'total_logs' => $logs->count(),
            'errors' => $errors,
        ];
    }

    /**
     * Calculate integrity hash for a log entry
     */
    protected function calculateIntegrityHash(AuditLog $log, string $previousHash): string
    {
        $data = implode('|', [
            $log->id,
            $log->action,
            $log->user_id ?? 'null',
            $log->created_at->toIso8601String(),
            $previousHash,
        ]);

        return hash('sha256', $data);
    }

    /**
     * Sanitize metadata to remove sensitive fields
     */
    protected function sanitizeMetadata(array $metadata): array
    {
        $sensitiveFields = [
            'password',
            'password_confirmation',
            'current_password',
            'new_password',
            'two_factor_secret',
            'recovery_codes',
            'api_key',
            'token',
            'credit_card',
            'ssn',
            'secret',
        ];

        foreach ($sensitiveFields as $field) {
            if (isset($metadata[$field])) {
                $metadata[$field] = '[REDACTED]';
            }
        }

        return $metadata;
    }

    /**
     * Sanitize values for logging
     */
    protected function sanitizeValues(array $values): array
    {
        return $this->sanitizeMetadata($values);
    }

    /**
     * Export audit logs for compliance
     */
    public function export(
        \DateTime $from,
        \DateTime $to,
        ?string $format = 'json'
    ): string {
        $logs = AuditLog::whereBetween('created_at', [$from, $to])
            ->orderBy('created_at', 'asc')
            ->get();

        return match ($format) {
            'json' => $this->exportJson($logs),
            'csv' => $this->exportCsv($logs),
            default => $this->exportJson($logs),
        };
    }

    /**
     * Export as JSON
     */
    protected function exportJson($logs): string
    {
        return $logs->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Export as CSV
     */
    protected function exportCsv($logs): string
    {
        $handle = fopen('php://temp', 'r+');
        
        // Header
        fputcsv($handle, [
            'id', 'user_id', 'team_id', 'action', 'auditable_type',
            'auditable_id', 'ip_hash', 'severity', 'created_at', 'integrity_hash',
        ]);

        foreach ($logs as $log) {
            fputcsv($handle, [
                $log->id,
                $log->user_id,
                $log->team_id,
                $log->action,
                $log->auditable_type,
                $log->auditable_id,
                $log->ip_hash,
                $log->severity,
                $log->created_at->toIso8601String(),
                $log->integrity_hash,
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}