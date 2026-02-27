<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Services\Webhooks\WebhookDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookController extends Controller
{
    protected WebhookDispatcher $dispatcher;

    public function __construct(WebhookDispatcher $dispatcher)
    {
        $this->dispatcher = $dispatcher;
    }

    /**
     * List all webhooks for the current team
     */
    public function index(Request $request): JsonResource
    {
        $webhooks = Webhook::where('team_id', $request->user()->current_team_id)
            ->with(['latestDelivery'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 15));

        return JsonResource::collection($webhooks);
    }

    /**
     * Create a new webhook
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'url' => 'required|url|max:500',
            'events' => 'required|array|min:1',
            'events.*' => 'string|in:leak.created,leak.confirmed,leak.resolved,target.compromised,target.monitored,evidence.ready,alert.sent,search.completed',
            'is_active' => 'boolean',
            'secret' => 'nullable|string|max:64',
            'headers' => 'nullable|array',
            'headers.*.name' => 'required|string|max:100',
            'headers.*.value' => 'required|string|max:500',
        ]);

        $webhook = Webhook::create([
            'team_id' => $request->user()->current_team_id,
            'name' => $validated['name'],
            'url' => $validated['url'],
            'events' => $validated['events'],
            'secret' => $validated['secret'] ?? bin2hex(random_bytes(32)),
            'is_active' => $validated['is_active'] ?? true,
            'headers' => $validated['headers'] ?? [],
        ]);

        return response()->json([
            'message' => 'Webhook created successfully',
            'data' => $webhook,
        ], 201);
    }

    /**
     * Show a specific webhook
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $webhook = Webhook::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->with(['deliveries' => fn($q) => $q->latest()->limit(10)])
            ->firstOrFail();

        return response()->json([
            'data' => $webhook,
            'stats' => $this->dispatcher->getStats($webhook),
        ]);
    }

    /**
     * Update a webhook
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $webhook = Webhook::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'url' => 'sometimes|url|max:500',
            'events' => 'sometimes|array|min:1',
            'events.*' => 'string|in:leak.created,leak.confirmed,leak.resolved,target.compromised,target.monitored,evidence.ready,alert.sent,search.completed',
            'is_active' => 'sometimes|boolean',
            'headers' => 'nullable|array',
        ]);

        $webhook->update($validated);

        return response()->json([
            'message' => 'Webhook updated successfully',
            'data' => $webhook,
        ]);
    }

    /**
     * Delete a webhook
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $webhook = Webhook::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        $webhook->delete();

        return response()->json([
            'message' => 'Webhook deleted successfully',
        ]);
    }

    /**
     * Test a webhook endpoint
     */
    public function test(Request $request, string $id): JsonResponse
    {
        $webhook = Webhook::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        $result = $this->dispatcher->test($webhook);

        return response()->json([
            'message' => $result['success'] ? 'Webhook test successful' : 'Webhook test failed',
            'result' => $result,
        ]);
    }

    /**
     * Replay a failed webhook delivery
     */
    public function replay(Request $request, string $id): JsonResponse
    {
        $webhook = Webhook::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        $deliveryId = $request->input('delivery_id');
        
        if ($deliveryId) {
            $delivery = WebhookDelivery::where('webhook_id', $webhook->id)
                ->where('id', $deliveryId)
                ->firstOrFail();
            
            $this->dispatcher->replay($delivery);
        } else {
            // Replay all failed deliveries
            $failedDeliveries = WebhookDelivery::where('webhook_id', $webhook->id)
                ->where('success', false)
                ->get();

            foreach ($failedDeliveries as $delivery) {
                $this->dispatcher->replay($delivery);
            }
        }

        return response()->json([
            'message' => 'Webhook replay initiated',
        ]);
    }

    /**
     * Get webhook delivery history
     */
    public function deliveries(Request $request, string $id): JsonResource
    {
        $webhook = Webhook::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        $deliveries = WebhookDelivery::where('webhook_id', $webhook->id)
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 20));

        return JsonResource::collection($deliveries);
    }

    /**
     * Get webhook statistics
     */
    public function stats(Request $request, string $id): JsonResponse
    {
        $webhook = Webhook::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        return response()->json([
            'data' => $this->dispatcher->getStats($webhook),
        ]);
    }

    /**
     * Batch create webhooks
     */
    public function batch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'webhooks' => 'required|array|min:1|max:10',
            'webhooks.*.name' => 'required|string|max:255',
            'webhooks.*.url' => 'required|url|max:500',
            'webhooks.*.events' => 'required|array|min:1',
            'webhooks.*.events.*' => 'string|in:leak.created,leak.confirmed,leak.resolved,target.compromised,target.monitored,evidence.ready,alert.sent,search.completed',
        ]);

        $created = [];
        foreach ($validated['webhooks'] as $webhookData) {
            $created[] = Webhook::create([
                'team_id' => $request->user()->current_team_id,
                ...$webhookData,
                'secret' => bin2hex(random_bytes(32)),
                'is_active' => true,
            ]);
        }

        return response()->json([
            'message' => count($created) . ' webhooks created successfully',
            'data' => $created,
        ], 201);
    }

    /**
     * Rotate webhook secret
     */
    public function rotateSecret(Request $request, string $id): JsonResponse
    {
        $webhook = Webhook::where('team_id', $request->user()->current_team_id)
            ->where('id', $id)
            ->firstOrFail();

        $newSecret = bin2hex(random_bytes(32));
        $webhook->update(['secret' => $newSecret]);

        return response()->json([
            'message' => 'Webhook secret rotated successfully',
            'secret' => $newSecret,
        ]);
    }
}