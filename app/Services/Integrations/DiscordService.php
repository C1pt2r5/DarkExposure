<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class DiscordService
{
    protected $botToken;
    protected $clientId;
    protected $clientSecret;
    protected $webhookUrl;

    public function __construct()
    {
        $this->botToken = config('services.discord.bot_token');
        $this->clientId = config('services.discord.client_id');
        $this->clientSecret = config('services.discord.client_secret');
        $this->webhookUrl = config('services.discord.webhook_url');
    }

    /**
     * Send leak notification to Discord
     */
    public function sendLeakNotification(string $channelId, array $leakData): bool
    {
        $embed = $this->buildLeakEmbed($leakData);
        return $this->sendMessage($channelId, '', [$embed]);
    }

    /**
     * Send target compromise notification to Discord
     */
    public function sendTargetCompromiseNotification(string $channelId, array $targetData): bool
    {
        $embed = $this->buildTargetCompromiseEmbed($targetData);
        return $this->sendMessage($channelId, '', [$embed]);
    }

    /**
     * Send evidence ready notification to Discord
     */
    public function sendEvidenceReadyNotification(string $channelId, array $evidenceData): bool
    {
        $embed = $this->buildEvidenceEmbed($evidenceData);
        return $this->sendMessage($channelId, '', [$embed]);
    }

    /**
     * Send alert summary to Discord
     */
    public function sendAlertSummary(string $channelId, array $summaryData): bool
    {
        $embed = $this->buildAlertSummaryEmbed($summaryData);
        return $this->sendMessage($channelId, '', [$embed]);
    }

    /**
     * Send custom message to Discord
     */
    public function sendCustomMessage(string $channelId, string $content, array $embeds = []): bool
    {
        return $this->sendMessage($channelId, $content, $embeds);
    }

    /**
     * Send message with buttons to Discord
     */
    public function sendActionableMessage(string $channelId, string $content, array $embeds, array $components): bool
    {
        return $this->sendMessage($channelId, $content, $embeds, $components);
    }

    /**
     * Create Discord webhook
     */
    public function createWebhook(string $channelId, string $name): ?string
    {
        if (!$this->botToken) {
            Log::warning('Discord bot token not configured');
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bot ' . $this->botToken,
                'Content-Type' => 'application/json',
            ])->post("https://discord.com/api/v10/channels/$channelId/webhooks", [
                'name' => $name,
            ]);

            if ($response->successful()) {
                $webhookUrl = "https://discord.com/api/webhooks/{$response->json('id')}/{$response->json('token')}";
                Log::info('Discord webhook created', [
                    'channel_id' => $channelId,
                    'webhook_id' => $response->json('id'),
                    'webhook_url' => $webhookUrl,
                ]);
                return $webhookUrl;
            } else {
                Log::error('Failed to create Discord webhook', [
                    'channel_id' => $channelId,
                    'error' => $response->body(),
                ]);
                return null;
            }
        } catch (Exception $e) {
            Log::error('Error creating Discord webhook', [
                'channel_id' => $channelId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Send message via webhook
     */
    public function sendWebhookMessage(string $webhookUrl, string $content, array $embeds = [], array $components = []): bool
    {
        if (!$webhookUrl) {
            Log::warning('Discord webhook URL not configured');
            return false;
        }

        try {
            $payload = [
                'content' => $content,
                'embeds' => $embeds,
            ];

            if (!empty($components)) {
                $payload['components'] = $components;
            }

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($webhookUrl, $payload);

            return $response->successful();
        } catch (Exception $e) {
            Log::error('Error sending Discord webhook message', [
                'webhook_url' => $webhookUrl,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Get Discord integration status
     */
    public function getIntegrationStatus(): array
    {
        return [
            'enabled' => !empty($this->botToken),
            'bot_token_configured' => !empty($this->botToken),
            'client_id_configured' => !empty($this->clientId),
            'webhook_url_configured' => !empty($this->webhookUrl),
            'capabilities' => [
                'embeds',
                'webhooks',
                'action_buttons',
                'rich_formatting',
                'file_uploads',
            ],
        ];
    }

    /**
     * Test Discord integration
     */
    public function testIntegration(string $channelId): array
    {
        try {
            $testContent = "🧪 DarkExposure Discord integration test - " . now()->toDateTimeString();
            $testEmbed = [
                'title' => 'Integration Test',
                'description' => $testContent,
                'color' => 0x0076D7,
                'timestamp' => now()->toIso8601String(),
            ];

            $result = $this->sendCustomMessage($channelId, '', [$testEmbed]);

            return [
                'success' => $result,
                'message' => $result ? 'Discord integration test successful' : 'Discord integration test failed',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Discord integration test failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Send message to Discord channel
     */
    protected function sendMessage(string $channelId, string $content, array $embeds = [], array $components = []): bool
    {
        if (!$this->botToken) {
            Log::warning('Discord bot token not configured');
            return false;
        }

        try {
            $payload = [
                'content' => $content,
                'embeds' => $embeds,
            ];

            if (!empty($components)) {
                $payload['components'] = $components;
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bot ' . $this->botToken,
                'Content-Type' => 'application/json',
            ])->post("https://discord.com/api/v10/channels/$channelId/messages", $payload);

            if ($response->successful()) {
                Log::info('Message sent to Discord successfully', [
                    'channel_id' => $channelId,
                    'message_id' => $response->json('id'),
                ]);
                return true;
            } else {
                Log::error('Failed to send message to Discord', [
                    'channel_id' => $channelId,
                    'error' => $response->body(),
                ]);
                return false;
            }
        } catch (Exception $e) {
            Log::error('Error sending message to Discord', [
                'channel_id' => $channelId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Build leak notification embed
     */
    protected function buildLeakEmbed(array $leakData): array
    {
        $riskLevel = $leakData['risk_level'] ?? 'UNKNOWN';
        $riskColor = $this->getRiskColor($riskLevel);
        $riskEmoji = $this->getRiskEmoji($riskLevel);

        return [
            'title' => "$riskEmoji New Data Leak Detected",
            'description' => $leakData['title'] ?? 'Unknown',
            'color' => $riskColor,
            'fields' => [
                ['name' => 'Risk Level', 'value' => "$riskLevel ({$leakData['risk_score']}/100)", 'inline' => true],
                ['name' => 'Source', 'value' => $leakData['source_forum'] ?? 'Unknown', 'inline' => true],
                ['name' => 'Discovered', 'value' => $leakData['discovered_at'] ?? 'Unknown', 'inline' => true],
                ['name' => 'Status', 'value' => $leakData['status'] ?? 'Unknown', 'inline' => true],
                ['name' => 'Source URL', 'value' => $leakData['source_url'] ?? 'Not available', 'inline' => false],
            ],
            'timestamp' => now()->toIso8601String(),
            'footer' => [
                'text' => 'DarkExposure Monitoring',
            ],
        ];
    }

    /**
     * Build target compromise embed
     */
    protected function buildTargetCompromiseEmbed(array $targetData): array
    {
        return [
            'title' => '🚨 Target Compromise Alert',
            'description' => $targetData['value'] ?? 'Unknown Target',
            'color' => 0xFF0000,
            'fields' => [
                ['name' => 'Target Type', 'value' => $targetData['type'] ?? 'Unknown', 'inline' => true],
                ['name' => 'Risk Score', 'value' => $targetData['highest_risk_score'] ?? 'Unknown', 'inline' => true],
                ['name' => 'Total Mentions', 'value' => $targetData['total_mentions'] ?? '0', 'inline' => true],
                ['name' => 'Status', 'value' => 'Compromised', 'inline' => true],
                ['name' => 'Last Seen', 'value' => $targetData['last_seen_at'] ?? 'Unknown', 'inline' => false],
            ],
            'timestamp' => now()->toIso8601String(),
            'footer' => [
                'text' => 'DarkExposure Monitoring',
            ],
        ];
    }

    /**
     * Build evidence ready embed
     */
    protected function buildEvidenceEmbed(array $evidenceData): array
    {
        return [
            'title' => '📦 Evidence Package Ready',
            'description' => $evidenceData['leak_title'] ?? 'Unknown Leak',
            'color' => 0x00FF00,
            'fields' => [
                ['name' => 'Format', 'value' => $evidenceData['format'] ?? 'Unknown', 'inline' => true],
                ['name' => 'File Size', 'value' => $this->formatFileSize($evidenceData['file_size'] ?? 0), 'inline' => true],
                ['name' => 'Expires At', 'value' => $evidenceData['expires_at'] ?? 'Unknown', 'inline' => true],
                ['name' => 'Download URL', 'value' => $evidenceData['download_url'] ?? 'Not available', 'inline' => false],
            ],
            'timestamp' => now()->toIso8601String(),
            'footer' => [
                'text' => 'DarkExposure Monitoring',
            ],
        ];
    }

    /**
     * Build alert summary embed
     */
    protected function buildAlertSummaryEmbed(array $summaryData): array
    {
        return [
            'title' => '📊 Alert Summary',
            'description' => $summaryData['time_period'] ?? 'Last 24 Hours',
            'color' => 0x0076D7,
            'fields' => [
                ['name' => 'New Leaks', 'value' => $summaryData['new_leaks'] ?? '0', 'inline' => true],
                ['name' => 'Confirmed Leaks', 'value' => $summaryData['confirmed_leaks'] ?? '0', 'inline' => true],
                ['name' => 'Compromised Targets', 'value' => $summaryData['compromised_targets'] ?? '0', 'inline' => true],
                ['name' => 'Average Response Time', 'value' => $summaryData['avg_response_time'] ?? 'N/A', 'inline' => true],
            ],
            'timestamp' => now()->toIso8601String(),
            'footer' => [
                'text' => 'DarkExposure Monitoring',
            ],
        ];
    }

    /**
     * Get risk level color for Discord
     */
    protected function getRiskColor(string $riskLevel): int
    {
        return match ($riskLevel) {
            'CRITICAL' => 0xFF0000, // Red
            'HIGH' => 0xFF8C00,     // Orange
            'MEDIUM' => 0xFFD700,   // Yellow
            'LOW' => 0x00FF00,      // Green
            'INFO' => 0x0076D7,     // Blue
            default => 0x808080,    // Gray
        };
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
     * Format file size for display
     */
    protected function formatFileSize(int $bytes): string
    {
        if ($bytes === 0) return '0 B';
        
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * Build action buttons for Discord
     */
    public function buildActionButtons(array $actions): array
    {
        $components = [];
        
        foreach ($actions as $action) {
            $components[] = [
                'type' => 1, // Action row
                'components' => [
                    [
                        'type' => 2, // Button
                        'style' => $action['style'] ?? 1, // Primary
                        'label' => $action['label'],
                        'custom_id' => $action['custom_id'] ?? null,
                        'url' => $action['url'] ?? null,
                    ],
                ],
            ];
        }

        return $components;
    }

    /**
     * Process incoming Discord interaction
     */
    public function processInteraction(array $interactionData): array
    {
        try {
            $type = $interactionData['type'] ?? 0;
            $data = $interactionData['data'] ?? [];
            $member = $interactionData['member'] ?? [];
            $user = $interactionData['user'] ?? [];

            switch ($type) {
                case 2: // Component interaction
                    return $this->handleComponentInteraction($data, $member, $user);
                case 3: // Message component
                    return $this->handleMessageComponent($data, $member, $user);
                default:
                    return ['success' => true, 'message' => 'Interaction processed'];
            }
        } catch (Exception $e) {
            Log::error('Error processing Discord interaction', [
                'error' => $e->getMessage(),
                'data' => $interactionData,
            ]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Handle component interaction
     */
    protected function handleComponentInteraction(array $data, array $member, array $user): array
    {
        $customId = $data['custom_id'] ?? '';
        $values = $data['values'] ?? [];

        // Handle button clicks and select menu selections
        if (str_starts_with($customId, 'leak_')) {
            return $this->handleLeakAction($customId, $member, $user);
        } elseif (str_starts_with($customId, 'target_')) {
            return $this->handleTargetAction($customId, $member, $user);
        }

        return ['success' => true, 'message' => 'Component interaction processed'];
    }

    /**
     * Handle message component
     */
    protected function handleMessageComponent(array $data, array $member, array $user): array
    {
        // Handle message-specific interactions
        return ['success' => true, 'message' => 'Message component processed'];
    }

    /**
     * Handle leak actions
     */
    protected function handleLeakAction(string $action, array $member, array $user): array
    {
        // Handle leak-specific actions
        return ['success' => true, 'message' => 'Leak action processed'];
    }

    /**
     * Handle target actions
     */
    protected function handleTargetAction(string $action, array $member, array $user): array
    {
        // Handle target-specific actions
        return ['success' => true, 'message' => 'Target action processed'];
    }
}