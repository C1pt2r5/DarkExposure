<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class N8nService
{
    protected string $webhookUrl;
    protected ?string $apiKey;

    public function __construct()
    {
        $this->webhookUrl = config('services.n8n.webhook_url', '');
        $this->apiKey = config('services.n8n.api_key');
    }

    /**
     * Send leak created event to n8n
     */
    public function sendLeakCreatedEvent(array $leakData): bool
    {
        return $this->sendEvent('leak_created', $leakData);
    }

    /**
     * Send leak confirmed event to n8n
     */
    public function sendLeakConfirmedEvent(array $leakData): bool
    {
        return $this->sendEvent('leak_confirmed', $leakData);
    }

    /**
     * Send target compromised event to n8n
     */
    public function sendTargetCompromisedEvent(array $targetData): bool
    {
        return $this->sendEvent('target_compromised', $targetData);
    }

    /**
     * Send evidence ready event to n8n
     */
    public function sendEvidenceReadyEvent(array $evidenceData): bool
    {
        return $this->sendEvent('evidence_ready', $evidenceData);
    }

    /**
     * Send alert sent event to n8n
     */
    public function sendAlertSentEvent(array $alertData): bool
    {
        return $this->sendEvent('alert_sent', $alertData);
    }

    /**
     * Send custom event to n8n
     */
    public function sendCustomEvent(string $eventName, array $eventData): bool
    {
        return $this->sendEvent($eventName, $eventData);
    }

    /**
     * Trigger n8n workflow
     */
    public function triggerWorkflow(string $workflowId, array $data = []): array
    {
        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'X-N8N-API-KEY' => $this->apiKey,
            ])->post($this->webhookUrl . "/workflow/{$workflowId}/trigger", [
                'data' => $data,
                'timestamp' => now()->toISOString(),
                'source' => 'DarkExposure',
            ]);

            return [
                'success' => $response->successful(),
                'status' => $response->status(),
                'data' => $response->json(),
            ];
        } catch (Exception $e) {
            Log::error('n8n workflow trigger failed', [
                'workflow_id' => $workflowId,
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get n8n integration status
     */
    public function getIntegrationStatus(): array
    {
        return [
            'enabled' => !empty($this->webhookUrl),
            'webhook_url' => $this->webhookUrl,
            'api_key_configured' => !empty($this->apiKey),
            'events_supported' => [
                'leak_created',
                'leak_confirmed',
                'target_compromised',
                'evidence_ready',
                'alert_sent',
                'custom_event',
            ],
            'workflow_triggers' => true,
        ];
    }

    /**
     * Test n8n integration
     */
    public function testIntegration(): array
    {
        try {
            $testData = [
                'test_event' => true,
                'timestamp' => now()->toISOString(),
                'message' => 'This is a test event from DarkExposure',
            ];

            $result = $this->sendEvent('test', $testData);
            
            return [
                'success' => $result,
                'message' => $result ? 'n8n integration test successful' : 'n8n integration test failed',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'n8n integration test failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get available workflows
     */
    public function getWorkflows(): array
    {
        if (empty($this->apiKey)) {
            return ['error' => 'API key not configured'];
        }

        try {
            $response = Http::withHeaders([
                'X-N8N-API-KEY' => $this->apiKey,
            ])->get(rtrim($this->webhookUrl, '/') . '/workflows');

            if ($response->successful()) {
                return $response->json();
            }

            return ['error' => 'Failed to fetch workflows'];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Validate incoming webhook from n8n
     */
    public function validateWebhookRequest(array $requestData, string $signature): bool
    {
        if (!$this->apiKey) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', json_encode($requestData), $this->apiKey);
        
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Process incoming n8n webhook
     */
    public function processWebhook(array $webhookData): array
    {
        try {
            $eventType = $webhookData['event_type'] ?? null;
            $payload = $webhookData['payload'] ?? [];

            switch ($eventType) {
                case 'test':
                    return $this->handleTestEvent($payload);
                case 'leak_search':
                    return $this->handleLeakSearchEvent($payload);
                case 'target_monitoring':
                    return $this->handleTargetMonitoringEvent($payload);
                case 'export_data':
                    return $this->handleExportDataEvent($payload);
                case 'create_target':
                    return $this->handleCreateTargetEvent($payload);
                case 'trigger_alert':
                    return $this->handleTriggerAlertEvent($payload);
                default:
                    Log::warning('Unknown n8n webhook event type', ['event_type' => $eventType]);
                    return ['success' => false, 'message' => 'Unknown event type'];
            }
        } catch (Exception $e) {
            Log::error('Error processing n8n webhook', [
                'error' => $e->getMessage(),
                'data' => $webhookData,
            ]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Send event to n8n webhook
     */
    protected function sendEvent(string $eventName, array $eventData): bool
    {
        if (!$this->webhookUrl) {
            Log::warning('n8n webhook URL not configured');
            return false;
        }

        try {
            $payload = [
                'event_type' => $eventName,
                'timestamp' => now()->toISOString(),
                'data' => $eventData,
                'source' => 'DarkExposure',
                'version' => config('app.version', '1.0.0'),
            ];

            $response = Http::timeout(30)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-API-Key' => $this->apiKey,
                    'X-Signature' => $this->generateSignature($payload),
                ])
                ->post($this->webhookUrl, $payload);

            if ($response->successful()) {
                Log::info('n8n event sent successfully', [
                    'event' => $eventName,
                    'status' => $response->status(),
                ]);
                return true;
            } else {
                Log::error('n8n event failed', [
                    'event' => $eventName,
                    'status' => $response->status(),
                    'response' => $response->body(),
                ]);
                return false;
            }
        } catch (Exception $e) {
            Log::error('Error sending n8n event', [
                'event' => $eventName,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Generate signature for webhook request
     */
    protected function generateSignature(array $payload): string
    {
        return hash_hmac('sha256', json_encode($payload), $this->apiKey ?? '');
    }

    /**
     * Handle test event
     */
    protected function handleTestEvent(array $payload): array
    {
        return [
            'success' => true,
            'message' => 'Test event received successfully',
            'payload' => $payload,
            'timestamp' => now()->toISOString(),
        ];
    }

    /**
     * Handle leak search event
     */
    protected function handleLeakSearchEvent(array $payload): array
    {
        $searchQuery = $payload['query'] ?? '';
        $filters = $payload['filters'] ?? [];

        return [
            'success' => true,
            'message' => 'Leak search initiated',
            'search_query' => $searchQuery,
            'filters' => $filters,
        ];
    }

    /**
     * Handle target monitoring event
     */
    protected function handleTargetMonitoringEvent(array $payload): array
    {
        $targetType = $payload['target_type'] ?? '';
        $targetValue = $payload['target_value'] ?? '';
        $keywords = $payload['keywords'] ?? [];

        return [
            'success' => true,
            'message' => 'Target monitoring configured',
            'target_type' => $targetType,
            'target_value' => $targetValue,
            'keywords' => $keywords,
        ];
    }

    /**
     * Handle export data event
     */
    protected function handleExportDataEvent(array $payload): array
    {
        $format = $payload['format'] ?? 'json';
        $filters = $payload['filters'] ?? [];

        return [
            'success' => true,
            'message' => 'Export initiated',
            'format' => $format,
            'filters' => $filters,
        ];
    }

    /**
     * Handle create target event
     */
    protected function handleCreateTargetEvent(array $payload): array
    {
        return [
            'success' => true,
            'message' => 'Target creation initiated',
            'target_data' => $payload,
        ];
    }

    /**
     * Handle trigger alert event
     */
    protected function handleTriggerAlertEvent(array $payload): array
    {
        return [
            'success' => true,
            'message' => 'Alert triggered',
            'alert_data' => $payload,
        ];
    }
}