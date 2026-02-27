<?php

namespace App\Jobs;

use App\Models\Leak;
use App\Models\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use App\Models\AlertLog;

class SendAlertNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 60;
    public $tries = 2; // Fail fast

    public function __construct(
        public Leak $leak
    ) {
    }

    public function handle(): void
    {
        Log::info("Dispatching notifications for leak {$this->leak->id}");

        $client = $this->leak->client;

        if (!$client || !$client->notification_channels) {
            Log::info("No Notification Channels Configured for Client {$client?->name}");
            return;
        }

        foreach ($client->notification_channels as $channel => $active) {
            if (!$active)
                continue;

            try {
                $this->sendToChannel($channel, $client);

                // Log Alert
                AlertLog::create([
                    'channel' => $channel,
                    'status' => 'sent',
                    'sent_at' => now(),
                    'recipient' => $this->getRecipientForChannel($channel, $client),
                    'alertable_type' => Leak::class,
                    'alertable_id' => $this->leak->id,
                    'client_id' => $client->id,
                    'title' => "High Risk Leak ({$this->leak->risk_score}/100)",
                    'message' => "Detected leak on {$this->leak->source_type} regarding {$client->name}.",
                    'priority' => $this->leak->risk_score >= 80 ? 'critical' : 'high',
                ]);
            } catch (\Exception $e) {
                Log::error("Failed to send alert via {$channel}: " . $e->getMessage());
            }
        }
    }

    protected function sendToChannel(string $channel, Client $client): void
    {
        switch ($channel) {
            case 'telegram':
                // Send via Telegram Bot API
                $botToken = config('services.telegram.bot_token');
                $chatId = $client->metadata['telegram_chat_id'] ?? null;

                if ($botToken && $chatId) {
                    Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => "🚨 ALERT: High Risk Leak Detected!\nClient: {$client->name}\nRisk: {$this->leak->risk_score}\nURL: {$this->leak->source_url}",
                    ]);
                }
                break;

            case 'slack':
                // Send via Slack Webhook
                $webhook = $client->metadata['slack_webhook_url'] ?? null;
                if ($webhook) {
                    Http::post($webhook, [
                        'text' => "🚨 High Risk Leak Detected for {$client->name}!\nRisk Score: {$this->leak->risk_score}\nLink: " . route('filament.admin.resources.leaks.view', $this->leak),
                    ]);
                }
                break;

            case 'discord':
                // Send via Discord Webhook
                $discordWebhook = $client->metadata['discord_webhook_url'] ?? null;
                if ($discordWebhook) {
                    Http::post($discordWebhook, [
                        'content' => "🚨 High Risk Leak Detected for {$client->name}!\nRisk Score: {$this->leak->risk_score}\nLink: " . route('filament.admin.resources.leaks.view', $this->leak),
                    ]);
                }
                break;

            case 'email':
                // Mail::to($client->email)->send(new HighRiskLeakMail($this->leak));
                Log::info("Simulated sending email to {$client->email}");
                break;
        }
    }

    protected function getRecipientForChannel(string $channel, Client $client): string
    {
        return match ($channel) {
            'telegram' => $client->metadata['telegram_chat_id'] ?? 'unknown_chat_id',
            'slack' => $client->metadata['slack_webhook'] ?? 'unknown_webhook',
            'discord' => $client->metadata['discord_webhook_url'] ?? 'unknown_discord_webhook',
            'email' => $client->email,
            default => 'unknown',
        };
    }
}
