<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Models\User;
use App\Models\Team;
use App\Models\Leak;
use App\Notifications\Compliance\BreachNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/**
 * Incident Response Service
 * 
 * Automates incident response procedures for:
 * - Breach detection and classification
 * - GDPR 72-hour notification requirement
 * - Evidence preservation
 * - Communication automation
 */
class IncidentResponseService
{
    protected AuditLogger $auditLogger;

    public function __construct(AuditLogger $auditLogger)
    {
        $this->auditLogger = $auditLogger;
    }

    /**
     * Report and handle a security incident
     */
    public function handleIncident(
        string $type,
        string $severity,
        array $details,
        ?array $affectedUsers = null
    ): array {
        $incidentId = $this->generateIncidentId();
        
        // Log the incident
        $this->auditLogger->logSecurityEvent(
            "incident.{$type}",
            array_merge($details, [
                'incident_id' => $incidentId,
                'severity' => $severity,
            ]),
            $severity
        );

        // Store incident details
        $incident = [
            'id' => $incidentId,
            'type' => $type,
            'severity' => $severity,
            'details' => $details,
            'affected_users' => $affectedUsers ? count($affectedUsers) : 0,
            'status' => 'open',
            'created_at' => now()->toIso8601String(),
            'timeline' => [
                ['action' => 'incident_created', 'timestamp' => now()->toIso8601String()],
            ],
        ];

        Cache::put("incident:{$incidentId}", $incident, now()->addYears(7));

        // Trigger response based on severity
        $this->triggerResponse($incident, $affectedUsers);

        return $incident;
    }

    /**
     * Trigger appropriate response based on severity
     */
    protected function triggerResponse(array $incident, ?array $affectedUsers): void
    {
        $severity = $incident['severity'];

        // Notify appropriate parties
        $this->notifyStakeholders($incident, $severity);

        // For high/critical severity, initiate breach notification procedure
        if (in_array($severity, ['high', 'critical'], true)) {
            $this->initiateBreachNotification($incident, $affectedUsers);
        }

        // Preserve evidence
        $this->preserveEvidence($incident);
    }

    /**
     * Notify stakeholders based on severity
     */
    protected function notifyStakeholders(array $incident, string $severity): void
    {
        $escalationMatrix = config('security.incident_response.escalation_matrix', []);
        $stakeholders = $escalationMatrix[$severity] ?? [];

        foreach ($stakeholders as $stakeholder) {
            $this->notifyStakeholder($stakeholder, $incident);
        }
    }

    /**
     * Notify a specific stakeholder
     */
    protected function notifyStakeholder(string $stakeholder, array $incident): void
    {
        $channels = config('security.incident_response.notification_channels', []);
        
        // In production, this would route to appropriate notification channels
        Log::channel('security')->alert('Security incident notification', [
            'stakeholder' => $stakeholder,
            'incident_id' => $incident['id'],
            'type' => $incident['type'],
            'severity' => $incident['severity'],
        ]);
    }

    /**
     * Initiate GDPR breach notification procedure
     */
    protected function initiateBreachNotification(array $incident, ?array $affectedUsers): void
    {
        // GDPR Article 33: Notify supervisory authority within 72 hours
        $this->scheduleAuthorityNotification($incident);

        // GDPR Article 34: Notify affected individuals if high risk
        if ($incident['severity'] === 'critical' && $affectedUsers) {
            $this->notifyAffectedUsers($incident, $affectedUsers);
        }

        // Log breach notification initiation
        $this->auditLogger->logSecurityEvent(
            'breach.notification_initiated',
            [
                'incident_id' => $incident['id'],
                'notification_deadline' => now()->addHours(72)->toIso8601String(),
                'affected_users_count' => count($affectedUsers ?? []),
            ],
            'critical'
        );
    }

    /**
     * Schedule notification to supervisory authority
     */
    protected function scheduleAuthorityNotification(array $incident): void
    {
        $deadline = now()->addHours(72);
        
        // Store notification task
        Cache::put("breach_notification:authority:{$incident['id']}", [
            'incident_id' => $incident['id'],
            'scheduled_for' => $deadline->toIso8601String(),
            'status' => 'pending',
        ], $deadline);

        // In production, this would trigger a job to send the notification
        Log::channel('security')->critical('Breach notification scheduled for supervisory authority', [
            'incident_id' => $incident['id'],
            'deadline' => $deadline->toIso8601String(),
        ]);
    }

