<?php

namespace App\Services\Webhooks;

use App\Models\WebhookEndpoint;
use App\Models\Target;
use App\Models\Leak;
use App\Jobs\ScrapeTargetJob;
use App\Jobs\SendAlertJob;
use Illuminate\Support\Facades\Log;
use Exception;

class WebhookProcessor
{
    /**
     * Process incoming webhook
     */
    public function process(WebhookEndpoint $endpoint, array $payload): array
    {
        $startTime = microtime(true);

        try {
            $result = match ($endpoint->handler) {
                'create_target' => $this->handleCreateTarget($endpoint, $payload),
                'trigger_search' => $this->handleTriggerSearch($endpoint, $payload),
                'send_alert' => $this->handleSendAlert($endpoint, $payload),
                'update_target' => $this->handleUpdateTarget($endpoint, $payload),
                'log_data' => $this->handleLogData($endpoint, $payload),
                'custom' => $this->handleCustom($endpoint, $payload),
                default => ['success' => false, 'message' => 'Unknown handler'],
            };

            $responseTime = (microtime(true) - $startTime) * 1000;
            $endpoint->recordSuccess($responseTime);

            return $result;
        } catch (Exception $e) {
            $endpoint->recordFailure();

            Log::error('Webhook processing failed', [
                'endpoint_id' => $endpoint->id,
                'handler' => $endpoint->handler,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Processing failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Handle create target webhook
     */
    protected function handleCreateTarget(WebhookEndpoint $endpoint, array $payload): array
    {
        $validated = validator($payload, [
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:domain,email,username,phone,keyword,ip',
            'value' => 'required|string|max:500',
            'keywords' => 'nullable|array',
            'metadata' => 'nullable|array',
        ]);

        if ($validated->fails()) {
            return [
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validated->errors()->toArray(),
            ];
        }

        $data = $validated->validated();

        $target = Target::create([
            'team_id' => $endpoint->team_id,
            'name' => $data['name'],
            'type' => $data['type'],
            'value' => $data['value'],
            'status' => 'active',
            'metadata' => $data['metadata'] ?? [],
        ]);

        if (!empty($data['keywords'])) {
            foreach ($data['keywords'] as $keyword) {
                $target->keywords()->create(['keyword' => $keyword]);
            }
        }

        // Trigger initial scan
        dispatch(new ScrapeTargetJob($target->id));

        return [
            'success' => true,
            'message' => 'Target created successfully',
            'data' => [
                'id' => $target->id,
                'name' => $target->name,
                'type' => $target->type,
                'value' => $target->value,
            ],
        ];
    }

    /**
     * Handle trigger search webhook
     */
    protected function handleTriggerSearch(WebhookEndpoint $endpoint, array $payload): array
    {
        $validated = validator($payload, [
            'query' => 'required|string|max:500',
            'filters' => 'nullable|array',
            'filters.severity' => 'nullable|array',
            'filters.date_from' => 'nullable|date',
            'filters.date_to' => 'nullable|date',
            'callback_url' => 'nullable|url',
        ]);

        if ($validated->fails()) {
            return [
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validated->errors()->toArray(),
            ];
        }

        $data = $validated->validated();

        // Perform search
        $query = Leak::where('team_id', $endpoint->team_id);

        if (!empty($data['query'])) {
            $query->where(function ($q) use ($data) {
                $q->where('title', 'like', "%{$data['query']}%")
                    ->orWhere('description', 'like', "%{$data['query']}%")
                    ->orWhere('source', 'like', "%{$data['query']}%");
            });
        }

        if (!empty($data['filters']['severity'])) {
            $query->whereIn('severity', $data['filters']['severity']);
        }

        if (!empty($data['filters']['date_from'])) {
            $query->where('created_at', '>=', $data['filters']['date_from']);
        }

        if (!empty($data['filters']['date_to'])) {
            $query->where('created_at', '<=', $data['filters']['date_to']);
        }

        $results = $query->limit(100)->get();

        return [
            'success' => true,
            'message' => 'Search completed',
            'data' => [
                'query' => $data['query'],
                'count' => $results->count(),
                'results' => $results->map(fn($leak) => [
                    'id' => $leak->id,
                    'title' => $leak->title,
                    'severity' => $leak->severity,
                    'status' => $leak->status,
                    'source' => $leak->source,
                    'detected_at' => $leak->detected_at?->toISOString(),
                ]),
            ],
        ];
    }

    /**
     * Handle send alert webhook
     */
    protected function handleSendAlert(WebhookEndpoint $endpoint, array $payload): array
    {
        $validated = validator($payload, [
            'type' => 'required|string|in:leak_detected,target_compromised,system,custom',
            'severity' => 'required|string|in:low,medium,high,critical',
            'message' => 'required|string|max:1000',
            'channels' => 'nullable|array',
            'channels.*' => 'string|in:email,sms,slack,teams,telegram,discord',
            'metadata' => 'nullable|array',
        ]);

        if ($validated->fails()) {
            return [
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validated->errors()->toArray(),
            ];
        }

        $data = $validated->validated();

        // Dispatch alert job
        dispatch(new SendAlertJob(
            teamId: $endpoint->team_id,
            type: $data['type'],
            severity: $data['severity'],
            message: $data['message'],
            channels: $data['channels'] ?? ['email'],
            metadata: $data['metadata'] ?? []
        ));

        return [
            'success' => true,
            'message' => 'Alert sent successfully',
            'data' => [
                'type' => $data['type'],
                'severity' => $data['severity'],
                'channels' => $data['channels'] ?? ['email'],
            ],
        ];
    }

    /**
     * Handle update target webhook
     */
    protected function handleUpdateTarget(WebhookEndpoint $endpoint, array $payload): array
    {
        $validated = validator($payload, [
            'target_id' => 'required|uuid',
            'status' => 'nullable|string|in:active,paused,deleted',
            'keywords' => 'nullable|array',
            'metadata' => 'nullable|array',
        ]);

        if ($validated->fails()) {
            return [
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validated->errors()->toArray(),
            ];
        }

        $data = $validated->validated();

        $target = Target::where('team_id', $endpoint->team_id)
            ->where('id', $data['target_id'])
            ->first();

        if (!$target) {
            return [
                'success' => false,
                'message' => 'Target not found',
            ];
        }

        if (isset($data['status'])) {
            $target->update(['status' => $data['status']]);
        }

        if (isset($data['metadata'])) {
            $target->update(['metadata' => array_merge($target->metadata ?? [], $data['metadata'])]);
        }

        if (isset($data['keywords'])) {
            $target->keywords()->delete();
            foreach ($data['keywords'] as $keyword) {
                $target->keywords()->create(['keyword' => $keyword]);
            }
        }

        return [
            'success' => true,
            'message' => 'Target updated successfully',
            'data' => [
                'id' => $target->id,
                'status' => $target->status,
            ],
        ];
    }

    /**
     * Handle log data webhook
     */
    protected function handleLogData(WebhookEndpoint $endpoint, array $payload): array
    {
        Log::info('Webhook data received', [
            'endpoint_id' => $endpoint->id,
            'team_id' => $endpoint->team_id,
            'source' => $endpoint->source,
            'payload' => $payload,
        ]);

        return [
            'success' => true,
            'message' => 'Data logged successfully',
            'timestamp' => now()->toISOString(),
        ];
    }

    /**
     * Handle custom webhook with configured handler
     */
    protected function handleCustom(WebhookEndpoint $endpoint, array $payload): array
    {
        $config = $endpoint->config ?? [];

        // Execute custom logic based on configuration
        if (!empty($config['transform'])) {
            $payload = $this->transformPayload($payload, $config['transform']);
        }

        if (!empty($config['forward_url'])) {
            $this->forwardToUrl($config['forward_url'], $payload, $config['forward_headers'] ?? []);
        }

        return [
            'success' => true,
            'message' => 'Custom handler executed',
            'data' => $payload,
        ];
    }

    /**
     * Transform payload based on mapping
     */
    protected function transformPayload(array $payload, array $mapping): array
    {
        $transformed = [];

        foreach ($mapping as $key => $path) {
            $transformed[$key] = data_get($payload, $path);
        }

        return $transformed;
    }

    /**
     * Forward payload to external URL
     */
    protected function forwardToUrl(string $url, array $payload, array $headers = []): void
    {
        try {
            \Illuminate\Support\Facades\Http::withHeaders($headers)
                ->post($url, $payload);
        } catch (Exception $e) {
            Log::error('Webhook forward failed', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
        }
    }
}