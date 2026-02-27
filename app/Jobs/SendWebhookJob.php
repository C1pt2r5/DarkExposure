<?php

namespace App\Jobs;

use App\Models\Webhook;
use App\Services\Webhooks\WebhookDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Webhook $webhook;
    protected array $payload;

    /**
     * Create a new job instance.
     */
    public function __construct(Webhook $webhook, array $payload)
    {
        $this->webhook = $webhook;
        $this->payload = $payload;
    }

    /**
     * Execute the job.
     */
    public function handle(WebhookDispatcher $webhookDispatcher): void
    {
        // Check if webhook is still active
        if (!$this->webhook->is_active) {
            Log::warning("Skipping webhook job for inactive webhook", [
                'webhook_id' => $this->webhook->id,
            ]);
            return;
        }

        try {
            $webhookDispatcher->send($this->webhook, $this->payload);
        } catch (\Exception $e) {
            Log::error("Failed to send webhook", [
                'webhook_id' => $this->webhook->id,
                'event' => $this->webhook->event,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Webhook job failed permanently", [
            'webhook_id' => $this->webhook->id,
            'event' => $this->webhook->event,
            'error' => $exception->getMessage(),
        ]);
    }
}