    /**
     * Notify affected users of a breach
     */
    protected function notifyAffectedUsers(array $incident, array $affectedUsers): void
    {
        foreach ($affectedUsers as $userData) {
            $user = User::find($userData['id'] ?? $userData['user_id'] ?? null);
            
            if ($user) {
                // Queue notification
                $user->notify(new BreachNotification($incident, $userData));
            }
        }

        $this->auditLogger->logSecurityEvent(
            'breach.users_notified',
            [
                'incident_id' => $incident['id'],
                'users_notified' => count($affectedUsers),
            ],
            'critical'
        );
    }

    /**
     * Preserve evidence for investigation
     */
    protected function preserveEvidence(array $incident): void
    {
        // Create evidence package
        $evidenceId = $this->generateEvidenceId();
        
        $evidence = [
            'id' => $evidenceId,
            'incident_id' => $incident['id'],
            'timestamp' => now()->toIso8601String(),
            'preserved_data' => [
                'incident_details' => $incident,
                'system_state' => $this->captureSystemState(),
            ],
        ];

        // Store evidence (would go to secure, write-once storage in production)
        Cache::put("evidence:{$evidenceId}", $evidence, now()->addYears(7));
        Cache::put("incident_evidence:{$incident['id']}", $evidenceId, now()->addYears(7));

        Log::channel('security')->info('Evidence preserved for incident', [
            'incident_id' => $incident['id'],
            'evidence_id' => $evidenceId,
        ]);
    }

    /**
     * Capture current system state for evidence
     */
    protected function captureSystemState(): array
    {
        return [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'timestamp' => now()->toIso8601String(),
            'environment' => app()->environment(),
            // Would capture more system state in production
        ];
    }

    /**
     * Generate unique incident ID
     */
    protected function generateIncidentId(): string
    {
        return 'INC-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    /**
     * Generate unique evidence ID
     */
    protected function generateEvidenceId(): string
    {
        return 'EV-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    /**
     * Get incident by ID
     */
    public function getIncident(string $incidentId): ?array
    {
        return Cache::get("incident:{$incidentId}");
    }

    /**
     * Update incident status
     */
    public function updateIncidentStatus(string $incidentId, string $status, string $note = ''): bool
    {
        $incident = $this->getIncident($incidentId);
        
        if (!$incident) {
            return false;
        }

        $incident['status'] = $status;
        $incident['timeline'][] = [
            'action' => "status_changed_to_{$status}",
            'note' => $note,
            'timestamp' => now()->toIso8601String(),
        ];

        Cache::put("incident:{$incidentId}", $incident, now()->addYears(7));

        $this->auditLogger->logSecurityEvent(
            'incident.status_updated',
            [
                'incident_id' => $incidentId,
                'new_status' => $status,
                'note' => $note,
            ]
        );

        return true;
    }

    /**
     * Assess severity of a leak/breach
     */
    public function assessSeverity(Leak $leak): string
    {
        $riskScore = $leak->risk_score ?? 0;
        
        return match (true) {
            $riskScore >= 90 => 'critical',
            $riskScore >= 70 => 'high',
            $riskScore >= 50 => 'medium',
            default => 'low',
        };
    }

    /**
     * Check if breach notification is required
     */
    public function isBreachNotificationRequired(array $incident): bool
    {
        // Check if incident involves personal data
        $involvesPersonalData = $incident['details']['involves_personal_data'] ?? false;
        
        // Check severity
        $isHighSeverity = in_array($incident['severity'], ['high', 'critical'], true);

        return $involvesPersonalData && $isHighSeverity;
    }

    /**
     * Generate incident report
     */
    public function generateReport(string $incidentId): array
    {
        $incident = $this->getIncident($incidentId);
        
        if (!$incident) {
            return ['error' => 'Incident not found'];
        }

        $evidenceId = Cache::get("incident_evidence:{$incidentId}");
        $evidence = $evidenceId ? Cache::get("evidence:{$evidenceId}") : null;

        return [
            'incident' => $incident,
            'evidence' => $evidence,
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Test incident response (for drills)
     */
    public function testIncidentResponse(): array
    {
        $testIncident = $this->handleIncident(
            'test.drill',
            'low',
            ['description' => 'Incident response drill'],
            []
        );

        // Mark as test
        $this->updateIncidentStatus($testIncident['id'], 'test_completed', 'Incident response drill completed');

        return [
            'success' => true,
            'incident_id' => $testIncident['id'],
            'response_time_ms' => 0, // Would measure actual response time
        ];
    }
}