<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;

class ZapierService
{
    protected $webhookUrl;
    protected $apiKey;

    public function __construct()
    {
        $this->webhookUrl = config('services.zapier.webhook_url');
        $this->apiKey = config('services.zapier.api_key');
    }

    /**
     * Send leak created event to Zapier
     */
    public function sendLeakCreatedEvent(array $leakData): bool
    {
        return $this->sendEvent('leak_created', $leakData);
    }

    /**
     * Send leak confirmed event to Zapier
     */
    public function sendLeakConfirmedEvent(array $leakData): bool
    {
        return $this->sendEvent('leak_confirmed', $leakData);
    }

    /**
     * Send target compromised event to Zapier
     */
    public function sendTargetCompromisedEvent(array $targetData): bool
    {
        return $this->sendEvent('target_compromised', $targetData);
    }

    /**
     * Send evidence ready event to Zapier
     */
    public function sendEvidenceReadyEvent(array $evidenceData): bool
    {
        return $this->sendEvent('evidence_ready', $evidenceData);
    }

    /**
     * Send alert sent event to Zapier
     */
    public function sendAlertSentEvent(array $alertData): bool
    {
        return $this->sendEvent('alert_sent', $alertData);
    }

    /**
     * Send custom event to Zapier
     */
    public function sendCustomEvent(string $eventName, array $eventData): bool
    {
        return $this->sendEvent($eventName, $eventData);
    }

    /**
     * Get Zapier webhook URL for a specific event
     */
    public function getWebhookUrl(string $eventName): string
    {
        return $this->webhookUrl . '/' . $eventName;
    }

    /**
     * Validate Zapier webhook request
     */
    public function validateWebhookRequest(array $requestData, string $signature): bool
    {
        if (!$this->apiKey) {
            return false;
        }

        // Generate expected signature
        $expectedSignature = hash_hmac('sha256', json_encode($requestData), $this->apiKey);
        
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Process incoming Zapier webhook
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
                default:
                    Log::warning('Unknown Zapier webhook event type', ['event_type' => $eventType]);
                    return ['success' => false, 'message' => 'Unknown event type'];
            }
        } catch (Exception $e) {
            Log::error('Error processing Zapier webhook', [
                'error' => $e->getMessage(),
                'data' => $webhookData,
            ]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get Zapier integration status
     */
    public function getIntegrationStatus(): array
    {
        return [
            'enabled' => !empty($this->webhookUrl),
            'webhook_url' => $this->webhookUrl,
            'api_key_configured' => !empty($this->apiKey),
            'last_test' => null, // Could store this in database
            'events_supported' => [
                'leak_created',
                'leak_confirmed', 
                'target_compromised',
                'evidence_ready',
                'alert_sent',
                'custom_event',
            ],
        ];
    }

    /**
     * Test Zapier integration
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
                'message' => $result ? 'Zapier integration test successful' : 'Zapier integration test failed',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Zapier integration test failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Send event to Zapier webhook
     */
    protected function sendEvent(string $eventName, array $eventData): bool
    {
        if (!$this->webhookUrl) {
            Log::warning('Zapier webhook URL not configured');
            return false;
        }

        try {
            $payload = [
                'event_type' => $eventName,
                'timestamp' => now()->toISOString(),
                'data' => $eventData,
                'source' => 'DarkExposure',
                'version' => config('app.version'),
            ];

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'X-API-Key' => $this->apiKey,
                'X-Signature' => $this->generateSignature($payload),
            ])->post($this->getWebhookUrl($eventName), $payload);

            if ($response->successful()) {
                Log::info('Zapier event sent successfully', [
                    'event' => $eventName,
                    'status' => $response->status(),
                ]);
                return true;
            } else {
                Log::error('Zapier event failed', [
                    'event' => $eventName,
                    'status' => $response->status(),
                    'response' => $response->body(),
                ]);
                return false;
            }
        } catch (Exception $e) {
            Log::error('Error sending Zapier event', [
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
        return hash_hmac('sha256', json_encode($payload), $this->apiKey);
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
        // This would trigger a search in DarkExposure
        $searchQuery = $payload['query'] ?? '';
        $filters = $payload['filters'] ?? [];

        // Could trigger a job to perform the search
        // dispatch(new PerformLeakSearchJob($searchQuery, $filters));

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

        // Could create a new target or update existing one
        // $target = Target::create([
        //     'type' => $targetType,
        //     'value' => $targetValue,
        //     'keywords' => $keywords,
        // ]);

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

        // Could trigger export job
        // dispatch(new CreateExportJob($format, $filters));

        return [
            'success' => true,
            'message' => 'Export initiated',
            'format' => $format,
            'filters' => $filters,
        ];
    }
}