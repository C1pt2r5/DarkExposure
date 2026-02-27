<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class TicketingService
{
    protected $jiraConfig;
    protected $servicenowConfig;
    protected $zendeskConfig;

    public function __construct()
    {
        $this->jiraConfig = config('services.jira');
        $this->servicenowConfig = config('services.servicenow');
        $this->zendeskConfig = config('services.zendesk');
    }

    /**
     * Create ticket for leak detection
     */
    public function createLeakTicket(array $leakData, string $priority = 'High'): ?string
    {
        $ticketData = $this->buildLeakTicketData($leakData, $priority);
        
        if ($this->jiraConfig['enabled'] ?? false) {
            return $this->createJiraTicket($ticketData);
        } elseif ($this->servicenowConfig['enabled'] ?? false) {
            return $this->createServiceNowTicket($ticketData);
        } elseif ($this->zendeskConfig['enabled'] ?? false) {
            return $this->createZendeskTicket($ticketData);
        }

        return null;
    }

    /**
     * Create ticket for target compromise
     */
    public function createTargetCompromiseTicket(array $targetData, string $priority = 'High'): ?string
    {
        $ticketData = $this->buildTargetCompromiseTicketData($targetData, $priority);
        
        if ($this->jiraConfig['enabled'] ?? false) {
            return $this->createJiraTicket($ticketData);
        } elseif ($this->servicenowConfig['enabled'] ?? false) {
            return $this->createServiceNowTicket($ticketData);
        } elseif ($this->zendeskConfig['enabled'] ?? false) {
            return $this->createZendeskTicket($ticketData);
        }

        return null;
    }

    /**
     * Create ticket for security alert
     */
    public function createAlertTicket(array $alertData, string $priority = 'Medium'): ?string
    {
        $ticketData = $this->buildAlertTicketData($alertData, $priority);
        
        if ($this->jiraConfig['enabled'] ?? false) {
            return $this->createJiraTicket($ticketData);
        } elseif ($this->servicenowConfig['enabled'] ?? false) {
            return $this->createServiceNowTicket($ticketData);
        } elseif ($this->zendeskConfig['enabled'] ?? false) {
            return $this->createZendeskTicket($ticketData);
        }

        return null;
    }

    /**
     * Update ticket status
     */
    public function updateTicket(string $ticketId, string $status, string $comment = ''): bool
    {
        if ($this->jiraConfig['enabled'] ?? false) {
            return $this->updateJiraTicket($ticketId, $status, $comment);
        } elseif ($this->servicenowConfig['enabled'] ?? false) {
            return $this->updateServiceNowTicket($ticketId, $status, $comment);
        } elseif ($this->zendeskConfig['enabled'] ?? false) {
            return $this->updateZendeskTicket($ticketId, $status, $comment);
        }

        return false;
    }

    /**
     * Add comment to ticket
     */
    public function addTicketComment(string $ticketId, string $comment): bool
    {
        if ($this->jiraConfig['enabled'] ?? false) {
            return $this->addJiraComment($ticketId, $comment);
        } elseif ($this->servicenowConfig['enabled'] ?? false) {
            return $this->addServiceNowComment($ticketId, $comment);
        } elseif ($this->zendeskConfig['enabled'] ?? false) {
            return $this->addZendeskComment($ticketId, $comment);
        }

        return false;
    }

    /**
     * Get ticket details
     */
    public function getTicketDetails(string $ticketId): ?array
    {
        if ($this->jiraConfig['enabled'] ?? false) {
            return $this->getJiraTicket($ticketId);
        } elseif ($this->servicenowConfig['enabled'] ?? false) {
            return $this->getServiceNowTicket($ticketId);
        } elseif ($this->zendeskConfig['enabled'] ?? false) {
            return $this->getZendeskTicket($ticketId);
        }

        return null;
    }

    /**
     * Create ticket in Jira
     */
    public function createJiraTicket(array $ticketData): ?string
    {
        if (!$this->jiraConfig['base_url'] || !$this->jiraConfig['username'] || !$this->jiraConfig['api_token']) {
            Log::warning('Jira configuration incomplete');
            return null;
        }

        try {
            $payload = [
                'fields' => [
                    'project' => ['key' => $this->jiraConfig['project_key']],
                    'summary' => $ticketData['summary'],
                    'description' => $ticketData['description'],
                    'issuetype' => ['name' => $ticketData['issue_type'] ?? 'Task'],
                    'priority' => ['name' => $ticketData['priority']],
                    'labels' => $ticketData['labels'] ?? ['darkexposure', 'security'],
                    'components' => $ticketData['components'] ? array_map(function($component) { return ['name' => $component]; }, $ticketData['components']) : [],
                ],
            ];

            $response = Http::withBasicAuth($this->jiraConfig['username'], $this->jiraConfig['api_token'])
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($this->jiraConfig['base_url'] . '/rest/api/3/issue', $payload);

            if ($response->successful()) {
                $ticketKey = $response->json('key');
                Log::info('Jira ticket created successfully', [
                    'ticket_key' => $ticketKey,
                    'summary' => $ticketData['summary'],
                ]);
                
                // Add attachments if provided
                if (!empty($ticketData['attachments'])) {
                    $this->addJiraAttachments($ticketKey, $ticketData['attachments']);
                }
                
                return $ticketKey;
            } else {
                Log::error('Failed to create Jira ticket', [
                    'summary' => $ticketData['summary'],
                    'error' => $response->body(),
                ]);
                return null;
            }
        } catch (Exception $e) {
            Log::error('Error creating Jira ticket', [
                'summary' => $ticketData['summary'],
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Create ticket in ServiceNow
     */
    public function createServiceNowTicket(array $ticketData): ?string
    {
        if (!$this->servicenowConfig['instance_url'] || !$this->servicenowConfig['username'] || !$this->servicenowConfig['password']) {
            Log::warning('ServiceNow configuration incomplete');
            return null;
        }

        try {
            $payload = [
                'short_description' => $ticketData['summary'],
                'description' => $ticketData['description'],
                'priority' => $this->mapPriorityToServiceNow($ticketData['priority']),
                'severity' => $this->mapPriorityToServiceNow($ticketData['priority']),
                'category' => $ticketData['category'] ?? 'Security',
                'subcategory' => $ticketData['subcategory'] ?? 'Threat Detection',
                'u_source' => 'DarkExposure',
                'contact_type' => 'System',
                'assignment_group' => $ticketData['assignment_group'] ?? $this->servicenowConfig['default_assignment_group'],
                'caller_id' => $ticketData['caller_id'] ?? $this->servicenowConfig['default_caller_id'],
            ];

            $response = Http::withBasicAuth($this->servicenowConfig['username'], $this->servicenowConfig['password'])
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($this->servicenowConfig['instance_url'] . '/api/now/table/incident', $payload);

            if ($response->successful()) {
                $ticketNumber = $response->json('result.number');
                $sysId = $response->json('result.sys_id');
                Log::info('ServiceNow ticket created successfully', [
                    'ticket_number' => $ticketNumber,
                    'sys_id' => $sysId,
                    'summary' => $ticketData['summary'],
                ]);
                return $ticketNumber;
            } else {
                Log::error('Failed to create ServiceNow ticket', [
                    'summary' => $ticketData['summary'],
                    'error' => $response->body(),
                ]);
                return null;
            }
        } catch (Exception $e) {
            Log::error('Error creating ServiceNow ticket', [
                'summary' => $ticketData['summary'],
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Create ticket in Zendesk
     */
    public function createZendeskTicket(array $ticketData): ?string
    {
        if (!$this->zendeskConfig['subdomain'] || !$this->zendeskConfig['email'] || !$this->zendeskConfig['api_token']) {
            Log::warning('Zendesk configuration incomplete');
            return null;
        }

        try {
            $payload = [
                'ticket' => [
                    'subject' => $ticketData['summary'],
                    'comment' => [
                        'body' => $ticketData['description'],
                        'public' => false,
                    ],
                    'priority' => strtolower($ticketData['priority']),
                    'type' => $ticketData['issue_type'] ?? 'incident',
                    'group_id' => $ticketData['group_id'] ?? $this->zendeskConfig['default_group_id'],
                    'tags' => $ticketData['labels'] ?? ['darkexposure', 'security'],
                    'custom_fields' => [
                        ['id' => $this->zendeskConfig['source_field_id'], 'value' => 'darkexposure'],
                        ['id' => $this->zendeskConfig['severity_field_id'], 'value' => strtolower($ticketData['priority'])],
                    ],
                ],
            ];

            $response = Http::withBasicAuth($this->zendeskConfig['email'] . '/token', $this->zendeskConfig['api_token'])
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post("https://{$this->zendeskConfig['subdomain']}.zendesk.com/api/v2/tickets.json", $payload);

            if ($response->successful()) {
                $ticketId = $response->json('ticket.id');
                Log::info('Zendesk ticket created successfully', [
                    'ticket_id' => $ticketId,
                    'subject' => $ticketData['summary'],
                ]);
                
                // Add attachments if provided
                if (!empty($ticketData['attachments'])) {
                    $this->addZendeskAttachments($ticketId, $ticketData['attachments']);
                }
                
                return (string) $ticketId;
            } else {
                Log::error('Failed to create Zendesk ticket', [
                    'subject' => $ticketData['summary'],
                    'error' => $response->body(),
                ]);
                return null;
            }
        } catch (Exception $e) {
            Log::error('Error creating Zendesk ticket', [
                'subject' => $ticketData['summary'],
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Update Jira ticket
     */
    protected function updateJiraTicket(string $ticketId, string $status, string $comment = ''): bool
    {
        try {
            $payload = [
                'update' => [
                    'comment' => $comment ? [['add' => ['body' => $comment]]] : [],
                ],
                'fields' => [
                    'status' => ['name' => $status],
                ],
            ];

            $response = Http::withBasicAuth($this->jiraConfig['username'], $this->jiraConfig['api_token'])
                ->withHeaders(['Content-Type' => 'application/json'])
                ->put($this->jiraConfig['base_url'] . "/rest/api/3/issue/$ticketId", $payload);

            return $response->successful();
        } catch (Exception $e) {
            Log::error('Error updating Jira ticket', [
                'ticket_id' => $ticketId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Update ServiceNow ticket
     */
    protected function updateServiceNowTicket(string $ticketId, string $status, string $comment = ''): bool
    {
        try {
            $payload = [
                'state' => $this->mapStatusToServiceNow($status),
                'work_notes' => $comment,
            ];

            $response = Http::withBasicAuth($this->servicenowConfig['username'], $this->servicenowConfig['password'])
                ->withHeaders(['Content-Type' => 'application/json'])
                ->put($this->servicenowConfig['instance_url'] . "/api/now/table/incident/$ticketId", $payload);

            return $response->successful();
        } catch (Exception $e) {
            Log::error('Error updating ServiceNow ticket', [
                'ticket_id' => $ticketId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Update Zendesk ticket
     */
    protected function updateZendeskTicket(string $ticketId, string $status, string $comment = ''): bool
    {
        try {
            $payload = [
                'ticket' => [
                    'status' => strtolower($status),
                    'comment' => $comment ? ['body' => $comment, 'public' => false] : null,
                ],
            ];

            $response = Http::withBasicAuth($this->zendeskConfig['email'] . '/token', $this->zendeskConfig['api_token'])
                ->withHeaders(['Content-Type' => 'application/json'])
                ->put("https://{$this->zendeskConfig['subdomain']}.zendesk.com/api/v2/tickets/$ticketId.json", $payload);

            return $response->successful();
        } catch (Exception $e) {
            Log::error('Error updating Zendesk ticket', [
                'ticket_id' => $ticketId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Add comment to Jira ticket
     */
    protected function addJiraComment(string $ticketId, string $comment): bool
    {
        try {
            $payload = [
                'body' => $comment,
            ];

            $response = Http::withBasicAuth($this->jiraConfig['username'], $this->jiraConfig['api_token'])
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($this->jiraConfig['base_url'] . "/rest/api/3/issue/$ticketId/comment", $payload);

            return $response->successful();
        } catch (Exception $e) {
            Log::error('Error adding Jira comment', [
                'ticket_id' => $ticketId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Add comment to ServiceNow ticket
     */
    protected function addServiceNowComment(string $ticketId, string $comment): bool
    {
        try {
            $payload = [
                'work_notes' => $comment,
            ];

            $response = Http::withBasicAuth($this->servicenowConfig['username'], $this->servicenowConfig['password'])
                ->withHeaders(['Content-Type' => 'application/json'])
                ->put($this->servicenowConfig['instance_url'] . "/api/now/table/incident/$ticketId", $payload);

            return $response->successful();
        } catch (Exception $e) {
            Log::error('Error adding ServiceNow comment', [
                'ticket_id' => $ticketId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Add comment to Zendesk ticket
     */
    protected function addZendeskComment(string $ticketId, string $comment): bool
    {
        try {
            $payload = [
                'ticket' => [
                    'comment' => [
                        'body' => $comment,
                        'public' => false,
                    ],
                ],
            ];

            $response = Http::withBasicAuth($this->zendeskConfig['email'] . '/token', $this->zendeskConfig['api_token'])
                ->withHeaders(['Content-Type' => 'application/json'])
                ->put("https://{$this->zendeskConfig['subdomain']}.zendesk.com/api/v2/tickets/$ticketId.json", $payload);

            return $response->successful();
        } catch (Exception $e) {
            Log::error('Error adding Zendesk comment', [
                'ticket_id' => $ticketId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Get Jira ticket details
     */
    protected function getJiraTicket(string $ticketId): ?array
    {
        try {
            $response = Http::withBasicAuth($this->jiraConfig['username'], $this->jiraConfig['api_token'])
                ->get($this->jiraConfig['base_url'] . "/rest/api/3/issue/$ticketId");

            if ($response->successful()) {
                return $response->json();
            }
            return null;
        } catch (Exception $e) {
            Log::error('Error getting Jira ticket', [
                'ticket_id' => $ticketId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Get ServiceNow ticket details
     */
    protected function getServiceNowTicket(string $ticketId): ?array
    {
        try {
            $response = Http::withBasicAuth($this->servicenowConfig['username'], $this->servicenowConfig['password'])
                ->get($this->servicenowConfig['instance_url'] . "/api/now/table/incident/$ticketId");

            if ($response->successful()) {
                return $response->json('result');
            }
            return null;
        } catch (Exception $e) {
            Log::error('Error getting ServiceNow ticket', [
                'ticket_id' => $ticketId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Get Zendesk ticket details
     */
    protected function getZendeskTicket(string $ticketId): ?array
    {
        try {
            $response = Http::withBasicAuth($this->zendeskConfig['email'] . '/token', $this->zendeskConfig['api_token'])
                ->get("https://{$this->zendeskConfig['subdomain']}.zendesk.com/api/v2/tickets/$ticketId.json");

            if ($response->successful()) {
                return $response->json('ticket');
            }
            return null;
        } catch (Exception $e) {
            Log::error('Error getting Zendesk ticket', [
                'ticket_id' => $ticketId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Add attachments to Jira ticket
     */
    protected function addJiraAttachments(string $ticketId, array $attachments): bool
    {
        $success = true;
        
        foreach ($attachments as $attachment) {
            try {
                $response = Http::withBasicAuth($this->jiraConfig['username'], $this->jiraConfig['api_token'])
                    ->attach('file', file_get_contents($attachment['path']), $attachment['name'])
                    ->post($this->jiraConfig['base_url'] . "/rest/api/3/issue/$ticketId/attachments");

                if (!$response->successful()) {
                    $success = false;
                }
            } catch (Exception $e) {
                Log::error('Error adding Jira attachment', [
                    'ticket_id' => $ticketId,
                    'attachment' => $attachment['name'],
                    'error' => $e->getMessage(),
                ]);
                $success = false;
            }
        }
        
        return $success;
    }

    /**
     * Add attachments to Zendesk ticket
     */
    protected function addZendeskAttachments(string $ticketId, array $attachments): bool
    {
        $success = true;
        
        foreach ($attachments as $attachment) {
            try {
                $response = Http::withBasicAuth($this->zendeskConfig['email'] . '/token', $this->zendeskConfig['api_token'])
                    ->attach('file', file_get_contents($attachment['path']), $attachment['name'])
                    ->post("https://{$this->zendeskConfig['subdomain']}.zendesk.com/api/v2/uploads.json");

                if ($response->successful()) {
                    $uploadToken = $response->json('upload.token');
                    
                    // Attach to ticket
                    $payload = [
                        'ticket' => [
                            'comment' => [
                                'body' => 'Evidence package attached',
                                'uploads' => [$uploadToken],
                                'public' => false,
                            ],
                        ],
                    ];

                    $updateResponse = Http::withBasicAuth($this->zendeskConfig['email'] . '/token', $this->zendeskConfig['api_token'])
                        ->withHeaders(['Content-Type' => 'application/json'])
                        ->put("https://{$this->zendeskConfig['subdomain']}.zendesk.com/api/v2/tickets/$ticketId.json", $payload);

                    if (!$updateResponse->successful()) {
                        $success = false;
                    }
                } else {
                    $success = false;
                }
            } catch (Exception $e) {
                Log::error('Error adding Zendesk attachment', [
                    'ticket_id' => $ticketId,
                    'attachment' => $attachment['name'],
                    'error' => $e->getMessage(),
                ]);
                $success = false;
            }
        }
        
        return $success;
    }

    /**
     * Build leak ticket data
     */
    protected function buildLeakTicketData(array $leakData, string $priority): array
    {
        $riskLevel = $leakData['risk_level'] ?? 'MEDIUM';
        $riskScore = $leakData['risk_score'] ?? 50;
        
        return [
            'summary' => "Data Leak Detected: {$leakData['title']}",
            'description' => $this->buildLeakTicketDescription($leakData),
            'issue_type' => 'Security Incident',
            'priority' => $this->mapPriorityForTicketing($riskLevel, $priority),
            'labels' => ['darkexposure', 'data-leak', 'security', strtolower($riskLevel)],
            'components' => ['Security', 'Threat Detection'],
            'category' => 'Security',
            'subcategory' => 'Data Leak',
            'assignment_group' => $this->jiraConfig['security_group'] ?? null,
            'caller_id' => $this->servicenowConfig['security_user'] ?? null,
            'group_id' => $this->zendeskConfig['security_group_id'] ?? null,
            'attachments' => $this->getLeakAttachments($leakData),
        ];
    }

    /**
     * Build target compromise ticket data
     */
    protected function buildTargetCompromiseTicketData(array $targetData, string $priority): array
    {
        $riskScore = $targetData['highest_risk_score'] ?? 50;
        $riskLevel = $this->calculateRiskLevel($riskScore);
        
        return [
            'summary' => "Target Compromise: {$targetData['value']}",
            'description' => $this->buildTargetCompromiseTicketDescription($targetData),
            'issue_type' => 'Security Incident',
            'priority' => $this->mapPriorityForTicketing($riskLevel, $priority),
            'labels' => ['darkexposure', 'target-compromise', 'security', strtolower($riskLevel)],
            'components' => ['Security', 'Threat Detection'],
            'category' => 'Security',
            'subcategory' => 'Target Compromise',
            'assignment_group' => $this->jiraConfig['security_group'] ?? null,
            'caller_id' => $this->servicenowConfig['security_user'] ?? null,
            'group_id' => $this->zendeskConfig['security_group_id'] ?? null,
            'attachments' => $this->getTargetAttachments($targetData),
        ];
    }

    /**
     * Build alert ticket data
     */
    protected function buildAlertTicketData(array $alertData, string $priority): array
    {
        return [
            'summary' => "Security Alert: {$alertData['message']}",
            'description' => $this->buildAlertTicketDescription($alertData),
            'issue_type' => 'Task',
            'priority' => $priority,
            'labels' => ['darkexposure', 'security-alert'],
            'components' => ['Security'],
            'category' => 'Security',
            'subcategory' => 'Alert',
            'assignment_group' => $this->jiraConfig['security_group'] ?? null,
            'caller_id' => $this->servicenowConfig['security_user'] ?? null,
            'group_id' => $this->zendeskConfig['security_group_id'] ?? null,
        ];
    }

    /**
     * Build leak ticket description
     */
    protected function buildLeakTicketDescription(array $leakData): string
    {
        return "## DarkExposure Data Leak Detection\n\n" .
               "**Leak Title:** {$leakData['title']}\n" .
               "**Risk Level:** {$leakData['risk_level']} ({$leakData['risk_score']}/100)\n" .
               "**Source:** {$leakData['source_forum']}\n" .
               "**Discovered:** {$leakData['discovered_at']}\n" .
               "**Status:** {$leakData['status']}\n\n" .
               "**Source URL:** {$leakData['source_url']}\n\n" .
               "**Description:**\n{$leakData['description'] ?? 'No description available'}\n\n" .
               "**Recommended Actions:**\n1. Assess the impact of the leaked data\n" .
               "2. Notify affected parties if necessary\n" .
               "3. Implement additional security measures\n" .
               "4. Monitor for further related incidents\n\n" .
               "**View in DarkExposure:** " . config('app.url') . "/leaks/{$leakData['id']}";
    }

    /**
     * Build target compromise ticket description
     */
    protected function buildTargetCompromiseTicketDescription(array $targetData): string
    {
        return "## DarkExposure Target Compromise Alert\n\n" .
               "**Target:** {$targetData['value']}\n" .
               "**Target Type:** {$targetData['type']}\n" .
               "**Risk Score:** {$targetData['highest_risk_score']}/100\n" .
               "**Total Mentions:** {$targetData['total_mentions']}\n" .
               "**Status:** Compromised\n" .
               "**Last Seen:** {$targetData['last_seen_at']}\n\n" .
               "**Description:**\nTarget has been identified in dark web discussions indicating potential compromise.\n\n" .
               "**Recommended Actions:**\n1. Immediately assess the target's security posture\n" .
               "2. Review access logs and authentication events\n" .
               "3. Consider password resets and credential rotation\n" .
               "4. Implement additional monitoring\n" .
               "5. Notify relevant stakeholders\n\n" .
               "**View in DarkExposure:** " . config('app.url') . "/targets/{$targetData['id']}";
    }

    /**
     * Build alert ticket description
     */
    protected function buildAlertTicketDescription(array $alertData): string
    {
        return "## DarkExposure Security Alert\n\n" .
               "**Alert Type:** {$alertData['type']}\n" .
               "**Message:** {$alertData['message']}\n" .
               "**Severity:** {$alertData['severity']}\n" .
               "**Timestamp:** {$alertData['created_at']}\n\n" .
               "**Details:**\n{$alertData['details'] ?? 'No additional details available'}\n\n" .
               "**Recommended Actions:**\nPlease review the alert details and take appropriate action based on the severity and type of alert.";
    }

    /**
     * Get leak attachments
     */
    protected function getLeakAttachments(array $leakData): array
    {
        $attachments = [];
        
        // Add evidence package if available
        if (!empty($leakData['evidence_url'])) {
            $attachments[] = [
                'path' => storage_path('app/public/evidence/' . basename($leakData['evidence_url'])),
                'name' => 'evidence_package_' . $leakData['id'] . '.zip',
            ];
        }
        
        return $attachments;
    }

    /**
     * Get target attachments
     */
    protected function getTargetAttachments(array $targetData): array
    {
        return []; // Targets typically don't have direct attachments
    }

    /**
     * Map priority for ticketing systems
     */
    protected function mapPriorityForTicketing(string $riskLevel, string $defaultPriority): string
    {
        return match ($riskLevel) {
            'CRITICAL' => 'Critical',
            'HIGH' => 'High',
            'MEDIUM' => 'Medium',
            'LOW' => 'Low',
            'INFO' => 'Low',
            default => $defaultPriority,
        };
    }

    /**
     * Map priority to ServiceNow
     */
    protected function mapPriorityToServiceNow(string $priority): string
    {
        return match ($priority) {
            'Critical' => '1',
            'High' => '2',
            'Medium' => '3',
            'Low' => '4',
            default => '3',
        };
    }

    /**
     * Map status to ServiceNow
     */
    protected function mapStatusToServiceNow(string $status): string
    {
        return match (strtolower($status)) {
            'open', 'new' => '1', // New
            'in_progress', 'in_progress' => '2', // In Progress
            'resolved', 'closed' => '6', // Resolved
            'cancelled', 'closed' => '7', // Cancelled
            default => '1',
        };
    }

    /**
     * Calculate risk level from score
     */
    protected function calculateRiskLevel(int $score): string
    {
        if ($score >= 90) return 'CRITICAL';
        if ($score >= 70) return 'HIGH';
        if ($score >= 50) return 'MEDIUM';
        if ($score >= 30) return 'LOW';
        return 'INFO';
    }

    /**
     * Get ticketing integration status
     */
    public function getIntegrationStatus(): array
    {
        return [
            'enabled' => $this->isAnyTicketingEnabled(),
            'jira' => [
                'enabled' => $this->jiraConfig['enabled'] ?? false,
                'configured' => !empty($this->jiraConfig['base_url']) && !empty($this->jiraConfig['username']) && !empty($this->jiraConfig['api_token']),
            'project_key' => $this->jiraConfig['project_key'] ?? null,
            ],
            'servicenow' => [
                'enabled' => $this->servicenowConfig['enabled'] ?? false,
                'configured' => !empty($this->servicenowConfig['instance_url']) && !empty($this->servicenowConfig['username']) && !empty($this->servicenowConfig['password']),
                'instance_url' => $this->servicenowConfig['instance_url'] ? '***' : null,
            ],
            'zendesk' => [
                'enabled' => $this->zendeskConfig['enabled'] ?? false,
                'configured' => !empty($this->zendeskConfig['subdomain']) && !empty($this->zendeskConfig['email']) && !empty($this->zendeskConfig['api_token']),
                'subdomain' => $this->zendeskConfig['subdomain'] ?? null,
            ],
            'capabilities' => [
                'ticket_creation',
                'status_updates',
                'comment_addition',
                'attachment_support',
                'priority_mapping',
                'automatic_routing',
            ],
        ];
    }

    /**
     * Test ticketing integrations
     */
    public function testIntegrations(): array
    {
        $results = [];
        
        $testTicketData = [
            'summary' => 'DarkExposure Integration Test',
            'description' => 'This is a test ticket created to verify the integration is working properly.',
            'priority' => 'Low',
            'labels' => ['darkexposure', 'test'],
        ];

        if ($this->jiraConfig['enabled'] ?? false) {
            $ticketId = $this->createJiraTicket($testTicketData);
            $results['jira'] = [
                'success' => !empty($ticketId),
                'ticket_id' => $ticketId,
                'message' => $ticketId ? 'Jira integration test successful' : 'Jira integration test failed',
            ];
        }
        
        if ($this->servicenowConfig['enabled'] ?? false) {
            $ticketId = $this->createServiceNowTicket($testTicketData);
            $results['servicenow'] = [
                'success' => !empty($ticketId),
                'ticket_id' => $ticketId,
                'message' => $ticketId ? 'ServiceNow integration test successful' : 'ServiceNow integration test failed',
            ];
        }
        
        if ($this->zendeskConfig['enabled'] ?? false) {
            $ticketId = $this->createZendeskTicket($testTicketData);
            $results['zendesk'] = [
                'success' => !empty($ticketId),
                'ticket_id' => $ticketId,
                'message' => $ticketId ? 'Zendesk integration test successful' : 'Zendesk integration test failed',
            ];
        }

        return $results;
    }

    /**
     * Check if any ticketing system is enabled
     */
    protected function isAnyTicketingEnabled(): bool
    {
        return ($this->jiraConfig['enabled'] ?? false) ||
               ($this->servicenowConfig['enabled'] ?? false) ||
               ($this->zendeskConfig['enabled'] ?? false);
    }
}