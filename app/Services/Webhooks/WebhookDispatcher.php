<?php

namespace App\Services\Webhooks;

use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Models\Team;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class WebhookDispatcher
{
    /**
     * Dispatch webhook to all registered endpoints for an event
     */
    public function dispatch(string $event, array $payload, Team $team): void
    {
        $webhooks = Webhook::where('team_id', $team->id)
            ->where('event', $event)
            ->where('is_active', true)
            ->get();

        foreach ($webhooks as $webhook) {
            dispatch(new \App\Jobs\SendWebhookJob($webhook, $payload));
        }
    }

    /**
     * Send webhook to a specific endpoint
     */
    public function send(Webhook $webhook, array $payload): void
    {
        $timestamp = now()->timestamp;
        $signature = $this->generateSignature($webhook->secret, $payload, $timestamp);

        $startTime = microtime(true);

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'DarkExposure/1.0',
                    'X-DarkExposure-Event' => $webhook->event,
                    'X-DarkExposure-Signature' => $signature,
                    'X-DarkExposure-Timestamp' => $timestamp,
                    'X-DarkExposure-Webhook-Id' => $webhook->id,
                ])
                ->post($webhook->url, $payload);

            $duration = (microtime(true) - $startTime) * 1000; // ms

            $this->logDelivery($webhook, $payload, $response, $duration, true);

            if ($response->failed()) {
                $this->handleFailure($webhook, $payload, $response);
            }

        } catch (\Exception $e) {
            $duration = (microtime(true) - $startTime) * 1000; // ms

            $this->logDelivery($webhook, $payload, null, $duration, false, $e->getMessage());

            $this->handleFailure($webhook, $payload, null, $e->getMessage());
        }
    }

    /**
     * Generate HMAC signature for webhook payload
     */
    private function generateSignature(string $secret, array $payload, int $timestamp): string
    {
        $data = $timestamp . '.' . json_encode($payload, JSON_UNESCAPED_SLASHES);
        return hash_hmac('sha256', $data, $secret);
    }

    /**
     * Log webhook delivery
     */
    private function logDelivery(
        Webhook $webhook, 
        array $payload, 
        ?\Illuminate\Http\Client\Response $response, 
        float $duration, 
        bool $success, 
        ?string $errorMessage = null
    ): void {
        WebhookDelivery::create([
            'webhook_id' => $webhook->id,
            'event' => $webhook->event,
            'url' => $webhook->url,
            'payload' => $payload,
            'response_status' => $response?->status(),
            'response_body' => $response?->body(),
            'duration_ms' => $duration,
            'success' => $success,
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Handle webhook failure with retry logic
     */
    private function handleFailure(
        Webhook $webhook, 
        array $payload, 
        ?\Illuminate\Http\Client\Response $response = null, 
        ?string $errorMessage = null
    ): void {
        $retryCount = Cache::get("webhook:{$webhook->id}:retry_count", 0);

        if ($retryCount < 6) {
            // Exponential backoff: 1s, 2s, 4s, 8s, 16s, 32s
            $delay = pow(2, $retryCount);
            dispatch(new \App\Jobs\SendWebhookJob($webhook, $payload))
                ->delay(now()->addSeconds($delay));

            Cache::put("webhook:{$webhook->id}:retry_count", $retryCount + 1, 3600);
            
            Log::warning("Webhook failed, retrying in {$delay}s", [
                'webhook_id' => $webhook->id,
                'event' => $webhook->event,
                'retry_count' => $retryCount + 1,
                'error' => $errorMessage,
            ]);
        } else {
            // Move to dead letter queue
            $webhook->update(['is_active' => false]);
            
            // Notify team admin
            $webhook->team->notify(new \App\Notifications\WebhookFailedPermanently($webhook));
            
            Log::error("Webhook failed permanently after 6 retries", [
                'webhook_id' => $webhook->id,
                'event' => $webhook->event,
                'error' => $errorMessage,
            ]);
        }
    }

    /**
     * Test webhook delivery
     */
    public function test(Webhook $webhook): array
    {
        $testPayload = [
            'event' => 'test',
            'timestamp' => now()->toISOString(),
            'data' => [
                'message' => 'This is a test webhook from DarkExposure',
                'webhook_id' => $webhook->id,
            ],
        ];

        $timestamp = now()->timestamp;
        $signature = $this->generateSignature($webhook->secret, $testPayload, $timestamp);

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'DarkExposure/1.0',
                    'X-DarkExposure-Event' => 'test',
                    'X-DarkExposure-Signature' => $signature,
                    'X-DarkExposure-Timestamp' => $timestamp,
                    'X-DarkExposure-Webhook-Id' => $webhook->id,
                ])
                ->post($webhook->url, $testPayload);

            return [
                'success' => $response->successful(),
                'status' => $response->status(),
                'body' => $response->body(),
                'duration' => $response->handlerStats()['total_time'] * 1000,
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Replay failed webhook deliveries
     */
    public function replay(WebhookDelivery $delivery): void
    {
        $webhook = $delivery->webhook;
        $payload = $delivery->payload;

        // Reset retry count for replay
        Cache::forget("webhook:{$webhook->id}:retry_count");

        dispatch(new \App\Jobs\SendWebhookJob($webhook, $payload));
    }

    /**
     * Get webhook statistics
     */
    public function getStats(Webhook $webhook): array
    {
        $totalDeliveries = WebhookDelivery::where('webhook_id', $webhook->id)->count();
        $successfulDeliveries = WebhookDelivery::where('webhook_id', $webhook->id)
            ->where('success', true)
            ->count();
        $failedDeliveries = $totalDeliveries - $successfulDeliveries;

        $avgResponseTime = WebhookDelivery::where('webhook_id', $webhook->id)
            ->where('success', true)
            ->avg('duration_ms') ?? 0;

        return [
            'total_deliveries' => $totalDeliveries,
            'successful_deliveries' => $successfulDeliveries,
            'failed_deliveries' => $failedDeliveries,
            'success_rate' => $totalDeliveries > 0 ? round(($successfulDeliveries / $totalDeliveries) * 100, 2) : 0,
            'avg_response_time_ms' => round($avgResponseTime, 2),
        ];
    }
}