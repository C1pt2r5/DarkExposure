<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\WebhookEndpoint;
use App\Services\Webhooks\WebhookProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InboundWebhookController extends Controller
{
    protected WebhookProcessor $processor;

    public function __construct(WebhookProcessor $processor)
    {
        $this->processor = $processor;
    }

    /**
     * Handle incoming webhook from external source
     */
    public function handle(Request $request, string $endpoint): JsonResponse
    {
        // Find the webhook endpoint
        $webhookEndpoint = WebhookEndpoint::where('endpoint', $endpoint)
            ->where('is_active', true)
            ->first();

        if (!$webhookEndpoint) {
            return response()->json([
                'error' => 'Endpoint not found',
                'message' => 'The specified webhook endpoint does not exist or is inactive.',
            ], 404);
        }

        // Validate signature if required
        if ($webhookEndpoint->require_signature) {
            $signature = $request->header('X-Webhook-Signature');
            
            if (!$signature || !$this->validateSignature($request->all(), $signature, $webhookEndpoint->secret)) {
                return response()->json([
                    'error' => 'Invalid signature',
                    'message' => 'The webhook signature is missing or invalid.',
                ], 401);
            }
        }

        // Process the webhook
        $result = $this->processor->process($webhookEndpoint, $request->all());

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Create a new webhook endpoint
     */
    public function createEndpoint(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'source' => 'required|string|in:custom,zapier,n8n,make,integromat,ifttt,custom',
            'event_type' => 'required|string',
            'handler' => 'required|string|in:create_target,trigger_search,send_alert,update_target,log_data,custom',
            'require_signature' => 'boolean',
            'allowed_ips' => 'nullable|array',
            'rate_limit' => 'nullable|integer|min:1|max:1000',
            'config' => 'nullable|array',
        ]);

        $endpoint = WebhookEndpoint::create([
            'team_id' => $request->user()->current_team_id,
            'name' => $validated['name'],
            'endpoint' => $this->generateEndpoint(),
            'source' => $validated['source'],
            'event_type' => $validated['event_type'],
            'handler' => $validated['handler'],
            'require_signature' => $validated['require_signature'] ?? true,
            'secret' => bin2hex(random_bytes(32)),
            'allowed_ips' => $validated['allowed_ips'] ?? [],
            'rate_limit' => $validated['rate_limit'] ?? 60,
            'config' => $validated['config'] ?? [],
        ]);

        return response()->json([
            'message' => 'Webhook endpoint created successfully',
            'data' => [
                'id' => $endpoint->id,
                'name' => $endpoint->name,
                'endpoint' => $endpoint->endpoint,
                'url' => route('api.v1.webhooks.inbound', $endpoint->endpoint),
                'secret' => $endpoint->secret,
                'source' => $endpoint->source,
            ],
        ], 201);
    }

    /**
     * List webhook endpoints
     */
    public function listEndpoints(Request $request): JsonResponse
    {
        $endpoints = WebhookEndpoint::where('team_id', $request->user()->current_team_id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $endpoints->map(fn($endpoint) => [
                'id' => $endpoint->id,
                'name' => $endpoint->name,
                'url' => route('api.v1.webhooks.inbound', $endpoint->endpoint),
                'source' => $endpoint->source,
                'event_type' => $endpoint->event_type,
                'is_active' => $endpoint->is_active,
                'last_triggered_at' => $endpoint->last_triggered_at?->toISOString(),
                'trigger_count' => $endpoint->trigger_count,
            ]),
        ]);
    }

    /**
     * Delete a webhook endpoint
     */
    public function deleteEndpoint(Request $request, string $id): JsonResponse
    {
        $endpoint = WebhookEndpoint::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        $endpoint->delete();

        return response()->json([
            'message' => 'Webhook endpoint deleted successfully',
        ]);
    }

    /**
     * Regenerate endpoint secret
     */
    public function regenerateSecret(Request $request, string $id): JsonResponse
    {
        $endpoint = WebhookEndpoint::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        $newSecret = bin2hex(random_bytes(32));
        $endpoint->update(['secret' => $newSecret]);

        return response()->json([
            'message' => 'Secret regenerated successfully',
            'secret' => $newSecret,
        ]);
    }

    /**
     * Get endpoint statistics
     */
    public function endpointStats(Request $request, string $id): JsonResponse
    {
        $endpoint = WebhookEndpoint::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'total_requests' => $endpoint->trigger_count,
                'successful_requests' => $endpoint->successful_count,
                'failed_requests' => $endpoint->failed_count,
                'last_triggered_at' => $endpoint->last_triggered_at?->toISOString(),
                'average_response_time' => $endpoint->avg_response_time,
            ],
        ]);
    }

    /**
     * Validate webhook signature
     */
    protected function validateSignature(array $payload, string $signature, string $secret): bool
    {
        $expectedSignature = 'sha256=' . hash_hmac('sha256', json_encode($payload), $secret);
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Generate unique endpoint identifier
     */
    protected function generateEndpoint(): string
    {
        return 'wh_' . bin2hex(random_bytes(16));
    }
}