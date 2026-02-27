<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class SiemService
{
    protected $splunkConfig;
    protected $elkConfig;
    protected $qradarConfig;

    public function __construct()
    {
        $this->splunkConfig = config('services.splunk');
        $this->elkConfig = config('services.elk');
        $this->qradarConfig = config('services.qradar');
    }

    /**
     * Send leak event to SIEM systems
     */
    public function sendLeakEvent(array $leakData): bool
    {
        $event = $this->buildLeakEvent($leakData);
        
        $success = true;
        
        if ($this->splunkConfig['enabled'] ?? false) {
            $success &= $this->sendToSplunk($event);
        }
        
        if ($this->elkConfig['enabled'] ?? false) {
            $success &= $this->sendToELK($event);
        }
        
        if ($this->qradarConfig['enabled'] ?? false) {
            $success &= $this->sendToQRadar($event);
        }

        return (bool) $success;
    }

    /**
     * Send target compromise event to SIEM systems
     */
    public function sendTargetCompromiseEvent(array $targetData): bool
    {
        $event = $this->buildTargetCompromiseEvent($targetData);
        
        $success = true;
        
        if ($this->splunkConfig['enabled'] ?? false) {
            $success &= $this->sendToSplunk($event);
        }
        
        if ($this->elkConfig['enabled'] ?? false) {
            $success &= $this->sendToELK($event);
        }
        
        if ($this->qradarConfig['enabled'] ?? false) {
            $success &= $this->sendToQRadar($event);
        }

        return (bool) $success;
    }

    /**
     * Send alert event to SIEM systems
     */
    public function sendAlertEvent(array $alertData): bool
    {
        $event = $this->buildAlertEvent($alertData);
        
        $success = true;
        
        if ($this->splunkConfig['enabled'] ?? false) {
            $success &= $this->sendToSplunk($event);
        }
        
        if ($this->elkConfig['enabled'] ?? false) {
            $success &= $this->sendToELK($event);
        }
        
        if ($this->qradarConfig['enabled'] ?? false) {
            $success &= $this->sendToQRadar($event);
        }

        return (bool) $success;
    }

    /**
     * Send evidence event to SIEM systems
     */
    public function sendEvidenceEvent(array $evidenceData): bool
    {
        $event = $this->buildEvidenceEvent($evidenceData);
        
        $success = true;
        
        if ($this->splunkConfig['enabled'] ?? false) {
            $success &= $this->sendToSplunk($event);
        }
        
        if ($this->elkConfig['enabled'] ?? false) {
            $success &= $this->sendToELK($event);
        }
        
        if ($this->qradarConfig['enabled'] ?? false) {
            $success &= $this->sendToQRadar($event);
        }

        return (bool) $success;
    }

    /**
     * Send custom security event to SIEM systems
     */
    public function sendCustomEvent(string $eventType, array $eventData): bool
    {
        $event = $this->buildCustomEvent($eventType, $eventData);
        
        $success = true;
        
        if ($this->splunkConfig['enabled'] ?? false) {
            $success &= $this->sendToSplunk($event);
        }
        
        if ($this->elkConfig['enabled'] ?? false) {
            $success &= $this->sendToELK($event);
        }
        
        if ($this->qradarConfig['enabled'] ?? false) {
            $success &= $this->sendToQRadar($event);
        }

        return (bool) $success;
    }

    /**
     * Send event to Splunk via HTTP Event Collector
     */
    public function sendToSplunk(array $event): bool
    {
        if (!$this->splunkConfig['hec_url'] || !$this->splunkConfig['hec_token']) {
            Log::warning('Splunk HEC configuration incomplete');
            return false;
        }

        try {
            $payload = [
                'time' => $event['timestamp'],
                'host' => $event['host'] ?? config('app.url'),
                'source' => $event['source'] ?? 'darkexposure',
                'sourcetype' => $event['sourcetype'] ?? 'darkexposure:security',
                'index' => $event['index'] ?? $this->splunkConfig['default_index'],
                'event' => $event,
            ];

            $response = Http::withHeaders([
                'Authorization' => 'Splunk ' . $this->splunkConfig['hec_token'],
                'Content-Type' => 'application/json',
            ])->post($this->splunkConfig['hec_url'], $payload);

            if ($response->successful()) {
                Log::info('Event sent to Splunk successfully', [
                    'event_type' => $event['event_type'],
                    'event_id' => $event['event_id'],
                ]);
                return true;
            } else {
                Log::error('Failed to send event to Splunk', [
                    'event_type' => $event['event_type'],
                    'error' => $response->body(),
                ]);
                return false;
            }
        } catch (Exception $e) {
            Log::error('Error sending event to Splunk', [
                'event_type' => $event['event_type'],
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send event to ELK Stack via Logstash
     */
    public function sendToELK(array $event): bool
    {
        if (!$this->elkConfig['logstash_url']) {
            Log::warning('ELK Logstash URL not configured');
            return false;
        }

        try {
            $payload = [
                '@timestamp' => $event['timestamp'],
                'type' => 'darkexposure_security_event',
                'event_type' => $event['event_type'],
                'severity' => $event['severity'],
                'source' => $event['source'] ?? 'darkexposure',
                'host' => $event['host'] ?? config('app.url'),
                'message' => $event['message'],
                'data' => $event,
            ];

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($this->elkConfig['logstash_url'], $payload);

            if ($response->successful()) {
                Log::info('Event sent to ELK Stack successfully', [
                    'event_type' => $event['event_type'],
                    'event_id' => $event['event_id'],
                ]);
                return true;
            } else {
                Log::error('Failed to send event to ELK Stack', [
                    'event_type' => $event['event_type'],
                    'error' => $response->body(),
                ]);
                return false;
            }
        } catch (Exception $e) {
            Log::error('Error sending event to ELK Stack', [
                'event_type' => $event['event_type'],
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send event to QRadar via REST API
     */
    public function sendToQRadar(array $event): bool
    {
        if (!$this->qradarConfig['api_url'] || !$this->qradarConfig['api_token']) {
            Log::warning('QRadar API configuration incomplete');
            return false;
        }

        try {
            // Convert event to QRadar format
            $qradarEvent = $this->convertToQRadarFormat($event);
            
            $response = Http::withHeaders([
                'SEC' => $this->qradarConfig['api_token'],
                'Content-Type' => 'application/json',
                'Version' => $this->qradarConfig['api_version'] ?? '12.0',
            ])->post($this->qradarConfig['api_url'] . '/api/siem/offenses', $qradarEvent);

            if ($response->successful()) {
                Log::info('Event sent to QRadar successfully', [
                    'event_type' => $event['event_type'],
                    'offense_id' => $response->json('id'),
                ]);
                return true;
            } else {
                Log::error('Failed to send event to QRadar', [
                    'event_type' => $event['event_type'],
                    'error' => $response->body(),
                ]);
                return false;
            }
        } catch (Exception $e) {
            Log::error('Error sending event to QRadar', [
                'event_type' => $event['event_type'],
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Get SIEM integration status
     */
    public function getIntegrationStatus(): array
    {
        return [
            'enabled' => $this->isAnySiemEnabled(),
            'splunk' => [
                'enabled' => $this->splunkConfig['enabled'] ?? false,
                'configured' => !empty($this->splunkConfig['hec_url']) && !empty($this->splunkConfig['hec_token']),
                'hec_url' => $this->splunkConfig['hec_url'] ? '***' : null,
            ],
            'elk' => [
                'enabled' => $this->elkConfig['enabled'] ?? false,
                'configured' => !empty($this->elkConfig['logstash_url']),
                'logstash_url' => $this->elkConfig['logstash_url'] ? '***' : null,
            ],
            'qradar' => [
                'enabled' => $this->qradarConfig['enabled'] ?? false,
                'configured' => !empty($this->qradarConfig['api_url']) && !empty($this->qradarConfig['api_token']),
                'api_url' => $this->qradarConfig['api_url'] ? '***' : null,
            ],
            'capabilities' => [
                'real_time_events',
                'structured_logging',
                'security_correlation',
                'threat_intelligence',
                'compliance_reporting',
            ],
        ];
    }

    /**
     * Test SIEM integrations
     */
    public function testIntegrations(): array
    {
        $results = [];
        
        if ($this->splunkConfig['enabled'] ?? false) {
            $testEvent = $this->buildTestEvent('splunk_test');
            $results['splunk'] = [
                'success' => $this->sendToSplunk($testEvent),
                'message' => 'Splunk integration test',
            ];
        }
        
        if ($this->elkConfig['enabled'] ?? false) {
            $testEvent = $this->buildTestEvent('elk_test');
            $results['elk'] = [
                'success' => $this->sendToELK($testEvent),
                'message' => 'ELK Stack integration test',
            ];
        }
        
        if ($this->qradarConfig['enabled'] ?? false) {
            $testEvent = $this->buildTestEvent('qradar_test');
            $results['qradar'] = [
                'success' => $this->sendToQRadar($testEvent),
                'message' => 'QRadar integration test',
            ];
        }

        return $results;
    }

    /**
     * Build leak event
     */
    protected function buildLeakEvent(array $leakData): array
    {
        return [
            'event_id' => 'leak_' . ($leakData['id'] ?? uniqid()),
            'event_type' => 'data_leak_detected',
            'timestamp' => now()->toIso8601String(),
            'severity' => $this->getSeverityLevel($leakData['risk_level'] ?? 'MEDIUM'),
            'source' => 'darkexposure',
            'host' => config('app.url'),
            'message' => "Data leak detected: {$leakData['title']}",
            'risk_level' => $leakData['risk_level'] ?? 'UNKNOWN',
            'risk_score' => $leakData['risk_score'] ?? 0,
            'source_forum' => $leakData['source_forum'] ?? 'Unknown',
            'discovered_at' => $leakData['discovered_at'] ?? null,
            'status' => $leakData['status'] ?? 'Unknown',
            'source_url' => $leakData['source_url'] ?? null,
            'leak_data' => $leakData,
        ];
    }

    /**
     * Build target compromise event
     */
    protected function buildTargetCompromiseEvent(array $targetData): array
    {
        return [
            'event_id' => 'target_compromise_' . ($targetData['id'] ?? uniqid()),
            'event_type' => 'target_compromise',
            'timestamp' => now()->toIso8601String(),
            'severity' => $this->getSeverityLevel($this->calculateTargetRiskLevel($targetData)),
            'source' => 'darkexposure',
            'host' => config('app.url'),
            'message' => "Target compromise detected: {$targetData['value']}",
            'target_value' => $targetData['value'] ?? 'Unknown',
            'target_type' => $targetData['type'] ?? 'Unknown',
            'highest_risk_score' => $targetData['highest_risk_score'] ?? 0,
            'total_mentions' => $targetData['total_mentions'] ?? 0,
            'last_seen_at' => $targetData['last_seen_at'] ?? null,
            'target_data' => $targetData,
        ];
    }

    /**
     * Build alert event
     */
    protected function buildAlertEvent(array $alertData): array
    {
        return [
            'event_id' => 'alert_' . ($alertData['id'] ?? uniqid()),
            'event_type' => 'security_alert',
            'timestamp' => now()->toIso8601String(),
            'severity' => $this->getSeverityLevel($alertData['severity'] ?? 'MEDIUM'),
            'source' => 'darkexposure',
            'host' => config('app.url'),
            'message' => $alertData['message'] ?? 'Security alert triggered',
            'alert_type' => $alertData['type'] ?? 'Unknown',
            'alert_data' => $alertData,
        ];
    }

    /**
     * Build evidence event
     */
    protected function buildEvidenceEvent(array $evidenceData): array
    {
        return [
            'event_id' => 'evidence_' . ($evidenceData['id'] ?? uniqid()),
            'event_type' => 'evidence_package_ready',
            'timestamp' => now()->toIso8601String(),
            'severity' => 'INFO',
            'source' => 'darkexposure',
            'host' => config('app.url'),
            'message' => "Evidence package ready: {$evidenceData['leak_title']}",
            'leak_title' => $evidenceData['leak_title'] ?? 'Unknown',
            'format' => $evidenceData['format'] ?? 'Unknown',
            'file_size' => $evidenceData['file_size'] ?? 0,
            'download_url' => $evidenceData['download_url'] ?? null,
            'expires_at' => $evidenceData['expires_at'] ?? null,
            'evidence_data' => $evidenceData,
        ];
    }

    /**
     * Build custom event
     */
    protected function buildCustomEvent(string $eventType, array $eventData): array
    {
        return [
            'event_id' => $eventType . '_' . uniqid(),
            'event_type' => $eventType,
            'timestamp' => now()->toIso8601String(),
            'severity' => $eventData['severity'] ?? 'INFO',
            'source' => 'darkexposure',
            'host' => config('app.url'),
            'message' => $eventData['message'] ?? $eventType,
            'custom_data' => $eventData,
        ];
    }

    /**
     * Build test event
     */
    protected function buildTestEvent(string $testType): array
    {
        return [
            'event_id' => $testType . '_' . uniqid(),
            'event_type' => 'integration_test',
            'timestamp' => now()->toIso8601String(),
            'severity' => 'INFO',
            'source' => 'darkexposure',
            'host' => config('app.url'),
            'message' => "Integration test event: $testType",
            'test_data' => [
                'test_type' => $testType,
                'timestamp' => now()->toDateTimeString(),
                'app_version' => config('app.version', '1.0.0'),
            ],
        ];
    }

    /**
     * Convert event to QRadar format
     */
    protected function convertToQRadarFormat(array $event): array
    {
        return [
            'description' => $event['message'],
            'severity' => $this->getQRadarSeverity($event['severity']),
            'sourceIP' => $event['source'] ?? config('app.url'),
            'destinationIP' => config('app.url'),
            'eventCount' => 1,
            'magnitude' => $this->getQRadarMagnitude($event['severity']),
            'offense_type' => $event['event_type'],
            'start_time' => strtotime($event['timestamp']) * 1000, // QRadar uses milliseconds
            'end_time' => strtotime($event['timestamp']) * 1000,
            'custom_properties' => [
                'darkexposure_event_id' => $event['event_id'],
                'darkexposure_source' => $event['source'],
                'darkexposure_risk_level' => $event['risk_level'] ?? null,
            ],
        ];
    }

    /**
     * Get severity level for SIEM
     */
    protected function getSeverityLevel(string $riskLevel): string
    {
        return match ($riskLevel) {
            'CRITICAL' => 'CRITICAL',
            'HIGH' => 'HIGH',
            'MEDIUM' => 'MEDIUM',
            'LOW' => 'LOW',
            'INFO' => 'INFO',
            default => 'UNKNOWN',
        };
    }

    /**
     * Calculate target risk level
     */
    protected function calculateTargetRiskLevel(array $targetData): string
    {
        $score = $targetData['highest_risk_score'] ?? 0;
        
        if ($score >= 90) return 'CRITICAL';
        if ($score >= 70) return 'HIGH';
        if ($score >= 50) return 'MEDIUM';
        if ($score >= 30) return 'LOW';
        return 'INFO';
    }

    /**
     * Get QRadar severity mapping
     */
    protected function getQRadarSeverity(string $severity): int
    {
        return match ($severity) {
            'CRITICAL' => 10,
            'HIGH' => 7,
            'MEDIUM' => 5,
            'LOW' => 3,
            'INFO' => 1,
            default => 0,
        };
    }

    /**
     * Get QRadar magnitude mapping
     */
    protected function getQRadarMagnitude(string $severity): int
    {
        return match ($severity) {
            'CRITICAL' => 10,
            'HIGH' => 7,
            'MEDIUM' => 5,
            'LOW' => 3,
            'INFO' => 1,
            default => 0,
        };
    }

    /**
     * Check if any SIEM is enabled
     */
    protected function isAnySiemEnabled(): bool
    {
        return ($this->splunkConfig['enabled'] ?? false) ||
               ($this->elkConfig['enabled'] ?? false) ||
               ($this->qradarConfig['enabled'] ?? false);
    }
}