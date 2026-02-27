<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\LeakDetectedMail;
use App\Models\AlertLog;
use App\Models\Leak;
use App\Models\Team;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * AlertService - Multi-channel notification service
 */
class AlertService
{
    /**
     * Send alerts for a leak to all configured channels.
     */
    public function sendAlert(Leak $leak, Team $team): void
    {
        $channels = $team->getNotificationChannels();

        foreach ($channels as $channel) {
            try {
                match ($channel) {
                    'email' => $this->sendEmail($leak, $team),
                    'telegram' => $this->sendTelegram($leak, $team),
                    'slack' => $this->sendSlack($leak, $team),
                    'webhook' => $this->sendWebhook($leak, $team),
                    default => null,
                };
            } catch (\Exception $e) {
                Log::error("Failed to send {$channel} alert", [
                    'leak_id' => $leak->id,
                    'team_id' => $team->id,
                    'exception' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Send email alert.
     */
    public function sendEmail(Leak $leak, Team $team): void
    {
        // Get all team users with role != viewer
        $recipients = $team->users()
            ->where('role', '!=', 'viewer')
            ->pluck('email')
            ->toArray();

        foreach ($recipients as $recipient) {
            $this->logAlert($team, $leak, 'email', $recipient, 'pending');

            try {
                Mail::to($recipient)->send(new LeakDetectedMail($leak, $team));
                
                $this->updateAlertStatus($team, $leak, 'email', $recipient, 'sent');
            } catch (\Exception $e) {
                $this->updateAlertStatus($team, $leak, 'email', $recipient, 'failed', $e->getMessage());
                Log::error('Email alert failed', ['exception' => $e->getMessage()]);
            }
        }
    }

    /**
     * Send Telegram alert.
     */
    public function sendTelegram(Leak $leak, Team $team): void
    {
        if (empty($team->telegram_chat_id)) {
            Log::warning('Telegram chat ID not configured for team', ['team_id' => $team->id]);
            return;
        }

        $this->logAlert($team, $leak, 'telegram', $team->telegram_chat_id, 'pending');

        try {
            $botToken = config('services.telegram.bot_token', env('TELEGRAM_BOT_TOKEN'));
            $message = $this->formatTelegramMessage($leak);

            $response = Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $team->telegram_chat_id,
                'text' => $message,
                'parse_mode' => 'HTML',
            ]);

            if ($response->successful()) {
                $this->updateAlertStatus($team, $leak, 'telegram', $team->telegram_chat_id, 'sent');
            } else {
                $this->updateAlertStatus($team, $leak, 'telegram', $team->telegram_chat_id, 'failed', $response->body());
            }
        } catch (\Exception $e) {
            $this->updateAlertStatus($team, $leak, 'telegram', $team->telegram_chat_id, 'failed', $e->getMessage());
            Log::error('Telegram alert failed', ['exception' => $e->getMessage()]);
        }
    }

    /**
     * Send Slack alert.
     */
    public function sendSlack(Leak $leak, Team $team): void
    {
        if (empty($team->slack_webhook_url)) {
            Log::warning('Slack webhook URL not configured for team', ['team_id' => $team->id]);
            return;
        }

        $this->logAlert($team, $leak, 'slack', $team->slack_webhook_url, 'pending');

        try {
            $payload = $this->formatSlackPayload($leak);

            $response = Http::post($team->slack_webhook_url, $payload);

            if ($response->successful()) {
                $this->updateAlertStatus($team, $leak, 'slack', $team->slack_webhook_url, 'sent');
            } else {
                $this->updateAlertStatus($team, $leak, 'slack', $team->slack_webhook_url, 'failed', $response->body());
            }
        } catch (\Exception $e) {
            $this->updateAlertStatus($team, $leak, 'slack', $team->slack_webhook_url, 'failed', $e->getMessage());
            Log::error('Slack alert failed', ['exception' => $e->getMessage()]);
        }
    }

    /**
     * Send webhook alert.
     */
    public function sendWebhook(Leak $leak, Team $team): void
    {
        if (empty($team->custom_webhook_url)) {
            Log::warning('Custom webhook URL not configured for team', ['team_id' => $team->id]);
            return;
        }

        $this->logAlert($team, $leak, 'webhook', $team->custom_webhook_url, 'pending');

        try {
            $payload = [
                'event' => 'leak_detected',
                'timestamp' => now()->toIso8601String(),
                'leak' => [
                    'id' => $leak->id,
                    'title' => $leak->title,
                    'risk_score' => $leak->risk_score,
                    'source_forum' => $leak->source_forum,
                    'discovered_at' => $leak->discovered_at?->toIso8601String(),
                    'url' => $leak->source_url,
                ],
                'team' => [
                    'id' => $team->id,
                    'name' => $team->name,
                ],
            ];

            $response = Http::post($team->custom_webhook_url, $payload);

            if ($response->successful()) {
                $this->updateAlertStatus($team, $leak, 'webhook', $team->custom_webhook_url, 'sent');
            } else {
                $this->updateAlertStatus($team, $leak, 'webhook', $team->custom_webhook_url, 'failed', $response->body());
            }
        } catch (\Exception $e) {
            $this->updateAlertStatus($team, $leak, 'webhook', $team->custom_webhook_url, 'failed', $e->getMessage());
            Log::error('Webhook alert failed', ['exception' => $e->getMessage()]);
        }
    }

    /**
     * Format message for Telegram with emoji indicators based on risk score.
     */
    public function formatTelegramMessage(Leak $leak): string
    {
        $emoji = match (true) {
            $leak->risk_score >= 80 => '🔴',
            $leak->risk_score >= 60 => '🟠',
            $leak->risk_score >= 40 => '🟡',
            default => '🟢',
        };

        $summary = $leak->ai_summary['executive_summary'] ?? 'No summary available';
        $dataTypes = implode(', ', $leak->ai_summary['data_types'] ?? []);

        return <<<MESSAGE
{$emoji} <b>NEW LEAK DETECTED</b>

<b>Title:</b> {$leak->title}
<b>Risk Score:</b> {$leak->risk_score}/100
<b>Source:</b> {$leak->source_forum}
<b>Data Types:</b> {$dataTypes}

<b>Summary:</b>
{$summary}

<b>View Details:</b> #{route('leak.show', $leak->id)}
MESSAGE;
    }

    /**
     * Format payload for Slack.
     */
    protected function formatSlackPayload(Leak $leak): array
    {
        $color = match (true) {
            $leak->risk_score >= 80 => '#ff0000',
            $leak->risk_score >= 60 => '#ff6600',
            $leak->risk_score >= 40 => '#ffcc00',
            default => '#00ff00',
        };

        return [
            'attachments' => [
                [
                    'color' => $color,
                    'title' => '🚨 New Leak Detected',
                    'fields' => [
                        [
                            'title' => 'Title',
                            'value' => $leak->title,
                            'short' => false,
                        ],
                        [
                            'title' => 'Risk Score',
                            'value' => (string) $leak->risk_score,
                            'short' => true,
                        ],
                        [
                            'title' => 'Source',
                            'value' => $leak->source_forum,
                            'short' => true,
                        ],
                        [
                            'title' => 'Summary',
                            'value' => $leak->ai_summary['executive_summary'] ?? 'No summary',
                            'short' => false,
                        ],
                    ],
                    'footer' => 'DarkExposure',
                    'ts' => $leak->discovered_at?->timestamp ?? time(),
                ],
            ],
        ];
    }

    /**
     * Log an alert attempt.
     */
    protected function logAlert(Team $team, Leak $leak, string $channel, string $recipient, string $status): AlertLog
    {
        return AlertLog::create([
            'team_id' => $team->id,
            'leak_id' => $leak->id,
            'channel' => $channel,
            'recipient' => $recipient,
            'status' => $status,
            'payload' => [
                'leak_title' => $leak->title,
                'risk_score' => $leak->risk_score,
            ],
        ]);
    }

    /**
     * Update alert status after sending.
     */
    protected function updateAlertStatus(Team $team, Leak $leak, string $channel, string $recipient, string $status, ?string $errorMessage = null): void
    {
        AlertLog::where('team_id', $team->id)
            ->where('leak_id', $leak->id)
            ->where('channel', $channel)
            ->where('recipient', $recipient)
            ->where('status', 'pending')
            ->update([
                'status' => $status,
                'error_message' => $errorMessage,
                'sent_at' => $status === 'sent' ? now() : null,
            ]);
    }
}
