<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class SlackService
{
    protected $botToken;
    protected $signingSecret;
    protected $webhookUrl;

    public function __construct()
    {
        $this->botToken = config('services.slack.bot_token');
        $this->signingSecret = config('services.slack.signing_secret');
        $this->webhookUrl = config('services.slack.webhook_url');
    }

    /**
     * Send leak notification to Slack
     */
    public function sendLeakNotification(string $channel, array $leakData): bool
    {
        $message = $this->buildLeakMessage($leakData);
        return $this->sendMessage($channel, $message);
    }

    /**
     * Send target compromise notification to Slack
     */
    public function sendTargetCompromiseNotification(string $channel, array $targetData): bool
    {
        $message = $this->buildTargetCompromiseMessage($targetData);
        return $this->sendMessage($channel, $message);
    }

    /**
     * Send evidence ready notification to Slack
     */
    public function sendEvidenceReadyNotification(string $channel, array $evidenceData): bool
    {
        $message = $this->buildEvidenceMessage($evidenceData);
        return $this->sendMessage($channel, $message);
    }

    /**
     * Send alert summary to Slack
     */
    public function sendAlertSummary(string $channel, array $summaryData): bool
    {
        $message = $this->buildAlertSummaryMessage($summaryData);
        return $this->sendMessage($channel, $message);
    }

    /**
     * Send custom message to Slack
     */
    public function sendCustomMessage(string $channel, string $message, array $blocks = []): bool
    {
        return $this->sendMessage($channel, $message, $blocks);
    }

    /**
     * Post message with interactive buttons
     */
    public function sendInteractiveMessage(string $channel, string $message, array $actions): bool
    {
        $blocks = [
            [
                'type' => 'section',
                'text' => [
                    'type' => 'mrkdwn',
                    'text' => $message,
                ],
            ],
            [
                'type' => 'actions',
                'elements' => $actions,
            ],
        ];

        return $this->sendMessage($channel, '', $blocks);
    }

    /**
     * Upload file to Slack
     */
    public function uploadFile(string $channel, string $filePath, string $fileName, string $fileType, string $title): bool
    {
        if (!$this->botToken) {
            Log::warning('Slack bot token not configured');
            return false;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->botToken,
            ])->attach(
                'file', file_get_contents($filePath), $fileName
            )->post('https://slack.com/api/files.upload', [
                'channels' => $channel,
                'filename' => $fileName,
                'filetype' => $fileType,
                'title' => $title,
            ]);

            if ($response->successful() && $response->json('ok')) {
                Log::info('File uploaded to Slack successfully', [
                    'channel' => $channel,
                    'file' => $fileName,
                ]);
                return true;
            } else {
                Log::error('Failed to upload file to Slack', [
                    'channel' => $channel,
                    'file' => $fileName,
                    'error' => $response->body(),
                ]);
                return false;
            }
        } catch (Exception $e) {
            Log::error('Error uploading file to Slack', [
                'channel' => $channel,
                'file' => $fileName,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Create Slack channel
     */
    public function createChannel(string $channelName): ?string
    {
        if (!$this->botToken) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->botToken,
                'Content-Type' => 'application/json',
            ])->post('https://slack.com/api/conversations.create', [
                'name' => $channelName,
                'is_private' => false,
            ]);

            if ($response->successful() && $response->json('ok')) {
                $channelId = $response->json('channel.id');
                Log::info('Slack channel created', [
                    'channel_name' => $channelName,
                    'channel_id' => $channelId,
                ]);
                return $channelId;
            } else {
                Log::error('Failed to create Slack channel', [
                    'channel_name' => $channelName,
                    'error' => $response->body(),
                ]);
                return null;
            }
        } catch (Exception $e) {
            Log::error('Error creating Slack channel', [
                'channel_name' => $channelName,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Add user to channel
     */
    public function addUserToChannel(string $channelId, string $userId): bool
    {
        if (!$this->botToken) {
            return false;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->botToken,
                'Content-Type' => 'application/json',
            ])->post('https://slack.com/api/conversations.invite', [
                'channel' => $channelId,
                'users' => $userId,
            ]);

            return $response->successful() && $response->json('ok');
        } catch (Exception $e) {
            Log::error('Error adding user to Slack channel', [
                'channel_id' => $channelId,
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Validate Slack webhook request signature
     */
    public function validateWebhookSignature(string $timestamp, string $signature, string $body): bool
    {
        if (!$this->signingSecret) {
            return false;
        }

        // Slack signature format: v0=hash
        if (!str_starts_with($signature, 'v0=')) {
            return false;
        }

        $basestring = 'v0:' . $timestamp . ':' . $body;
        $expectedSignature = 'v0=' . hash_hmac('sha256', $basestring, $this->signingSecret);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Process incoming Slack webhook
     */
    public function processWebhook(array $webhookData): array
    {
        try {
            $type = $webhookData['type'] ?? '';
            $text = $webhookData['text'] ?? '';
            $user = $webhookData['user_name'] ?? '';
            $channel = $webhookData['channel_name'] ?? '';

            switch ($type) {
                case 'url_verification':
                    return ['challenge' => $webhookData['challenge']];
                case 'event_callback':
                    return $this->handleEventCallback($webhookData);
                default:
                    Log::info('Slack webhook received', [
                        'type' => $type,
                        'text' => $text,
                        'user' => $user,
                        'channel' => $channel,
                    ]);
                    return ['success' => true];
            }
        } catch (Exception $e) {
            Log::error('Error processing Slack webhook', [
                'error' => $e->getMessage(),
                'data' => $webhookData,
            ]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get Slack integration status
     */
    public function getIntegrationStatus(): array
    {
        return [
            'enabled' => !empty($this->botToken),
            'bot_token_configured' => !empty($this->botToken),
            'signing_secret_configured' => !empty($this->signingSecret),
            'webhook_url_configured' => !empty($this->webhookUrl),
            'capabilities' => [
                'send_messages',
                'upload_files',
                'create_channels',
                'interactive_messages',
                'webhook_events',
            ],
        ];
    }

    /**
     * Test Slack integration
     */
    public function testIntegration(string $channel): array
    {
        try {
            $testMessage = "🧪 DarkExposure Slack integration test - " . now()->toDateTimeString();
            $result = $this->sendCustomMessage($channel, $testMessage);

            return [
                'success' => $result,
                'message' => $result ? 'Slack integration test successful' : 'Slack integration test failed',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Slack integration test failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Send message to Slack
     */
    protected function sendMessage(string $channel, string $text = '', array $blocks = []): bool
    {
        if (!$this->botToken) {
            Log::warning('Slack bot token not configured');
            return false;
        }

        try {
            $payload = [
                'channel' => $channel,
                'text' => $text,
            ];

            if (!empty($blocks)) {
                $payload['blocks'] = $blocks;
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->botToken,
                'Content-Type' => 'application/json',
            ])->post('https://slack.com/api/chat.postMessage', $payload);

            if ($response->successful() && $response->json('ok')) {
                Log::info('Message sent to Slack successfully', [
                    'channel' => $channel,
                    'message_id' => $response->json('ts'),
                ]);
                return true;
            } else {
                Log::error('Failed to send message to Slack', [
                    'channel' => $channel,
                    'error' => $response->body(),
                ]);
                return false;
            }
        } catch (Exception $e) {
            Log::error('Error sending message to Slack', [
                'channel' => $channel,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Build leak notification message
     */
    protected function buildLeakMessage(array $leakData): string
    {
        $riskLevel = $leakData['risk_level'] ?? 'UNKNOWN';
        $riskEmoji = $this->getRiskEmoji($riskLevel);
        
        return "*$riskEmoji New Data Leak Detected*\n" .
               "*Title:* {$leakData['title']}\n" .
               "*Risk Level:* $riskLevel ({$leakData['risk_score']}/100)\n" .
               "*Source:* {$leakData['source_forum']}\n" .
               "*Discovered:* " . ($leakData['discovered_at'] ?? 'Unknown') . "\n" .
               "*Status:* {$leakData['status']}";
    }

    /**
     * Build target compromise message
     */
    protected function buildTargetCompromiseMessage(array $targetData): string
    {
        return "*🚨 Target Compromise Alert*\n" .
               "*Target:* {$targetData['value']}\n" .
               "*Type:* {$targetData['type']}\n" .
               "*Risk Score:* {$targetData['highest_risk_score']}/100\n" .
               "*Mentions:* {$targetData['total_mentions']}\n" .
               "*Status:* Compromised";
    }

    /**
     * Build evidence ready message
     */
    protected function buildEvidenceMessage(array $evidenceData): string
    {
        return "*📦 Evidence Package Ready*\n" .
               "*Leak:* {$evidenceData['leak_title']}\n" .
               "*Format:* {$evidenceData['format']}\n" .
               "*Size:* {$evidenceData['file_size']} bytes\n" .
               "*Download:* {$evidenceData['download_url']}\n" .
               "*Expires:* {$evidenceData['expires_at']}";
    }

    /**
     * Build alert summary message
     */
    protected function buildAlertSummaryMessage(array $summaryData): string
    {
        return "*📊 Alert Summary*\n" .
               "*New Leaks:* {$summaryData['new_leaks']}\n" .
               "*Confirmed Leaks:* {$summaryData['confirmed_leaks']}\n" .
               "*Compromised Targets:* {$summaryData['compromised_targets']}\n" .
               "*Time Period:* {$summaryData['time_period']}";
    }

    /**
     * Get risk level emoji
     */
    protected function getRiskEmoji(string $riskLevel): string
    {
        return match ($riskLevel) {
            'CRITICAL' => '🔴',
            'HIGH' => '🟠',
            'MEDIUM' => '🟡',
            'LOW' => '🟢',
            'INFO' => '🔵',
            default => '⚪',
        };
    }

    /**
     * Handle event callback
     */
    protected function handleEventCallback(array $webhookData): array
    {
        $event = $webhookData['event'] ?? [];
        $eventType = $event['type'] ?? '';

        switch ($eventType) {
            case 'message':
                return $this->handleMessageEvent($event);
            case 'reaction_added':
                return $this->handleReactionEvent($event);
            case 'app_mention':
                return $this->handleAppMentionEvent($event);
            default:
                return ['success' => true, 'message' => 'Event processed'];
        }
    }

    /**
     * Handle message event
     */
    protected function handleMessageEvent(array $event): array
    {
        // Could trigger search or other actions based on message content
        return ['success' => true, 'message' => 'Message event processed'];
    }

    /**
     * Handle reaction event
     */
    protected function handleReactionEvent(array $event): array
    {
        // Could trigger actions based on reactions
        return ['success' => true, 'message' => 'Reaction event processed'];
    }

    /**
     * Handle app mention event
     */
    protected function handleAppMentionEvent(array $event): array
    {
        $text = $event['text'] ?? '';
        $channel = $event['channel'] ?? '';

        // Could parse commands and trigger actions
        if (stripos($text, 'search') !== false) {
            // Trigger search
        } elseif (stripos($text, 'status') !== false) {
            // Send status update
        }

        return ['success' => true, 'message' => 'App mention processed'];
    }
}