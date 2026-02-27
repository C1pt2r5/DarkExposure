<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class TeamsService
{
    protected $webhookUrl;
    protected $botToken;
    protected $appId;
    protected $appPassword;

    public function __construct()
    {
        $this->webhookUrl = config('services.teams.webhook_url');
        $this->botToken = config('services.teams.bot_token');
        $this->appId = config('services.teams.app_id');
        $this->appPassword = config('services.teams.app_password');
    }

    /**
     * Send leak notification to Microsoft Teams
     */
    public function sendLeakNotification(string $webhookUrl, array $leakData): bool
    {
        $message = $this->buildLeakCard($leakData);
        return $this->sendAdaptiveCard($webhookUrl, $message);
    }

    /**
     * Send target compromise notification to Teams
     */
    public function sendTargetCompromiseNotification(string $webhookUrl, array $targetData): bool
    {
        $message = $this->buildTargetCompromiseCard($targetData);
        return $this->sendAdaptiveCard($webhookUrl, $message);
    }

    /**
     * Send evidence ready notification to Teams
     */
    public function sendEvidenceReadyNotification(string $webhookUrl, array $evidenceData): bool
    {
        $message = $this->buildEvidenceCard($evidenceData);
        return $this->sendAdaptiveCard($webhookUrl, $message);
    }

    /**
     * Send alert summary to Teams
     */
    public function sendAlertSummary(string $webhookUrl, array $summaryData): bool
    {
        $message = $this->buildAlertSummaryCard($summaryData);
        return $this->sendAdaptiveCard($webhookUrl, $message);
    }

    /**
     * Send custom message to Teams
     */
    public function sendCustomMessage(string $webhookUrl, string $title, string $text, array $sections = []): bool
    {
        $message = $this->buildCustomCard($title, $text, $sections);
        return $this->sendAdaptiveCard($webhookUrl, $message);
    }

    /**
     * Send message with action buttons to Teams
     */
    public function sendActionableMessage(string $webhookUrl, string $title, string $text, array $actions): bool
    {
        $message = $this->buildActionableCard($title, $text, $actions);
        return $this->sendAdaptiveCard($webhookUrl, $message);
    }

    /**
     * Create Teams channel
     */
    public function createChannel(string $teamId, string $channelName, string $description = ''): ?string
    {
        if (!$this->botToken) {
            Log::warning('Teams bot token not configured');
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->botToken,
                'Content-Type' => 'application/json',
            ])->post("https://graph.microsoft.com/v1.0/teams/$teamId/channels", [
                'displayName' => $channelName,
                'description' => $description ?: "Channel for $channelName notifications",
                'membershipType' => 'standard',
            ]);

            if ($response->successful()) {
                $channelId = $response->json('id');
                Log::info('Teams channel created', [
                    'team_id' => $teamId,
                    'channel_name' => $channelName,
                    'channel_id' => $channelId,
                ]);
                return $channelId;
            } else {
                Log::error('Failed to create Teams channel', [
                    'team_id' => $teamId,
                    'channel_name' => $channelName,
                    'error' => $response->body(),
                ]);
                return null;
            }
        } catch (Exception $e) {
            Log::error('Error creating Teams channel', [
                'team_id' => $teamId,
                'channel_name' => $channelName,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Send message to specific Teams channel
     */
    public function sendMessageToChannel(string $teamId, string $channelId, array $messageData): bool
    {
        if (!$this->botToken) {
            return false;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->botToken,
                'Content-Type' => 'application/json',
            ])->post("https://graph.microsoft.com/v1.0/teams/$teamId/channels/$channelId/messages", $messageData);

            return $response->successful();
        } catch (Exception $e) {
            Log::error('Error sending message to Teams channel', [
                'team_id' => $teamId,
                'channel_id' => $channelId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Get Teams integration status
     */
    public function getIntegrationStatus(): array
    {
        return [
            'enabled' => !empty($this->webhookUrl),
            'webhook_url_configured' => !empty($this->webhookUrl),
            'bot_token_configured' => !empty($this->botToken),
            'app_id_configured' => !empty($this->appId),
            'capabilities' => [
                'adaptive_cards',
                'actionable_messages',
                'channel_management',
                'direct_messages',
                'message_formatting',
            ],
        ];
    }

    /**
     * Test Teams integration
     */
    public function testIntegration(string $webhookUrl): array
    {
        try {
            $testData = [
                'title' => '🧪 DarkExposure Teams Integration Test',
                'text' => 'This is a test message sent at ' . now()->toDateTimeString(),
                'themeColor' => '0076D7',
            ];

            $result = $this->sendCustomMessage($webhookUrl, $testData['title'], $testData['text']);
            
            return [
                'success' => $result,
                'message' => $result ? 'Teams integration test successful' : 'Teams integration test failed',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Teams integration test failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Send adaptive card to Teams webhook
     */
    protected function sendAdaptiveCard(string $webhookUrl, array $cardData): bool
    {
        if (!$webhookUrl) {
            Log::warning('Teams webhook URL not configured');
            return false;
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($webhookUrl, $cardData);

            if ($response->successful()) {
                Log::info('Adaptive card sent to Teams successfully', [
                    'webhook_url' => $webhookUrl,
                ]);
                return true;
            } else {
                Log::error('Failed to send adaptive card to Teams', [
                    'webhook_url' => $webhookUrl,
                    'status' => $response->status(),
                    'response' => $response->body(),
                ]);
                return false;
            }
        } catch (Exception $e) {
            Log::error('Error sending adaptive card to Teams', [
                'webhook_url' => $webhookUrl,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Build leak notification adaptive card
     */
    protected function buildLeakCard(array $leakData): array
    {
        $riskLevel = $leakData['risk_level'] ?? 'UNKNOWN';
        $riskColor = $this->getRiskColor($riskLevel);
        $riskEmoji = $this->getRiskEmoji($riskLevel);

        return [
            '@type' => 'MessageCard',
            '@context' => 'http://schema.org/extensions',
            'themeColor' => $riskColor,
            'summary' => 'New Data Leak Detected',
            'sections' => [
                [
                    'activityTitle' => "$riskEmoji New Data Leak Detected",
                    'activitySubtitle' => $leakData['title'] ?? 'Unknown',
                    'activityImage' => 'https://darkexposure.onion/assets/icons/leak-alert.png',
                    'facts' => [
                        ['name' => 'Risk Level', 'value' => "$riskLevel ({$leakData['risk_score']}/100)"],
                        ['name' => 'Source', 'value' => $leakData['source_forum'] ?? 'Unknown'],
                        ['name' => 'Discovered', 'value' => $leakData['discovered_at'] ?? 'Unknown'],
                        ['name' => 'Status', 'value' => $leakData['status'] ?? 'Unknown'],
                        ['name' => 'Source URL', 'value' => $leakData['source_url'] ?? 'Not available'],
                    ],
                    'markdown' => true,
                ],
            ],
            'potentialAction' => [
                [
                    '@type' => 'OpenUri',
                    'name' => 'View Details',
                    'targets' => [
                        [
                            'os' => 'default',
                            'uri' => config('app.url') . '/leaks/' . ($leakData['id'] ?? ''),
                        ],
                    ],
                ],
                [
                    '@type' => 'HttpPOST',
                    'name' => 'Mark as Reviewed',
                    'target' => config('app.url') . '/api/v1/leaks/' . ($leakData['id'] ?? '') . '/review',
                    'body' => json_encode(['status' => 'reviewed']),
                ],
            ],
        ];
    }

    /**
     * Build target compromise adaptive card
     */
    protected function buildTargetCompromiseCard(array $targetData): array
    {
        return [
            '@type' => 'MessageCard',
            '@context' => 'http://schema.org/extensions',
            'themeColor' => 'FF0000',
            'summary' => 'Target Compromise Alert',
            'sections' => [
                [
                    'activityTitle' => '🚨 Target Compromise Alert',
                    'activitySubtitle' => $targetData['value'] ?? 'Unknown Target',
                    'activityImage' => 'https://darkexposure.onion/assets/icons/target-alert.png',
                    'facts' => [
                        ['name' => 'Target Type', 'value' => $targetData['type'] ?? 'Unknown'],
                        ['name' => 'Risk Score', 'value' => $targetData['highest_risk_score'] ?? 'Unknown'],
                        ['name' => 'Total Mentions', 'value' => $targetData['total_mentions'] ?? '0'],
                        ['name' => 'Status', 'value' => 'Compromised'],
                        ['name' => 'Last Seen', 'value' => $targetData['last_seen_at'] ?? 'Unknown'],
                    ],
                    'markdown' => true,
                ],
            ],
            'potentialAction' => [
                [
                    '@type' => 'OpenUri',
                    'name' => 'View Target',
                    'targets' => [
                        [
                            'os' => 'default',
                            'uri' => config('app.url') . '/targets/' . ($targetData['id'] ?? ''),
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Build evidence ready adaptive card
     */
    protected function buildEvidenceCard(array $evidenceData): array
    {
        return [
            '@type' => 'MessageCard',
            '@context' => 'http://schema.org/extensions',
            'themeColor' => '00FF00',
            'summary' => 'Evidence Package Ready',
            'sections' => [
                [
                    'activityTitle' => '📦 Evidence Package Ready',
                    'activitySubtitle' => $evidenceData['leak_title'] ?? 'Unknown Leak',
                    'activityImage' => 'https://darkexposure.onion/assets/icons/evidence.png',
                    'facts' => [
                        ['name' => 'Format', 'value' => $evidenceData['format'] ?? 'Unknown'],
                        ['name' => 'File Size', 'value' => $this->formatFileSize($evidenceData['file_size'] ?? 0)],
                        ['name' => 'Expires At', 'value' => $evidenceData['expires_at'] ?? 'Unknown'],
                        ['name' => 'Download URL', 'value' => $evidenceData['download_url'] ?? 'Not available'],
                    ],
                    'markdown' => true,
                ],
            ],
            'potentialAction' => [
                [
                    '@type' => 'OpenUri',
                    'name' => 'Download Evidence',
                    'targets' => [
                        [
                            'os' => 'default',
                            'uri' => $evidenceData['download_url'] ?? '#',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Build alert summary adaptive card
     */
    protected function buildAlertSummaryCard(array $summaryData): array
    {
        return [
            '@type' => 'MessageCard',
            '@context' => 'http://schema.org/extensions',
            'themeColor' => '0076D7',
            'summary' => 'Alert Summary',
            'sections' => [
                [
                    'activityTitle' => '📊 Alert Summary',
                    'activitySubtitle' => $summaryData['time_period'] ?? 'Last 24 Hours',
                    'activityImage' => 'https://darkexposure.onion/assets/icons/summary.png',
                    'facts' => [
                        ['name' => 'New Leaks', 'value' => $summaryData['new_leaks'] ?? '0'],
                        ['name' => 'Confirmed Leaks', 'value' => $summaryData['confirmed_leaks'] ?? '0'],
                        ['name' => 'Compromised Targets', 'value' => $summaryData['compromised_targets'] ?? '0'],
                        ['name' => 'Average Response Time', 'value' => $summaryData['avg_response_time'] ?? 'N/A'],
                    ],
                    'markdown' => true,
                ],
            ],
            'potentialAction' => [
                [
                    '@type' => 'OpenUri',
                    'name' => 'View Dashboard',
                    'targets' => [
                        [
                            'os' => 'default',
                            'uri' => config('app.url') . '/dashboard',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Build custom adaptive card
     */
    protected function buildCustomCard(string $title, string $text, array $sections = []): array
    {
        $card = [
            '@type' => 'MessageCard',
            '@context' => 'http://schema.org/extensions',
            'themeColor' => '0076D7',
            'summary' => $title,
            'sections' => [
                [
                    'activityTitle' => $title,
                    'text' => $text,
                    'markdown' => true,
                ],
            ],
        ];

        if (!empty($sections)) {
            $card['sections'][0]['facts'] = $sections;
        }

        return $card;
    }

    /**
     * Build actionable adaptive card
     */
    protected function buildActionableCard(string $title, string $text, array $actions): array
    {
        $card = $this->buildCustomCard($title, $text);
        
        if (!empty($actions)) {
            $card['potentialAction'] = $actions;
        }

        return $card;
    }

    /**
     * Get risk level color for Teams
     */
    protected function getRiskColor(string $riskLevel): string
    {
        return match ($riskLevel) {
            'CRITICAL' => 'FF0000', // Red
            'HIGH' => 'FF8C00',     // Orange
            'MEDIUM' => 'FFD700',   // Yellow
            'LOW' => '00FF00',      // Green
            'INFO' => '0076D7',     // Blue
            default => '808080',    // Gray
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
}