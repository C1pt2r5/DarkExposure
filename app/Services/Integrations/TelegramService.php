<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class TelegramService
{
    protected $botToken;
    protected $webhookUrl;

    public function __construct()
    {
        $this->botToken = config('services.telegram.bot_token');
        $this->webhookUrl = config('services.telegram.webhook_url');
    }

    /**
     * Send leak notification to Telegram
     */
    public function sendLeakNotification(string $chatId, array $leakData): bool
    {
        $message = $this->buildLeakMessage($leakData);
        return $this->sendMessage($chatId, $message);
    }

    /**
     * Send target compromise notification to Telegram
     */
    public function sendTargetCompromiseNotification(string $chatId, array $targetData): bool
    {
        $message = $this->buildTargetCompromiseMessage($targetData);
        return $this->sendMessage($chatId, $message);
    }

    /**
     * Send evidence ready notification to Telegram
     */
    public function sendEvidenceReadyNotification(string $chatId, array $evidenceData): bool
    {
        $message = $this->buildEvidenceMessage($evidenceData);
        return $this->sendMessage($chatId, $message);
    }

    /**
     * Send alert summary to Telegram
     */
    public function sendAlertSummary(string $chatId, array $summaryData): bool
    {
        $message = $this->buildAlertSummaryMessage($summaryData);
        return $this->sendMessage($chatId, $message);
    }

    /**
     * Send custom message to Telegram
     */
    public function sendCustomMessage(string $chatId, string $message, array $keyboard = []): bool
    {
        return $this->sendMessage($chatId, $message, $keyboard);
    }

    /**
     * Send message with inline keyboard to Telegram
     */
    public function sendInlineKeyboardMessage(string $chatId, string $message, array $buttons): bool
    {
        $keyboard = [
            'inline_keyboard' => $buttons,
        ];
        return $this->sendMessage($chatId, $message, $keyboard);
    }

    /**
     * Send photo to Telegram
     */
    public function sendPhoto(string $chatId, string $photoUrl, string $caption = ''): bool
    {
        if (!$this->botToken) {
            Log::warning('Telegram bot token not configured');
            return false;
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post("https://api.telegram.org/bot$this->botToken/sendPhoto", [
                'chat_id' => $chatId,
                'photo' => $photoUrl,
                'caption' => $caption,
                'parse_mode' => 'Markdown',
            ]);

            if ($response->successful() && $response->json('ok')) {
                Log::info('Photo sent to Telegram successfully', [
                    'chat_id' => $chatId,
                    'photo_url' => $photoUrl,
                ]);
                return true;
            } else {
                Log::error('Failed to send photo to Telegram', [
                    'chat_id' => $chatId,
                    'photo_url' => $photoUrl,
                    'error' => $response->body(),
                ]);
                return false;
            }
        } catch (Exception $e) {
            Log::error('Error sending photo to Telegram', [
                'chat_id' => $chatId,
                'photo_url' => $photoUrl,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send document to Telegram
     */
    public function sendDocument(string $chatId, string $documentUrl, string $caption = ''): bool
    {
        if (!$this->botToken) {
            return false;
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post("https://api.telegram.org/bot$this->botToken/sendDocument", [
                'chat_id' => $chatId,
                'document' => $documentUrl,
                'caption' => $caption,
                'parse_mode' => 'Markdown',
            ]);

            return $response->successful() && $response->json('ok');
        } catch (Exception $e) {
            Log::error('Error sending document to Telegram', [
                'chat_id' => $chatId,
                'document_url' => $documentUrl,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Get Telegram chat information
     */
    public function getChatInfo(string $chatId): ?array
    {
        if (!$this->botToken) {
            return null;
        }

        try {
            $response = Http::get("https://api.telegram.org/bot$this->botToken/getChat", [
                'chat_id' => $chatId,
            ]);

            if ($response->successful() && $response->json('ok')) {
                return $response->json('result');
            } else {
                Log::error('Failed to get Telegram chat info', [
                    'chat_id' => $chatId,
                    'error' => $response->body(),
                ]);
                return null;
            }
        } catch (Exception $e) {
            Log::error('Error getting Telegram chat info', [
                'chat_id' => $chatId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Set Telegram bot webhook
     */
    public function setWebhook(string $webhookUrl): bool
    {
        if (!$this->botToken) {
            return false;
        }

        try {
            $response = Http::post("https://api.telegram.org/bot$this->botToken/setWebhook", [
                'url' => $webhookUrl,
            ]);

            return $response->successful() && $response->json('ok');
        } catch (Exception $e) {
            Log::error('Error setting Telegram webhook', [
                'webhook_url' => $webhookUrl,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Delete Telegram bot webhook
     */
    public function deleteWebhook(): bool
    {
        if (!$this->botToken) {
            return false;
        }

        try {
            $response = Http::post("https://api.telegram.org/bot$this->botToken/deleteWebhook");
            return $response->successful() && $response->json('ok');
        } catch (Exception $e) {
            Log::error('Error deleting Telegram webhook', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Get Telegram integration status
     */
    public function getIntegrationStatus(): array
    {
        return [
            'enabled' => !empty($this->botToken),
            'bot_token_configured' => !empty($this->botToken),
            'webhook_url_configured' => !empty($this->webhookUrl),
            'capabilities' => [
                'text_messages',
                'photos',
                'documents',
                'inline_keyboards',
                'custom_keyboards',
                'webhook_events',
            ],
        ];
    }

    /**
     * Test Telegram integration
     */
    public function testIntegration(string $chatId): array
    {
        try {
            $testMessage = "🧪 DarkExposure Telegram integration test - " . now()->toDateTimeString();
            $result = $this->sendCustomMessage($chatId, $testMessage);

            return [
                'success' => $result,
                'message' => $result ? 'Telegram integration test successful' : 'Telegram integration test failed',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Telegram integration test failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Process incoming Telegram webhook
     */
    public function processWebhook(array $webhookData): array
    {
        try {
            $message = $webhookData['message'] ?? $webhookData['edited_message'] ?? null;
            $callbackQuery = $webhookData['callback_query'] ?? null;

            if ($message) {
                return $this->handleMessage($message);
            } elseif ($callbackQuery) {
                return $this->handleCallbackQuery($callbackQuery);
            }

            return ['success' => true, 'message' => 'Webhook processed'];
        } catch (Exception $e) {
            Log::error('Error processing Telegram webhook', [
                'error' => $e->getMessage(),
                'data' => $webhookData,
            ]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Send message to Telegram
     */
    protected function sendMessage(string $chatId, string $text, array $keyboard = []): bool
    {
        if (!$this->botToken) {
            Log::warning('Telegram bot token not configured');
            return false;
        }

        try {
            $payload = [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'Markdown',
            ];

            if (!empty($keyboard)) {
                $payload['reply_markup'] = $keyboard;
            }

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post("https://api.telegram.org/bot$this->botToken/sendMessage", $payload);

            if ($response->successful() && $response->json('ok')) {
                Log::info('Message sent to Telegram successfully', [
                    'chat_id' => $chatId,
                    'message_id' => $response->json('result.message_id'),
                ]);
                return true;
            } else {
                Log::error('Failed to send message to Telegram', [
                    'chat_id' => $chatId,
                    'error' => $response->body(),
                ]);
                return false;
            }
        } catch (Exception $e) {
            Log::error('Error sending message to Telegram', [
                'chat_id' => $chatId,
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
        
        return "*$riskEmoji New Data Leak Detected*\n\n" .
               "*Title:* {$leakData['title']}\n" .
               "*Risk Level:* $riskLevel ({$leakData['risk_score']}/100)\n" .
               "*Source:* {$leakData['source_forum']}\n" .
               "*Discovered:* " . ($leakData['discovered_at'] ?? 'Unknown') . "\n" .
               "*Status:* {$leakData['status']}\n\n" .
               "*[View Details](" . config('app.url') . "/leaks/" . ($leakData['id'] ?? '') . ")*";
    }

    /**
     * Build target compromise message
     */
    protected function buildTargetCompromiseMessage(array $targetData): string
    {
        return "*🚨 Target Compromise Alert*\n\n" .
               "*Target:* {$targetData['value']}\n" .
               "*Type:* {$targetData['type']}\n" .
               "*Risk Score:* {$targetData['highest_risk_score']}/100\n" .
               "*Mentions:* {$targetData['total_mentions']}\n" .
               "*Status:* Compromised\n\n" .
               "*[View Target](" . config('app.url') . "/targets/" . ($targetData['id'] ?? '') . ")*";
    }

    /**
     * Build evidence ready message
     */
    protected function buildEvidenceMessage(array $evidenceData): string
    {
        return "*📦 Evidence Package Ready*\n\n" .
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
        return "*📊 Alert Summary*\n\n" .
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
     * Handle incoming message
     */
    protected function handleMessage(array $message): array
    {
        $text = $message['text'] ?? '';
        $chatId = $message['chat']['id'] ?? '';
        $userId = $message['from']['id'] ?? '';

        // Parse commands
        if (str_starts_with($text, '/')) {
            return $this->handleCommand($text, $chatId, $userId);
        }

        // Handle regular messages
        return ['success' => true, 'message' => 'Message processed'];
    }

    /**
     * Handle callback query
     */
    protected function handleCallbackQuery(array $callbackQuery): array
    {
        $data = $callbackQuery['data'] ?? '';
        $message = $callbackQuery['message'] ?? [];
        $chatId = $message['chat']['id'] ?? '';
        $userId = $callbackQuery['from']['id'] ?? '';

        // Handle button clicks
        if (str_starts_with($data, 'leak_')) {
            return $this->handleLeakAction($data, $chatId, $userId);
        } elseif (str_starts_with($data, 'target_')) {
            return $this->handleTargetAction($data, $chatId, $userId);
        }

        return ['success' => true, 'message' => 'Callback processed'];
    }

    /**
     * Handle bot commands
     */
    protected function handleCommand(string $command, string $chatId, string $userId): array
    {
        switch ($command) {
            case '/start':
                $welcomeMessage = "Welcome to DarkExposure Bot! Use /help to see available commands.";
                $this->sendMessage($chatId, $welcomeMessage);
                break;
            case '/help':
                $helpMessage = $this->getHelpMessage();
                $this->sendMessage($chatId, $helpMessage);
                break;
            case '/status':
                $statusMessage = $this->getStatusMessage();
                $this->sendMessage($chatId, $statusMessage);
                break;
            case '/subscribe':
                // Handle subscription logic
                break;
            case '/unsubscribe':
                // Handle unsubscription logic
                break;
        }

        return ['success' => true, 'message' => 'Command processed'];
    }

    /**
     * Handle leak actions
     */
    protected function handleLeakAction(string $action, string $chatId, string $userId): array
    {
        // Handle leak-specific actions like viewing details, marking as read, etc.
        return ['success' => true, 'message' => 'Leak action processed'];
    }

    /**
     * Handle target actions
     */
    protected function handleTargetAction(string $action, string $chatId, string $userId): array
    {
        // Handle target-specific actions
        return ['success' => true, 'message' => 'Target action processed'];
    }

    /**
     * Get help message
     */
    protected function getHelpMessage(): string
    {
        return "*Available Commands:*\n" .
               "/start - Start the bot\n" .
               "/help - Show this help message\n" .
               "/status - Get system status\n" .
               "/subscribe - Subscribe to notifications\n" .
               "/unsubscribe - Unsubscribe from notifications\n\n" .
               "The bot will automatically send notifications for:\n" .
               "• New data leaks\n" .
               "• Target compromises\n" .
               "• Evidence package availability\n" .
               "• Alert summaries";
    }

    /**
     * Get status message
     */
    protected function getStatusMessage(): string
    {
        return "*DarkExposure Bot Status:*\n" .
               "✅ Active and monitoring\n" .
               "📊 Real-time notifications enabled\n" .
               "🔒 Secure communication\n" .
               "🌐 Dark web monitoring active";
    }
}