<?php

namespace App\Services;

use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookDispatcher
{
    /**
     * Dispatch an event to all active webhooks
     */
    public static function dispatch(string $teamId, string $event, array $payload): void
    {
        $webhooks = Webhook::where('team_id', $teamId)
            ->active()
            ->get();

        foreach ($webhooks as $webhook) {
            if ($webhook->listensTo($event)) {
                self::sendWebhook($webhook, $event, $payload);
            }
        }
    }

    /**
     * Send webhook to a specific endpoint
     */
    private static function sendWebhook(Webhook $webhook, string $event, array $payload): void
    {
        $payloadJson = json_encode($payload);
        $signature = $webhook->getSignature($payloadJson);

        try {
            $response = Http::timeout($webhook->timeout)
                ->withHeaders([
                    'X-Webhook-Signature' => 'sha256=' . $signature,
                    'X-Webhook-Event' => $event,
                    'Content-Type' => 'application/json',
                    ...$webhook->headers ?? [],
                ])
                ->post($webhook->url, $payload);

            WebhookDelivery::create([
                'webhook_id' => $webhook->id,
                'event' => $event,
                'payload' => $payload,
                'response_status' => $response->status(),
                'response_body' => $response->json(),
                'completed_at' => now(),
            ]);

            if (!$response->successful()) {
                Log::warning("Webhook delivery failed for webhook #{$webhook->id}, event: $event", [
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Webhook dispatch error for webhook #{$webhook->id}", [
                'event' => $event,
                'error' => $e->getMessage(),
            ]);

            WebhookDelivery::create([
                'webhook_id' => $webhook->id,
                'event' => $event,
                'payload' => $payload,
                'response_body' => ['error' => $e->getMessage()],
            ]);
        }
    }
}
